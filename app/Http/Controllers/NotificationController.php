<?php

// app/Http/Controllers/NotificationController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // Retorna todas las notificaciones del usuario autenticado
    public function index(Request $request)
    {
        $user = auth()->user();
        return response()->json($user->notifications);
    }
    
    // Método para marcar todas las notificaciones no leídas como leídas
    public function markNotificationsAsRead(Request $request)
    {
        $user = auth()->user();
        $user->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Notificaciones marcadas como leídas.']);
    }
}
