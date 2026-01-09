<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Book;
use App\Models\BookCertificate;
use App\Models\BookMember;
use App\Models\Leader;
use App\Models\People;
use App\Models\User;
use App\Notifications\BookCertificateNotification;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class BookCertificateController extends Controller
{
    /**
     * Generar un certificado en PDF para un miembro de un libro.
     *
     * @param int $book_id
     * @param int $user_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCertificateData($book_id, $user_id)
    {
        try {
            Log::info("🔍 Buscando libro con ID: " . $book_id);
            Log::info("🔍 Buscando miembro con ID: " . $user_id);

            // Obtener el libro
            $book = Book::findOrFail($book_id);

            // Obtener el miembro principal (quien solicita el certificado)
            $mainMember = BookMember::where('book_id', $book_id)
                ->where('user_id', $user_id)
                ->first();
            if (!$mainMember) {
                throw new Exception("Miembro no encontrado para el libro indicado.");
            }

            // Obtener la información del autor principal desde la tabla People
            $person = People::find($user_id);
            if (!$person) {
                throw new Exception("Información de la persona no encontrada para el usuario indicado.");
            }

            // Obtener los coautores: todos los miembros del libro que no sean el autor principal
            $coauthorMembers = BookMember::where('book_id', $book_id)
                ->where('user_id', '!=', $user_id)
                ->with('person') // Se asume que en el modelo BookMember está definida la relación 'person'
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
            $formattedPublicationDate = $book->publication_date
                ? date('d/m/Y', strtotime($book->publication_date))
                : "Fecha no disponible";

            // Formatear la fecha de emisión (actual)
            $issuedDate = now()->format('d/m/Y');

            // (Opcional) Obtener el número de factura o algún dato adicional
            $invoiceNumber = $book->invoice_number ?? 'N/A';
            $comment = $book->invoice_number ?? 'N/A';
            // Obtener los datos del leader con id 2
            $leader = Leader::find(1);

            // Retornar los datos en formato JSON
            return response()->json([
                'author_name'      => $person->name,
                'author_dni'       => $person->dni,
                'author_email'     => $person->email,
                'book_title'       => $book->book_title,
                'isbn'             => $book->isbn_code,
                'publication_link' => $book->publication_link,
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

    // public function uploadCertificate(Request $request)
    // {
    //     // Validar datos recibidos
    //     $validator = Validator::make($request->all(), [
    //         'book_id'        => 'required|integer|exists:books,id',
    //         'user_id'        => 'required|integer|exists:users,id',
    //         'invoice_number' => 'required|string|unique:book_certificates,invoice_number',
    //         'file_base64'    => 'required|string',
    //         'file_name'      => 'required|string',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => $validator->errors()], 422);
    //     }

    //     // Asignar valores adicionales
    //     $issueDate = now()->format('Y-m-d'); // Fecha de emisión (formato: 2024-09-02, por ejemplo)
    //     $mimeType = 'application/pdf';
    //     $status   = 'Activo';

    //     // Crear registro en la base de datos
    //     $certificate = BookCertificate::create([
    //         'book_id'        => $request->book_id,
    //         'user_id'        => $request->user_id,
    //         'invoice_number' => $request->invoice_number,
    //         'issue_date'     => $issueDate,
    //         'status'         => $status,
    //         'file_name'      => $request->file_name,
    //         'file_data'      => $request->file_base64,
    //         'mime_type'      => $mimeType,
    //     ]);

    //     return response()->json([
    //         'message' => 'Certificado guardado correctamente',
    //         'data'    => $certificate,
    //     ], 201);
    // }
    
    /* Si ya existe un certificado para ese par (book_id, user_id), se actualiza; 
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
            'book_id'        => 'required|integer|exists:books,id',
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
        // de que se esté actualizando el mismo registro (mismo book_id y user_id)
        $existing = BookCertificate::where('invoice_number', $request->invoice_number)->first();
        if ($existing) {
            if ($existing->book_id != $request->book_id || $existing->user_id != $request->user_id) {
                return response()->json(['message' => 'El número de factura ya existe.'], 409);
            }
        }

        // Valores adicionales
        $issueDate = now()->format('Y-m-d');
        $mimeType  = 'application/pdf';
        $status    = 'Activo';

        // Actualizar o crear el registro
        $certificate = BookCertificate::updateOrCreate(
            ['book_id' => $request->book_id, 'user_id' => $request->user_id],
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
        Notification::send($user, new BookCertificateNotification($certificate));

        return response()->json([
            'message' => 'Certificado guardado correctamente',
            'data'    => $certificate,
        ], 200);
    }

    public function downloadCertificate($bookId, $userId)
    {
        // Buscar el certificado que coincida con el book_id y el user_id
        $certificate = BookCertificate::where('book_id', $bookId)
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

    public function certificateExists($bookId, $userId)
    {
        $exists = BookCertificate::where('book_id', $bookId)
            ->where('user_id', $userId)
            ->exists();
        return response()->json(['exists' => $exists]);
    }

    
}
