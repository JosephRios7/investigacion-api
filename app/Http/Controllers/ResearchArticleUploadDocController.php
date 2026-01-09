<?php

namespace App\Http\Controllers;

use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Models\ResearchArticleUpload;
use App\Models\User;
use App\Notifications\ResearchArticleUploadDocNotification;
use Illuminate\Support\Facades\Notification;

class ResearchArticleUploadDocController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // ✅ Validamos que el usuario y la investigación existen
            $request->validate([
                'file' => 'required|mimes:pdf,doc,docx|max:2048',
                'research_article_id' => 'required|integer|exists:research_articles,id',
                'user_id' => 'required|integer|exists:users,id'
            ]);

            $file = $request->file('file');

            if (!$file->isValid()) {
                return response()->json(['error' => 'El archivo no es válido.'], Response::HTTP_BAD_REQUEST);
            }

            // ✅ Obtener datos del archivo
            $fileName = $file->getClientOriginalName();
            $fileType = $file->getMimeType();
            $fileData = base64_encode(file_get_contents($file->getRealPath())); // 🔥 Convertir a Base64

            // ✅ Guardar en la base de datos
            ResearchArticleUpload::create([
                'research_article_id' => $request->research_article_id,
                'user_id' => $request->user_id,
                'file_name' => $fileName,
                'file_type' => $fileType,
                'file_data' => $fileData // 🔥 Ahora guardamos en Base64
            ]);

            DB::commit();

            //
            // Cargar el research article para obtener su nombre y demás datos
            $research = ResearchArticles::find($request->research_article_id);

            // Crear y enviar la notificación
            $notification = new ResearchArticleUploadDocNotification($research, $fileName);

            // Notificar a administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a secretarios de investigación
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al research article
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $research->id)
            ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            //

            return response()->json([
                'message' => 'Archivo guardado en la base de datos correctamente.',
                'file_name' => $fileName
            ], Response::HTTP_CREATED);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al guardar el archivo',
                'message' => $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function show($id)
    {
        $file = ResearchArticleUpload::find($id);

        if (!$file) {
            return response()->json(['error' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // 🔥 Decodificar el archivo desde Base64
        $decodedFile = base64_decode($file->file_data);
 
        return response($decodedFile)
            ->header('Content-Type', $file->file_type)
            ->header('Content-Disposition', 'attachment; filename="' . $file->file_name . '"');
    }

    public function getDocumentsByUser($researchArticleId, $userId)
    {
        $documents = ResearchArticleUpload::where('research_article_id', $researchArticleId)
            ->where('user_id', $userId)
            ->where('status', 'Activo')
            ->select('id', 'file_name') 
            ->get();

        if ($documents->isEmpty()) {
            return response()->json(['message' => 'No hay documentos'], Response::HTTP_NOT_FOUND);
        }
        return response()->json($documents);
    }

    public function destroy($id)
    {
        $upload = ResearchArticleUpload::find($id);

        if (!$upload) {
            return response()->json(['message' => 'Archivo no encontrado'], 404);
        }

        $upload->status = 'Eliminado';
        $upload->save();

        return response()->json(['message' => 'Archivo eliminado correctamente'], 200);
    }

}
