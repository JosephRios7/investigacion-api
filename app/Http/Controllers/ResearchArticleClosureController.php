<?php

namespace App\Http\Controllers;

use App\Models\ResearchArticleClosure;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\User;
use App\Notifications\ResearchArticleClosureNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ResearchArticleClosureController extends Controller
{
    /**
     * Almacena o actualiza el archivo de cierre para un ResearchArticle.
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'file' => 'required|mimes:pdf,doc,docx|max:5120',
                'research_article_id' => 'required|integer|exists:research_articles,id'
            ]);

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json(['error' => 'El archivo no es válido.'], Response::HTTP_BAD_REQUEST);
            }

            $fileName = $file->getClientOriginalName();
            $fileType = $file->getMimeType();
            $fileData = base64_encode(file_get_contents($file->getRealPath()));

            // Se crea o actualiza el registro, asegurando un solo archivo de cierre por investigación.
            $closure = ResearchArticleClosure::updateOrCreate(
                ['research_article_id' => $request->research_article_id],
                [
                    'file_name' => $fileName,
                    'file_type' => $fileType,
                    'file_data' => $fileData,
                    'status'    => 'Activo'
                ]
            );

            DB::commit();
            // Cargar el ResearchArticle para obtener sus datos (por ejemplo, name_project)
            $researchArticle = ResearchArticles::find($request->research_article_id);

            // Crear la notificación con el proyecto y el nombre del archivo
            $notification = new ResearchArticleClosureNotification($researchArticle, $closure->file_name);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los secretarios de investigación
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al proyecto
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $researchArticle->id)
            ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            
            return response()->json([
                'message'   => 'Archivo de cierre guardado correctamente.',
                'file_name' => $closure->file_name
            ], Response::HTTP_CREATED);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'error'   => 'Error al guardar el archivo de cierre',
                'message' => $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Muestra el archivo de cierre de una investigación.
     */
    public function show($research_article_id)
    {
        $closure = ResearchArticleClosure::where('research_article_id', $research_article_id)->first();

        if (!$closure) {
            return response()->json(['error' => 'Archivo de cierre no encontrado.'], Response::HTTP_NOT_FOUND);
        }

        $decodedFile = base64_decode($closure->file_data);

        return response($decodedFile)
            ->header('Content-Type', $closure->file_type)
            ->header('Content-Disposition', 'attachment; filename="' . $closure->file_name . '"');
    }

    /**
     * Marca como eliminado el archivo de cierre.
     */
    public function destroy($research_article_id)
    {
        $closure = ResearchArticleClosure::where('research_article_id', $research_article_id)->first();

        if (!$closure) {
            return response()->json(['message' => 'Archivo de cierre no encontrado.'], Response::HTTP_NOT_FOUND);
        }

        $closure->status = 'Eliminado';
        $closure->save();

        return response()->json(['message' => 'Archivo de cierre eliminado correctamente.'], Response::HTTP_OK);
    }
}
