<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tant que l'envoi d'e-mails n'est pas configuré, la vérification de l'adresse
 * e-mail ne doit pas bloquer la connexion. L'administrateur peut valider une
 * adresse manuellement, et une commande permet le rattrapage en masse.
 */
class VerificationEmailTest extends TestCase
{
    use RefreshDatabase;

    private function idRole(string $nom): int
    {
        return Role::query()->firstOrCreate(['nom' => $nom], ['description' => $nom])->id;
    }

    public function test_un_compte_non_verifie_peut_acceder_au_tableau_de_bord(): void
    {
        $utilisateur = User::factory()->unverified()->create();

        $reponse = $this->actingAs($utilisateur)->get('/dashboard');

        $reponse->assertOk();
    }

    public function test_l_administrateur_peut_valider_l_adresse_email_d_un_compte(): void
    {
        $admin = User::factory()->create(['role_id' => $this->idRole(Role::ADMIN)]);
        $cible = User::factory()->unverified()->create();

        $reponse = $this->actingAs($admin)->post(route('admin.users.verifier-email', $cible));

        $reponse->assertRedirect();
        $this->assertNotNull($cible->refresh()->email_verified_at);
    }

    public function test_un_agent_ne_peut_pas_valider_une_adresse_email(): void
    {
        $agent = User::factory()->create(['role_id' => $this->idRole(Role::AGENT_ACCUEIL)]);
        $cible = User::factory()->unverified()->create();

        $this->actingAs($agent)
            ->post(route('admin.users.verifier-email', $cible))
            ->assertForbidden();

        $this->assertNull($cible->refresh()->email_verified_at);
    }

    public function test_la_creation_d_un_compte_par_l_administrateur_valide_l_adresse(): void
    {
        $admin = User::factory()->create(['role_id' => $this->idRole(Role::ADMIN)]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'role_id' => $this->idRole(Role::CITOYEN),
            'nom' => 'Benali',
            'prenom' => 'Sara',
            'email' => 'sara.benali@commune.dz',
            'password' => 'MotDePasse123',
            'est_actif' => true,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertNotNull(
            User::query()->where('email', 'sara.benali@commune.dz')->value('email_verified_at'),
        );
    }

    public function test_la_commande_valide_toutes_les_adresses_non_verifiees(): void
    {
        $nonVerifies = User::factory()->count(3)->unverified()->create();

        $this->artisan('utilisateurs:verifier-emails', ['--tous' => true])
            ->assertSuccessful();

        $this->assertSame(0, User::query()->whereNull('email_verified_at')->count());
        $this->assertNotNull($nonVerifies->first()->refresh()->email_verified_at);
    }

    public function test_la_commande_accepte_une_selection_par_role(): void
    {
        $agent = User::factory()->create([
            'role_id' => $this->idRole(Role::AGENT_ACCUEIL),
            'email_verified_at' => null,
        ]);
        $citoyen = User::factory()->unverified()->create();

        $this->artisan('utilisateurs:verifier-emails', ['--role' => Role::AGENT_ACCUEIL])
            ->assertSuccessful();

        $this->assertNotNull($agent->refresh()->email_verified_at);
        $this->assertNull($citoyen->refresh()->email_verified_at);
    }
}
