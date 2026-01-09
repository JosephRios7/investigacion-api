<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\User;
use App\Notifications\ResearchArticleAdvanceUpdatedNotification;
use Illuminate\Support\Facades\Notification;

class ResearchArticleAdvanceController extends Controller
{
    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, string $id)
    // {
    //     DB::beginTransaction();

    //     try {

    //         $user = auth()->user();
    //         $research = ResearchArticles::find($id);
    //         if (!$research) {
    //             return response_data([], Response::HTTP_BAD_REQUEST, 'Proyecto no encontrado', false);
    //         }

    //         $research->advance = $request->advance;
    //         $research->save();

    //         DB::commit();
    //         return response_data($research, Response::HTTP_CREATED, 'Avance actualizado correctamente...', true);
    //     } catch (\Exception $ex) {
    //         DB::rollBack();
    //         return response_data(null, Response::HTTP_BAD_REQUEST , $ex->getMessage() );
    //     }
    // }

    public function update(Request $request, string $id)
    {
        DB::beginTransaction();

        try {
            $user = auth()->user();
            $research = ResearchArticles::find($id);

            if (!$research) {
                return response_data([], Response::HTTP_BAD_REQUEST, 'Proyecto no encontrado', false);
            }

            // Obtener la fecha actual y la fecha de finalización del proyecto
            $currentDate = now();
            $projectEndDate = \Carbon\Carbon::parse($research->date_end);

            // Validar avance
            $requestedAdvance = (int) $request->advance;

            if ($requestedAdvance > 100) {
                return response_data([], Response::HTTP_BAD_REQUEST, 'El avance no puede ser mayor al 100%', false);
            }

            if ($requestedAdvance == 100 && $currentDate->lt($projectEndDate)) {
                return response_data([], Response::HTTP_BAD_REQUEST, 'No puedes finalizar el proyecto antes de la fecha de culminación', false);
            }

            if ($requestedAdvance == 100) {
                $research->status = 'F'; // Cambiar estado a Finalizado
            } elseif ($requestedAdvance > 99 && $currentDate->lt($projectEndDate)) {
                return response_data([], Response::HTTP_BAD_REQUEST, 'El avance máximo permitido antes de la fecha de culminación es 99%', false);
            }

            if ($requestedAdvance < 100){
                $research->status = 'E';
            }
            $research->advance = $requestedAdvance;
            $research->save();

            DB::commit();

            // Enviar notificación de actualización de avance
            $notification = new ResearchArticleAdvanceUpdatedNotification($research);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los secretarios de investigación
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al research article
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $research->id)
            ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response_data($research, Response::HTTP_OK, 'Avance actualizado correctamente', true);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response_data(null, Response::HTTP_BAD_REQUEST, 'Error: ' . $ex->getMessage());
        }
    }

}
