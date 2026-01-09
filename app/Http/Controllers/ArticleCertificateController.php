<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCertificate;
use App\Models\ArticleMember;
use App\Models\Leader;
use App\Models\People;
use App\Models\User;
use App\Notifications\ArticleCertificateNotification;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class ArticleCertificateController extends Controller
{
    /**
     * Generar un certificado en PDF para un miembro de un artículo.
     *
     * @param int $article_id
     * @param int $user_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCertificateData($article_id, $user_id)
    {
        try {
            Log::info("🔍 Buscando artículo con ID: " . $article_id);
            Log::info("🔍 Buscando miembro con ID: " . $user_id);

            // Obtener el artículo
            $article = Article::findOrFail($article_id);

            // Obtener el miembro principal (quien solicita el certificado)
            $mainMember = ArticleMember::where('article_id', $article_id)
                ->where('user_id', $user_id)
                ->first();
            if (!$mainMember) {
                throw new Exception("Miembro no encontrado para el artículo indicado.");
            }

            // Obtener la información del autor principal desde la tabla People
            $person = People::find($user_id);
            if (!$person) {
                throw new Exception("Información de la persona no encontrada para el usuario indicado.");
            }

            // Obtener los coautores: todos los miembros del artículo que no sean el autor principal
            $coauthorMembers = ArticleMember::where('article_id', $article_id)
                ->where('user_id', '!=', $user_id)
                ->with('person') // Se asume que en el modelo articleMember está definida la relación 'person'
                ->get();

            // Generar una cadena con los nombres de los coautores, separados por coma
            // $coauthorNames = $coauthorMembers->pluck('person.name')->implode(', ');
            $namesArray = $coauthorMembers->pluck('person.name')->toArray();
            if (count($namesArray) > 1) {
                $lastName = array_pop($namesArray);
                $coauthorNames = implode(', ', $namesArray) . ' & ' . $lastName;
            } else { 
                $coauthorNames = $namesArray[0] ?? '';
            }

            // Formatear la fecha de publicación
            $formattedPublicationDate = $article->publication_date
                ? date('d/m/Y', strtotime($article->publication_date))
                : "Fecha no disponible";

            // Formatear la fecha de emisión (actual)
            $issuedDate = now()->format('d/m/Y');

            // (Opcional) Obtener el número de factura o algún dato adicional
            $invoiceNumber = $article->invoice_number ?? 'N/A';
            $comment = $article->comment ?? 'N/A';

            // Obtener los datos del leader con id 2
            $leader = Leader::find(1);

            // Retornar los datos en formato JSON
            return response()->json([
                'author_name'      => $person->name,
                'author_dni'       => $person->dni,
                'author_email'     => $person->email,
                'article_title'       => $article->article_title,
                'journal_name' => $article->journal_name,
                'indexed_database' => $article->indexed_database,
                'issn_code'             => $article->issn_code,
                'publication_link' => $article->publication_link,
                'publication_date' => $formattedPublicationDate,
                'invoice_number'   => $invoiceNumber,
                'comment'   => $comment,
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
    /* Si ya existe un certificado para ese par (article_id, user_id), se actualiza; 
     * de lo contrario, se crea uno nuevo.
     *
     * Además, se verifica que el invoice_number sea único en toda la tabla.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadCertificate(Request $request)
    {
        // Validar datos recibidos
        $validator = Validator::make($request->all(), [
            'article_id'        => 'required|integer|exists:articles,id',
            'user_id'        => 'required|integer|exists:users,id',
            'invoice_number' => 'required|string',
            'comment' => 'required|string',
            'file_base64'    => 'required|string',
            'file_name'      => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Verificar que el invoice_number sea único en la tabla, excepto en el caso
        // de que se esté actualizando el mismo registro (mismo article_id y user_id)
        $existing = ArticleCertificate::where('invoice_number', $request->invoice_number)->first();
        if ($existing) {
            if ($existing->article_id != $request->article_id || $existing->user_id != $request->user_id) {
                return response()->json(['message' => 'El número de factura ya existe.'], 409);
            }
        }

        // Valores adicionales
        $issueDate = now()->format('Y-m-d');
        $mimeType  = 'application/pdf';
        $status    = 'Activo';

        // Actualizar o crear el registro
        $certificate = ArticleCertificate::updateOrCreate(
            ['article_id' => $request->article_id, 'user_id' => $request->user_id],
            [
                'invoice_number' => $request->invoice_number,
                'comment' => $request->comment,
                'issue_date'     => $issueDate,
                'status'         => $status,
                'file_name'      => $request->file_name,
                'file_data'      => $request->file_base64,
                'mime_type'      => $mimeType,
            ]
        );
        // Enviar notificación solo al usuario (user_id)
        $user = User::findOrFail($certificate->user_id);
        Notification::send($user, new ArticleCertificateNotification($certificate));
        return response()->json([
            'message' => 'Certificado guardado correctamente',
            'data'    => $certificate,
        ], 200);
    }

    public function downloadCertificate($articleId, $userId)
    {
        // Buscar el certificado que coincida con el article_id y el user_id
        $certificate = ArticleCertificate::where('article_id', $articleId)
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

    public function certificateExists($articleId, $userId)
    {
        $exists = ArticleCertificate::where('article_id', $articleId)
            ->where('user_id', $userId)
            ->exists();
        return response()->json(['exists' => $exists]);
    }
}
