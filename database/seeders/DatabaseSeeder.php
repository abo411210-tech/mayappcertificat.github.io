<?php

namespace Database\Seeders;

use App\Models\Commune;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, TypePieceSeeder::class]);

        $commune = Commune::updateOrCreate(
            ['code' => '3101'],
            ['nom_fr' => 'Oran', 'nom_ar' => 'وهران', 'wilaya' => 'Oran', 'daira' => 'Oran']
        );

        $comptes = [
            [Role::ADMIN, 'admin@apc.test'],
            [Role::AGENT_ACCUEIL, 'accueil@apc.test'],
            [Role::CHEF_SERVICE, 'chef@apc.test'],
            [Role::SIGNATAIRE, 'signataire@apc.test'],
            [Role::CITOYEN, 'citoyen@apc.test'],
        ];

        foreach ($comptes as [$role, $email]) {
            User::updateOrCreate(['email' => $email], [
                'role_id' => Role::where('nom', $role)->value('id'),
                'commune_id' => $commune->id,
                'nom' => ucfirst($role),
                'prenom' => 'Test',
                'password' => 'password', // à changer ! (hashé par le cast)
                'email_verified_at' => now(),
            ]);
        }
    }
}
