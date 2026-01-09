<?php

namespace App\Http\Controllers;

use App\Models\ManuscriptObservation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use App\Models\Manuscript;
use App\Models\ManuscriptMember;
use App\Models\User;
use App\Notifications\ManuscriptObservationCreatedNotification;
use App\Notifications\ManuscriptObservationUpdatedNotification;
use Illuminate\Support\Facades\Notification;

class ManuscriptObservationController extends Controller
{
    /**
     * Listar observaciones de un proyecto.
     */
    public function index($manuscript_id)
    {
        $observations = ManuscriptObservation::where('manuscript_id', $manuscript_id)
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
            'manuscript_id' => 'required|exists:manuscripts,id',
            'observation' => 'required|string|min:5|max:520',
        ]);

        $observation = ManuscriptObservation::create([
            'manuscript_id' => $request->manuscript_id,
            'observation' => $request->observation,
        ]);

        // Obtener el  manuscript para incluir sus datos en la notificación
        $manuscript = Manuscript::find($request->manuscript_id);
        $manuscript->update(['validation' => 'not_validated']);


        // Enviar notificación a los usuarios correspondientes
        $notification = new ManuscriptObservationCreatedNotification($manuscript, $observation);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al  manuscript
        $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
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

        $observation = ManuscriptObservation::findOrFail($id);
        $observation->update(['observation' => $request->observation]);

        // Obtener el proyecto de investigación relacionado
        $manuscript = Manuscript::find($observation->manuscript_id);
        $manuscript->update(['validation' => 'not_validated']);


        // Preparar la notificación con el proyecto y la observación actualizada
        $notification = new ManuscriptObservationUpdatedNotification($manuscript, $observation);

        // Enviar notificación a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Enviar notificación a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Enviar notificación a los miembros asociados al proyecto
        $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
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
        // $observation = ManuscriptObservation::where($id);
        $observation = ManuscriptObservation::findOrFail($id);
        $observation->update(['status' => 'Eliminado']);

        return response()->json(['message' => 'Observación eliminada correctamente']);
    }
}
