<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Leader;

class LeaderSeeder extends Seeder
{
    public function run()
    {
        // Si se requiere limpiar la tabla antes de insertar (opcional)
        Leader::truncate();

        Leader::create([
            'short_name' => 'DR. FAVIAN BAYAS MOREJON',
            'long_name'  => 'Ing. Isidro Favián Bayas Morejón, Ph. D.',
            'position'   => 'DIRECTOR',
        ]);

        Leader::create([
            'short_name' => 'DR. CARLOS RIBADENEIRA ZAPATA',
            'long_name'  => 'Ing. Carlos Ribadeneira Zapata, Ph.D',
            'position'   => 'VICERRECTOR',
        ]);
    }
}
