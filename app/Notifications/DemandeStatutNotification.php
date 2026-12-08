<?php

namespace App\Notifications;

use App\Enums\StatutDemande;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DemandeStatutNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * On ne transporte que des valeurs simples : la file d'attente ne dépend
     * plus de l'existence en base de la demande au moment de l'exécution.
     */
    public function __construct(
        public int $demandeId,
        public string $reference,
        public StatutDemande $statut,
    ) {}

    public function via(object $notifiable): array
    {
        // Ajouter un canal SMS personnalisé (ex. passerelle locale) ici : [..., SmsChannel::class]
        return ['mail', 'database'];
    }

    private function message(): string
    {
        return match ($this->statut) {
            StatutDemande::Soumise => 'Votre demande a bien été réceptionnée.',
            StatutDemande::EnVerification => 'Votre demande est en cours de vérification.',
            StatutDemande::Validee => 'Votre demande a été validée.',
            StatutDemande::Rejetee => 'Votre demande a été rejetée. Consultez le motif dans votre espace.',
            StatutDemande::Delivree => 'Votre certificat de résidence est disponible.',
            default => 'Le statut de votre demande a changé.',
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Demande {$this->reference} — {$this->statut->libelle()}")
            ->line($this->message())
            ->action('Suivre ma demande', route('citoyen.demandes.show', $this->demandeId));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'demande_id' => $this->demandeId,
            'reference' => $this->reference,
            'statut' => $this->statut->value,
            'message' => $this->message(),
        ];
    }
}
