<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Notifications\DemandeStatutNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Tests\TestCase;

class NotificationDemandeTest extends TestCase
{
    public function test_la_notification_ne_depend_pas_du_modele_demande(): void
    {
        $notification = new DemandeStatutNotification(42, 'DR-2026-000042', StatutDemande::Soumise);

        // La file d'attente sérialise la notification : elle doit rester
        // exploitable même si la demande n'existe plus en base.
        $restauree = unserialize(serialize($notification));

        $this->assertSame(42, $restauree->demandeId);
        $this->assertSame('DR-2026-000042', $restauree->reference);
        $this->assertSame(StatutDemande::Soumise, $restauree->statut);
    }

    public function test_le_lien_de_suivi_utilise_l_identifiant_de_la_demande(): void
    {
        $notification = new DemandeStatutNotification(42, 'DR-2026-000042', StatutDemande::Validee);

        $mail = $notification->toMail(new AnonymousNotifiable);

        $this->assertStringContainsString('DR-2026-000042', $mail->subject);
        $this->assertSame(route('citoyen.demandes.show', 42), $mail->actionUrl);
    }
}
