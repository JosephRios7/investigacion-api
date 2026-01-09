<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;


use App\Models\Business;
use App\Models\People;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $user = auth()->user();
            $userBusiness = Business::find($user->business_id);

            // $userBusiness = $userBusiness->users()->with('people')->paginate(10);
            $userBusiness = $userBusiness->users()->with(['people', 'roles'])->get();

            return response_data($userBusiness, Response::HTTP_OK, 'Datos Leídos correctamente.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la petición');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        DB::beginTransaction();

        try {

            $user = auth()->user();
            $userBusiness = Business::find($user->business_id);

            $userData = $request->validate([
                'name' => 'required',
                'email' => 'required|email',
                'password' => 'required',
                'role' => 'required',
                'dni' => 'required',
                'position' => 'nullable',
            ]);
            // Verificar si el email ya existe
            if (User::where('email', $request->email)->exists()) {
                return response_data(null, Response::HTTP_BAD_REQUEST, 'El correo ya está registrado.');
            }
            // Verificar si el DNI ya existe
            if (People::where('dni', $request->dni)->exists()) {
                return response_data(null, Response::HTTP_BAD_REQUEST, 'La cédula ya está registrado.');
            }

            $newPeople = new People();
            $newPeople->name = $request->name;
            $newPeople->email = $request->email;
            $newPeople->dni = $request->dni;
            // $newPeople->position = $request->position ?? '';
            // $newPeople->departament_id = $request->departament;
            $newPeople->institution = $request->institution;
            $newPeople->save();

            $newUser = new User();
            $newUser->name = $request->name;
            $newUser->email = $request->email;
            $newUser->password = Hash::make($request->password);
            $newUser->business_id = $userBusiness->id;
            $newUser->people_id = $newPeople->id;
            $newUser->save();

            $role = Role::where('id', $request->role)->first();
            $newUser->assignRole($role);

            DB::commit();
            return response_data($newUser, Response::HTTP_CREATED, 'Usuario creado correctamente.', true);

        } catch (\Exception $ex) {
            DB::rollBack();
            return response_data(null, Response::HTTP_BAD_REQUEST , $ex->getMessage() );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            // Obtener usuario con relación a people y roles
            $user = User::with(['people', 'roles'])->find($id);

            if (!$user) {
                return response_data([], Response::HTTP_NOT_FOUND, 'Usuario no encontrado.', false);
            }

            return response_data($user, Response::HTTP_OK, 'Usuario encontrado.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la petición');
        }
    }
    public function getPersonData($id)
    {
        try {
            $user = auth()->user();

            // Buscar datos de la persona usando el people_id
            $people = People::where('id', $id)->first();
            if (!$people) {
                return response_data([], Response::HTTP_NOT_FOUND, 'Datos de persona no encontrados.', false);
            }

            return response_data($people, Response::HTTP_OK, 'Datos de persona encontrados.', true);
        } catch (\Exception $ex) {
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la petición.');
        }
    }
    // public function getPersonDataByDNI($dni)
    // {
    //     try {
    //         // Buscar datos de la persona usando el people_id
    //         $person = People::where('dni', $dni)->first();
    //         if (!$person) {
    //             return response_data([], Response::HTTP_NOT_FOUND, 'Datos de persona no encontrados.', false);
    //         }


    //         return response_data($person, Response::HTTP_OK, 'Datos de persona encontrados.', true);
    //     } catch (\Exception $ex) {
    //         return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la petición.');
    //     }
    // }
    public function getPersonDataByDNI($dni)
    {
        try {
            Log::info("🔍 Buscando persona con DNI: " . $dni);

            $person = People::where('dni', $dni)->first();
            if (!$person) {
                Log::warning("❌ Persona con DNI {$dni} no encontrada");
                return response_data([], Response::HTTP_NOT_FOUND, 'Datos de persona no encontrados.', false);
            }

            Log::info("✅ Persona encontrada: " . json_encode($person));

            return response_data($person, Response::HTTP_OK, 'Datos de persona encontrados.', true);
        } catch (\Exception $ex) {
            Log::error("❌ Error en getPersonDataByDNI: " . $ex->getMessage());
            return response_data([], Response::HTTP_BAD_REQUEST, 'Error al procesar la petición.');
        }
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        DB::beginTransaction();

        try {

            $user = auth()->user();
            $userBusiness = Business::find($user->business_id);

            $userData = $request->validate([
                'name' => 'required',
                'email' => 'required|email',
                'password' => 'required',
                'role' => 'required',
                // 'position' => 'required',
                'departament' => 'required',
            ]);

            $user = User::find($id);
            if (!$user) {
                return response_data([], Response::HTTP_BAD_REQUEST, 'Usuario no encontrado.', false);
            }

            $people = People::where("id" , $user->people_id)->first();

            $people->name = $request->name;
            $people->email = $request->email;
            // $people->position = $request->position;
            $people->departament_id = $request->departament;
            $people->save();

            $user->name = $request->name;
            $user->email = $request->email;
            $user->password = Hash::make($request->password);
            $user->business_id = $userBusiness->id;
            $user->people_id = $people->id;
            $user->save();

            $role = Role::where('id', $request->role)->first();
            $user->assignRole($role);

            DB::commit();

            return response_data($people, Response::HTTP_CREATED, 'Usuario actualizado correctamente.', true);

        } catch (\Exception $ex) {
            DB::rollBack();
            return response_data([], Response::HTTP_BAD_REQUEST, $ex->getMessage() );
        }
    }

    public function updateProfile(Request $request)
    {
        Log::info('Request->all():', $request->all());
        // Validación de los datos enviados
        $data = $request->validate([
            // Datos del usuario (User)
            'name'             => 'required|string|max:255',
            'newPassword'      => 'nullable|string|min:6',
            'password'  => 'required|string',

            // Datos de la persona (People)
            'people_name'        => 'required|string|max:255',
            'people_phone'       => 'nullable|string|max:20',
            'people_address'     => 'nullable|string|max:255',
            'people_nationality' => 'nullable|string|max:100', // Asegúrate de que este campo exista en la BD y en el modelo
            'people_gender'      => 'nullable|string|max:20',  // idem
            'people_orcid'       => 'nullable|string|max:50',  // idem
            'people_institution' => 'nullable|string|max:255',
        ]);

        // Obtiene el usuario autenticado
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Verifica que la contraseña actual sea correcta
        if (!Hash::check($data['password'], $user->password)) {
            return response()->json(['error' => 'Contraseña actual incorrecta.'], 400);
        }

        try {
            // Inicia la transacción
            DB::beginTransaction();

            // Actualiza los datos del usuario
            $user->name = $data['name'];
            // Si se envía una nueva contraseña, la actualiza (en caso contrario, se mantiene la actual)
            if (!empty($data['newPassword'])) {
                $user->password = Hash::make($data['newPassword']);
            }
            $user->save();

            // Actualiza los datos de la persona asociada (People)
            $people = $user->people; // Se asume la relación: User -> people (belongsTo)
            if ($people) {
                $people->name = $data['people_name'];
                $people->phone = $data['people_phone'] ?? $people->phone;
                $people->address = $data['people_address'] ?? $people->address;
                $people->nationality = $data['people_nationality'] ?? $people->nationality;
                $people->gender = $data['people_gender'] ?? $people->gender;
                $people->orcid = $data['people_orcid'] ?? $people->orcid;
                $people->institution = $data['people_institution'] ?? $people->institution;
                $people->save();
            }

            // Confirma la transacción
            DB::commit();

            return response()->json([
                'message' => 'Perfil actualizado correctamente.',
                // Se devuelve el usuario actualizado junto con la información de People
                'user'    => $user->fresh('people'),
            ], 200);
        } catch (\Exception $ex) {
            // En caso de error, se revierte la transacción
            DB::rollBack();
            return response()->json([
                'error' => 'No se pudo actualizar el perfil. ' . $ex->getMessage()
            ], 500);
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }   
}
