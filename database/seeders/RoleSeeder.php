<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            Role::CITOYEN => 'Demandeur (espace citoyen)',
            Role::AGENT_ACCUEIL => "Agent d'accueil : vérifie la conformité des pièces",
            Role::CHEF_SERVICE => 'Chef de service / inspecteur : valide ou rejette',
            Role::SIGNATAIRE => 'Signataire délégué : délivre le certificat',
            Role::ADMIN => 'Administrateur du système',
        ] as $nom => $desc) {
            Role::updateOrCreate(['nom' => $nom], ['description' => $desc]);
        }
    }
}
