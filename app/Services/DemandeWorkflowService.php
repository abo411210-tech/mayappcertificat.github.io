<?php

namespace App\Services;

use App\Enums\StatutDemande;
use App\Models\Decision;
use App\Models\Demande;
use App\Models\User;
use App\Notifications\DemandeStatutNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DemandeWorkflowService
{
    public function transition(Demande $demande, StatutDemande $cible, User $acteur, ?string $commentaire = null): Demande
    {
        $actuel = $demande->statut;

        if (! $actuel->peutAller($cible)) {
            throw ValidationException::withMessages([
                'statut' => "Transition impossible : {$actuel->libelle()} → {$cible->libelle()}.",
            ]);
        }

        return DB::transaction(function () use ($demande, $cible, $acteur, $commentaire, $actuel) {
            $demande->statut = $cible;

            if ($cible === StatutDemande::Soumise) {
                $demande->soumise_at = now();
            }
            if (in_array($cible, [StatutDemande::Validee, StatutDemande::Rejetee, StatutDemande::Delivree], true)) {
                $demande->traitee_at = now();
            }
            if ($acteur->estAgent()) {
                $demande->agent_id = $acteur->id;
            }
            $demande->save();

            $demande->historique()->create([
                'user_id' => $acteur->id,
                'ancien_statut' => $actuel->value,
                'nouveau_statut' => $cible->value,
                'commentaire' => $commentaire ? mb_substr($commentaire, 0, 255) : null,
            ]);

            AuditService::log('demande.'.$cible->value, $demande, ['de' => $actuel->value]);

            // Notifications : soumise (réceptionnée), en_verification, validee, rejetee
            $demande->demandeur->notify(new DemandeStatutNotification(
                $demande->id,
                $demande->reference,
                $cible,
            ));

            return $demande;
        });
    }

    public function decider(Demande $demande, User $agent, string $decision, string $motif): Demande
    {
        Decision::create([
            'demande_id' => $demande->id,
            'agent_id' => $agent->id,
            'decision' => $decision,
            'motif' => $motif,
        ]);

        return $this->transition(
            $demande,
            $decision === 'validee' ? StatutDemande::Validee : StatutDemande::Rejetee,
            $agent,
            $motif
        );
    }
}
