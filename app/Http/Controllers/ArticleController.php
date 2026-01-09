<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Article;
use App\Models\ArticleMember;
use App\Models\ArticleUpload;
use App\Models\People;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ArticleCreatedNotification;
use App\Notifications\ArticleDeletedNotification;
use App\Notifications\ArticleProofPaymentNotification;
use App\Notifications\ArticleStatusUpdatedNotification;
use App\Notifications\ArticleUpdatedNotification;
use App\Notifications\ArticleValidatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticleController extends Controller
{
    /**
     * Muestra la lista de artículos.
     */
    public function index()
    {
        try {
            $authUser = auth()->user();

            if ($authUser->hasRole(['admin', 'secretary_scientific'])) {
                // Usuarios con roles especiales ven todos los artículos activos
                $articles = Article::where('status', 'Activo')->orderBy('created_at', 'desc')
                    ->with(['members.user.people', 'uploads'])
                    ->get();
            } else {
                // Otros usuarios: se muestran solo los artículos publicados
                // o aquellos en los que el usuario es miembro
                $articles = Article::where('status', 'Activo')
                    ->where(function ($query) use ($authUser) {
                        $query
                            // ->where('publication_status', 'publicado')
                            ->orWhereHas('members', function ($q) use ($authUser) {
                                $q->where('user_id', $authUser->id);
                            });
                    })
                    ->orderBy('created_at', 'desc') // Agregado para ordenar correctamente
                    ->with(['members.user.people', 'uploads'])
                    ->get();
            }

            return response()->json([
                'data'    => $articles,
                'message' => 'Artículos obtenidos correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al obtener los artículos: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Muestra un artículo específico.
     */
    public function show($id)
    {
        try {
            $article = Article::where('status', 'Activo')
                ->with(['members.user.people', 'uploads'])
                ->findOrFail($id);

            return response()->json([
                'data'    => $article,
                'message' => 'Artículo obtenido correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Artículo no encontrado o está eliminado.'
            ], Response::HTTP_NOT_FOUND);
        }
    }

    public function search(Request $request)
    {
        Log::info('Request Data:', $request->all());

        try {

            $query = Article::with('members.user')->where('status', 'Activo');//->orderBy('created_at', 'desc'); // Ordenar por los más recientes

            $user = auth()->user();

            if ($user->hasAnyRole(['teacher_scientific', 'student'])) {
                $query->whereHas('members', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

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

            // Filtro por ISSN
            if ($request->has('issn_code') && !empty($request->issn_code)) {
                $query->where('issn_code', 'like', '%' . $request->issn_code . '%');
            }

            // Filtrar por título del artículo
            if ($request->has('article_title') && !empty($request->article_title)) {
                $query->where('article_title', 'like', '%' . $request->article_title . '%');
            }

            // Filtrar por nombre de la revista
            if ($request->has('journal_name') && !empty($request->journal_name)) {
                $query->where('journal_name', 'like', '%' . $request->journal_name . '%');
            }

            // Filtrar por código de publicación
            if ($request->has('publication_code') && !empty($request->publication_code)) {
                $query->where('publication_code', 'like', '%' . $request->publication_code . '%');
            }

            // Filtrar por estado de publicación
            if ($request->has('publication_status') && !empty($request->publication_status)) {
                $query->where('publication_status', $request->publication_status);
            }

            // Filtrar por DOI
            if ($request->has('doi') && !empty($request->doi)) {
                $query->where('doi', 'like', '%' . $request->doi . '%');
            }

            // Filtrar por línea de investigación
            if ($request->has('research_line') && !empty($request->research_line)) {
                $query->where('research_line', 'like', '%' . $request->research_line . '%');
            }

            // Filtrar por base de datos indexada
            if ($request->has('indexed_database') && !empty($request->indexed_database)) {
                $query->where('indexed_database', 'like', '%' . $request->indexed_database . '%');
            }

            // Filtrar por tipo de publicación
            if ($request->has('publication_type') && !empty($request->publication_type)) {
                $query->where('publication_type', $request->publication_type);
            }

            // Filtrar por código de CA
            if ($request->has('ca_code') && !empty($request->ca_code)) {
                $query->where('ca_code', 'like', '%' . $request->ca_code . '%');
            }

            // Filtrar por código de CE
            if ($request->has('ce_code') && !empty($request->ce_code)) {
                $query->where('ce_code', 'like', '%' . $request->ce_code . '%');
            }

            // Filtrar por código de CD
            if ($request->has('cd_code') && !empty($request->cd_code)) {
                $query->where('cd_code', 'like', '%' . $request->cd_code . '%');
            }

            // Filtrar por rango de fecha de publicación
            if ($request->has('publication_date_from') && !empty($request->publication_date_from)) {
                $query->whereDate('publication_date', '>=', $request->publication_date_from);
            }
            if ($request->has('publication_date_to') && !empty($request->publication_date_to)) {
                $query->whereDate('publication_date', '<=', $request->publication_date_to);
            }

            // Filtrar por campo amplio
            if ($request->has('broad_field') && !empty($request->broad_field)) {
                $query->where('broad_field', 'like', '%' . $request->broad_field . '%');
            }

            // Filtrar por campo específico
            if ($request->has('specific_field') && !empty($request->specific_field)) {
                $query->where('specific_field', 'like', '%' . $request->specific_field . '%');
            }

            // Filtrar por campo detallado
            if ($request->has('detailed_field') && !empty($request->detailed_field)) {
                $query->where('detailed_field', 'like', '%' . $request->detailed_field . '%');
            }

            // Filtrar por estado de publicación
            if ($request->has('publication_status') && !empty($request->publication_status)) {
                $query->where('publication_status', $request->publication_status);
            }

            // Filtrar por estado de pago
            if ($request->has('payment') && !empty($request->payment)) {
                $query->where('payment', $request->payment);
            }

            // Filtrar por estado de validación
            if ($request->has('validation') && !empty($request->validation)) {
                $query->where('validation', $request->validation);
            }
            if ($request->has('indexed_database') && !empty($request->indexed_database)) {
                $query->where('indexed_database', $request->indexed_database);
            }
            $query->orderBy('created_at', 'desc'); // Ordenar los resultados por fecha de creación descendente

            $articles = $query->get();

            return response()->json([
                'data'    => $articles,
                'message' => 'Artículos encontrados correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al buscar los artículos: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
    // public function search(Request $request)
    // {
    //     try {
    //         $authUser = auth()->user();

    //         $query = Article::with('members.user')->where('status', 'Activo');
    //         if ($authUser->hasRole(['admin', 'secretary_scientific'])) {
    //             // Usuarios con roles especiales ven todos los artículos activos
    //             $articles = Article::where('status', 'Activo')->orderBy('created_at', 'desc')
    //                 ->with(['members.user.people',])
    //                 ->get();
    //         } else {
    //             // Otros usuarios: se muestran solo los artículos publicados
    //             // o aquellos en los que el usuario es miembro
    //             $articles = Article::where('status', 'Activo')
    //                 ->where(function ($query) use ($authUser) {
    //                     $query
    //                         // ->where('publication_status', 'publicado')
    //                         ->orWhereHas('members', function ($q) use ($authUser) {
    //                             $q->where('user_id', $authUser->id);
    //                         });
    //                 })
    //                 ->orderBy('created_at', 'desc') // Agregado para ordenar correctamente
    //                 ->with(['members.user.people'])
    //                 ->get();
    //         }

    //         if ($request->has('dni')) {
    //             $query->whereHas('members', function ($q) use ($request) {
    //                 $q->whereHas('user', function ($subQ) use ($request) {
    //                     $subQ->whereHas('people', function ($peopleQ) use ($request) {
    //                         // Usar '=' para coincidencia exacta o 'like' para parcial
    //                         $peopleQ->where('dni', 'like', '%' . $request->dni . '%');
    //                     });
    //                 });
    //             });
    //         }
    //         // Filtros de texto
    //         $filters = [
    //             'issn_code' => 'like',
    //             'article_title' => 'like',
    //             'journal_name' => 'like',
    //             'publication_code' => 'like',
    //             'research_line' => 'like',
    //             'publication_type' => 'like',
    //             'indexed_database' => 'like',
    //             'ca_code' => 'like',
    //             'ce_code' => 'like',
    //             'cd_code' => 'like',
    //             'doi' => 'like',
    //             'broad_field' => 'like',
    //             'specific_field' => 'like',
    //             'detailed_field' => 'like'
    //         ];

    //         foreach ($filters as $field => $operator) {
    //             if ($request->has($field)) {
    //                 $value = $request->input($field);
    //                 if (!empty($value)) {
    //                     $query->where($field, $operator === 'like' ? 'like' : '=', $operator === 'like' ? "%$value%" : $value);
    //                 }
    //             }
    //         }

    //         // Filtros de estado
    //         $statusFilters = [
    //             'publication_status',
    //             'payment',
    //             'validation'
    //         ];

    //         foreach ($statusFilters as $field) {
    //             if ($request->has($field)) {
    //                 $value = $request->input($field);
    //                 if (!empty($value)) {
    //                     $query->where($field, $value);
    //                 }
    //             }
    //         }

    //         // Filtro por rango de fechas
    //         if ($request->has('publication_date_from') && !empty($request->publication_date_from)) {
    //             $query->whereDate('publication_date', '>=', $request->publication_date_from);
    //         }
    //         if ($request->has('publication_date_to') && !empty($request->publication_date_to)) {
    //             $query->whereDate('publication_date', '<=', $request->publication_date_to);
    //         }

    //         $query->orderBy('created_at', 'desc');

    //         $articles = $query->get();

    //         return response()->json([
    //             'data'    => $articles,
    //             'message' => 'Artículos encontrados correctamente.'
    //         ], Response::HTTP_OK);
    //     } catch (\Exception $ex) {
    //         return response()->json([
    //             'data'    => [],
    //             'message' => 'Error al buscar los artículos: ' . $ex->getMessage()
    //         ], Response::HTTP_BAD_REQUEST);
    //     }
    // }

    public function store(Request $request)
    {
        DB::beginTransaction();
        Log::info("creando articulo: " . $request);

        try {
            // Crear el Article
            $article = new Article();
            // Validar datos recibidos
            $data = $request->validate([
                // Campos del artículo
                'article_title'         => 'required|string|max:255',
                'journal_name'          => 'required|string|max:255',
                'issn_code'             => 'required|string|max:255|unique:articles,issn_code',
                'publication_code'      => 'nullable|string|max:255|unique:articles,publication_code',
                'publication_type'      => 'required|string|max:255', // Ej.: REVISTA
                'indexed_database'      => 'required|string|max:255',
                'kn_field'              => 'nullable|string|max:255',
                'ies_code'              => 'nullable|integer',

                'impact_category'       => 'nullable|string|max:255', // Default: NO APLICA
                'quartile'              => 'required|string|max:255', // Default: NO APLICA
                'ca_code'               => 'nullable|string|max:255',
                'broad_field'           => 'required|string|max:255',
                'ce_code'               => 'nullable|string|max:255',
                'specific_field'        => 'required|string|max:255',
                'cd_code'               => 'nullable|string|max:255',
                'detailed_field'        => 'required|string|max:255',
                'research_line'         => 'required|string|max:255',
                'document_type_id'      => 'nullable|string|max:255', // Default: CEDULA
                'impact_factor'         => 'required|string|max:255',
                'status'                => 'nullable|string|max:255', // Default: Activo
                'doi'                   => 'nullable|string|max:255|unique:articles,doi',
                'publication_status'    => 'required|in:no_publicado,aprobado,pagado,publicado,memorias',
                // Validaciones condicionales con required_if
                'journal_number'        => 'required_if:publication_status,aprobado,publicado,pagado,memorias|string|max:255',
                'publication_date'      => 'required_if:publication_status,aprobado,publicado,pagado,memorias|date_format:Y-m-d',
                'publication_link'      => 'required_if:publication_status,aprobado,publicado,pagado,memorias|url',
                'journal_link'          => 'required_if:publication_status,aprobado,publicado,pagado,memorias|url',
                'event_name'            => 'required_if:publication_status,memorias|string|max:255',

                // Validación de integrantes (enviado como JSON)
                'members' => 'required|json',
                'members.*.name'              => 'required|string|max:255',
                'members.*.dni'               => 'required|string|max:50',
                'members.*.email'             => 'required|email',
                'members.*.phone'             => 'nullable|string|max:50',
                'members.*.uni_relationship'  => 'nullable|string|max:255',
                'members.*.nationality'       => 'nullable|string|max:100',
                'members.*.gender'            => 'nullable|string|max:50',
                'members.*.orcid'             => 'nullable|string|max:100',
                'members.*.faculty'           => 'required|string|max:255',
                'members.*.career'            => 'required|string|max:255',
                'members.*.participation'     => 'required|in:AUTOR,COAUTOR',
                'members.*.dedication'        => 'required|in:FULL_TIME,PART_TIME',

                // Validación de archivos
                'article_file'         => 'required|file|mimes:pdf|max:102400', // Hasta 100 MB
                'acceptance_letter'    => 'required|file|mimes:pdf|max:10240',  // Hasta 10 MB
            ]);


            $article->kn_field              = $data['kn_field'] ?? null;
            $article->ies_code              = $data['ies_code'] ?? null;
            $article->publication_code      = $data['publication_code'] ?? null;
            $article->publication_type      = $data['publication_type'] ?? 'REVISTA';
            $article->journal_name          = $data['journal_name'];
            $article->issn_code             = $data['issn_code'];
            $article->indexed_database      = $data['indexed_database'];
            $article->journal_number        = $data['journal_number'] ?? null;
            $article->article_title         = $data['article_title'];
            $article->event_name            = $data['event_name'] ?? null;
            $article->publication_date      = $data['publication_date'] ?? null;
            $article->impact_category       = $data['impact_category'] ?? 'NO APLICA';
            $article->quartile              = $data['quartile'] ?? 'NO APLICA';
            $article->ca_code               = $data['ca_code'] ?? null;
            $article->broad_field           = $data['broad_field'];
            $article->ce_code               = $data['ce_code'] ?? null;
            $article->specific_field        = $data['specific_field'];
            $article->cd_code               = $data['cd_code'] ?? null;
            $article->detailed_field        = $data['detailed_field'];
            $article->research_line         = $data['research_line'];
            $article->document_type_id      = $data['document_type_id'] ?? 'CEDULA';
            $article->impact_factor         = $data['impact_factor'];
            $article->publication_status    = $data['publication_status'];
            $article->status                = $data['status'] ?? 'Activo';
            $article->publication_link      = $data['publication_link'] ?? null;
            $article->journal_link          = $data['journal_link'] ?? null;
            $article->doi                   = $data['doi'] ?? null;
            $article->save();

            // Procesar integrantes
            $membersArray = json_decode($request->members, true);
            if (!is_array($membersArray)) {
                throw new \Exception('El campo members no es un array válido');
            }

            foreach ($membersArray as $member) {
                // Buscar persona por DNI
                $existingPerson = People::where('dni', $member['dni'])->first();
                if ($existingPerson) {
                    $existingPerson->phone            = $member['phone'] ?? $existingPerson->phone;
                    $existingPerson->nationality       = $member['nationality'] ?? $existingPerson->nationality;
                    $existingPerson->gender            = $member['gender'] ?? $existingPerson->gender;
                    $existingPerson->orcid             = $member['orcid'] ?? $existingPerson->orcid;
                    $existingPerson->uni_relationship  = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty           = $member['faculty'] ?? $existingPerson->faculty;
                    $existingPerson->career            = $member['career'] ?? $existingPerson->career;
                    $existingPerson->save();

                    // Buscar usuario asociado
                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
                        throw new \Exception("No se encontró un usuario asociado a la persona con DNI " . $member['dni']);
                    }
                    $userId = $existingUser->id;
                } else {
                    // Crear la persona
                    $newPerson = new People();
                    $newPerson->name       = $member['name'];
                    $newPerson->dni        = $member['dni'];
                    $newPerson->email      = $member['email'];
                    $newPerson->phone      = $member['phone'] ?? null;
                    $newPerson->nationality = $member['nationality'] ?? null;
                    $newPerson->gender     = $member['gender'] ?? null;
                    $newPerson->orcid      = $member['orcid'] ?? null;
                    $newPerson->uni_relationship = $member['uni_relationship'] ?? null;
                    $newPerson->faculty    = $member['faculty'] ?? null;
                    $newPerson->career     = $member['career'] ?? null;
                    $newPerson->save();

                    // Crear usuario asociado
                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);

                    // Asignar el mismo business_id del usuario autenticado
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;
                    $newUser->save();

                    // Asignar rol por defecto (por ejemplo, rol con id 7)
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                // Crear registro en ArticleMember
                ArticleMember::create([
                    'article_id'    => $article->id,
                    'user_id'       => $userId,
                    'participation' => $member['participation'] ?? 'AUTOR',
                    'dedication'    => $member['dedication'] ?? 'FULL_TIME',
                ]);
            }

            // Subida de archivos
            if ($request->hasFile('article_file')) {
                $articleFile = $request->file('article_file');
                $fileContent = base64_encode(file_get_contents($articleFile->getRealPath()));
                ArticleUpload::create([
                    'article_id' => $article->id,
                    'file_name'  => $articleFile->getClientOriginalName(),
                    'file_type'  => 'article_file',
                    'file_data'  => $fileContent,
                    'status'     => 'Activo'
                ]);
            }

            if ($request->hasFile('acceptance_letter')) {
                $acceptanceLetter = $request->file('acceptance_letter');
                $letterContent = base64_encode(file_get_contents($acceptanceLetter->getRealPath()));
                ArticleUpload::create([
                    'article_id' => $article->id,
                    'file_name'  => $acceptanceLetter->getClientOriginalName(),
                    'file_type'  => 'acceptance_letter',
                    'file_data'  => $letterContent,
                    'status'     => 'Activo'
                ]);
            }

            DB::commit();
            // Enviar notificación a los usuarios correspondientes

            // Instanciar la notificación con el artículo creado
            $notification = new ArticleCreatedNotification($article);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el artículo
            $memberUserIds = ArticleMember::where(
                'article_id',
                $article->id
            )
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => $article,
                'message' => 'Artículo creado correctamente.'
            ], Response::HTTP_CREATED);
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
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'data'    => [],
                'message' => 'Error al crear el artículo: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        Log::info('Request->all():', $request->all());

        try {
            // Validar datos recibidos
            $rules = [
                'article_title'         => 'required|string|max:255',
                'journal_name'          => 'required|string|max:255',
                'issn_code'             => 'required|string|max:255|unique:articles,issn_code,' . ($id ?? 'NULL') . ',id',
                'publication_code'      => 'nullable|string|max:255|unique:articles,publication_code,' . ($id ?? 'NULL') . ',id',
                'publication_type'      => 'required|string|max:255',
                'indexed_database'      => 'required|string|max:255',
                'kn_field'              => 'nullable|string|max:255',
                'ies_code'              => 'nullable|integer',
                'impact_category'       => 'nullable|string|max:255',
                'quartile'              => 'nullable|string|max:255',
                'ca_code'               => 'nullable|string|max:255',
                'broad_field'           => 'required|string|max:255',
                'ce_code'               => 'nullable|string|max:255',
                'specific_field'        => 'required|string|max:255',
                'cd_code'               => 'nullable|string|max:255',
                'detailed_field'        => 'required|string|max:255',
                'research_line'         => 'required|string|max:255',
                'document_type_id'      => 'nullable|string|max:255',
                'impact_factor'         => 'required|string|max:255',
                'publication_status'    => 'required|in:no_publicado,aprobado,pagado,publicado,memorias',
                'status'                => 'nullable|string|max:255',
                'doi'                   => 'nullable|string|max:255|unique:articles,doi,' . ($id ?? 'NULL') . ',id',

                // Validación de integrantes (se espera un array)
                'members'               => 'required|array|min:1',
                'members.*.name'              => 'required|string|max:255',
                'members.*.dni'               => 'required|string|max:50',
                'members.*.email'             => 'required|email',
                'members.*.phone'             => 'nullable|string|max:50',
                'members.*.uni_relationship'  => 'nullable|string|max:255',
                'members.*.nationality'       => 'nullable|string|max:100',
                'members.*.gender'            => 'nullable|string|max:50',
                'members.*.orcid'             => 'nullable|string|max:100',
                'members.*.faculty'           => 'required|string|max:255',
                'members.*.career'            => 'required|string|max:255',
                'members.*.participation'     => 'required|in:AUTOR,COAUTOR',
                'members.*.dedication'        => 'required|in:FULL_TIME,PART_TIME',

                // Archivos (opcionales en actualización)
                'article_file'         => 'nullable|file|mimes:pdf|max:102400',
                'acceptance_letter'    => 'nullable|file|mimes:pdf|max:10240',
                //nullable
                'journal_number'    => 'nullable|string|max:255',
                'publication_date'  => 'nullable|date_format:Y-m-d',
                'publication_link'  => 'nullable|url',
                'journal_link'      => 'nullable|url',
            ];

            // Validación condicional
            if (in_array($request->publication_status, ['aprobado', 'publicado', 'pagado', 'memorias'])) {
                $rules = array_merge($rules, [
                    'journal_number'    => 'required|string|max:255',
                    'publication_date'  => 'required|date',
                    'publication_link'  => 'required|url',
                    'journal_link'      => 'required|url',
                ]);
            }

            // Si el estado es "memorias", se requiere el nombre del evento
            if ($request->publication_status === 'memorias') {
                $rules['event_name'] = 'required|string|max:255';
            }

            // Ejecutar la validación con las reglas finales
            $validatedData = $request->validate($rules);

            // Buscar el Article a actualizar
            $article = Article::findOrFail($id);

            // Actualizar la fecha de publicación, si se envía
            $article->publication_date = $validatedData['publication_date']
                ? date('Y-m-d', strtotime($validatedData['publication_date']))
                : $article->publication_date;

            // Actualizar campos del Article
            $article->validation         = 'not_validated';
            $article->article_title         = $validatedData['article_title'];
            $article->journal_name          = $validatedData['journal_name'];
            $article->issn_code             = $validatedData['issn_code'];
            $article->publication_code      = $validatedData['publication_code'] ?? $article->publication_code;
            $article->publication_type      = $validatedData['publication_type'];
            $article->indexed_database      = $validatedData['indexed_database'];
            $article->kn_field              = $validatedData['kn_field'] ?? $article->kn_field;
            $article->ies_code              = $validatedData['ies_code'] ?? $article->ies_code;
            $article->journal_number        = $validatedData['journal_number'] ?? $article->journal_number;
            $article->event_name            = $validatedData['event_name'] ?? $article->event_name;
            $article->impact_category       = $validatedData['impact_category'] ?? 'NO APLICA';
            $article->quartile              = $validatedData['quartile'] ?? 'NO APLICA';
            $article->ca_code               = $validatedData['ca_code'] ?? $article->ca_code;
            $article->broad_field           = $validatedData['broad_field'];
            $article->ce_code               = $validatedData['ce_code'] ?? $article->ce_code;
            $article->specific_field        = $validatedData['specific_field'];
            $article->cd_code               = $validatedData['cd_code'] ?? $article->cd_code;
            $article->detailed_field        = $validatedData['detailed_field'];
            $article->research_line         = $validatedData['research_line'];
            $article->document_type_id      = $validatedData['document_type_id'] ?? 'CEDULA';
            $article->impact_factor         = $validatedData['impact_factor'];
            $article->publication_status    = $validatedData['publication_status'];
            $article->status                = $validatedData['status'] ?? $article->status;
            $article->publication_link      = $validatedData['publication_link'] ?? $article->publication_link;
            $article->journal_link          = $validatedData['journal_link'] ?? $article->journal_link;
            $article->doi                   = $validatedData['doi'] ?? $article->doi;
            $article->save();

            // Procesar integrantes
            $newUserIds = [];
            foreach ($validatedData['members'] as $member) {
                // Buscar persona por DNI
                $existingPerson = People::where('dni', $member['dni'])->first();
                if ($existingPerson) {
                    $existingPerson->phone            = $member['phone'] ?? $existingPerson->phone;
                    $existingPerson->nationality       = $member['nationality'] ?? $existingPerson->nationality;
                    $existingPerson->gender            = $member['gender'] ?? $existingPerson->gender;
                    $existingPerson->orcid             = $member['orcid'] ?? $existingPerson->orcid;
                    $existingPerson->uni_relationship  = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty           = $member['faculty'] ?? $existingPerson->faculty;
                    $existingPerson->career            = $member['career'] ?? $existingPerson->career;
                    $existingPerson->save();

                    // Buscar el usuario asociado
                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
                        // Si la persona existe pero no tiene usuario, se crea uno
                        $existingUser = new User();
                        $existingUser->name      = $member['name'];
                        $existingUser->email     = $member['email'];
                        $existingUser->password  = Hash::make($member['dni']);
                        $authUser = auth()->user();
                        $existingUser->business_id = $authUser->business_id;
                        $existingUser->people_id   = $existingPerson->id;
                        $existingUser->save();
                    }
                    $userId = $existingUser->id;
                } else {
                    // Crear nueva persona
                    $newPerson = new People();
                    $newPerson->name        = $member['name'];
                    $newPerson->dni         = $member['dni'];
                    $newPerson->email       = $member['email'];
                    $newPerson->phone       = $member['phone'] ?? null;
                    $newPerson->nationality = $member['nationality'] ?? null;
                    $newPerson->gender      = $member['gender'] ?? null;
                    $newPerson->orcid       = $member['orcid'] ?? null;
                    $newPerson->uni_relationship = $member['uni_relationship'] ?? null;
                    $newPerson->faculty     = $member['faculty'] ?? null;
                    $newPerson->career      = $member['career'] ?? null;
                    $newPerson->save();

                    // Crear usuario asociado
                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;
                    $newUser->save();
                    // Asignar rol por defecto (por ejemplo, rol con id 7)
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                // Crear o actualizar la relación en ArticleMember
                $articleMember = ArticleMember::where('article_id', $article->id)
                    ->where('user_id', $userId)
                    ->first();
                if (!$articleMember) {
                    ArticleMember::create([
                        'article_id'    => $article->id,
                        'user_id'       => $userId,
                        'participation' => $member['participation'] ?? 'AUTOR',
                        'dedication'    => $member['dedication'] ?? 'FULL_TIME',
                    ]);
                } else {
                    $articleMember->update([
                        'participation' => $member['participation'] ?? 'AUTOR',
                        'dedication'    => $member['dedication'] ?? 'FULL_TIME',
                    ]);
                }
                $newUserIds[] = $userId;
            }

            // Eliminar relaciones antiguas que ya no estén en la nueva data (opcional)
            ArticleMember::where('article_id', $article->id)
                ->whereNotIn('user_id', $newUserIds)
                ->delete();

            // Procesar subida de archivos si se envían
            if ($request->hasFile('article_file')) {
                $articleFile = $request->file('article_file');
                $fileContent = base64_encode(file_get_contents($articleFile->getRealPath()));
                $upload = ArticleUpload::where('article_id', $article->id)
                    ->where('file_type', 'article_file')
                    ->first();
                if ($upload) {
                    $upload->file_name = $articleFile->getClientOriginalName();
                    $upload->file_data = $fileContent;
                    $upload->save();
                } else {
                    ArticleUpload::create([
                        'article_id' => $article->id,
                        'file_name'  => $articleFile->getClientOriginalName(),
                        'file_type'  => 'article_file',
                        'file_data'  => $fileContent,
                        'status'     => 'Activo'
                    ]);
                }
            }

            if ($request->hasFile('acceptance_letter')) {
                $acceptanceLetter = $request->file('acceptance_letter');
                $letterContent = base64_encode(file_get_contents($acceptanceLetter->getRealPath()));
                $upload = ArticleUpload::where('article_id', $article->id)
                    ->where('file_type', 'acceptance_letter')
                    ->first();
                if ($upload) {
                    $upload->file_name = $acceptanceLetter->getClientOriginalName();
                    $upload->file_data = $letterContent;
                    $upload->save();
                } else {
                    ArticleUpload::create([
                        'article_id' => $article->id,
                        'file_name'  => $acceptanceLetter->getClientOriginalName(),
                        'file_type'  => 'acceptance_letter',
                        'file_data'  => $letterContent,
                        'status'     => 'Activo'
                    ]);
                }
            }

            DB::commit();
            // Instanciar la notificación con el artículo actualizado
            $notification = new ArticleUpdatedNotification($article);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el artículo
            $memberUserIds = ArticleMember::where(
                'article_id',
                $article->id
            )
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);
            return response()->json([
                'data'    => $article,
                'message' => 'Artículo actualizado correctamente.'
            ], Response::HTTP_OK);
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
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'data'    => [],
                'message' => 'Error al actualizar el artículo: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'publication_status' => 'required|in:no_publicado,aprobado,pagado,publicado,memorias'
        ]);

        $article = Article::findOrFail($id);
        $currentStatus = $article->publication_status;
        $newStatus = $data['publication_status'];

        if ($newStatus === 'aprobado') {
            if ($currentStatus !== 'no_publicado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a aprobado solo es posible desde no_publicado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar archivos obligatorios para aprobar: article_file y acceptance_letter
            $required = ['article_file', 'acceptance_letter'];
            $existing = $article->uploads->pluck('file_type')->toArray();
            foreach ($required as $fileType) {
                if (!in_array($fileType, $existing)) {
                    return response()->json([
                        'data' => [],
                        'message' => "El artículo no tiene el archivo requerido: $fileType para aprobar."
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            $article->publication_status = 'aprobado';
            $article->save();

            // Enviar notificación
            $notification = new ArticleStatusUpdatedNotification($article);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = ArticleMember::where('article_id', $article->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data' => $article,
                'message' => 'Artículo aprobado correctamente.'
            ], Response::HTTP_OK);
        } elseif ($newStatus === 'publicado') {
            if ($currentStatus !== 'pagado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a publicado solo es posible desde pagado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar que existan los archivos requeridos para publicar:
            // article_file, acceptance_letter y proof_payment
            $required = ['article_file', 'acceptance_letter', 'proof_payment'];
            $existing = $article->uploads->pluck('file_type')->toArray();
            foreach ($required as $fileType) {
                if (!in_array($fileType, $existing)) {
                    return response()->json([
                        'data' => [],
                        'message' => "El artículo no tiene el archivo requerido: $fileType para publicar."
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            $article->publication_status = 'publicado';
            $article->save();

            // Enviar notificación
            $notification = new ArticleStatusUpdatedNotification($article);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = ArticleMember::where('article_id', $article->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data' => $article,
                'message' => 'Artículo publicado correctamente.'
            ], Response::HTTP_OK);
        } else {
            return response()->json([
                'data' => [],
                'message' => 'La transición solicitada no es permitida directamente.'
            ], Response::HTTP_BAD_REQUEST);
        }
    }
    public function uploadProofPayment(Request $request, $id)
    {
        $request->validate([
            'proof_payment' => 'required|file|mimes:pdf|max:10240'
        ]);

        $article = Article::findOrFail($id);

        // if ($article->publication_status !== 'aprobado') {
        //     return response()->json([
        //         'data'    => [],
        //         'message' => 'El artículo debe estar en estado aprobado para subir el comprobante de pago.'
        //     ], Response::HTTP_BAD_REQUEST);
        // }

        // Procesar el archivo proof_payment
        $proofFile    = $request->file('proof_payment');
        $proofContent = base64_encode(file_get_contents($proofFile->getRealPath()));
        ArticleUpload::create([
            'article_id' => $article->id,
            'file_name'  => $proofFile->getClientOriginalName(),
            'file_type'  => 'proof_payment',
            'file_data'  => $proofContent,
            'status'     => 'Activo'
        ]);

        $article->update(['payment' => 'paid']);
        $article->update(['validation' => 'not_validated']);
        $article->save();
        // Actualizar el estado del artículo a "pagado"
        // $article->publication_status = 'pagado';


        // Enviar notificación de comprobante de pago recibido
        $notification = new ArticleProofPaymentNotification($article);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros involucrados en el artículo
        $memberUserIds = ArticleMember::where('article_id', $article->id)
            ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'data'    => $article,
            'message' => 'Proof payment recibido. El artículo ahora está en estado pagado.'
        ], Response::HTTP_OK);
    }


    public function destroy($id)
    {
        try {
            $article = Article::findOrFail($id);
            $article->status = 'Eliminado';
            $article->publication_status = 'no_publicado'; // Reiniciar el estado de publicación
            $article->save();
            // Enviar notificación
            $notification = new ArticleDeletedNotification($article);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el artículo
            $memberUserIds = ArticleMember::where('article_id', $article->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => [],
                'message' => 'Artículo marcado como eliminado correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al marcar el artículo como eliminado: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function validateArticle($id)
    {
        $article = Article::findOrFail($id);

        // Solo generar el código si aún no ha sido asignado
        if (!$article->publication_code) {
            if ($article->impact_category === 'Regional') {
                $publicationCode = Article::generarCodigoArticuloRegional();
            } elseif ($article->impact_category === 'Mundial') {
                $publicationCode = Article::generarCodigoArticuloMundial();
            } elseif ($article->publication_status === 'memorias') {
                $publicationCode = Article::generarCodigoArticuloMemoria();
            } else {
                $publicationCode = null; // No asignar código si no cumple condiciones
            }
        } else {
            $publicationCode = $article->publication_code; // Mantener el código actual si ya existe
        }




        // Actualizar solo la validación y el código si es necesario
        $article->update([
            'validation' => 'validated',
            'publication_code' => $publicationCode
        ]);
        // Crear la notificación
        $notification = new ArticleValidatedNotification($article);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros involucrados en el artículo
        $memberUserIds = ArticleMember::where('article_id', $article->id)->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'message' => 'Article validated successfully.',
            'article' => $article
        ]);
    }
}
