<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptUpload;
use App\Models\ManuscriptMember;
use App\Models\User;
use App\Notifications\ManuscriptUploadFileReplacedNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ManuscriptUploadController extends Controller
{
    /**
     * Obtiene la lista de archivos (uploads) asociados a un Manuscrito.
     *
     * Se filtra por el ID del manuscrito y se incluyen aquellos archivos cuyo
     * campo "status" sea nulo o esté marcado como "Activo".
     * Si el usuario autenticado no tiene roles especiales y no es miembro del manuscrito,
     * se retorna solo el archivo principal (file_type: "manuscript_file").
     */
    public function getDocuments($manuscriptId)
    {
        try {
            $authUser = auth()->user();

            // Consulta base: archivos asociados al manuscrito y activos
            $query = ManuscriptUpload::where('manuscript_id', $manuscriptId)
                ->where(function ($q) {
                    $q->whereNull('status')
                        ->orWhere('status', 'Activo');
                })
                ->select('id', 'file_name', 'file_type');

            // Si el usuario no es admin/secretary_scientific y no es miembro, se limita a "manuscript_file"
            if (
                !$authUser->hasRole(['admin', 'secretary_scientific']) &&
                !ManuscriptMember::where('manuscript_id', $manuscriptId)
                    ->where('user_id', $authUser->id)
                    ->exists()
            ) {
                $query->where('file_type', 'manuscript_file');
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
        $upload = ManuscriptUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // Decodificar el contenido del archivo desde Base64
        $decodedFile = base64_decode($upload->file_data);

        // Retornar la respuesta con cabeceras para descarga
        return response($decodedFile, 200)
            ->header('Content-Type', $upload->file_type ?? 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $upload->file_name . '"');
    }

    /**
     * Elimina lógicamente un archivo.
     */
    public function destroy($id)
    {
        $upload = ManuscriptUpload::find($id);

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
            $upload = ManuscriptUpload::find($id);
            if (!$upload) {
                return response()->json(['message' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
            }

            // Validar la llegada del nuevo archivo
            $request->validate([
                'file' => 'required|file|mimes:pdf|max:102400' // hasta 100MB, ajustar según sea necesario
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

            // Obtener el Manuscript relacionado (usando el campo manuscript_id)
            $manuscript = Manuscript::find($upload->manuscript_id);
            $manuscript->update(['validation' => 'not_validated']);


            // Enviar notificación de reemplazo de archivo
            $notification = new ManuscriptUploadFileReplacedNotification($manuscript, $upload->file_name);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al manuscrito
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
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
