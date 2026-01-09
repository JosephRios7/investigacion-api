<?php

namespace App\Http\Controllers;

use App\Models\Leader;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LeaderController extends Controller
{
    /**
     * Mostrar todos los registros de leaders.
     */
    public function index()
    {
        $leaders = Leader::all();
        return response()->json($leaders, 200);
    }
    /**
     * Mostrar un líder específico.
     */
    public function show($id)
    {
        $leader = Leader::findOrFail($id);
        return response()->json($leader, 200);
    }

    /**
     * Actualizar un registro de leader.
     */
    public function update(Request $request, $id)
    {
        $leader = Leader::findOrFail($id);

        // Validar datos de entrada
        $data = $request->validate([
            'short_name' => 'sometimes|required|string',
            'long_name'  => 'sometimes|required|string',
            'position'   => 'sometimes|required|in:DIRECTOR,VICERRECTOR',
        ]);
        // Convertir el short_name a mayúsculas antes de actualizar
        if (isset($data['short_name'])) {
            $data['short_name'] = strtoupper($data['short_name']);
        }

        $leader->update($data);

        return response()->json($leader, 200);
    }
}
