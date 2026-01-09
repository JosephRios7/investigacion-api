<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Book;
use App\Models\BookMember;
use App\Models\BookUpload;
use App\Models\People;
use App\Models\User;
use App\Models\Role;
use App\Notifications\BookCreatedNotification;
use App\Notifications\BookDeletedNotification;
use App\Notifications\BookProofPaymentNotification;
use App\Notifications\BookStatusUpdatedNotification;
use App\Notifications\BookUpdatedNotification;
use App\Notifications\BookValidatedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    /**
     * Muestra la lista de Books.
     */
    public function index()
    {
        try {
            $authUser = auth()->user();

            if ($authUser->hasRole(['admin', 'secretary_scientific'])) {
                // Usuarios con roles especiales ven todos los libros activos.
                $books = Book::where('status', 'Activo')
                    ->orderBy('created_at', 'desc') // Ordenar por los más recientes
                    ->with(['members.user.people', 'uploads'])
                    ->get();
            } else {
                // Otros usuarios: solo verán libros publicados o en los que son miembros.
                $books = Book::where('status', 'Activo')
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
                'data'    => $books,
                'message' => 'Books obtenidos correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al obtener los Books: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Muestra un Book específico.
     */
    public function show($id)
    {
        try {
            $book = Book::where('status', 'Activo')->with(['members.user.people', 'uploads'])->findOrFail($id);
            return response()->json([
                'data'    => $book,
                'message' => 'Book obtenido correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Book no encontrado o está eliminado.'
            ], Response::HTTP_NOT_FOUND);
        }
    }

    public function search(Request $request)
    {
        Log::info('Request Data:', $request->all());

        try {
            $query = Book::with('members.user')
                ->where('status', 'Activo');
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
            if ($request->has('isbn_code') && !empty($request->isbn_code)) {
                $query->where('isbn_code', 'like', '%' . $request->isbn_code . '%');
            }

            // Filtrar por título
            if ($request->has('book_title') && !empty($request->book_title)) {
                $query->where('book_title', 'like', '%' . $request->book_title . '%');
            }
            // Filtrar por código de publicación
            if ($request->has('code') && !empty($request->code)) {
                $query->where('code', 'like', '%' . $request->code . '%');
            }
            // Filtrar por rango de fechas

            if ($request->has('publication_date_from') && !empty($request->publication_date_from)) {
                $query->whereDate('publication_date', '>=', $request->publication_date_from);
            }
            if ($request->has('publication_date_to') && !empty($request->publication_date_to)) {
                $query->whereDate('publication_date', '<=', $request->publication_date_to);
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
            //filtar por campos
            if ($request->has('broad_field') && !empty($request->broad_field)) {
                $query->where('broad_field', 'like', '%' . $request->broad_field . '%');
            }

            if ($request->has('specific_field') && !empty($request->specific_field)) {
                $query->where('specific_field', 'like', '%' . $request->specific_field . '%');
            }

            if ($request->has('detailed_field') && !empty($request->detailed_field)) {
                $query->where('detailed_field', 'like', '%' . $request->detailed_field . '%');
            }

            //filtrar por estado de publicacion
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

            
            $query->orderBy('created_at', 'desc'); // Ordenar los resultados por fecha de creación descendente

            $books = $query->get();

            return response()->json([
                'data'    => $books,
                'message' => 'Books encontrados correctamente.'
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'data'    => [],
                'message' => 'Error al buscar los Books: ' . $ex->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function store(Request $request)
    {
        DB::beginTransaction();


        try {
            // Validar datos recibidos
            $data = $request->validate([
                'book_title'         => 'required|string|max:255',
                // 'book_chapter'       => 'required|string|max:255',
                'publisher'          => 'required|string|max:255',

                // Nuevos campos de Book
                'code'               => 'nullable|string|max:255|unique:books,code',
                'ca_code'               => 'required|string|max:255',
                'broad_field'           => 'required|string|max:255',
                'ce_code'               => 'required|string|max:255',
                'specific_field'        => 'required|string|max:255',
                'cd_code'               => 'required|string|max:255',
                'detailed_field'        => 'required|string|max:255',
                'peer_reviewed'      => 'required|in:SI,NO',
                'affiliation'        => 'required|in:SI,NO',
                'doi'                => 'nullable|string|max:255|unique:books,doi',
                // Publicación (opcional si se quiere sobreescribir el default)
                'publication_status' => 'required|in:no_publicado,aprobado,publicado',

                // 'pages'              => 'required_if:publication_status,aprobado,publicado,pagado|integer',
                'publication_date'   => 'required_if:publication_status,aprobado,publicado,pagado|date_format:Y-m-d',
                'publication_link'   => 'required_if:publication_status,aprobado,publicado,pagado|url',
                'download_link'      => 'required_if:publication_status,aprobado,publicado,pagado|url',
                'isbn_code'          => 'required_if:publication_status,aprobado,publicado,pagado|string|max:50|unique:books,isbn_code',


                // Validación de integrantes
                'members' => 'required|json', // O 'required|string'
                // 'members'                      => 'required|array|min:1',
                'members.*.name'              => 'required|string|max:255',
                'members.*.dni'               => 'required|string|max:50',
                'members.*.email'             => 'required|email',
                'members.*.phone'             => 'nullable|string|max:50',    // ← AGREGADO
                'members.*.uni_relationship'  => 'nullable|string|max:255',
                'members.*.nationality'       => 'nullable|string|max:100',
                'members.*.gender'            => 'nullable|string|max:50',
                'members.*.orcid'             => 'nullable|string|max:100',
                // Nuevos campos para People
                'members.*.faculty'          => 'required|string|max:255',
                'members.*.career'           => 'required|string|max:255',
                // Nuevo campo para BookMember
                'members.*.participation'    => 'required|in:AUTOR,COAUTOR',
                'members.*.character' => 'required|string|max:255',

                // Campos de los archivos
                'book_file'         => 'required|file|mimes:pdf|max:102400', // Hasta 100 MB
                // 'evaluation_backup' => 'required|file|mimes:pdf|max:10240',  // Hasta 10 MB
                'evaluation_backup' => 'nullable|array|min:1',  // Asegúrate de que sea un arreglo con al menos un archivo
                'evaluation_backup.*' => 'file|mimes:pdf|max:10240',  // Validar cada archivo individualmente

                'acceptance_letter' => 'required|file|mimes:pdf|max:10240', // Hasta 10 MB
                'antiplagio' => 'required|file|mimes:pdf|max:102400', // Hasta 100 MB
                'isbn_certificate' => 'required|file|mimes:pdf|max:10240', // Hasta 10 MB
            ]);

            // Crear el Book
            $book = new Book();
            $book->book_title         = $data['book_title'];
            // $book->book_chapter       = $data['book_chapter'];
            $book->isbn_code          = $data['isbn_code'] ?? null;
            $book->publisher          = $data['publisher'];
            $book->publication_date   = $data['publication_date'] ?? null;
            $book->publication_link   = $data['publication_link'] ?? null;
            $book->download_link      = $data['download_link'] ?? null;
            $book->code               = $data['code'] ?? null;
            // $book->pages              = $data['pages'] ?? null;
            $book->broad_field        = $data['broad_field'];
            $book->specific_field     = $data['specific_field'];
            $book->detailed_field     = $data['detailed_field'];
            $book->ca_code               = $data['ca_code'] ?? null;
            $book->ce_code               = $data['ce_code'] ?? null;
            $book->cd_code               = $data['cd_code'] ?? null;
            $book->peer_reviewed      = $data['peer_reviewed'];
            $book->affiliation        = $data['affiliation'];
            $book->doi                = $data['doi'] ?? null;
            $book->publication_status = $data['publication_status'] ?? 'no_publicado';
            $book->save();

            // Procesar integrantes
            $membersArray = json_decode($request->members, true);
            if (!is_array($membersArray)) {
                throw new \Exception('El campo members no es un array válido');
            }


            // Procesar cada miembro
            foreach ($membersArray as $member) {
                // Buscar persona por DNI
                $existingPerson = People::where('dni', $member['dni'])->first();
                if ($existingPerson) {
                    $existingPerson->phone            = $member['phone']            ?? $existingPerson->phone;
                    $existingPerson->nationality       = $member['nationality']      ?? $existingPerson->nationality;
                    $existingPerson->gender            = $member['gender']           ?? $existingPerson->gender;
                    $existingPerson->orcid             = $member['orcid']            ?? $existingPerson->orcid;
                    $existingPerson->uni_relationship  = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty         = $member['faculty']          ?? $existingPerson->faculty;
                    $existingPerson->career          = $member['career']           ?? $existingPerson->career;
                    $existingPerson->save();

                    // Buscar el usuario asociado
                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
                        throw new \Exception("No se encontró un usuario asociado a la persona con DNI " . $member['dni']);
                    }
                    $userId = $existingUser->id;
                } else {
                    // Crear la persona
                    $newPerson = new People();
                    $newPerson->name              = $member['name'];
                    $newPerson->dni               = $member['dni'];
                    $newPerson->email             = $member['email'];
                    $newPerson->phone             = $member['phone']             ?? null;
                    $newPerson->nationality       = $member['nationality']       ?? null;
                    $newPerson->gender            = $member['gender']            ?? null;
                    $newPerson->orcid             = $member['orcid']             ?? null;
                    $newPerson->uni_relationship  = $member['uni_relationship']  ?? null;
                    $newPerson->faculty           = $member['faculty'] ?? null;
                    $newPerson->career            = $member['career'] ?? null;
                    $newPerson->save();

                    // Crear usuario asociado
                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);

                    // Se obtiene el usuario autenticado para asignar el mismo business_id
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;

                    $newUser->save();
                    // Asignar rol de estudiante por defecto (rol con id 7)
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                // Crear registro en BookMember
                BookMember::create([
                    'book_id' => $book->id,
                    'user_id' => $userId,
                    'participation' => $member['participation'] ?? 'AUTOR',
                    'chapter' => $member['chapter'] ?? '',
                ]);
            }

            // Subida de archivos (solo si se envían)
            if ($request->hasFile('book_file')) {
                $bookFile = $request->file('book_file');
                $bookFileContent = base64_encode(file_get_contents($bookFile->getRealPath()));
                BookUpload::create([
                    'book_id'   => $book->id,
                    'file_name' => $bookFile->getClientOriginalName(),
                    'file_type' => 'book_published',
                    'file_data' => $bookFileContent,
                ]);
            }
            // if ($request->hasFile('evaluation_backup')) {
            //     $evaluationBackupFile = $request->file('evaluation_backup');
            //     $backupFileContent = base64_encode(file_get_contents($evaluationBackupFile->getRealPath()));
            //     BookUpload::create([
            //         'book_id'   => $book->id,
            //         'file_name' => $evaluationBackupFile->getClientOriginalName(),
            //         'file_type' => 'evaluation_backup',
            //         'file_data' => $backupFileContent,
            //     ]);
            // }
            if ($request->hasFile('acceptance_letter')) {
                $acceptanceLetterFile = $request->file('acceptance_letter');
                $acceptanceLetterContent = base64_encode(file_get_contents($acceptanceLetterFile->getRealPath()));
                BookUpload::create([
                    'book_id'   => $book->id,
                    'file_name' => $acceptanceLetterFile->getClientOriginalName(),
                    'file_type' => 'acceptance_letter',
                    'file_data' => $acceptanceLetterContent,
                ]);
            }
            if ($request->hasFile('antiplagio')) {
                $antiplagioFile = $request->file('antiplagio');
                $antiplagioContent = base64_encode(file_get_contents($antiplagioFile->getRealPath()));
                BookUpload::create([
                    'book_id'   => $book->id,
                    'file_name' => $antiplagioFile->getClientOriginalName(),
                    'file_type' => 'antiplagio',
                    'file_data' => $antiplagioContent,
                ]);
            }

            if ($request->hasFile('isbn_certificate')) {
                $isbnCertificateFile = $request->file('isbn_certificate');
                $isbnCertificateContent = base64_encode(file_get_contents($isbnCertificateFile->getRealPath()));
                BookUpload::create([
                    'book_id'   => $book->id,
                    'file_name' => $isbnCertificateFile->getClientOriginalName(),
                    'file_type' => 'isbn_certificate',
                    'file_data' => $isbnCertificateContent,
                ]);
            }

            if ($request->hasFile('evaluation_backup')) {
                foreach ($request->file('evaluation_backup') as $backupFile) {
                    $backupFileContent = base64_encode(file_get_contents($backupFile->getRealPath()));
                    BookUpload::create([
                        'book_id'   => $book->id,
                        'file_name' => $backupFile->getClientOriginalName(),
                        'file_type' => 'evaluation_backup',
                        'file_data' => $backupFileContent,
                    ]);
                }
            }



            DB::commit();
            // Instanciar la notificación con el Book creado
            $notification = new BookCreatedNotification($book);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados
            $memberUserIds = BookMember::where('book_id', $book->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);
            return response()->json([
                'data'    => $book,
                'message' => 'Libro creado correctamente.'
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
                'message' => 'Error al crear el Libro: ' . $ex->getMessage()
            ], 400);
        }
    }


    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            // Definir reglas base
            $rules = [
                'book_title'         => 'required|string|max:255',
                'publisher'          => 'required|string|max:255',
                'code'               => 'nullable|string|max:255|unique:books,code,' . ($id ?? 'NULL') . ',id',
                'ca_code'            => 'nullable|string|max:255',
                'broad_field'        => 'required|string|max:255',
                'ce_code'            => 'nullable|string|max:255',
                'specific_field'     => 'required|string|max:255',
                'cd_code'            => 'nullable|string|max:255',
                'detailed_field'     => 'nullable|string|max:255',
                'peer_reviewed'      => 'required|in:SI,NO',
                'affiliation'        => 'required|in:SI,NO',
                'doi'                => 'nullable|string|max:255|unique:books,doi,' . ($id ?? 'NULL') . ',id',
                'publication_status' => 'required|in:no_publicado,aprobado,publicado',

                // Validación de integrantes (se espera un array)
                'members'                   => 'required|array|min:1',
                'members.*.name'            => 'required|string|max:255',
                'members.*.dni'             => 'required|string|max:50',
                'members.*.email'           => 'required|email',
                'members.*.phone'           => 'nullable|string|max:50',
                'members.*.uni_relationship' => 'nullable|string|max:255',
                'members.*.nationality'     => 'nullable|string|max:100',
                'members.*.gender'          => 'nullable|string|max:50',
                'members.*.orcid'           => 'nullable|string|max:100',
                'members.*.faculty'         => 'required|string|max:255',
                'members.*.career'          => 'required|string|max:255',
                'members.*.participation'   => 'required|in:AUTOR,COAUTOR',
                'members.*.chapter'       => 'required|string|max:255',
                //nullable
                'publication_date'  => 'nullable|date',
                'publication_link'  => 'nullable|url',
                'download_link'     => 'nullable|url',
                'isbn_code'         => 'nullable|string|max:50|unique:books,isbn_code,' . ($id ?? 'NULL') . ',id',
            ];

            // Validaciones condicionales
            if (in_array($request->publication_status, ['aprobado', 'publicado', 'pagado'])) {
                $rules = array_merge($rules, [
                    'publication_date'  => 'required|date',
                    'publication_link'  => 'required|url',
                    'download_link'     => 'required|url',
                    'isbn_code'         => 'required|string|max:50|unique:books,isbn_code,' . ($id ?? 'NULL') . ',id',
                ]);
            }

            // Ejecutar la validación con las reglas finales
            $validatedData = $request->validate($rules);


            // Buscar el Book a actualizar
            $book = Book::findOrFail($id);
            // Convertir publication_date al formato 'Y-m-d'
            $book->publication_date = $validatedData['publication_date']
                ? date('Y-m-d', strtotime($validatedData['publication_date']))
                // : null;
                : $book->isbn_code;


            // Actualizar datos del Book
            $book->validation         = 'not_validated';

            $book->book_title         = $validatedData['book_title'];
            // $book->book_chapter       = $validatedData['book_chapter'];
            $book->isbn_code          = $validatedData['isbn_code'] ?? $book->isbn_code;
            $book->publisher          = $validatedData['publisher'];
            // $book->publication_date   = $validatedData['publication_date'];
            $book->publication_link   = $validatedData['publication_link'] ?? $book->publication_link;
            $book->download_link      = $validatedData['download_link'] ?? $book->download_link;
            $book->code               = $validatedData['code'] ?? $book->code;
            // $book->pages              = $validatedData['pages'] ?? $book->pages;
            $book->broad_field        = $validatedData['broad_field'];
            $book->specific_field     = $validatedData['specific_field'];
            $book->detailed_field     = $validatedData['detailed_field'];
            $book->ca_code               = $validatedData['ca_code'] ?? $book->ca_code;
            $book->ce_code               = $validatedData['ce_code'] ?? $book->ce_code;
            $book->cd_code               = $validatedData['cd_code'] ?? $book->cd_code;

            $book->peer_reviewed      = $validatedData['peer_reviewed'];
            $book->affiliation        = $validatedData['affiliation'];
            $book->doi                = $validatedData['doi'] ?? $book->doi;
            $book->publication_status = $validatedData['publication_status'];
            $book->save();

            // Procesar integrantes
            $newUserIds = [];
            $members = $validatedData['members'];
            unset($validatedData['members']);
            foreach ($members as $member) {
                // Buscar o crear People
                $existingPerson = People::where('dni', $member['dni'])->first();
                if ($existingPerson) {
                    // Actualizar datos de la persona
                    $existingPerson->phone            = $member['phone']            ?? $existingPerson->phone;
                    $existingPerson->nationality       = $member['nationality']      ?? $existingPerson->nationality;
                    $existingPerson->gender            = $member['gender']           ?? $existingPerson->gender;
                    $existingPerson->orcid             = $member['orcid']            ?? $existingPerson->orcid;
                    $existingPerson->uni_relationship  = $member['uni_relationship'] ?? $existingPerson->uni_relationship;
                    $existingPerson->faculty          = $member['faculty']          ?? $existingPerson->faculty;
                    $existingPerson->career           = $member['career']           ?? $existingPerson->career;
                    $existingPerson->save();
                    // Buscar user asociado a esa persona
                    $existingUser = User::where('people_id', $existingPerson->id)->first();
                    if (!$existingUser) {
                        // Si ocurre que la persona existe pero sin usuario, lo creamos
                        $existingUser = new User();
                        $existingUser->name      = $member['name'];
                        $existingUser->email     = $member['email'];
                        $existingUser->password  = Hash::make($member['dni']);
                        $existingUser->people_id = $existingPerson->id;
                        $existingUser->save();
                    }
                    // else {
                    //     // Opcional: Si quieres que el name y el email del user también se actualice:
                    //     $existingUser->name  = $member['name'];
                    //     $existingUser->email = $member['email'];
                    //     $existingUser->save();
                    // }

                    $userId = $existingUser->id;
                } else {
                    // Crear la persona
                    $newPerson = new People();
                    $newPerson->name              = $member['name'];
                    $newPerson->dni               = $member['dni'];
                    $newPerson->email             = $member['email'];
                    $newPerson->phone             = $member['phone']             ?? null;
                    $newPerson->nationality       = $member['nationality']       ?? null;
                    $newPerson->gender            = $member['gender']            ?? null;
                    $newPerson->orcid             = $member['orcid']             ?? null;
                    $newPerson->uni_relationship  = $member['uni_relationship']  ?? null;
                    $newPerson->faculty           = $member['faculty'] ?? null;
                    $newPerson->career            = $member['career'] ?? null;
                    $newPerson->save();

                    // Crear usuario
                    $newUser = new User();
                    $newUser->name      = $member['name'];
                    $newUser->email     = $member['email'];
                    $newUser->password  = Hash::make($member['dni']);

                    // Se obtiene el usuario autenticado para asignar el mismo business_id
                    $authUser = auth()->user();
                    $newUser->business_id = $authUser->business_id;
                    $newUser->people_id   = $newPerson->id;

                    $newUser->save();
                    // Asignar rol de estudiante por defecto (rol con id 7)
                    $role = Role::where('id', 8)->first();
                    $newUser->assignRole($role);

                    $userId = $newUser->id;
                }

                // Asignar o crear la relación BookMember
                $bookMember = BookMember::where('book_id', $book->id)
                    ->where('user_id', $userId)
                    ->first();
                if (!$bookMember) {
                    // Crear si no existe
                    BookMember::create([
                        'book_id' => $book->id,
                        'user_id' => $userId,
                        'participation' => $member['participation'] ?? 'AUTOR',
                        'chapter' => $member['chapter'] ?? '',

                    ]);
                } else {
                    $bookMember->update([
                        'participation' => $member['participation'] ?? 'AUTOR',
                        'chapter' => $member['chapter'] ?? '',
                    ]);
                }

                // Agregar a la lista de usuarios (usado en el paso b)
                $newUserIds[] = $userId;
            }

            // b) Eliminar relaciones antiguas que ya no estén en $newUserIds
            //    Esto es opcional, solo si deseas remover integrantes que no llegan en la nueva data
            BookMember::where('book_id', $book->id)
                ->whereNotIn('user_id', $newUserIds)
                ->delete();


            // 6) Confirmar la transacción
            DB::commit();
            // Enviar notificación
            $notification = new BookUpdatedNotification($book);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el Book
            $memberUserIds = BookMember::where('book_id', $book->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);
            return response()->json([
                'data'    => $book,
                'message' => 'Libro actualizado correctamente.'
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
                'message' => 'Error al actualizar el Libro: ' . $ex->getMessage()
            ], 400);
        }
    }


    public function destroy($id)
    {
        $book = Book::findOrFail($id);
        $book->status = 'Eliminado';
        $book->publication_status = 'no_publicado'; // Reiniciar el estado de publicación
        $book->save();
        // Enviar notificación
        $notification = new BookDeletedNotification($book);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al Book
        $memberUserIds = BookMember::where('book_id', $book->id)
            ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);


        return response()->json([
            'data'    => [],
            'message' => 'Book marcado como eliminado correctamente.'
        ], Response::HTTP_OK);
    }

    /**
     * Actualiza el estado de publicación del Book.
     * Transiciones permitidas:
     * - De "no_publicado" a "aprobado": Requiere que existan los archivos "book_published", "evaluation_backup" y "acceptance_letter".
     * - De "pagado" a "publicado": Requiere que existan los cuatro archivos: "book_published", "evaluation_backup", "acceptance_letter" y "proof_payment".
     * Otros cambios directos se rechazan.
     */
    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'publication_status' => 'required|in:no_publicado,aprobado,pagado,publicado'
        ]);

        $book = Book::findOrFail($id);
        $currentStatus = $book->publication_status;
        $newStatus = $data['publication_status'];

        if ($newStatus === 'aprobado') {
            if ($currentStatus !== 'no_publicado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a aprobado solo es posible desde no_publicado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar archivos obligatorios para aprobar
            $required = ['book_published', 'evaluation_backup', 'acceptance_letter'];
            $existing = $book->uploads->pluck('file_type')->toArray();
            foreach ($required as $fileType) {
                if (!in_array($fileType, $existing)) {
                    return response()->json([
                        'data' => [],
                        'message' => "El libro no tiene el archivo requerido: $fileType para aprobar."
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            $book->publication_status = 'aprobado';
            $book->save();

            // Enviar notificación
            $notification = new BookStatusUpdatedNotification($book);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = BookMember::where('book_id', $book->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data' => $book,
                'message' => 'Book aprobado correctamente.'
            ], Response::HTTP_OK);
        } elseif ($newStatus === 'publicado') {
            if ($currentStatus !== 'pagado') {
                return response()->json([
                    'data' => [],
                    'message' => 'La transición a publicado solo es posible desde pagado.'
                ], Response::HTTP_BAD_REQUEST);
            }
            // Verificar que existan los cuatro archivos requeridos
            $required = ['book_published', 'evaluation_backup', 'acceptance_letter', 'proof_payment'];
            $existing = $book->uploads->pluck('file_type')->toArray();
            foreach ($required as $fileType) {
                if (!in_array($fileType, $existing)) {
                    return response()->json([
                        'data' => [],
                        'message' => "El libro no tiene el archivo requerido: $fileType para publicar."
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            $book->publication_status = 'publicado';
            $book->save();

            // Enviar notificación
            $notification = new BookStatusUpdatedNotification($book);
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);
            $memberUserIds = BookMember::where('book_id', $book->id)
                ->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'data' => $book,
                'message' => 'Book publicado correctamente.'
            ], Response::HTTP_OK);
        } else {
            return response()->json([
                'data' => [],
                'message' => 'La transición solicitada no es permitida directamente.'
            ], Response::HTTP_BAD_REQUEST);
        }
    }


    /**
     * Sube el archivo proof_payment y cambia el estado del Book de "aprobado" a "pagado".
     * Se requiere que el Book esté en estado "aprobado" antes de subir proof_payment.
     */
    public function uploadProofPayment(Request $request, $id)
    {
        $request->validate([
            'proof_payment' => 'required|file|mimes:pdf|max:10240'
        ]);

        $book = Book::findOrFail($id);
        // if ($book->publication_status !== 'aprobado') {
        //     return response()->json([
        //         'data' => [],
        //         'message' => 'El libro debe estar en estado aprobado para subir el comprobante de pago.'
        //     ], Response::HTTP_BAD_REQUEST);
        // }

        // Procesar el archivo proof_payment
        $proofFile = $request->file('proof_payment');
        $proofContent = base64_encode(file_get_contents($proofFile->getRealPath()));
        BookUpload::create([
            'book_id'   => $book->id,
            'file_name' => $proofFile->getClientOriginalName(),
            'file_type' => 'proof_payment',
            'file_data' => $proofContent
        ]);

        // Actualizar el estado del Book a "pagado"
        // $book->publication_status = 'pagado';
        $book->update(['payment' => 'paid']);
        $book->update(['validation' => 'not_validated']);
        $book->save();

        // Enviar notificación de comprobante de pago recibido
        $notification = new BookProofPaymentNotification($book);

        // Notificar a los administradores
        $adminUsers = User::role('admin')->get();
        Notification::send($adminUsers, $notification);

        // Notificar a los usuarios con rol secretary_scientific
        $secretaryUsers = User::role('secretary_scientific')->get();
        Notification::send($secretaryUsers, $notification);

        // Notificar a los miembros asociados al Book
        $memberUserIds = BookMember::where('book_id', $book->id)
            ->pluck('user_id')->toArray();
        $memberUsers = User::whereIn('id', $memberUserIds)->get();
        Notification::send($memberUsers, $notification);

        return response()->json([
            'data' => $book,
            'message' => 'Proof payment recibido. El Libro ahora está en estado pagado.'
        ], Response::HTTP_OK);
    }

    public function validateBook($id)
    {
        DB::beginTransaction(); // Iniciar transacción

        try {
            $book = Book::findOrFail($id);

            // Solo generar el código si aún no ha sido asignado
            if (!$book->code) {
                $code = Book::generarCodigoBook();
            } else {
                $code = $book->code; // Mantener el código actual si ya existe
            }

            // Actualizar solo la validación y el código si es necesario
            $book->update([
                'validation' => 'validated',
                'code' => $code
            ]);

            // Crear la notificación
            $notification = new BookValidatedNotification($book);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los usuarios con rol secretary_scientific
            $secretaryUsers = User::role('secretary_scientific')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros involucrados en el libro
            $memberUserIds = BookMember::where('book_id', $book->id)->pluck('user_id')->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            DB::commit(); // Confirmar transacción
            return response()->json([
                'message' => 'Book validated successfully.',
                'book' => $book
            ]);
        } catch (\Exception $e) {
            DB::rollBack(); // Revertir cambios en caso de error

            // Opcionalmente, puedes registrar el error
            Log::error('Error validating book: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error validating the book.',
                'error' => $e->getMessage()
            ], 500); // Respuesta de error
        }
    }
}
