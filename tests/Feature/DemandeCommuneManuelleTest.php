<?php

namespace Tests\Feature;

use App\Models\Commune;
use App\Models\Demande;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemandeCommuneManuelleTest extends TestCase
{
    use RefreshDatabase;

    private User $citoyen;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $role = Role::create(['nom' => Role::CITOYEN, 'description' => 'Citoyen']);

        $this->citoyen = User::create([
            'role_id' => $role->id,
            'nom' => 'Test',
            'prenom' => 'Citoyen',
            'email' => 'citoyen@test.dz',
            'password' => 'password',
            'est_actif' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_la_commune_saisie_manuellement_est_rattachee_a_une_commune_existante(): void
    {
        $commune = Commune::create(['code' => '3101', 'nom_fr' => 'Oran', 'wilaya' => 'Oran']);

        $this->actingAs($this->citoyen)
            ->post(route('citoyen.demandes.store'), $this->donnees([
                'commune' => '  oran ',
                'wilaya' => 'ORAN',
            ]))
            ->assertRedirect();

        $this->assertSame(1, Commune::count());
        $this->assertSame($commune->id, Demande::firstOrFail()->commune_id);
    }

    public function test_une_commune_inconnue_est_creee_automatiquement(): void
    {
        $this->actingAs($this->citoyen)
            ->post(route('citoyen.demandes.store'), $this->donnees([
                'commune' => 'Tizi Ouzou',
                'wilaya' => 'Tizi Ouzou',
            ]))
            ->assertRedirect();

        $commune = Commune::where('nom_fr', 'Tizi Ouzou')->firstOrFail();

        $this->assertSame('Tizi Ouzou', $commune->wilaya);
        $this->assertStringStartsWith('MAN-', $commune->code);
        $this->assertSame($commune->id, Demande::firstOrFail()->commune_id);
    }

    public function test_la_commune_et_la_wilaya_sont_obligatoires(): void
    {
        $donnees = $this->donnees();
        unset($donnees['commune'], $donnees['wilaya']);

        $this->actingAs($this->citoyen)
            ->post(route('citoyen.demandes.store'), $donnees)
            ->assertSessionHasErrors(['commune', 'wilaya']);

        $this->assertSame(0, Commune::count());
    }

    public function test_la_modification_permet_de_changer_de_commune(): void
    {
        $ancienne = Commune::create(['code' => '3101', 'nom_fr' => 'Oran', 'wilaya' => 'Oran']);

        $demande = Demande::create([
            'reference' => 'DR-2026-000001',
            'user_id' => $this->citoyen->id,
            'commune_id' => $ancienne->id,
            'statut' => 'brouillon',
            'adresse_residence' => '12 rue des Oliviers',
            'date_debut_hebergement' => today()->subYear(),
        ]);
        $demande->hebergeur()->create($this->hebergeur());

        $this->actingAs($this->citoyen)
            ->put(route('citoyen.demandes.update', $demande), $this->donnees([
                'commune' => 'Boumerdès',
                'wilaya' => 'Boumerdès',
            ]))
            ->assertRedirect();

        $nouvelle = Commune::where('nom_fr', 'Boumerdès')->firstOrFail();

        $this->assertSame($nouvelle->id, $demande->fresh()->commune_id);
        $this->assertSame(2, Commune::count());
    }

    private function donnees(array $remplacements = []): array
    {
        return array_merge([
            'commune' => 'Oran',
            'wilaya' => 'Oran',
            'adresse_residence' => '12 rue des Oliviers',
            'date_debut_hebergement' => today()->subYear()->toDateString(),
            'observations' => 'RAS',
            'piece_scannee' => UploadedFile::fake()->create('pieces.pdf', 100, 'application/pdf'),
            'hebergeur' => $this->hebergeur(),
        ], $remplacements);
    }

    private function hebergeur(): array
    {
        return [
            'nom' => 'Benali',
            'prenom' => 'Karim',
            'date_naissance' => today()->subYears(40)->toDateString(),
            'lieu_naissance' => 'Oran',
            'nin' => '123456789012345',
            'num_piece_identite' => 'AB123456',
            'date_delivrance_piece' => today()->subYear()->toDateString(),
            'autorite_delivrance' => "APC d'Oran",
            'adresse' => '1 rue de la Paix',
            'telephone' => '0555123456',
            'lien_parente' => 'Père',
        ];
    }
}
