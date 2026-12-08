import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/Pagination';
import { Card, CardHeader, EmptyRow, Toolbar } from '@/Components/UI';
import { StatutBadge, formatDate } from '@/Components/DemandeUi';
import { Head, Link } from '@inertiajs/react';

export default function Index({ demandes }) {
    const aucune = demandes.data.length === 0;

    return (
        <AppLayout title="Mes demandes">
            <Head title="Mes demandes" />

            <Toolbar>
                <div>
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                        Retrouvez ici toutes vos demandes de certificat de résidence.
                    </p>
                </div>
                <Link
                    href={route('citoyen.demandes.create')}
                    className="inline-flex items-center justify-center gap-1.5 rounded-md bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                >
                    <span aria-hidden="true">+</span> Nouvelle demande
                </Link>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Mes demandes"
                    description={`${demandes.total} demande${demandes.total > 1 ? 's' : ''} au total.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Référence</th>
                                <th scope="col" className="px-6 py-3">Commune</th>
                                <th scope="col" className="px-6 py-3">Statut</th>
                                <th scope="col" className="px-6 py-3">Créée le</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {aucune && (
                                <EmptyRow
                                    colSpan={5}
                                    title="Aucune demande"
                                    description="Déposez votre première demande de certificat de résidence."
                                />
                            )}

                            {demandes.data.map((demande) => (
                                <tr key={demande.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                        {demande.reference}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {demande.commune?.nom_fr ?? '—'}
                                    </td>
                                    <td className="px-6 py-4">
                                        <StatutBadge statut={demande.statut} />
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {formatDate(demande.created_at)}
                                    </td>
                                    <td className="px-6 py-4">
                                        <div className="flex items-center justify-end">
                                            <Link
                                                href={route('citoyen.demandes.show', demande.id)}
                                                className="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                            >
                                                Consulter
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={demandes} className="mt-4" />
        </AppLayout>
    );
}
