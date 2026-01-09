<?php

namespace App\Http\Controllers;

use App\Models\ResearchArticleObservation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use App\Models\ResearchObservation;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\User;
use App\Notifications\ResearchObservationCreatedNotification;
use App\Notifications\ResearchObservationUpdatedNotification;
use Illuminate\Support\Facades\Notification;

class ResearchObservationController extends Controller
{
    /**
     * Listar observaciones de un proyecto.
     */
    public function index($research_article_id)
    {
        $observations = ResearchArticleObservation::where('research_article_id', $research_article_id)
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
            'research_article_id' => 'required|exists:research_articles,id',
            'observation' => 'required|string|min:5|max:520',
        ]);

        $observation = ResearchArticleObservation::create([
            'research_article_id' => $request->research_article_id,
            'observation' => $request->observation,
        ]);

        // Obtener el research article para incluir sus datos en la notificación
        $researchArticle = ResearchArticles::find($request->research_article_id);

        // Enviar notificación a los usuarios correspondientes
        $notification = new ResearchObservationCreatedNotification($researchArticle, $observation);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los secretarios de investigación
        $secretaryUsers = User::role('secretary_research')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al research article
        $memberUserIds = ResearchArticlesMembers::where('research_article_id', $researchArticle->id)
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

        $observation = ResearchArticleObservation::findOrFail($id);
        $observation->update(['observation' => $request->observation]);

        // Obtener el proyecto de investigación relacionado
        $researchArticle = ResearchArticles::find($observation->research_article_id);

        // Preparar la notificación con el proyecto y la observación actualizada
        $notification = new ResearchObservationUpdatedNotification($researchArticle, $observation);

        // Enviar notificación a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Enviar notificación a los secretarios de investigación
        $secretaryUsers = User::role('secretary_research')->get();
        Notification::send($secretaryUsers, $notification);

        // Enviar notificación a los miembros asociados al proyecto
        $memberUserIds = ResearchArticlesMembers::where('research_article_id', $researchArticle->id)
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
        // $observation = ResearchArticleObservation::where($id);
        $observation = ResearchArticleObservation::findOrFail($id);
        $observation->update(['status' => 'Eliminado']);

        return response()->json(['message' => 'Observación eliminada correctamente']);
    }
}
