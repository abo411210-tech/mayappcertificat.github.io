<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\Certificat;
use App\Models\Commune;
use App\Models\Demande;
use App\Models\Hebergeur;
use App\Models\JournalAudit;
use App\Models\PieceJointe;
use App\Models\Role;
use App\Models\TypePiece;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PageAuditTest extends TestCase
{
    use RefreshDatabase;

    private array $roles = [];

    private Commune $commune;

    private Commune $autreCommune;

    private User $citoyen;

    private User $agent;

    private User $chef;

    private User $signataire;

    private User $admin;

    private Demande $brouillon;

    private Demande $soumise;

    private Demande $verification;

    private Demande $validee;

    private Demande $rejetee;

    private Demande $delivree;

    private Demande $archivee;

    private TypePiece $typePiece;

    private Certificat $certificat;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([Role::CITOYEN, Role::AGENT_ACCUEIL, Role::CHEF_SERVICE, Role::SIGNATAIRE, Role::ADMIN] as $nom) {
            $this->roles[$nom] = Role::create(['nom' => $nom, 'description' => $nom]);
        }

        $this->commune = Commune::create([
            'code' => 'ALG-01', 'nom_fr' => 'Alger', 'nom_ar' => 'الجزائر',
            'wilaya' => 'Alger', 'daira' => 'Sidi M\'Hamed',
        ]);
        $this->autreCommune = Commune::create([
            'code' => 'ALG-02', 'nom_fr' => 'Oran', 'wilaya' => 'Oran',
        ]);

        $this->citoyen = $this->utilisateur(Role::CITOYEN, 'citoyen@test.dz', $this->commune);
        $this->agent = $this->utilisateur(Role::AGENT_ACCUEIL, 'agent@test.dz', $this->commune);
        $this->chef = $this->utilisateur(Role::CHEF_SERVICE, 'chef@test.dz', $this->commune);
        $this->signataire = $this->utilisateur(Role::SIGNATAIRE, 'signataire@test.dz', $this->commune);
        $this->admin = $this->utilisateur(Role::ADMIN, 'admin@test.dz', null);

        $this->typePiece = TypePiece::create([
            'code' => 'CNI', 'libelle' => 'Carte nationale d\'identité',
            'concerne' => 'heberge', 'obligatoire' => true, 'est_actif' => true,
        ]);
        TypePiece::create([
            'code' => 'JUSTIF', 'libelle' => 'Justificatif de domicile',
            'concerne' => 'logement', 'obligatoire' => false, 'est_actif' => false,
        ]);

        $this->brouillon = $this->demande('DR-2026-000001', 'brouillon');
        $this->soumise = $this->demande('DR-2026-000002', 'soumise');
        $this->verification = $this->demande('DR-2026-000003', 'en_verification');
        $this->validee = $this->demande('DR-2026-000004', 'validee');
        $this->rejetee = $this->demande('DR-2026-000005', 'rejetee');
        $this->delivree = $this->demande('DR-2026-000006', 'delivree');
        $this->archivee = $this->demande('DR-2026-000007', 'archivee');

        PieceJointe::create([
            'demande_id' => $this->soumise->id,
            'type_piece_id' => $this->typePiece->id,
            'nom_original' => 'cni.pdf', 'chemin' => 'pieces/cni.pdf',
            'mime' => 'application/pdf', 'taille' => 1024,
            'hash_sha256' => str_repeat('a', 64), 'statut_verification' => 'conforme',
        ]);

        foreach ([$this->soumise, $this->verification, $this->validee, $this->rejetee, $this->delivree, $this->archivee] as $demande) {
            $demande->historique()->create([
                'user_id' => $this->citoyen->id,
                'ancien_statut' => null,
                'nouveau_statut' => 'soumise',
                'commentaire' => 'Dépôt du dossier',
            ]);
        }

        $this->rejetee->decisions()->create([
            'agent_id' => $this->chef->id, 'decision' => 'rejetee',
            'motif' => 'Pièce justificative illisible.',
        ]);
        $this->validee->decisions()->create([
            'agent_id' => $this->chef->id, 'decision' => 'validee',
            'motif' => 'Dossier complet et conforme.',
        ]);

        $this->certificat = Certificat::create([
            'demande_id' => $this->delivree->id,
            'numero' => 'CR-2026-000001',
            'code_verification' => str_repeat('b', 32),
            'date_emission' => today(),
            'date_expiration' => today()->addYear(),
            'chemin_pdf' => 'certificats/CR-2026-000001.pdf',
            'emis_par' => $this->signataire->id,
        ]);

        Certificat::create([
            'demande_id' => $this->archivee->id,
            'numero' => 'CR-2026-000002',
            'code_verification' => str_repeat('c', 32),
            'date_emission' => today()->subYears(2),
            'date_expiration' => today()->subYear(),
            'chemin_pdf' => 'certificats/CR-2026-000002.pdf',
            'emis_par' => $this->signataire->id,
            'revoque_at' => now(),
            'motif_revocation' => 'Certificat remplacé par une nouvelle décision.',
        ]);

        Archive::create([
            'demande_id' => $this->archivee->id,
            'chemin_archive' => 'archives/DR-2026-000007.json',
            'hash_sha256' => str_repeat('d', 64),
            'archivee_at' => now(),
            'purge_prevue_le' => today()->addYears(5),
        ]);

        JournalAudit::create([
            'user_id' => $this->admin->id,
            'action' => 'demande.creee',
            'cible_type' => Demande::class,
            'cible_id' => $this->soumise->id,
            'adresse_ip' => '127.0.0.1',
            'details' => ['reference' => 'DR-2026-000002'],
        ]);
    }

    private function utilisateur(string $role, string $email, ?Commune $commune): User
    {
        $user = User::create([
            'role_id' => $this->roles[$role]->id,
            'commune_id' => $commune?->id,
            'nom' => ucfirst(str_replace('_', '', $role)),
            'prenom' => 'Test',
            'email' => $email,
            'password' => 'password',
            'est_actif' => true,
        ]);

        // `email_verified_at` n'est pas dans $fillable : on le force après création.
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function demande(string $reference, string $statut): Demande
    {
        $demande = Demande::create([
            'reference' => $reference,
            'user_id' => $this->citoyen->id,
            'commune_id' => $this->commune->id,
            'statut' => $statut,
            'adresse_residence' => '12 rue des Oliviers, Alger',
            'date_debut_hebergement' => today()->subYear(),
            'observations' => 'Demande de test.',
            'soumise_at' => $statut === 'brouillon' ? null : now(),
        ]);

        Hebergeur::create([
            'demande_id' => $demande->id,
            'nom' => 'Benali', 'prenom' => 'Karim',
            'date_naissance' => '1970-01-01', 'lieu_naissance' => 'Alger',
            'nin' => '109876543210123456',
            'num_piece_identite' => 'AB123456',
            'date_delivrance_piece' => '2015-05-05',
            'autorite_delivrance' => 'APC d\'Alger',
            'adresse' => '12 rue des Oliviers, Alger',
            'telephone' => '0550123456',
            'lien_parente' => 'Père',
        ]);

        return $demande;
    }

    public function test_pages_publiques(): void
    {
        $this->get('/')->assertOk();

        $this->get(route('certificats.verifier', $this->certificat->code_verification))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Verification')
                ->where('statut', 'valide')
                ->where('valide', true)
                ->has('certificat')
            );

        $this->get(route('certificats.verifier', 'code-inexistant'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Verification')
                ->where('statut', 'introuvable')
                ->where('valide', false)
            );
    }

    public function test_pages_citoyen(): void
    {
        $this->actingAs($this->citoyen);

        foreach ([$this->brouillon, $this->soumise, $this->validee, $this->rejetee, $this->delivree] as $demande) {
            $this->get(route('citoyen.demandes.show', $demande))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Citoyen/Demandes/Show')
                    ->has('demande')
                    ->has('demande.hebergeur')
                    ->has('demande.commune')
                    ->has('demande.pieces_jointes')
                    ->has('demande.historique')
                    ->has('typesPieces')
                );
        }

        $this->get(route('citoyen.demandes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citoyen/Demandes/Index')
                ->has('demandes.data')
            );

        $this->get(route('citoyen.demandes.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citoyen/Demandes/Create')
                ->has('communes')
            );

        $this->get(route('citoyen.demandes.edit', $this->brouillon))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citoyen/Demandes/Edit')
                ->has('demande.hebergeur')
                ->has('communes')
            );

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats.total')
                ->has('stats.en_attente')
                ->has('stats.validees')
                ->has('stats.rejetees')
                ->has('recentes')
            );

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_pages_agent(): void
    {
        foreach ([$this->agent, $this->chef, $this->signataire] as $utilisateur) {
            $this->actingAs($utilisateur);

            $this->get(route('agent.demandes.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Agent/Demandes/Index')
                    ->has('demandes.data')
                    ->has('filtres')
                    ->has('statuts')
                );

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));

            foreach ([$this->soumise, $this->verification, $this->validee, $this->rejetee, $this->delivree] as $demande) {
                $this->get(route('agent.demandes.show', $demande))
                    ->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Agent/Demandes/Show')
                        ->has('demande.demandeur')
                        ->has('demande.hebergeur')
                        ->has('demande.pieces_jointes')
                        ->has('demande.decisions')
                        ->has('demande.historique')
                    );
            }
        }
    }

    public function test_pages_admin(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data')
            );

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Form')
                ->has('roles')
                ->has('communes')
            );

        $this->get(route('admin.users.edit', $this->agent))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Form')
                ->where('user.id', $this->agent->id)
                ->has('roles')
                ->has('communes')
            );

        $this->get(route('admin.communes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Communes/Index')
                ->has('communes.data')
            );

        $this->get(route('admin.communes.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Communes/Index')
                ->where('creation', true)
                ->has('communes.data')
            );

        $this->get(route('admin.communes.edit', $this->commune))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Communes/Index')
                ->where('edition.id', $this->commune->id)
                ->has('communes.data')
            );

        $this->get(route('admin.type-pieces.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TypePieces/Index')
                ->has('types')
            );

        $this->get(route('admin.type-pieces.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TypePieces/Index')
                ->where('creation', true)
            );

        $this->get(route('admin.type-pieces.edit', $this->typePiece))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TypePieces/Index')
                ->where('edition.id', $this->typePiece->id)
            );

        $this->get(route('admin.certificats.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Certificats/Index')
                ->has('certificats.data', 2)
                ->has('certificats.data.0.numero')
                ->has('certificats.data.0.statut')
                ->has('filtres')
            );

        $this->get(route('admin.certificats.index', ['statut' => 'revoque']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('certificats.data', 1)
                ->where('certificats.data.0.statut', 'revoque')
            );

        $this->get(route('admin.archives.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Archives/Index')
                ->has('archives.data', 1)
                ->has('archives.data.0.fichier_existe')
                ->has('archives.data.0.integre')
            );

        $this->get(route('admin.audit.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Audit/Index')
                ->has('logs.data')
                ->has('actions')
                ->where('filtres.action', null)
            );

        $this->get(route('admin.audit.index', ['action' => 'demande.creee']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('filtres.action', 'demande.creee')
                ->where('actions.0.action', 'demande.creee')
                ->where('actions.0.total', 1)
            );

        $this->get(route('agent.demandes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Agent/Demandes/Index'));

        $this->get(route('agent.demandes.show', $this->archivee))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Agent/Demandes/Show')
                ->has('demande.certificat')
            );

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_pages_interdites_aux_mauvais_roles(): void
    {
        $this->actingAs($this->citoyen)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($this->citoyen)->get(route('agent.demandes.index'))->assertForbidden();

        $this->actingAs($this->agent)->get(route('admin.archives.index'))->assertForbidden();

        $this->actingAs($this->agent)->get(route('citoyen.demandes.index'))->assertForbidden();

        $this->actingAs($this->citoyen)
            ->get(route('citoyen.demandes.show', $this->demandeAutreCitoyen()))
            ->assertForbidden();
    }

    private function demandeAutreCitoyen(): Demande
    {
        $autre = $this->utilisateur(Role::CITOYEN, 'autre@test.dz', $this->commune);

        return Demande::create([
            'reference' => 'DR-2026-000099',
            'user_id' => $autre->id,
            'commune_id' => $this->commune->id,
            'statut' => 'soumise',
            'adresse_residence' => '1 rue de test',
            'date_debut_hebergement' => today(),
        ]);
    }
}
