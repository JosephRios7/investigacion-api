<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use App\Models\People;
use App\Models\Business;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $business = Business::where('ruc', '0999999999001')->first();

        //  Crear usuario Administrador
        $personAdmin = People::create([
            'name' => "Administrador General",
            'dni' => "1111111111",
            'phone' => '0999999999',
            'address' => 'Dirección General',
            'email' => 'admin@example.com',
        ]);

        $userAdmin = User::create([
            'name' => "Administrador General",
            'email' => "admin@example.com",
            'password' => Hash::make('1111111111'),
            'business_id' => $business->id,
            'people_id' => $personAdmin->id,
        ]);

        $roleAdmin = Role::where('name', 'admin')->first();
        $userAdmin->assignRole($roleAdmin);

        //  Crear usuario Rector
        $personRector = People::create([
            'name' => "Rector Principal",
            'dni' => "2222222222",
            'phone' => '0999999998',
            'address' => 'Dirección del Rectorado',
            'email' => 'rector@example.com',
        ]);

        $userRector = User::create([
            'name' => "Rector Principal",
            'email' => "rector@example.com",
            'password' => Hash::make('2222222222'),
            'business_id' => $business->id,
            'people_id' => $personRector->id,
        ]);

        $roleRector = Role::where('name', 'rector')->first();
        $userRector->assignRole($roleRector);

        //  Crear usuario Evaluador
        $personEvaluator = People::create([
            'name' => "Evaluador Principal",
            'dni' => "8888888888",
            'phone' => '0999999988',
            'address' => 'Dirección del Evaluador',
            'email' => 'evaluator@example.com',
        ]);

        $userEvaluator = User::create([
            'name' => "Evaluador Principal",
            'email' => "evaluator@example.com",
            'password' => Hash::make('8888888888'),
            'business_id' => $business->id,
            'people_id' => $personEvaluator->id,
        ]);

        $roleEvaluator = Role::where('name', 'evaluator')->first();
        $userEvaluator->assignRole($roleEvaluator);


        //  Crear Secretaría Científica
        $personSecScientific = People::create([
            'name' => "Secretaría Científica",
            'dni' => "3333333333",
            'phone' => '0999999997',
            'address' => 'Dirección Científica',
            'email' => 'secretary.scientific@example.com',
        ]);

        $userSecScientific = User::create([
            'name' => "Secretaría Científica",
            'email' => "secretary.scientific@example.com",
            'password' => Hash::make('3333333333'),
            'business_id' => $business->id,
            'people_id' => $personSecScientific->id,
        ]);

        $roleSecScientific = Role::where('name', 'secretary_scientific')->first();
        $userSecScientific->assignRole($roleSecScientific);

        //  Crear Secretaría de Investigación
        $personSecResearch = People::create([
            'name' => "Secretaría de Investigación",
            'dni' => "4444444444",
            'phone' => '0999999996',
            'address' => 'Dirección de Investigación',
            'email' => 'secretary.research@example.com',
        ]);

        $userSecResearch = User::create([
            'name' => "Secretaría de Investigación",
            'email' => "secretary.research@example.com",
            'password' => Hash::make('4444444444'),
            'business_id' => $business->id,
            'people_id' => $personSecResearch->id,
        ]);

        $roleSecResearch = Role::where('name', 'secretary_research')->first();
        $userSecResearch->assignRole($roleSecResearch);

        //  Crear Docente Científico
        $personTeacherScientific = People::create([
            'name' => "Docente Científico",
            'dni' => "5555555555",
            'phone' => '0999999995',
            'address' => 'Dirección del Docente',
            'email' => 'teacher.scientific@example.com',
        ]);

        $userTeacherScientific = User::create([
            'name' => "Docente Científico",
            'email' => "teacher.scientific@example.com",
            'password' => Hash::make('5555555555'),
            'business_id' => $business->id,
            'people_id' => $personTeacherScientific->id,
        ]);

        $roleTeacherScientific = Role::where('name', 'teacher_scientific')->first();
        $userTeacherScientific->assignRole($roleTeacherScientific);

        //  Crear Docente de Investigación
        $personTeacherResearch = People::create([
            'name' => "Docente de Investigación",
            'dni' => "6666666666",
            'phone' => '0999999994',
            'address' => 'Dirección del Docente',
            'email' => 'teacher.research@example.com',
        ]);

        $userTeacherResearch = User::create([
            'name' => "Docente de Investigación",
            'email' => "teacher.research@example.com",
            'password' => Hash::make('6666666666'),
            'business_id' => $business->id,
            'people_id' => $personTeacherResearch->id,
        ]);

        $roleTeacherResearch = Role::where('name', 'teacher_research')->first();
        $userTeacherResearch->assignRole($roleTeacherResearch);

        //  Crear Estudiante
        $personStudent = People::create([
            'name' => "Estudiante Ejemplo",
            'dni' => "7777777777",
            'phone' => '0999999993',
            'address' => 'Dirección del Estudiante',
            'email' => 'student@example.com',
        ]);

        $userStudent = User::create([
            'name' => "Estudiante Ejemplo",
            'email' => "student@example.com",
            'password' => Hash::make('7777777777'),
            'business_id' => $business->id,
            'people_id' => $personStudent->id,
        ]);

        $roleStudent = Role::where('name', 'student')->first();
        $userStudent->assignRole($roleStudent);
    }
}
