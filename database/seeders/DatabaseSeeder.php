<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'ti@prefeitura.local'],
            ['name' => 'Equipe TI', 'password' => Hash::make('trocar123'), 'perfil' => 'ti']
        );


        foreach ([['Rafael Mendes', 'rafael.mendes'], ['Camila Duarte', 'camila.duarte']] as [$nome, $slug]) {
            User::firstOrCreate(
                ['email' => $slug . '@prefeitura.local'],
                ['name' => $nome, 'password' => Hash::make('trocar123'), 'perfil' => 'ti']
            );
        }
        
        $this->call(ChamadoSeeder::class);
    }
}