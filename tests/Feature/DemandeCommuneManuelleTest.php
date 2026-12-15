<?php

namespace Tests\Feature;

use App\Models\Commune;
use App\Models\Demande;
use App\Models\PieceJointe;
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

    public function test_les_quatre_documents_et_l_attestation_signee_sont_enregistres(): void
    {
        $this->actingAs($this->citoyen)
            ->post(route('citoyen.demandes.store'), $this->donnees())
            ->assertRedirect();

        $demande = Demande::firstOrFail();

        $codes = PieceJointe::query()
            ->where('demande_id', $demande->id)
            ->with('typePiece:id,code')
            ->get()
            ->pluck('typePiece.code')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            'acte_naissance',
            'attestation_hebergement',
            'cni_heberge',
            'cni_hebergeur',
            'justif_logement',
        ], $codes);

        $attestation = $demande->fresh()->attestation;
        $this->assertNotNull($attestation);
        $this->assertNotNull($attestation->signe_hebergeur_at);
        $this->assertNotNull($attestation->signe_heberge_at);
        $this->assertTrue(Storage::disk('local')->exists($attestation->signature_hebergeur_path));

        $pdf = PieceJointe::findOrFail($attestation->piece_jointe_id);
        $this->assertSame('application/pdf', $pdf->mime);
        $this->assertTrue(Storage::disk('local')->exists($pdf->chemin));

        $this->assertTrue($demande->piecesObligatoiresManquantes()->isEmpty());
    }

    public function test_chaque_document_et_les_deux_signatures_sont_obligatoires(): void
    {
        $donnees = $this->donnees();
        unset(
            $donnees['pieces'],
            $donnees['signature_hebergeur'],
            $donnees['signature_heberge'],
            $donnees['consentement_hebergeur'],
            $donnees['consentement_heberge'],
        );

        $this->actingAs($this->citoyen)
            ->post(route('citoyen.demandes.store'), $donnees)
            ->assertSessionHasErrors([
                'pieces.cni_heberge',
                'pieces.cni_hebergeur',
                'pieces.acte_naissance',
                'pieces.justif_logement',
                'signature_hebergeur',
                'signature_heberge',
                'consentement_hebergeur',
                'consentement_heberge',
            ]);

        $this->assertSame(0, Demande::count());
    }

    private function donnees(array $remplacements = []): array
    {
        return array_merge([
            'commune' => 'Oran',
            'wilaya' => 'Oran',
            'adresse_residence' => '12 rue des Oliviers',
            'date_debut_hebergement' => today()->subYear()->toDateString(),
            'observations' => 'RAS',
            'pieces' => [
                'cni_heberge' => $this->fichier('cni-heberge.pdf'),
                'cni_hebergeur' => $this->fichier('cni-hebergeur.pdf'),
                'acte_naissance' => $this->fichier('acte-naissance.pdf'),
                'justif_logement' => $this->fichier('justificatif-logement.pdf'),
            ],
            'signataire_nom' => 'Benali Karim',
            'signataire_heberge_nom' => 'Test Citoyen',
            'signature_hebergeur' => $this->signaturePng(1),
            'signature_heberge' => $this->signaturePng(2),
            'lieu_signature' => 'Oran',
            'date_signature' => today()->toDateString(),
            'lien_parente' => 'Père',
            'consentement_hebergeur' => true,
            'consentement_heberge' => true,
            'hebergeur' => $this->hebergeur(),
        ], $remplacements);
    }

    private function fichier(string $nom): UploadedFile
    {
        return UploadedFile::fake()->create($nom, 100, 'application/pdf');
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

    private function signaturePng(int $variante = 1): string
    {
        $image = imagecreatetruecolor(160, 70);
        $fond = imagecolorallocate($image, 255, 255, 255);
        $encre = imagecolorallocate($image, 17, 24, 39);
        imagefill($image, 0, 0, $fond);
        imageline($image, 10, 30 + $variante * 5, 70, 20, $encre);
        imageline($image, 70, 20, 150, 50 - $variante * 4, $encre);

        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }
}
