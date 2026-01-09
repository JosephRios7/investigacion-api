<?php

namespace App\Http\Controllers;

use App\Models\BookObservation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use App\Models\Book;
use App\Models\BookMember;
use App\Models\User;
use App\Notifications\BookObservationCreatedNotification;
use App\Notifications\BookObservationUpdatedNotification;
use Illuminate\Support\Facades\Notification;

class BookObservationController extends Controller
{
    /**
     * Listar observaciones de un proyecto.
     */
    public function index($book_id)
    {
        $observations = BookObservation::where('book_id', $book_id)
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
            'book_id' => 'required|exists:books,id',
            'observation' => 'required|string|min:5|max:520',
        ]);

        $observation = BookObservation::create([
            'book_id' => $request->book_id,
            'observation' => $request->observation,
        ]);

        // Obtener el  book para incluir sus datos en la notificación
        $book = Book::find($request->book_id);
        $book->update(['validation' => 'not_validated']);


        // Enviar notificación a los usuarios correspondientes
        $notification = new BookObservationCreatedNotification($book, $observation);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al  book
        $memberUserIds = BookMember::where('book_id', $book->id)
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

        $observation = BookObservation::findOrFail($id);
        $observation->update(['observation' => $request->observation]);

        // Obtener el proyecto de investigación relacionado
        $book = Book::find($observation->book_id);
        $book->update(['validation' => 'not_validated']);


        // Preparar la notificación con el proyecto y la observación actualizada
        $notification = new BookObservationUpdatedNotification($book, $observation);

        // Enviar notificación a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Enviar notificación a los secretarios de investigación
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Enviar notificación a los miembros asociados al proyecto
        $memberUserIds = BookMember::where('book_id', $book->id)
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
        // $observation = BookObservation::where($id);
        $observation = BookObservation::findOrFail($id);
        $observation->update(['status' => 'Eliminado']);

        return response()->json(['message' => 'Observación eliminada correctamente']);
    }
}
