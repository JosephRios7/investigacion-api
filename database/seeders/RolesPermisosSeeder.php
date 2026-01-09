<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesPermisosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Permission::create(['name' => 'view', 'description' => 'Ver Listado Principal']);
        // Permission::create(['name' => 'create', 'description' => 'Crear Nuevo Registro']);
        // Permission::create(['name' => 'edit', 'description' => 'Editar Registro']);
        // Permission::create(['name' => 'delete', 'description' => 'Borrar Registro']);
        // Permission::create(['name' => 'print', 'description' => 'Imprimir Registro']);

        // $role = Role::create(['name' => 'admin', 'description' => 'Administrador']);
        // $role->givePermissionTo(Permission::all());

        // $role = Role::create(['name' => 'researcher', 'description' => 'Investigacion']);
        // $role->givePermissionTo(Permission::all());

        // $role = Role::create(['name' => 'scientist', 'description' => 'Cientifico']);
        // $role->givePermissionTo(Permission::all());

        //  Definir permisos generales
        $permissions = [
            'view_projects' => 'Ver proyectos',
            'create_projects' => 'Crear proyectos',
            'edit_projects' => 'Editar proyectos',
            'delete_projects' => 'Eliminar proyectos',
            'upload_documents' => 'Subir documentos',
            'edit_advances' => 'Editar avances',
            'register_students' => 'Registrar estudiantes',
            'generate_certificates' => 'Generar certificados'
        ];

        // Crear permisos en la base de datos
        foreach ($permissions as $key => $description) {
            Permission::create(['name' => $key, 'description' => $description]);
        }

        //  Crear roles y asignar permisos con descripciones en español
        $roles = [
            'admin' => [
                'permissions' => array_keys($permissions),
                'description' => 'Administrador'
            ],
            'rector' => [
                'permissions' => ['view_projects'],
                'description' => 'Rector'
            ],
            'evaluator' => [
                'permissions' => ['view_projects', 'edit_projects', 'upload_documents', 'edit_advances'],
                'description' => 'Evaluador'
            ],
            'secretary_scientific' => [
                'permissions' => ['view_projects', 'edit_projects', 'register_students', 'generate_certificates'],
                'description' => 'Secretaría Científica'
            ],
            'secretary_research' => [
                'permissions' => ['view_projects', 'edit_projects', 'register_students', 'generate_certificates'],
                'description' => 'Secretaría de Investigación'
            ],
            'teacher_scientific' => [
                'permissions' => ['view_projects', 'create_projects', 'edit_projects', 'upload_documents', 'edit_advances', 'register_students'],
                'description' => 'Docente Científico'
            ],
            'teacher_research' => [
                'permissions' => ['view_projects', 'create_projects', 'edit_projects', 'upload_documents', 'edit_advances', 'register_students'],
                'description' => 'Docente de Investigación'
            ],
            'student' => [
                'permissions' => ['view_projects'],
                'description' => 'Estudiante'
            ]
        ];

        // Crear los roles y asignar permisos
        foreach ($roles as $roleName => $roleData) {
            $role = Role::create(['name' => $roleName, 'description' => $roleData['description']]);
            $role->givePermissionTo($roleData['permissions']);
        }

        // $role = Role::create(['name' => 'linkage', 'description' => 'Vinculacion']);
        // $role->givePermissionTo(Permission::all());

    }
}
