<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\User;
use App\Notifications\ResearchArticleClosingNotification;
use Illuminate\Support\Facades\Notification;

class ResearchArticleClosingController extends Controller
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

    //         $research->status = $request->status;
    //         $research->save();

    //         DB::commit();
    //         return response_data($research, Response::HTTP_CREATED, 'Proyecto Finalizado correctamente...', true);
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

            $currentDate = now();
            $projectEndDate = \Carbon\Carbon::parse($research->date_end);

            // Validar si se intenta cambiar a "Finalizado"
            if ($request->status === 'F') {
                if ($currentDate->lt($projectEndDate)) {
                    return response_data([], Response::HTTP_BAD_REQUEST, 'No puedes finalizar el proyecto antes de la fecha de culminación', false);
                }

                if ($research->advance < 100) {
                    return response_data([], Response::HTTP_BAD_REQUEST, 'El avance del proyecto debe ser del 100% antes de finalizarlo', false);
                }
            }

            $research->status = $request->status;
            $research->save();

            DB::commit();

            $notification = new ResearchArticleClosingNotification($research);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los secretarios de investigación
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al proyecto
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $research->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            
            return response_data($research, Response::HTTP_OK, 'Estado del proyecto actualizado correctamente', true);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response_data(null, Response::HTTP_BAD_REQUEST, 'Error: ' . $ex->getMessage());
        }
    }

}
