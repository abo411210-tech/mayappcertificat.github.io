import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/Pagination';
import { Badge, Card, CardHeader, EmptyRow, Select, Toolbar } from '@/Components/UI';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

const actionLabels = {
    'user.cree': 'Création utilisateur',
    'user.modifie': 'Modification utilisateur',
    'user.supprime': 'Suppression utilisateur',
    'profil.modifie': 'Profil modifié',
    'profil.supprime': 'Profil supprimé',
    'demande.creee': 'Demande créée',
    'demande.modifiee': 'Demande modifiée',
    'demande.supprimee': 'Demande supprimée',
    'demande.consultee': 'Demande consultée',
    'demande.soumise': 'Demande soumise',
    'demande.en_verification': 'Mise en vérification',
    'demande.validee': 'Demande validée',
    'demande.rejetee': 'Demande rejetée',
    'demande.delivree': 'Demande délivrée',
    'demande.archivee': 'Demande archivée',
    'demandes.archivees': 'Archivage automatique',
    'Purger.archivees': 'Purge des archives',
    'piece.ajoutee': 'Pièce ajoutée',
    'piece.consultee': 'Pièce consultée',
    'piece.verifiee': 'Pièce vérifiée',
    'attestation.generee': "Attestation d'hébergement générée",
    'certificat.telecharge': 'Certificat téléchargé',
    'certificat.revoque': 'Certificat révoqué',
    'commune.creee': 'Création commune',
    'commune.modifiee': 'Modification commune',
    'commune.supprimee': 'Suppression commune',
    'type_piece.cree': 'Création type de pièce',
    'type_piece.modifie': 'Modification type de pièce',
    'type_piece.supprime': 'Suppression type de pièce',
};

function actionColor(action = '') {
    if (/(supprim|rejet|purger)/i.test(action)) return 'red';
    if (/(cre|ajout|valid|delivr)/i.test(action)) return 'green';
    if (/(modifi|verifi)/i.test(action)) return 'amber';
    if (/(consult|telecharg|archive)/i.test(action)) return 'blue';
    return 'gray';
}

function formaterDate(valeur) {
    if (!valeur) return '—';

    const date = new Date(valeur);
    if (Number.isNaN(date.getTime())) return valeur;

    return new Intl.DateTimeFormat('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(date);
}

export default function Index({ logs, actions = [], filtres = {} }) {
    const [action, setAction] = useState(filtres?.action ?? '');

    // Toutes les entrées du journal, indépendamment du filtre en cours.
    const total = actions.reduce((somme, entree) => somme + entree.total, 0);

    // Le filtre compare le code technique de l'action : on propose donc la liste
    // des actions réellement présentes, avec leur libellé français.
    const options = (actions.some((entree) => entree.action === action) || !action
        ? actions
        : [{ action, total: logs.total }, ...actions])
        .slice()
        .sort((a, b) =>
            (actionLabels[a.action] ?? a.action).localeCompare(actionLabels[b.action] ?? b.action, 'fr'),
        );

    const filtrer = (valeur) => {
        setAction(valeur);

        router.get(
            route('admin.audit.index'),
            valeur ? { action: valeur } : {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <AppLayout title="Journal d'audit">
            <Head title="Journal d'audit" />

            <Toolbar>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Historique des actions réalisées dans l'application (consultation réservée à l'administration).
                </p>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Traçabilité"
                    description={
                        filtres?.action
                            ? `${logs.total} entrée${logs.total > 1 ? 's' : ''} pour cette action, sur ${total} au total.`
                            : `${total} entrée${total > 1 ? 's' : ''} dans le journal.`
                    }
                    actions={
                        <Select
                            value={action}
                            onChange={(event) => filtrer(event.target.value)}
                            className="w-72"
                            aria-label="Filtrer par action"
                        >
                            <option value="">Toutes les actions ({total})</option>
                            {options.map((entree) => (
                                <option key={entree.action} value={entree.action}>
                                    {actionLabels[entree.action] ?? entree.action} ({entree.total})
                                </option>
                            ))}
                        </Select>
                    }
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3 whitespace-nowrap">Date</th>
                                <th scope="col" className="px-6 py-3">Utilisateur</th>
                                <th scope="col" className="px-6 py-3">Action</th>
                                <th scope="col" className="px-6 py-3">Cible</th>
                                <th scope="col" className="px-6 py-3">Adresse IP</th>
                                <th scope="col" className="px-6 py-3">Détails</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {logs.data.length === 0 && (
                                <EmptyRow
                                    colSpan={6}
                                    title="Aucune entrée"
                                    description={
                                        filtres?.action
                                            ? `Aucune entrée pour « ${actionLabels[filtres.action] ?? filtres.action} ».`
                                            : 'Le journal est vide pour le moment.'
                                    }
                                />
                            )}

                            {logs.data.map((log) => (
                                <tr key={log.id} className="align-top hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td className="px-6 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                        {formaterDate(log.created_at)}
                                    </td>
                                    <td className="px-6 py-4">
                                        {log.user ? (
                                            <span className="text-gray-900 dark:text-gray-100">
                                                {log.user.prenom} {log.user.nom}
                                            </span>
                                        ) : (
                                            <span className="text-gray-500 dark:text-gray-400">Système</span>
                                        )}
                                    </td>
                                    <td className="px-6 py-4">
                                        <div className="flex flex-col items-start gap-1">
                                            <Badge color={actionColor(log.action)}>
                                                {actionLabels[log.action] ?? log.action}
                                            </Badge>
                                            <code className="text-xs text-gray-500 dark:text-gray-400">{log.action}</code>
                                        </div>
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {log.cible_type ? `${log.cible_type} #${log.cible_id}` : '—'}
                                    </td>
                                    <td className="px-6 py-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                        {log.adresse_ip || '—'}
                                    </td>
                                    <td className="px-6 py-4">
                                        {log.details || log.user_agent ? (
                                            <details className="group">
                                                <summary className="cursor-pointer text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-300">
                                                    Voir
                                                </summary>
                                                <div className="mt-2 w-72 space-y-2">
                                                    {log.details && (
                                                        <pre className="max-h-48 overflow-auto rounded bg-gray-50 p-2 text-xs text-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                            {JSON.stringify(log.details, null, 2)}
                                                        </pre>
                                                    )}
                                                    {log.user_agent && (
                                                        <p className="break-words text-xs text-gray-500 dark:text-gray-400">
                                                            {log.user_agent}
                                                        </p>
                                                    )}
                                                </div>
                                            </details>
                                        ) : (
                                            <span className="text-gray-400">—</span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={logs} className="mt-4" />
        </AppLayout>
    );
}
