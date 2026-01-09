<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptEvaluation;
use App\Models\User;
use App\Notifications\ManuscriptEvaluationNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ManuscriptEvaluationController extends Controller
{
    public function index()
    {
        return response()->json(ManuscriptEvaluation::with('evaluator', 'manuscript')->get());
    }



    public function store(Request $request)
    {
        DB::beginTransaction(); // Inicia una transacción en la base de datos
        Log::info('Datos recibidos en store', ['request' => $request->all()]);


        try {
            Log::info('Iniciando creación de convocatoria', ['request' => $request->all()]);
            // Validar los datos entrantes
            $validated = $request->validate([
                'evaluation_date' => 'required|date',
                'manuscript_category' => 'required|string',
                'manuscript_id' => 'required|exists:manuscripts,id',
                'manuscript_title' => 'required|string|max:255',
                'manuscript_number' => 'required|string|max:255',
                'title_rating' => 'required|integer|min:1|max:10',
                'title_comment' => 'nullable|string',
                'title_total' => 'required|integer',
                'abstract_rating' => 'required|integer|min:1|max:10',
                'abstract_comment' => 'nullable|string',
                'abstract_total' => 'required|integer',
                'keywords_rating' => 'required|integer|min:1|max:10',
                'keywords_comment' => 'nullable|string',
                'keywords_total' => 'required|integer',
                'tables_figures_rating' => 'required|integer|min:1|max:10',
                'tables_figures_comment' => 'nullable|string',
                'tables_figures_total' => 'required|integer',
                'introduction_rating' => 'required|integer|min:1|max:10',
                'introduction_comment' => 'nullable|string',
                'introduction_total' => 'required|integer',
                'methodology_rating' => 'required|integer|min:1|max:10',
                'methodology_comment' => 'nullable|string',
                'methodology_total' => 'required|integer',
                // 'results_rating' => 'required|integer|min:1|max:10',
                // 'results_comment' => 'nullable|string',
                // 'results_total' => 'required|integer',

                'results_rating' => 'nullable|integer',
                'results_comment' => 'nullable|string',
                'results_total' => 'nullable|integer',

                'analysis_rating' => 'nullable|integer|min:1|max:10',
                'analysis_comment' => 'nullable|string',
                'analysis_total' => 'nullable|integer',

                'conclusions_rating' => 'nullable|integer|min:1|max:10',
                'conclusions_comment' => 'nullable|string',
                'conclusions_total' => 'nullable|integer',

                'references_rating' => 'required|integer|min:1|max:10',
                'references_comment' => 'nullable|string',
                'references_total' => 'required|integer',
                'extension_rating' => 'required|integer|min:1|max:10',
                'extension_comment' => 'nullable|string',
                'extension_total' => 'required|integer',
                'progress_rating' => 'required|integer|min:1|max:10',
                'progress_comment' => 'nullable|string',
                'progress_total' => 'required|integer',
                'clarity_rating' => 'required|integer|min:1|max:10',
                'clarity_comment' => 'nullable|string',
                'clarity_total' => 'required|integer',
                'final_score' => 'required|integer|min:0|max:100',
                'verdict' => 'required|in:Aceptado,Rechazado'
            ]);

            // Asignar el usuario autenticado como evaluador
            $validated['evaluator_id'] = auth()->user()->id;

            // Crear la evaluación en la base de datos
            $evaluation = ManuscriptEvaluation::create($validated);

            $id        = $validated['manuscript_id'];
            $manuscript = Manuscript::findOrFail($id);
            $manuscript->update(['validation' => 'not_validated']);

            // Si todo está bien, hacer commit
            DB::commit();

            return response()->json($evaluation, 201);
        } catch (\Exception $e) {
            // Si algo falla, hacer rollback
            DB::rollBack();

            // Loguear el error
            Log::error("Error al crear la evaluación: " . $e->getMessage());

            // Retornar una respuesta con el error
            return response()->json([
                'error' => 'Hubo un error al procesar la evaluación. Intenta de nuevo.',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function show($id)
    {
        $evaluation = ManuscriptEvaluation::with('evaluator', 'manuscript')->findOrFail($id);
        return response()->json($evaluation);

        // try {
        //     $evaluation = ManuscriptEvaluation::with('evaluator', 'manuscript')->findOrFail($id);

        //     return response()->json([
        //         'data'    => $evaluation,
        //         'message' => 'Evaluación obtenida correctamente.'
        //     ], Response::HTTP_OK);
        // } catch (\Exception $ex) {
        //     return response()->json([
        //         'data'    => [],
        //         'message' => 'Evaluación no encontrada o está eliminada.'
        //     ], Response::HTTP_NOT_FOUND);
        // }
    }


    public function update(Request $request, $id)
    {
        Log::info('Request->all() eval:', $request->all());

        DB::beginTransaction(); // Inicia la transacción
        try {
            // Buscar la evaluación
            $evaluation = ManuscriptEvaluation::findOrFail($id);

            // Verificar si el evaluador es el mismo que el usuario autenticado
            if ($evaluation->evaluator_id !== auth()->user()->id) {
                return response()->json(['error' => 'No autorizado'], 403);
            }

            // Validar los datos entrantes
            $validated = $request->validate([
                'evaluation_date' => 'required|date',
                'manuscript_title' => 'required|string|max:255',
                'manuscript_category' => 'required|string',
                'manuscript_number' => 'required|string|max:255',
                'title_rating' => 'required|integer|min:1|max:10',
                'title_comment' => 'nullable|string',
                'title_total' => 'required|integer',
                'abstract_rating' => 'required|integer|min:1|max:10',
                'abstract_comment' => 'nullable|string',
                'abstract_total' => 'required|integer',
                'keywords_rating' => 'required|integer|min:1|max:10',
                'keywords_comment' => 'nullable|string',
                'keywords_total' => 'required|integer',
                'tables_figures_rating' => 'required|integer|min:1|max:10',
                'tables_figures_comment' => 'nullable|string',
                'tables_figures_total' => 'required|integer',
                'introduction_rating' => 'required|integer|min:1|max:10',
                'introduction_comment' => 'nullable|string',
                'introduction_total' => 'required|integer',
                'methodology_rating' => 'required|integer|min:1|max:10',
                'methodology_comment' => 'nullable|string',
                'methodology_total' => 'required|integer',
                'results_rating' => 'nullable|integer|min:1|max:10',
                'results_comment' => 'nullable|string',
                'results_total' => 'nullable|integer',

                'analysis_rating' => 'nullable|integer|min:1|max:10',
                'analysis_comment' => 'nullable|string',
                'analysis_total' => 'nullable|integer',

                'conclusions_rating' => 'nullable|integer|min:1|max:10',
                'conclusions_comment' => 'nullable|string',
                'conclusions_total' => 'nullable|integer',

                'references_rating' => 'required|integer|min:1|max:10',
                'references_comment' => 'nullable|string',
                'references_total' => 'required|integer',
                'extension_rating' => 'required|integer|min:1|max:10',
                'extension_comment' => 'nullable|string',
                'extension_total' => 'required|integer',
                'progress_rating' => 'required|integer|min:1|max:10',
                'progress_comment' => 'nullable|string',
                'progress_total' => 'required|integer',
                'clarity_rating' => 'required|integer|min:1|max:10',
                'clarity_comment' => 'nullable|string',
                'clarity_total' => 'required|integer',
                'final_score' => 'required|integer|min:0|max:100',
                'verdict' => 'required|in:Aceptado,Rechazado'
            ]);

            // Actualizar la evaluación
            $evaluation->update($validated);

            $manuscript = $evaluation->manuscript; // Obtener el manuscrito relacionado
            $manuscript->update(['validation' => 'not_validated']);

            // Enviar notificación a los roles correspondientes
            $roles = ['admin', 'evaluator', 'secretary_scientific'];
            foreach ($roles as $role) {
                $users = User::whereHas('roles', function ($query) use ($role) {
                    $query->where('name', $role);
                })->get();

                foreach ($users as $user) {
                    $user->notify(new ManuscriptEvaluationNotification($evaluation, $manuscript));
                }
            }

            // Enviar notificación a los miembros del manuscrito
            foreach ($manuscript->members as $member) {
                $member->user->notify(new ManuscriptEvaluationNotification($evaluation, $manuscript));
            }

            // Hacer commit de la transacción
            DB::commit();

            // Retornar la evaluación actualizada
            return response()->json($evaluation);
        } catch (\Exception $e) {
            // Si ocurre un error, hacer rollback de la transacción
            DB::rollBack();

            // Loguear el error
            Log::error("Error al actualizar la evaluación: " . $e->getMessage());

            // Retornar una respuesta con el error
            return response()->json([
                'error' => 'Hubo un error al procesar la actualización. Intenta de nuevo.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $evaluation = ManuscriptEvaluation::findOrFail($id);

        if ($evaluation->evaluator_id !== auth()->user()->id) {
            return response()->json(['error' => 'No autorizado'], 403);
        }

        $evaluation->delete();

        return response()->json(['message' => 'Evaluación eliminada'], 200);
    }
}
