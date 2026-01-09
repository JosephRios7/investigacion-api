<?php

namespace App\Http\Controllers;

use App\Models\ArticleMember;
use App\Models\ArticleUpload;
use App\Models\User;
use App\Notifications\ArticleFileReplacedNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ArticleUploadController extends Controller
{
    /**
     * Obtiene la lista de archivos (uploads) asociados a un Article.
     *
     * Se filtra por el ID del artículo y se incluyen aquellos archivos cuyo
     * campo "status" sea nulo o esté marcado como "Activo".
     */
    public function getDocuments($articleId)
    {
        try {
            $authUser = auth()->user();

            // Construir la consulta base para documentos asociados al artículo y activos
            $query = ArticleUpload::where('article_id', $articleId)
                ->where(function ($q) {
                    $q->whereNull('status')
                    ->orWhere('status', 'Activo');
                })
                ->select('id', 'file_name', 'file_type');

            // Si el usuario no tiene roles especiales y no es miembro del artículo,
            // se filtra para devolver solo documentos con file_type "article_file"
            if (
                !$authUser->hasRole(['admin', 'secretary_scientific']) &&
                !\App\Models\ArticleMember::where('article_id', $articleId)
                    ->where('user_id', $authUser->id)
                    ->exists()
            ) {
                $query->where('file_type', 'article_file');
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
        $upload = ArticleUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // Decodificar el contenido del archivo desde Base64
        $decodedFile = base64_decode($upload->file_data);

        // Retornar la respuesta con las cabeceras para descarga
        return response($decodedFile, 200)
            ->header('Content-Type', $upload->file_type ?? 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $upload->file_name . '"');
    }

    /**
     * Elimina lógicamente un archivo.
     */
    public function destroy($id)
    {
        $upload = ArticleUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // Marcar el archivo como "Eliminado"
        $upload->status = 'Eliminado';
        $upload->save();

        return response()->json(['message' => 'Archivo eliminado correctamente'], Response::HTTP_OK);
    }

    /**
     * Reemplaza el archivo existente por uno nuevo.
     */
    public function replaceFile(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $upload = ArticleUpload::find($id);
            if (!$upload) {
                return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
            }

            // Validar la llegada del nuevo archivo
            $request->validate([
                'file' => 'required|file|mimes:pdf|max:102400', // hasta 100MB, ajustar según sea necesario
            ]);

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json(['message' => 'El archivo no es válido.'], Response::HTTP_BAD_REQUEST);
            }

            // Convertir el archivo a Base64 y actualizar el registro
            $fileData = base64_encode(file_get_contents($file->getRealPath()));
            $upload->file_name = $file->getClientOriginalName();
            $upload->file_data = $fileData;
            $upload->status    = 'Activo'; // En caso de que estuviera marcado como eliminado
            $upload->save();

            DB::commit();

            // Obtener el artículo relacionado.
            // Si la relación está definida en el modelo ArticleUpload (por ejemplo, $upload->article), se puede usar directamente:
            $article = $upload->article;
            $article->update(['validation' => 'not_validated']);

            // En caso contrario:
            // $article = Article::find($upload->article_id);

            // Enviar notificación de reemplazo de archivo
            $notification = new ArticleFileReplacedNotification($article, $upload->file_name);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el artículo
            $memberUserIds = ArticleMember::where('article_id', $article->id)
            ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'message'   => 'Archivo reemplazado correctamente',
                'file_name' => $upload->file_name
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al reemplazar el archivo',
                'error'   => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
