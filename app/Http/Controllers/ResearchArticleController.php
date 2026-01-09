<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\ResearchArticlesBudgets;
use App\Models\People;
use App\Models\User;
use App\Models\Business;
use App\Models\ResearchArticleProduct;
use App\Models\Role;
use App\Notifications\ResearchArticleCreatedNotification;
use App\Notifications\ResearchArticleDeletedNotification;
use App\Notifications\ResearchArticleImpactUpdatedNotification;
use App\Notifications\ResearchArticleUpdatedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ResearchArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $user = auth()->user();
            $query = ResearchArticles::with('members.user.people', 'closure', 'products')
                ->where('status', '!=', 'Eliminado') // Excluir los eliminados
                ->orderBy('created_at', 'desc'); // Ordenar por los más recientes


            // Si el usuario es teacher_research o student, limitar a los proyectos en los que está incluido
            if ($user->hasAnyRole(['teacher_research', 'student'])) {
                $query->whereHas('members', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            $researchArticles = $query->get();

            return response_data($researchArticles, Response::HTTP_OK, 'Datos obtenidos correctamente.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al obtener datos.');
        }
    }

    public function search(Request $request)
    {
        try {
            $user = auth()->user();
            // Iniciamos la consulta con la relación necesaria
            $query = ResearchArticles::with('members.user.people', 'closure', 'products')
                ->where('status', '!=', 'Eliminado'); // Excluir los eliminados

            // Si el usuario tiene rol restringido, limitar la búsqueda a sus proyectos
            if ($user->hasAnyRole(['teacher_research', 'student'])) {
                $query->whereHas('members', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }
            // Nuevo filtro por cédula (dni)
            if ($request->has('dni')) {
                $query->whereHas('members', function ($q) use ($request) {
                    $q->whereHas('user', function ($subQ) use ($request) {
                        $subQ->whereHas('people', function ($peopleQ) use ($request) {
                            // Usar '=' para coincidencia exacta o 'like' para parcial
                            $peopleQ->where('dni', 'like', '%' . $request->dni . '%');
                        });
                    });
                });
            }
            // Si se envía el código, se usa ese filtro y se ignoran los de fecha
            if ($request->has('code') && !empty($request->code)) {
                $query->where('code', 'like', '%' . $request->code . '%');
            }
            // Sino, se comprueba si se envía un intervalo de fechas
            if (
                ($request->has('dateFrom') && !empty($request->dateFrom)) ||
                ($request->has('dateTo') && !empty($request->dateTo))
            ) {
                if ($request->has('dateFrom') && !empty($request->dateFrom)) {
                    $query->whereDate('date_ini', '>=', $request->dateFrom);
                }
                if ($request->has('dateTo') && !empty($request->dateTo)) {
                    $query->whereDate('date_end', '<=', $request->dateTo);
                }
            }

            // Filtro por año (utiliza el campo date_ini)
            if ($request->has('year') && !empty($request->year)) {
                $query->whereYear('date_ini', '=', $request->year);
            }

            // Filtro por avance (se espera un valor numérico o convertible a número)
            if ($request->has('advance') && $request->advance !== '') {
                $query->where('advance', '=', $request->advance);
            }
            $query->orderBy('created_at', 'desc'); // Ordenar los resultados por fecha de creación descendente

            $projects = $query->get();
            return response_data($projects, Response::HTTP_OK, 'Datos obtenidos correctamente.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al buscar los proyectos: ' . $ex->getMessage());
        }
    }

    public function destroy($id)
    {

        try {
            // Si el usuario tiene rol de teacher_research o student, no permitir la acción
            if (auth()->user()->hasAnyRole(['teacher_research', 'student'])) {
                return response_data([], Response::HTTP_FORBIDDEN, 'No tiene permisos para realizar esto.');
            }
            $researchArticle = ResearchArticles::findOrFail($id);
            $researchArticle->status = 'Eliminado'; // Cambia el estado en lugar de eliminarlo
            $researchArticle->save();

            // Preparar y enviar la notificación
            $notification = new ResearchArticleDeletedNotification($researchArticle);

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


            return response_data([], Response::HTTP_OK, 'El estado del proyecto ha sido cambiado a Eliminado.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la eliminación.');
        }
    }

    public function update(Request $request, $id)
    {
        // Si el usuario tiene rol de teacher_research o student, no permitir la acción
        if (auth()->user()->hasAnyRole(['teacher_research', 'student'])) {
            return response_data([], Response::HTTP_FORBIDDEN, 'No tiene permisos para realizar esto.');
        }
        DB::beginTransaction();

        try {
            $researchArticle = ResearchArticles::findOrFail($id);

            // Validación incluyendo también el arreglo de miembros
            $data = $request->validate([
                'code'         => 'sometimes|required|string|max:255|unique:research_articles,code,' . $researchArticle->id,
                'name_project'    => 'required',
                'faculty'         => 'required',
                'rcu'          => 'sometimes|required|string|max:255',
                'status'          => 'required',
                'advance'          => 'nullable',
                // 'impact'          => 'nullable',
                'date_signature' => 'nullable|date',
                'duration'        => 'nullable',
                'date_ini'        => 'nullable|date',
                'date_end'        => 'nullable|date',
                'budgets'         => 'required|array|min:1',
                'budgets.*.date'  => 'required|integer',
                'budgets.*.value' => 'required|numeric|min:0',
                'budget_one'      => 'nullable|numeric',
                'budget_two'      => 'nullable|numeric',
                'budget_three'    => 'nullable|numeric',
                'invest_line'   => 'nullable|string', // Validación para invest_line
                // Nuevas reglas para miembros
                'members'             => 'required|array|min:1',
                'members.*.name'      => 'required|string',
                'members.*.dni'       => 'required|string',
                'members.*.email'     => 'required|email',
                'members.*.position'  => 'required|string',
                'members.*.institution' => 'nullable|string',
                'members.*.phone'      => 'nullable|string',
                'products' => 'required|array|min:1',
                'products.*.name' => 'required|string',
            ]);

            // Extraer los miembros para procesarlos por separado
            $members = $data['members'];
            unset($data['members']);

            // 🔴 Procesamiento de presupuestos (igual que antes)
            $budgetOne = null;
            $budgetTwo = null;
            $budgetThree = null;
            foreach ($request->budgets as $index => $budget) {
                if ($index === 0) {
                    $budgetOne = $budget['value'];
                } elseif ($index === 1) {
                    $budgetTwo = $budget['value'];
                } elseif ($index === 2) {
                    $budgetThree = $budget['value'];
                }
            }
            $data['budget_one'] = $budgetOne;
            $data['budget_two'] = $budgetTwo;
            $data['budget_three'] = $budgetThree;

            if ($data['status'] == 'F') {
                $data['advance'] = 100;
            }
            if ($data['status'] == 'E' && $data['advance'] == 100) {
                $data['advance'] = 99;
            }

            // 🔴 Actualizar el proyecto
            $researchArticle->update($data);

            // // Actualizar productos
            // if (!empty($data['products'])) {
            //     $researchArticle->products()->delete(); // Eliminar productos antiguos
            //     foreach ($data['products'] as $productData) {
            //         $researchArticle->products()->create($productData);
            //     }
            // }

            // Extraer los miembros para procesarlos por separado
            $products = $data['products'];
            unset($data['products']);

            // 🔴 Actualizar productos:
            ResearchArticleProduct::where('research_article_id', $id)->delete();
            foreach ($products as $product) {
                ResearchArticleProduct::create([
                    'research_article_id' => $id,
                    'name'        => $product['name']
                ]);
            }

            // 🔴 Actualizar presupuestos:
            ResearchArticlesBudgets::where('research_article_id', $id)->delete();
            foreach ($request->budgets as $budget) {
                ResearchArticlesBudgets::create([
                    'research_article_id' => $id,
                    'year'                => $budget['date'],
                    'amount'              => $budget['value'],
                ]);
            }

            // 🔴 Actualizar miembros:
            // Eliminar todos los miembros actuales
            ResearchArticlesMembers::where('research_article_id', $id)->delete();

            // Recorrer cada miembro enviado en la petición
            foreach ($members as $member) {
                // Buscar si la persona ya existe por su DNI
                $existingPerson = People::where('dni', $member['dni'])->first();

                if ($existingPerson) {
                    // Buscar el usuario asociado a esta persona
                    $existingUser = User::where('people_id', $existingPerson->id)->first();

                    if ($existingUser) {
                        ResearchArticlesMembers::create([
                            'research_article_id' => $id,
                            'user_id'             => $existingUser->id,
                            'position'            => $member['position']
                        ]);
                    } else {
                        throw new \Exception("No se encontró un usuario asociado a la persona con DNI " . $member['dni']);
                    }
                } else {
                    // Si la persona no existe, se crea la persona y el usuario asociado
                    $newPeople = new People();
                    $newPeople->name        = $member['name'];
                    $newPeople->dni         = $member['dni'];
                    $newPeople->email       = $member['email'];
                    $newPeople->phone       = $member['phone'] ?? null;
                    $newPeople->institution = $member['institution'] ?? null;
                    $newPeople->save();

                    $newUser = new User();
                    $newUser->name       = $member['name'];
                    $newUser->email      = $member['email'];
                    $newUser->password   = Hash::make($member['dni']);
                    // Se obtiene el usuario autenticado para asignar el mismo business_id
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPeople->id;
                    $newUser->save();

                    // Asignar rol de estudiante por defecto (rol con id 7)
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    ResearchArticlesMembers::create([
                        'research_article_id' => $id,
                        'user_id'             => $newUser->id,
                        'position'            => $member['position']
                    ]);
                }
            }

            DB::commit();
            // Prepara la notificación con el objeto actualizado
            $notification = new ResearchArticleUpdatedNotification($researchArticle);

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
            return response_data($request, Response::HTTP_OK, 'Proyecto actualizado correctamente.', true);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al actualizar el proyecto: ' . $ex->getMessage());
        }
    }


    public function show($id)
    {
        try {
            $researchArticle = ResearchArticles::with('members.user.people', 'products', 'closure')->findOrFail($id);
            return response_data($researchArticle, Response::HTTP_OK, 'Proyecto obtenido correctamente.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_NOT_FOUND, 'Proyecto no encontrado.');
        }
    }

    public function getById($id)
    {
        try {
            // $researchArticle = ResearchArticles::findOrFail($id);
            $researchArticle = ResearchArticles::where('id', $id)->first();

            dd($researchArticle);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_NOT_FOUND, 'Proyecto no encontrado.');
        }
    }

    public function storeBySecretary(Request $request)
    {
        // Si el usuario tiene rol de teacher_research o student, no permitir la acción
        if (auth()->user()->hasAnyRole(['teacher_research', 'student'])) {
            return response_data([], Response::HTTP_FORBIDDEN, 'No tiene permisos para realizar esto.');
        }
        DB::beginTransaction();

        try {

            $user = auth()->user();
            $userBusiness = Business::find($user->business_id);

            $data = $request->validate([
                'code'         => 'required|string|max:255|unique:research_articles,code',
                'name_project' => 'required',
                'faculty' => 'required',
                'rcu'          => 'required|string|max:255',
                'status' => 'required',
                'members' => 'required|array|min:1',
                'members.*.institution' => 'nullable|string', // Permitir que 'institution' sea opcional
                'members.*.name' => 'required|string',
                'members.*.phone' => 'nullable|string',
                'members.*.dni' => 'required|string',
                'members.*.position' => 'required|string',
                'members.*.email' => 'required|string',

                'budgets' => 'required|array|min:1',
                'budgets.*.date' => 'required|integer',
                'budgets.*.value' => 'required|numeric|min:0',
                'invest_line'   => 'nullable|string', // Validación para invest_line
                'products' => 'nullable|array',
                'products.*.name' => 'required|string',
            ]);

            $newData = new ResearchArticles();
            $newData->code = $request->code;
            $newData->name_project = $request->name_project;
            $newData->faculty = $request->faculty;
            $newData->rcu = $request->rcu;
            $newData->status = $request->status;
            // $newData->impact = $request->impact;
            $newData->date_signature = $request->date_signature;
            $newData->duration = $request->duration;
            $newData->date_ini = $request->date_ini;
            $newData->date_end = $request->date_end;
            $newData->budget_one = $request->budget_one;
            $newData->budget_two = $request->budget_two;
            $newData->budget_three = $request->budget_three;
            $newData->invest_line = $request->invest_line;

            if ($request->status == 'E') {
                $newData->advance = 0;
            } else {
                $newData->advance = 100;
            }

            // // Guardar los productos si existen
            // if (!empty($data['products'])) {
            //     foreach ($data['products'] as $productData) {
            //         $newData->products()->create($productData);
            //     }
            // }
            $newData->save();
            if (isset($request->products) && is_array($request->products)) {
                // Inicializar variables


                // Asignar valores a los presupuestos
                foreach ($request->products as $index => $product) {


                    // Guardar en la tabla `ResearchArticlesBudgets`
                    ResearchArticleProduct::create([
                        'research_article_id' => $newData->id,
                        'name' => $product['name'],
                    ]);
                }

                // Guardar los valores en `ResearchArticles`

                $newData->save();
            }



            if (isset($request->budgets) && is_array($request->budgets)) {
                // Inicializar variables


                // Asignar valores a los presupuestos
                foreach ($request->budgets as $index => $budget) {


                    // Guardar en la tabla `ResearchArticlesBudgets`
                    ResearchArticlesBudgets::create([
                        'research_article_id' => $newData->id,
                        'year' => $budget['date'],
                        'amount' => $budget['value'],
                    ]);
                }

                // Guardar los valores en `ResearchArticles`

                $newData->save();
            }

            foreach ($request->members as $member) {

                // Validar si el miembro ya existe por cédula
                $existingPerson = People::where('dni', $member['dni'])->first();

                if ($existingPerson) {
                    // // Si el miembro ya existe, solo se asocia al proyecto
                    // echo "<script>console.log('usuario existe');</script>";
                    // ResearchArticlesMembers::create([
                    //     'research_article_id' => $newData->id,
                    //     'user_id' => $existingPerson->id,
                    // ]);
                    // Buscar el usuario asociado a esta persona
                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    $people = People::where('id', $existingPerson->id)->first();
                    $people->phone = $member['phone'] ?? null;
                    $people->save();

                    if ($existingUser) {
                        ResearchArticlesMembers::create([
                            'research_article_id' => $newData->id,
                            'user_id' => $existingUser->id, // Debe ser el ID del usuario, no de People
                            'position' => $member['position']
                        ]);
                    } else {
                        throw new \Exception("No se encontró un usuario asociado a la persona con DNI " . $member['dni']);
                    }
                } else {
                    // Validar si el campo 'institution' existe en el array, si no, asignar un valor por defecto
                    $institution = isset($member['institution']) ? $member['institution'] : null;

                    $newPeople = new People();
                    $newPeople->name = $member['name'];
                    $newPeople->dni = $member['dni'];
                    $newPeople->email = $member['email'];
                    $newPeople->phone = $member['phone'] ?? null;
                    $newPeople->institution = $institution;
                    $newPeople->save();

                    $newUser = new User();
                    $newUser->name = $member['name'];
                    $newUser->email = $member['email'];
                    $newUser->password = Hash::make($member['dni']);
                    $newUser->business_id = $userBusiness->id;
                    $newUser->people_id = $newPeople->id;
                    $newUser->save();
                    // Asignar rol de estudiante por defecto
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    ResearchArticlesMembers::create([
                        'research_article_id' => $newData->id,
                        'user_id' => $newUser->id,
                        'position' => $member['position']
                    ]);
                }
            }

            DB::commit();
            // Preparamos la notificación con el objeto recién creado
            $notification = new ResearchArticleCreatedNotification($newData);

            // Notificar a los administradores:
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los secretarios de investigación:
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al research article:
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $newData->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);
            return response_data($request, Response::HTTP_CREATED, 'Archivo Investigación creado correctamente.', true);
        } catch (ValidationException $ex) {
            DB::rollBack();

            // Obtenemos todos los mensajes de error en un arreglo
            $errors = $ex->errors();
            $flattenErrors = collect($errors)->flatten();
            $firstError = $flattenErrors->first();
            $extraCount = $flattenErrors->count() - 1;

            // Si hay errores adicionales, usamos trans_choice para traducir "and 1 more error"
            $message = $firstError;
            if ($extraCount > 0) {
                $message .= ' (' . trans_choice('validation.and_more', $extraCount, ['count' => $extraCount]) . ')';
            }

            return response()->json([
                'message' => $message,
                'errors'  => $errors,
            ], 400);
        }catch (\Exception $ex) {
            DB::rollBack();
            return response_data(null, Response::HTTP_BAD_REQUEST, $ex->getMessage());
        }
    }
    public function updateImpact(Request $request, $researchArticleId)
    {
        $request->validate([
            'impact' => 'required|string|min:5|max:520',
        ]);

        $researchArticle = ResearchArticles::findOrFail($researchArticleId);
        $researchArticle->impact = $request->input('impact');
        $researchArticle->save();

        // Preparamos la notificación con el proyecto actualizado
        $notification = new ResearchArticleImpactUpdatedNotification($researchArticle);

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

        return response()->json([
            'message' => 'Impacto actualizado correctamente.',
            'data' => $researchArticle,
        ], 200);
    }

    public function updateTotalBudget(Request $request, $researchArticleId)
    {
        // Validar que se reciba un presupuesto total numérico mayor o igual a 0.
        $request->validate([
            'total_budget' => 'required|numeric|min:0',
        ]);

        // Buscar el research article o retornar error si no se encuentra
        $researchArticle = ResearchArticles::findOrFail($researchArticleId);

        // Actualizar el campo total_budget
        $researchArticle->total_budget = $request->input('total_budget');
        $researchArticle->save();

        $notification = new \App\Notifications\ResearchArticleTotalBudgetUpdatedNotification($researchArticle);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los secretarios de investigación
        $secretaryUsers = User::role('secretary_research')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al research article
        $memberUserIds = ResearchArticlesMembers::where('research_article_id', $researchArticle->id)
            ->pluck('user_id')
            ->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'message' => 'Presupuesto total actualizado correctamente.',
            'data'    => $researchArticle,
        ], Response::HTTP_OK);
    }
}
