<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookMember;
use App\Models\BookUpload;
use App\Models\User;
use App\Notifications\BookUploadFileReplacedNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BookUploadController extends Controller
{
    /**
     * Obtiene la lista de archivos (uploads) asociados a un Book.
     */
    public function getDocuments($bookId)
    {
        try {
            $authUser = auth()->user();

            // Construir la consulta base para documentos asociados al libro y activos
            $query = BookUpload::where('book_id', $bookId)
                ->where(function ($q) {
                    $q->whereNull('status')
                    ->orWhere('status', 'Activo');
                })
                ->select('id', 'file_name', 'file_type');

            // Si el usuario no tiene roles especiales y no es miembro del libro,
            // se filtra para devolver solo documentos con file_type 'book_published'
            if (
                !$authUser->hasRole(['admin', 'secretary_scientific']) &&
                !\App\Models\BookMember::where('book_id', $bookId)
                    ->where('user_id', $authUser->id)
                    ->exists()
            ) {
                $query->where('file_type', 'book_published');
            }

            $documents = $query->get();

            if ($documents->isEmpty()) {
                return response()->json(['message' => 'No hay documentos'], Response::HTTP_NOT_FOUND);
            }
            return response()->json($documents, Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Error al obtener los documentos: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Descarga (o muestra) un archivo en base a su ID.
     */
    public function download($id)
    {
        $upload = BookUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // Decodificamos el archivo desde Base64
        $decodedFile = base64_decode($upload->file_data);

        // Devolvemos la respuesta con cabeceras de descarga
        return response($decodedFile, 200)
            ->header('Content-Type', $upload->file_type ?? 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $upload->file_name . '"');
    }

    /**
     * Elimina lógicamente un archivo.
     */
    public function destroy($id)
    {
        $upload = BookUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], 404);
        }

        // Marcar como "Eliminado" o lo que manejes
        $upload->status = 'Eliminado';
        $upload->save();

        return response()->json(['message' => 'Archivo eliminado correctamente'], 200);
    }

    /**
     * Reemplaza el archivo existente por uno nuevo (ej. PUT o POST).
     */
    public function replaceFile(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $upload = BookUpload::find($id);
            if (!$upload) {
                return response()->json(['message' => 'Archivo no encontrado'], 404);
            }

            // Validar que llegue el nuevo archivo
            $request->validate([
                'file' => 'required|file|mimes:pdf|max:102400', // hasta 100MB (ajusta según necesites)
            ]);

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json(['message' => 'El archivo no es válido.'], 400);
            }

            // Convertimos a Base64 y reemplazamos
            $fileData = base64_encode(file_get_contents($file->getRealPath()));
            $upload->file_name = $file->getClientOriginalName();
            $upload->file_data = $fileData;
            $upload->status    = 'Activo'; // Por si estaba Eliminado
            $upload->save();

            DB::commit();
            // Obtener el Book relacionado (usando el campo book_id)
            $book = Book::find($upload->book_id);
            $book->update(['validation' => 'not_validated']);


            // Enviar notificación de reemplazo de archivo
            $notification = new BookUploadFileReplacedNotification($book, $upload->file_name);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al Book
            $memberUserIds = BookMember::where('book_id', $book->id)
            ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'message' => 'Archivo reemplazado correctamente',
                'file_name' => $upload->file_name
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al reemplazar el archivo',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
