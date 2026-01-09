<?php

namespace App\Http\Controllers;

use App\Models\Leader;
use App\Models\Manuscript;
use App\Models\ManuscriptCertificate;
use App\Models\ManuscriptMember;
use App\Models\People;
use App\Models\User;
use App\Notifications\ManuscriptCertificateNotification;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class ManuscriptCertificateController extends Controller
{
    /**
     * Generar los datos para el certificado PDF de un miembro de un manuscrito.
     *
     * @param int $manuscript_id
     * @param int $user_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCertificateData($manuscript_id, $user_id)
    {
        try {
            Log::info("🔍 Buscando manuscrito con ID: " . $manuscript_id);
            Log::info("🔍 Buscando miembro con ID: " . $user_id);

            // Obtener el manuscrito
            $manuscript = Manuscript::findOrFail($manuscript_id);

            // Obtener el miembro principal (quien solicita el certificado)
            $mainMember = ManuscriptMember::where('manuscript_id', $manuscript_id)
                ->where('user_id', $user_id)
                ->first();
            if (!$mainMember) {
                throw new Exception("Miembro no encontrado para el manuscrito indicado.");
            }

            // Obtener la información del autor principal desde la tabla People
            $person = People::find($user_id);
            if (!$person) {
                throw new Exception("Información de la persona no encontrada para el usuario indicado.");
            }

            // Obtener los coautores: todos los miembros del manuscrito que no sean el autor principal
            $coauthorMembers = ManuscriptMember::where('manuscript_id', $manuscript_id)
                ->where('user_id', '!=', $user_id)
                ->with('person')
                ->get();

            // Generar una cadena con los nombres de los coautores, separados por coma
            $namesArray = $coauthorMembers->pluck('person.name')->toArray();
            if (count($namesArray) > 1) {
                $lastName = array_pop($namesArray);
                $coauthorNames = implode(', ', $namesArray) . ' & ' . $lastName;
            } else {
                $coauthorNames = $namesArray[0] ?? '';
            }

            // Formatear la fecha de emisión (actual)
            $issuedDate = now()->format('d/m/Y');
            // Obtener los datos del leader con id 2
            $leader = Leader::find(1);

            return response()->json([
                'author_name'      => $person->name,
                'author_dni'       => $person->dni,
                'author_email'     => $person->email,
                'manuscript_title' => $manuscript->manuscript_title, 
                'coauthor'         => $coauthorNames,
                'issued_date'      => $issuedDate,
                'leader'            => [
                    'short_name' => $leader ? $leader->short_name : null,
                    'long_name'  => $leader ? $leader->long_name : null,
                    'position'   => $leader ? $leader->position : null,
                ],
            ], 200);
        } catch (Exception $ex) {
            Log::error("❌ Error al obtener los datos: " . $ex->getMessage());
            return response()->json(['error' => 'Error al obtener los datos: ' . $ex->getMessage()], 400);
        }
    }

    /**
     * Crear o actualizar un certificado para un manuscrito.
     *
     * Se verifica que el invoice_number sea único, exceptuando el registro actual (mismo manuscript_id y user_id).
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadCertificate(Request $request)
    {
        // Validar datos recibidos
        $validator = Validator::make($request->all(), [
            'manuscript_id'  => 'required|integer|exists:manuscripts,id',
            'user_id'        => 'required|integer|exists:users,id',
            'invoice_number' => 'required|string',
            'comment' => 'required|string',
            'academic_cycle' => 'required|string',
            'file_base64'    => 'required|string',
            'file_name'      => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Verificar que el invoice_number sea único en la tabla, excepto en el caso
        // de que se esté actualizando el mismo registro (mismo manuscript_id y user_id)
        $existing = ManuscriptCertificate::where('invoice_number', $request->invoice_number)->first();
        if ($existing) {
            if ($existing->manuscript_id != $request->manuscript_id || $existing->user_id != $request->user_id) {
                return response()->json(['message' => 'El número de factura ya existe.'], 409);
            }
        }

        // Valores adicionales
        $issueDate = now()->format('Y-m-d');
        $mimeType  = 'application/pdf';
        $status    = 'Activo';

        // Actualizar o crear el registro
        $certificate = ManuscriptCertificate::updateOrCreate(
            ['manuscript_id' => $request->manuscript_id, 'user_id' => $request->user_id],
            [
                'invoice_number' => $request->invoice_number,
                'comment' => $request->comment,
                'academic_cycle' => $request->academic_cycle,
                'issue_date'     => $issueDate,
                'status'         => $status,
                'file_name'      => $request->file_name,
                'file_data'      => $request->file_base64,
                'mime_type'      => $mimeType,
            ]
        );
        // Enviar notificación solo al usuario (user_id)
        $user = User::findOrFail($certificate->user_id);
        Notification::send($user, new ManuscriptCertificateNotification($certificate));

        return response()->json([
            'message' => 'Certificado guardado correctamente',
            'data'    => $certificate,
        ], 200);
    }

    /**
     * Descargar el certificado PDF para un manuscrito y un usuario.
     *
     * @param int $manuscriptId
     * @param int $userId
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function downloadCertificate($manuscriptId, $userId)
    {
        // Buscar el certificado que coincida con el manuscript_id y el user_id
        $certificate = ManuscriptCertificate::where('manuscript_id', $manuscriptId)
            ->where('user_id', $userId)
            ->firstOrFail();

        // Obtener el contenido base64 y eliminar el prefijo si existe
        $base64Data = $certificate->file_data;
        $base64Data = preg_replace('/^data:application\/pdf;base64,/', '', $base64Data);
        $pdfData = base64_decode($base64Data);

        $fileName = $certificate->file_name;

        // Retornar la respuesta con el contenido PDF y los encabezados adecuados para la descarga
        return response($pdfData, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }

    /**
     * Verificar si existe un certificado para el manuscrito y usuario indicados.
     *
     * @param int $manuscriptId
     * @param int $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function certificateExists($manuscriptId, $userId)
    {
        $exists = ManuscriptCertificate::where('manuscript_id', $manuscriptId)
            ->where('user_id', $userId)
            ->exists();
        return response()->json(['exists' => $exists]);
    }
}
