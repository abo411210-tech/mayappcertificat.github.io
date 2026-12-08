<?php

namespace Tests\Feature;

use App\Models\Certificat;
use App\Models\Commune;
use App\Models\Demande;
use App\Models\Hebergeur;
use App\Models\PieceJointe;
use App\Models\Role;
use App\Models\TypePiece;
use App\Models\User;
use App\Services\CachetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SignatureElectroniqueTest extends TestCase
{
    use RefreshDatabase;

    private Commune $commune;

    private User $citoyen;

    private User $signataire;

    private TypePiece $typeAttestation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $roleCitoyen = Role::create(['nom' => Role::CITOYEN, 'description' => 'Citoyen']);
        $roleSignataire = Role::create(['nom' => Role::SIGNATAIRE, 'description' => 'Signataire']);

        $this->commune = Commune::create([
            'code' => '35001', 'nom_fr' => 'Isser', 'nom_ar' => 'يسر',
            'wilaya' => 'Boumerdès', 'daira' => 'Isser',
        ]);

        $this->citoyen = $this->utilisateur($roleCitoyen, 'citoyen@test.dz');
        $this->signataire = $this->utilisateur($roleSignataire, 'signataire@test.dz');

        $this->typeAttestation = TypePiece::create([
            'code' => 'attestation_hebergement',
            'libelle' => 'Attestation d\'hébergement signée',
            'concerne' => TypePiece::CONCERNE_HEBERGEUR,
            'obligatoire' => true,
            'est_actif' => true,
        ]);
    }

    public function test_les_deux_signatures_sont_exigees_pour_l_attestation(): void
    {
        $demande = $this->demande('DR-2026-000001');

        $reponse = $this->actingAs($this->citoyen)->post(route('citoyen.attestation.store', $demande), [
            'signataire_nom' => 'Benali Karim',
            'signataire_heberge_nom' => 'Test Citoyen',
            'lieu_signature' => 'Isser',
            'date_signature' => today()->toDateString(),
            'consentement_hebergeur' => true,
            'consentement_heberge' => true,
        ]);

        $reponse->assertSessionHasErrors(['signature_hebergeur', 'signature_heberge']);
        $this->assertDatabaseCount('attestations', 0);
    }

    public function test_l_attestation_est_generee_avec_les_deux_signatures(): void
    {
        $demande = $this->demande('DR-2026-000002');
        $signatureHebergeur = $this->signaturePng(1);
        $signatureHeberge = $this->signaturePng(2);

        $reponse = $this->actingAs($this->citoyen)->post(route('citoyen.attestation.store', $demande), [
            'signataire_nom' => 'Benali Karim',
            'signataire_heberge_nom' => 'Test Citoyen',
            'signature_hebergeur' => $signatureHebergeur,
            'signature_heberge' => $signatureHeberge,
            'lieu_signature' => 'Isser',
            'date_signature' => today()->toDateString(),
            'lien_parente' => 'Frère',
            'consentement_hebergeur' => true,
            'consentement_heberge' => true,
        ]);

        $reponse->assertRedirect();

        $attestation = $demande->fresh()->attestation;
        $this->assertNotNull($attestation);
        $this->assertNotNull($attestation->signe_hebergeur_at);
        $this->assertNotNull($attestation->signe_heberge_at);
        $this->assertTrue(Storage::disk('local')->exists($attestation->signature_hebergeur_path));
        $this->assertTrue(Storage::disk('local')->exists($attestation->signature_heberge_path));

        $piece = PieceJointe::findOrFail($attestation->piece_jointe_id);
        $this->assertSame($this->typeAttestation->id, $piece->type_piece_id);
        $this->assertTrue(Storage::disk('local')->exists($piece->chemin));

        $pdf = Storage::disk('local')->get($piece->chemin);
        $this->assertGreaterThanOrEqual(2, preg_match_all('#/Subtype\s*/Image#', $pdf));
    }

    public function test_le_certificat_porte_la_signature_du_signataire_delegue(): void
    {
        $demande = $this->demande('DR-2026-000003', 'validee');
        $signature = $this->signaturePng();

        $reponse = $this->actingAs($this->signataire)->post(
            route('agent.demandes.delivrer', $demande),
            ['signature' => $signature],
        );

        $reponse->assertRedirect();

        $this->assertNotNull($this->signataire->fresh()->signature_path);
        $this->assertTrue(Storage::disk('local')->exists($this->signataire->signature_path));

        $certificat = Certificat::where('demande_id', $demande->id)->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($certificat->chemin_pdf));

        $pdf = Storage::disk('local')->get($certificat->chemin_pdf);
        // QR code de vérification, signature électronique et cachet de l'APC.
        $this->assertGreaterThanOrEqual(4, preg_match_all('#/Subtype\s*/Image#', $pdf));

        $html = view('certificats.pdf', [
            'demande' => $demande->fresh(['demandeur', 'hebergeur', 'commune']),
            'numero' => $certificat->numero,
            'qr' => '',
            'signataire' => $this->signataire->fresh(),
            'signature' => base64_encode(Storage::disk('local')->get($this->signataire->signature_path)),
            'cachet' => app(CachetService::class)->base64($this->commune),
            'date' => now(),
        ])->render();

        $this->assertStringContainsString("Le Président de l'Assemblée Populaire Communale", $html);
        $this->assertStringContainsString("Cachet de l'Assemblée Populaire Communale", $html);
    }

    public function test_le_cachet_apc_est_une_image_png_valide(): void
    {
        $png = app(CachetService::class)->generer($this->commune);
        $image = getimagesizefromstring($png);

        $this->assertNotFalse($image);
        $this->assertSame(IMAGETYPE_PNG, $image[2]);
    }

    public function test_l_url_des_qr_codes_peut_pointer_vers_une_adresse_publique(): void
    {
        config(['certificats.url_verification' => 'https://certificats.exemple.dz/']);

        $this->assertSame(
            'https://certificats.exemple.dz/verification/ABC123',
            Certificat::urlVerification('ABC123'),
        );

        config(['certificats.url_verification' => null]);

        $this->assertSame(route('certificats.verifier', 'ABC123'), Certificat::urlVerification('ABC123'));
    }

    public function test_la_commande_regenere_les_certificats_par_commune(): void
    {
        $demande = $this->demande('DR-2026-000004', 'validee');

        $this->actingAs($this->signataire)->post(
            route('agent.demandes.delivrer', $demande),
            ['signature' => $this->signaturePng()],
        );

        $certificat = Certificat::where('demande_id', $demande->id)->firstOrFail();
        Storage::disk('local')->put($certificat->chemin_pdf, '%PDF-1.4 document altéré');

        $this->artisan('certificats:regenerer', ['--commune' => $this->commune->code])
            ->assertExitCode(0);

        $pdf = Storage::disk('local')->get($certificat->chemin_pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThanOrEqual(4, preg_match_all('#/Subtype\s*/Image#', $pdf));
    }

    private function utilisateur(Role $role, string $email): User
    {
        $user = User::create([
            'role_id' => $role->id,
            'commune_id' => $this->commune->id,
            'nom' => 'Test',
            'prenom' => ucfirst($role->nom),
            'email' => $email,
            'password' => 'password',
            'est_actif' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function demande(string $reference, string $statut = 'brouillon'): Demande
    {
        $demande = Demande::create([
            'reference' => $reference,
            'user_id' => $this->citoyen->id,
            'commune_id' => $this->commune->id,
            'statut' => $statut,
            'adresse_residence' => '05 rue Zighoud Youcef, Isser',
            'date_debut_hebergement' => today()->subMonth(),
            'observations' => 'Demande de test.',
            'soumise_at' => $statut === 'brouillon' ? null : now(),
        ]);

        Hebergeur::create([
            'demande_id' => $demande->id,
            'nom' => 'Benali',
            'prenom' => 'Karim',
            'date_naissance' => '1970-01-01',
            'lieu_naissance' => 'Isser',
            'nin' => '109876543210123456',
            'num_piece_identite' => 'AB123456',
            'date_delivrance_piece' => '2015-05-05',
            'autorite_delivrance' => 'Isser',
            'adresse' => '20 rue des Oliviers, Isser',
            'telephone' => '0550000000',
            'lien_parente' => 'Frère',
        ]);

        return $demande;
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
        $binaire = ob_get_clean();

        return 'data:image/png;base64,'.base64_encode($binaire);
    }
}
