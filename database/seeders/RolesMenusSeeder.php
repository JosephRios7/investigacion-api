<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleHasMenu;

class RolesMenusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // // administrador todas las opciones
        // $role = Role::where('name', 'admin')->first();
        // $menu = Menu::all();

        // foreach ($menu as $key => $value) {
        //     RoleHasMenu::create(
        //         [
        //             'role_id' => $role->id,
        //             'menu_id' => $value->id
        //         ],
        //     );            
        // }

        // // reseacher solo investigacion
        // $role = Role::where('name', 'researcher')->first();
        // $menu = Menu::where('name', 'Investigación')->get();

        // foreach ($menu as $key => $value) {
        //     RoleHasMenu::create(
        //         [
        //             'role_id' => $role->id,
        //             'menu_id' => $value->id
        //         ],
        //     );            
        // }

        // // scientist solo cientifico
        // $role = Role::where('name', 'scientist')->first();
        // $menu = Menu::where('name', 'Científico')->get();

        // foreach ($menu as $key => $value) {
        //     RoleHasMenu::create(
        //         [
        //             'role_id' => $role->id,
        //             'menu_id' => $value->id
        //         ],
        //     );            
        // }

        //  Obtener los menús de la BD
        $menus = [
            'investigation' => Menu::where('name', 'Investigación')->first(),
            'scientific' => Menu::where('name', 'Científico')->first(),
            'users' => Menu::where('name', 'Usuarios')->first(),
        ];

        //  Asignar menús a los roles
        $roleMenus = [
            'admin' => array_values($menus), // Admin tiene acceso a todos los menús
            'rector' => [$menus['investigation'], $menus['scientific']], // Solo puede ver proyectos
            'secretary_scientific' => [$menus['users'], $menus['scientific']], // Gestiona docentes y proyectos científicos
            'secretary_research' => [$menus['users'], $menus['investigation']], // Gestiona docentes y proyectos de investigación
            'teacher_scientific' => [$menus['scientific']], // Accede solo a proyectos científicos
            'teacher_research' => [$menus['investigation']], // Accede solo a proyectos de investigación
            'student' => [$menus['investigation'], $menus['scientific']], // Solo accede a sus proyectos asignados
            'evaluator' => [$menus['scientific']], // Solo accede a a calificar certificados
        ];

        //  Asignar menús a cada rol en la BD
        foreach ($roleMenus as $roleName => $menuList) {
            $role = Role::where('name', $roleName)->first();

            foreach ($menuList as $menu) {
                if ($menu) {
                    RoleHasMenu::create([
                        'role_id' => $role->id,
                        'menu_id' => $menu->id
                    ]);
                }
            }
        }

        // $role = Role::where('name', 'linkage')->first();
        // $menu = Menu::where('name', 'Vinculacion')->get();

        // foreach ($menu as $key => $value) {
        //     RoleHasMenu::create(
        //         [
        //             'role_id' => $role->id,
        //             'menu_id' => $value->id
        //         ],
        //     );            
        // }

    }
}
