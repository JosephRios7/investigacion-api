<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptCertificate;
use App\Models\ManuscriptMember;
use App\Models\ManuscriptUpload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\People;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ManuscriptCreatedNotification;
use App\Notifications\ManuscriptDeletedNotification;
use App\Notifications\ManuscriptProofPaymentNotification;
use App\Notifications\ManuscriptQualificationUpdatedNotification;
use App\Notifications\ManuscriptStatusUpdatedNotification;
use App\Notifications\ManuscriptUpdatedNotification;
use App\Notifications\ManuscriptValidatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ManuscriptController extends Controller
{
    public function index()
    {
        try {
            $authUser = auth()->user();

            if ($authUser->hasRole(['admin', 'secretary_scientific', 'evaluator'])) {
                // Usuarios con roles especiales ven todos los Manuscritos activos
                $manuscripts = Manuscript::where('status', 'Activo')->orderBy('created_at', 'desc')
                    ->with(['members.user.people', 'uploads', 'evaluation'])
                    ->get();
            } else {
                // Otros usuarios: se muestran solo los Manuscritos publicados
                // o aquellos en los que el usuario es miembro
                $manuscripts = Manuscript::where('status', 'Activo')
                    ->where(function ($query) use ($authUser) {
                        $query->WhereHas('members', function ($q) use ($authUser) {
                            $q->where('user_id', $authUser->id);
                        });
                    })
                    ->orderBy('created_at', 'desc') // Agregado para ordenar correctamente
                    ->with(['members.user.people', 'uploads', 'evaluation'])
                    ->get();
            }

            return response()->json([
                'data'    => $manuscripts,
                'message' => 'Manuscritos obtenidos correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al obtener los manuscritos: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
    /**
     * Muestra un manuscrito específico.
     */
    public function show($id)
    {
        try {
            $manuscript = Manuscript::where('status', 'Activo')
                ->with(['members.user.people', 'uploads', 'evaluation',])
                ->findOrFail($id);

            return response()->json([
                'data'    => $manuscript,
                'message' => 'Manuscrito obtenido correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Manuscrito no encontrado o eliminado.'
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Busca manuscritos aplicando filtros.
     */
    public function search(Request $request)
    {
        try {
            $query = Manuscript::with('members.user')->where('status', 'Activo');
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

            // Filtrar por estado de pago
            if ($request->has('payment') && !empty($request->payment)) {
                $query->where('payment', $request->payment);
            }

            // Filtrar por estado de validación
            if ($request->has('validation') && !empty($request->validation)) {
                $query->where('validation', $request->validation);
            }

            if ($request->has('manuscript_title') && !empty($request->manuscript_title)) {
                $query->where('manuscript_title', 'like', '%' . $request->manuscript_title . '%');
            }
            if ($request->has('publication_status') && !empty($request->publication_status)) {
                $query->where('publication_status', $request->publication_status);
            }
            $query->orderBy('created_at', 'desc'); // Ordenar los resultados por fecha de creación descendente

            $manuscripts = $query->get();

            return response()->json([
                'data'    => $manuscripts,
                'message' => 'Manuscritos encontrados correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al buscar los manuscritos: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Crea un nuevo manuscrito, sus miembros y sube el archivo principal.
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        Log::info("Creando manuscrito: " . $request);

        try {
            $data = $request->validate([
                'manuscript_title'      => 'required|string|max:255',
                'ies_code'              => 'nullable|integer',
                'publication_status'    => 'required|in:no_publicado,aprobado,pagado',
                // status se asigna por defecto a 'Activo'
                'members'               => 'required|json',
                'members.*.name'        => 'required|string|max:255',
                'members.*.dni'         => 'required|string|max:50',
                'members.*.email'       => 'required|email',
                'members.*.phone'       => 'nullable|string|max:50',
                'members.*.uni_relationship' => 'nullable|string|max:255',
                'members.*.gender'      => 'nullable|string|max:50',
                'members.*.faculty'     => 'required|string|max:255',
                'members.*.career'      => 'required|string|max:255',
                'members.*.dedication'  => 'required|in:FULL_TIME,PART_TIME',
                'manuscript_file'       => 'required|file|mimes:pdf|max:102400'
            ]);

            $manuscript = new Manuscript();
            $manuscript->manuscript_title   = $data['manuscript_title'];
            $manuscript->ies_code           = $data['ies_code'] ?? null;
            $manuscript->publication_status = $data['publication_status'] ?? 'no_publicado';
            $manuscript->status             = 'Activo';
            $manuscript->save();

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
                    $existingPerson->gender           = $member['gender'] ?? $existingPerson->gender;
                    $existingPerson->uni_relationship = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty          = $member['faculty'] ?? $existingPerson->faculty;
                    $existingPerson->career           = $member['career'] ?? $existingPerson->career;
                    $existingPerson->save();

                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
                        throw new \Exception("No se encontró un usuario asociado a la persona con DNI " . $member['dni']);
                    }
                    $userId = $existingUser->id;
                } else {
                    // Crear nueva persona y usuario asociado
                    $newPerson = new People();
                    $newPerson->name       = $member['name'];
                    $newPerson->dni        = $member['dni'];
                    $newPerson->email      = $member['email'];
                    $newPerson->phone      = $member['phone'] ?? null;
                    $newPerson->gender     = $member['gender'] ?? null;
                    $newPerson->uni_relationship = $member['uni_relationship'] ?? null;
                    $newPerson->faculty    = $member['faculty'] ?? null;
                    $newPerson->career     = $member['career'] ?? null;
                    $newPerson->save();

                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;
                    $newUser->save();

                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                ManuscriptMember::create([
                    'manuscript_id' => $manuscript->id,
                    'user_id'       => $userId,
                    'dedication'    => $member['dedication'] ?? 'FULL_TIME'
                ]);
            }

            // Procesar archivo del manuscrito
            if ($request->hasFile('manuscript_file')) {
                $manuscriptFile = $request->file('manuscript_file');
                $fileContent = base64_encode(file_get_contents($manuscriptFile->getRealPath()));
                ManuscriptUpload::create([
                    'manuscript_id' => $manuscript->id,
                    'file_name'     => $manuscriptFile->getClientOriginalName(),
                    'file_type'     => 'manuscript_file',
                    'file_data'     => $fileContent,
                    'status'        => 'Activo'
                ]);
            }

            DB::commit();
            // Instanciar la notificación con el manuscrito creado
            $notification = new ManuscriptCreatedNotification($manuscript);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);
            $evaluatorUsers = User::role('evaluator')->get();
            Notification::send($evaluatorUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el manuscrito
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => $manuscript,
                'message' => 'Manuscrito creado correctamente.'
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
        }catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'data'    => [],
                'message' => 'Error al crear el manuscrito: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Actualiza la información de un manuscrito y sus integrantes.
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            $validatedData = $request->validate([
                'manuscript_title'      => 'required|string|max:255',
                'ies_code'              => 'nullable|integer',
                'publication_status'    => 'required|in:no_publicado,aprobado,pagado',
                'members'               => 'required|array|min:1',
                'members.*.name'        => 'required|string|max:255',
                'members.*.dni'         => 'required|string|max:50',
                'members.*.email'       => 'required|email',
                'members.*.phone'       => 'nullable|string|max:50',
                'members.*.uni_relationship' => 'nullable|string|max:255',
                'members.*.gender'      => 'nullable|string|max:50',
                'members.*.faculty'     => 'required|string|max:255',
                'members.*.career'      => 'required|string|max:255',
                'members.*.dedication'  => 'required|in:FULL_TIME,PART_TIME',
                'manuscript_file'       => 'nullable|file|mimes:pdf|max:102400'
            ]);

            $manuscript = Manuscript::findOrFail($id);
            $manuscript->validation         = 'not_validated';

            $manuscript->manuscript_title   = $validatedData['manuscript_title'];
            $manuscript->ies_code           = $validatedData['ies_code'] ?? $manuscript->ies_code;
            $manuscript->publication_status = $validatedData['publication_status'];
            $manuscript->save();

            $newUserIds = [];
            foreach ($validatedData['members'] as $member) {
                $existingPerson = People::where('dni', $member['dni'])->first();
                if ($existingPerson) {
                    $existingPerson->phone            = $member['phone'] ?? $existingPerson->phone;
                    $existingPerson->gender           = $member['gender'] ?? $existingPerson->gender;
                    $existingPerson->uni_relationship = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty          = $member['faculty'] ?? $existingPerson->faculty;
                    $existingPerson->career           = $member['career'] ?? $existingPerson->career;
                    $existingPerson->save();

                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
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
                    $newPerson = new People();
                    $newPerson->name       = $member['name'];
                    $newPerson->dni        = $member['dni'];
                    $newPerson->email      = $member['email'];
                    $newPerson->phone      = $member['phone'] ?? null;
                    $newPerson->gender     = $member['gender'] ?? null;
                    $newPerson->uni_relationship = $member['uni_relationship'] ?? null;
                    $newPerson->faculty    = $member['faculty'] ?? null;
                    $newPerson->career     = $member['career'] ?? null;
                    $newPerson->save();

                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;
                    $newUser->save();
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                $manuscriptMember = ManuscriptMember::where('manuscript_id', $manuscript->id)
                    ->where('user_id', $userId)
                    ->first();
                if (!$manuscriptMember) {
                    ManuscriptMember::create([
                        'manuscript_id' => $manuscript->id,
                        'user_id'       => $userId,
                        'dedication'    => $member['dedication'] ?? 'FULL_TIME'
                    ]);
                } else {
                    $manuscriptMember->update([
                        'dedication' => $member['dedication'] ?? 'FULL_TIME'
                    ]);
                }
                $newUserIds[] = $userId;
            }

            // Eliminar relaciones antiguas que ya no estén en la nueva data
            ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->whereNotIn('user_id', $newUserIds)
                ->delete();

            // Procesar actualización del archivo del manuscrito si se envía
            if ($request->hasFile('manuscript_file')) {
                $manuscriptFile = $request->file('manuscript_file');
                $fileContent = base64_encode(file_get_contents($manuscriptFile->getRealPath()));
                $upload = ManuscriptUpload::where('manuscript_id', $manuscript->id)
                    ->where('file_type', 'manuscript_file')
                    ->first();
                if ($upload) {
                    $upload->file_name = $manuscriptFile->getClientOriginalName();
                    $upload->file_data = $fileContent;
                    $upload->save();
                } else {
                    ManuscriptUpload::create([
                        'manuscript_id' => $manuscript->id,
                        'file_name'     => $manuscriptFile->getClientOriginalName(),
                        'file_type'     => 'manuscript_file',
                        'file_data'     => $fileContent,
                        'status'        => 'Activo'
                    ]);
                }
            }

            DB::commit();
            // Instanciar la notificación con el manuscrito actualizado
            $notification = new ManuscriptUpdatedNotification($manuscript);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            $evaluatorUsers = User::role('evaluator')->get();
            Notification::send($evaluatorUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al manuscrito
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => $manuscript,
                'message' => 'Manuscrito actualizado correctamente.'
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
        }catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'data'    => [],
                'message' => 'Error al actualizar el manuscrito: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
    public function uploadProofPayment(Request $request, $id)
    {
        $request->validate([
            'proof_payment' => 'required|file|mimes:pdf|max:10240'
        ]);

        $manuscript = Manuscript::findOrFail($id);
        // if ($manuscript->publication_status !== 'aprobado') {
        //     return response()->json([
        //         'data'    => [],
        //         'message' => 'El manuscrito debe estar en estado aprobado para subir el comprobante de pago.'
        //     ], Response::HTTP_BAD_REQUEST);
        // }

        // Procesar el archivo proof_payment
        $proofFile = $request->file('proof_payment');
        $proofContent = base64_encode(file_get_contents($proofFile->getRealPath()));
        ManuscriptUpload::create([
            'manuscript_id' => $manuscript->id,
            'file_name'     => $proofFile->getClientOriginalName(),
            'file_type'     => 'proof_payment',
            'file_data'     => $proofContent,
            'status'        => 'Activo'
        ]);

        // Actualizar el estado del manuscrito a "pagado"
        // $manuscript->publication_status = 'pagado';
        $manuscript->update(['payment' => 'paid']);
        $manuscript->update(['validation' => 'not_validated']);
        $manuscript->save();

        // Enviar notificación
        $notification = new ManuscriptProofPaymentNotification($manuscript);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        $evaluatorUsers = User::role('evaluator')->get();
        Notification::send($evaluatorUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al manuscrito
        $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
            ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'data'    => $manuscript,
            'message' => 'Proof payment recibido. El manuscrito ahora está en estado pagado.'
        ], Response::HTTP_OK);
    }

    // public function updateStatus(Request $request, $id)
    // {
    //     $data = $request->validate([
    //         'publication_status' => 'required|in:aprobado,pagado'
    //     ]);

    //     $manuscript = Manuscript::findOrFail($id);
    //     $currentStatus = $manuscript->publication_status;
    //     $newStatus = $data['publication_status'];

    //     if ($newStatus === 'aprobado') {
    //         if ($currentStatus !== 'no_publicado') {
    //             return response()->json([
    //                 'data' => [],
    //                 'message' => 'La transición a aprobado solo es posible desde no_publicado.'
    //             ], Response::HTTP_BAD_REQUEST);
    //         }
    //         // Verificar que exista el archivo requerido: manuscript_file
    //         $existingUploads = $manuscript->uploads->pluck('file_type')->toArray();
    //         if (!in_array('manuscript_file', $existingUploads)) {
    //             return response()->json([
    //                 'data' => [],
    //                 'message' => "El manuscrito no tiene el archivo requerido: manuscript_file para aprobar."
    //             ], Response::HTTP_BAD_REQUEST);
    //         }
    //         $manuscript->publication_status = 'aprobado';
    //         $manuscript->save();
    //         return response()->json([
    //             'data'    => $manuscript,
    //             'message' => 'Manuscrito aprobado correctamente.'
    //         ], Response::HTTP_OK);
    //     } elseif ($newStatus === 'pagado') {
    //         if ($currentStatus !== 'aprobado') {
    //             return response()->json([
    //                 'data' => [],
    //                 'message' => 'La transición a pagado solo es posible desde aprobado.'
    //             ], Response::HTTP_BAD_REQUEST);
    //         }
    //         // Verificar que exista el archivo proof_payment asociado
    //         $existingUploads = $manuscript->uploads->pluck('file_type')->toArray();
    //         if (!in_array('proof_payment', $existingUploads)) {
    //             return response()->json([
    //                 'data' => [],
    //                 'message' => "El manuscrito no tiene el archivo proof_payment asociado para marcarlo como pagado."
    //             ], Response::HTTP_BAD_REQUEST);
    //         }
    //         $manuscript->publication_status = 'pagado';
    //         $manuscript->save();
    //         return response()->json([
    //             'data'    => $manuscript,
    //             'message' => 'Manuscrito marcado como pagado correctamente.'
    //         ], Response::HTTP_OK);
    //     } else {
    //         return response()->json([
    //             'data' => [],
    //             'message' => 'La transición solicitada no es permitida directamente.'
    //         ], Response::HTTP_BAD_REQUEST);
    //     }
    // }

    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'publication_status' => 'required|in:aprobado,pagado'
        ]);

        $manuscript = Manuscript::findOrFail($id);
        $currentStatus = $manuscript->publication_status;
        $newStatus = $data['publication_status'];

        if ($newStatus === 'aprobado') {
            if ($currentStatus !== 'no_publicado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a aprobado solo es posible desde no_publicado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar que exista el archivo requerido: manuscript_file
            $existingUploads = $manuscript->uploads->pluck('file_type')->toArray();
            if (!in_array('manuscript_file', $existingUploads)) {
                return response()->json([
                    'data' => [],
                    'message' => "El manuscrito no tiene el archivo requerido: manuscript_file para aprobar."
                ], Response::HTTP_BAD_REQUEST);
            }
            $manuscript->publication_status = 'aprobado';
            $manuscript->save();

            // Enviar notificación
            $notification = new ManuscriptStatusUpdatedNotification($manuscript);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            $evaluatorUsers = User::role('evaluator')->get();
            Notification::send($evaluatorUsers, $notification);

            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => $manuscript,
                'message' => 'Manuscrito aprobado correctamente.'
            ], Response::HTTP_OK);
        } elseif ($newStatus === 'pagado') {
            if ($currentStatus !== 'aprobado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a pagado solo es posible desde aprobado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar que exista el archivo proof_payment asociado
            $existingUploads = $manuscript->uploads->pluck('file_type')->toArray();
            if (!in_array('proof_payment', $existingUploads)) {
                return response()->json([
                    'data' => [],
                    'message' => "El manuscrito no tiene el archivo proof_payment asociado para marcarlo como pagado."
                ], Response::HTTP_BAD_REQUEST);
            }
            $manuscript->publication_status = 'pagado';
            $manuscript->save();

            // Enviar notificación
            $notification = new ManuscriptStatusUpdatedNotification($manuscript);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            $evaluatorUsers = User::role('evaluator')->get();
            Notification::send($evaluatorUsers, $notification);

            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => $manuscript,
                'message' => 'Manuscrito marcado como pagado correctamente.'
            ], Response::HTTP_OK);
        } else {
            return response()->json([
                'data' => [],
                'message' => 'La transición solicitada no es permitida directamente.'
            ], Response::HTTP_BAD_REQUEST);
        }
    }


    /**
     * Marca el manuscrito como eliminado.
     */
    public function destroy($id)
    {
        try {
            $manuscript = Manuscript::findOrFail($id);
            $manuscript->status = 'Eliminado';
            $manuscript->publication_status = 'no_publicado';
            $manuscript->save();

            // Enviar notificación
            $notification = new ManuscriptDeletedNotification($manuscript);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            $evaluatorUsers = User::role('evaluator')->get();
            Notification::send($evaluatorUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al manuscrito
            $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data'    => [],
                'message' => 'Manuscrito marcado como eliminado correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al marcar el manuscrito como eliminado: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function updateQualification(Request $request, $id)
    {
        // Validar los campos: qualification (número del 1 al 10) y observation (opcional)
        $data = $request->validate([
            'qualification' => 'required|numeric|min:1|max:10',
            'observation'   => 'nullable|string|max:255'
        ]);

        $manuscript = Manuscript::findOrFail($id);
        $manuscript->qualification = $data['qualification'];
        $manuscript->observation   = $data['observation'] ?? $manuscript->observation;
        $manuscript->save();

        // Enviar notificación
        $notification = new ManuscriptQualificationUpdatedNotification($manuscript);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        $evaluatorUsers = User::role('evaluator')->get();
        Notification::send($evaluatorUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al manuscrito
        $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)
            ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send(
            $memberUsers,
            $notification
        );

        return response()->json([
            'data'    => $manuscript,
            'message' => 'Manuscrito actualizado correctamente con calificación y observación.'
        ], Response::HTTP_OK);
    }

    public function validateManuscript($id)
    {
        $manuscript = Manuscript::findOrFail($id);

        // Actualizar el estado de validación
        $manuscript->update([
            'validation' => 'validated'
        ]);

        // Crear la notificación
        $notification = new ManuscriptValidatedNotification($manuscript);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros involucrados en el manuscrito
        $memberUserIds = ManuscriptMember::where('manuscript_id', $manuscript->id)->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'message' => 'Manuscript validated successfully.',
            'manuscript' => $manuscript
        ]);
    }
}
