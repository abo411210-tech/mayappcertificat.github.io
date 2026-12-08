import { Badge } from '@/Components/UI';

export const statutsDemande = {
    brouillon: { label: 'Brouillon', color: 'gray' },
    soumise: { label: 'Soumise', color: 'blue' },
    en_verification: { label: 'En vérification', color: 'amber' },
    validee: { label: 'Validée', color: 'green' },
    rejetee: { label: 'Rejetée', color: 'red' },
    delivree: { label: 'Délivrée', color: 'indigo' },
    archivee: { label: 'Archivée', color: 'gray' },
};

export const statutsPiece = {
    en_attente: { label: 'En attente', color: 'blue' },
    conforme: { label: 'Conforme', color: 'green' },
    non_conforme: { label: 'Non conforme', color: 'red' },
};

export function StatutBadge({ statut }) {
    const meta = statutsDemande[statut] ?? { label: statut ?? '—', color: 'gray' };

    return <Badge color={meta.color}>{meta.label}</Badge>;
}

export function PieceStatutBadge({ statut }) {
    const meta = statutsPiece[statut] ?? statutsPiece.en_attente;

    return <Badge color={meta.color}>{meta.label}</Badge>;
}

export function formatDate(valeur) {
    if (!valeur) return '—';

    const date = new Date(valeur);
    if (Number.isNaN(date.getTime())) return valeur;

    return date.toLocaleDateString('fr-DZ');
}

export function formatDateHeure(valeur) {
    if (!valeur) return '—';

    const date = new Date(valeur);
    if (Number.isNaN(date.getTime())) return valeur;

    return date.toLocaleString('fr-DZ', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
}

export function valeurDateInput(valeur) {
    if (!valeur) return '';

    return String(valeur).slice(0, 10);
}

export function formatTaille(octets) {
    if (octets == null) return '—';

    const taille = Number(octets);

    if (taille < 1024) return `${taille} o`;
    if (taille < 1024 * 1024) return `${(taille / 1024).toFixed(0)} Ko`;

    return `${(taille / (1024 * 1024)).toFixed(1)} Mo`;
}
