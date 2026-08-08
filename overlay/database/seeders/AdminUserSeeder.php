<?php

namespace Database\Seeders;

use App\Models\SubjectKeyword;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria o usuário administrador padrão, caso ainda não exista.
     * Seguro de rodar múltiplas vezes (usa firstOrCreate).
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@cit.local'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'is_admin' => true,
            ]
        );

        // Preserva o comportamento original (filtro fixo por "orçamento")
        // como a primeira palavra-chave cadastrada, para quem já usa o
        // sistema não perceber nenhuma mudança até decidir adicionar outras.
        SubjectKeyword::firstOrCreate(['keyword' => 'orçamento']);
    }
}
