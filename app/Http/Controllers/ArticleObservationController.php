<?php

namespace App\Http\Controllers;

use App\Models\ArticleObservation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use App\Models\Article;
use App\Models\ArticleMember;
use App\Models\User;
use App\Notifications\ArticleObservationCreatedNotification;
use App\Notifications\ArticleObservationUpdatedNotification;
use Illuminate\Support\Facades\Notification;

class ArticleObservationController extends Controller
{
    /**
     * Listar observaciones de un proyecto.
     */
    public function index($article_id)
    {
        $observations = ArticleObservation::where('article_id', $article_id)
            ->where('status', 'Activo')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($obs) {
                return [
                    'id' => $obs->id,
                    'observation' => $obs->observation,
                    'date' => $obs->getFormattedDateAttribute(),
                ];
            }); 

        return response()->json($observations);
    }

    /**
     * Guardar nueva observación.
     */
    public function store(Request $request)
    {
        $request->validate([
            'article_id' => 'required|exists:articles,id',
            'observation' => 'required|string|min:5|max:520',
        ]);

        $observation = ArticleObservation::create([
            'article_id' => $request->article_id,
            'observation' => $request->observation,
        ]);

        // Obtener el  article para incluir sus datos en la notificación
        $article = Article::find($request->article_id);
        $article->update(['validation' => 'not_validated']);


        // Enviar notificación a los usuarios correspondientes
        $notification = new ArticleObservationCreatedNotification($article, $observation);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al  article
        $memberUserIds = ArticleMember::where('article_id', $article->id)
        ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json(['message' => 'Observación guardada correctamente', 'data' => $observation], Response::HTTP_CREATED);
    }

    /**
     * Editar observación.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'observation' => 'required|string|min:5|max:520',
        ]);

        $observation = ArticleObservation::findOrFail($id);
        $observation->update(['observation' => $request->observation]);

        // Obtener el proyecto de investigación relacionado
        $article = Article::find($observation->article_id);
        $article->update(['validation' => 'not_validated']);

        // Preparar la notificación con el proyecto y la observación actualizada
        $notification = new ArticleObservationUpdatedNotification($article, $observation);

        // Enviar notificación a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Enviar notificación a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Enviar notificación a los miembros asociados al proyecto
        $memberUserIds = ArticleMember::where('article_id', $article->id)
        ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json(['message' => 'Observación actualizada correctamente']);
    }

    /**
     * Eliminar (cambiar estado) de observación.
     */
    public function destroy($id)
    {
        // $observation = ArticleObservation::where($id);
        $observation = ArticleObservation::findOrFail($id);
        $observation->update(['status' => 'Eliminado']);

        return response()->json(['message' => 'Observación eliminada correctamente']);
    }
}
