<?php

namespace App\Enums;

enum StatutDemande: string
{
    case Brouillon = 'brouillon';
    case Soumise = 'soumise';
    case EnVerification = 'en_verification';
    case Validee = 'validee';
    case Rejetee = 'rejetee';
    case Delivree = 'delivree';
    case Archivee = 'archivee';

    /** Transitions autorisées du workflow. */
    public function transitions(): array
    {
        return match ($this) {
            self::Brouillon => [self::Soumise],
            self::Soumise => [self::EnVerification, self::Rejetee],
            self::EnVerification => [self::Validee, self::Rejetee],
            self::Validee => [self::Delivree],
            self::Delivree, self::Rejetee => [self::Archivee],
            self::Archivee => [],
        };
    }

    public function peutAller(self $cible): bool
    {
        return in_array($cible, $this->transitions(), true);
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Soumise => 'Soumise',
            self::EnVerification => 'En vérification',
            self::Validee => 'Validée',
            self::Rejetee => 'Rejetée',
            self::Delivree => 'Délivrée',
            self::Archivee => 'Archivée',
        };
    }
}
