import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/Pagination';
import { Button, Card, CardHeader, EmptyRow, Field, Input, Select, Toolbar } from '@/Components/UI';
import { StatutBadge, formatDate } from '@/Components/DemandeUi';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ demandes, filtres = {}, statuts = [] }) {
    const [q, setQ] = useState(filtres?.q ?? '');
    const [statut, setStatut] = useState(filtres?.statut ?? '');

    const filtrer = (event) => {
        event.preventDefault();

        router.get(
            route('agent.demandes.index'),
            {
                ...(q ? { q } : {}),
                ...(statut ? { statut } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const reinitialiser = () => {
        setQ('');
        setStatut('');
        router.get(route('agent.demandes.index'), {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <AppLayout title="Demandes">
            <Head title="Demandes" />

            <Toolbar>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Demandes déposées par les citoyens de votre commune.
                </p>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Demandes à traiter"
                    description={`${demandes.total} demande${demandes.total > 1 ? 's' : ''} correspondant aux critères.`}
                    actions={
                        <form onSubmit={filtrer} className="flex flex-wrap items-end gap-2">
                            <Field label="Recherche" htmlFor="q" className="w-56">
                                <Input
                                    id="q"
                                    value={q}
                                    onChange={(event) => setQ(event.target.value)}
                                    placeholder="Référence de la demande"
                                />
                            </Field>

                            <Field label="Statut" htmlFor="statut" className="w-44">
                                <Select id="statut" value={statut} onChange={(event) => setStatut(event.target.value)}>
                                    <option value="">Tous les statuts</option>
                                    {statuts
                                        .filter((option) => option.value !== 'brouillon')
                                        .map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                </Select>
                            </Field>

                            <Button type="submit" size="sm">
                                Filtrer
                            </Button>

                            {(filtres?.q || filtres?.statut) && (
                                <Button type="button" variant="secondary" size="sm" onClick={reinitialiser}>
                                    Réinitialiser
                                </Button>
                            )}
                        </form>
                    }
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Référence</th>
                                <th scope="col" className="px-6 py-3">Demandeur</th>
                                <th scope="col" className="px-6 py-3">Commune</th>
                                <th scope="col" className="px-6 py-3">Statut</th>
                                <th scope="col" className="px-6 py-3">Soumise le</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {demandes.data.length === 0 && (
                                <EmptyRow
                                    colSpan={6}
                                    title="Aucune demande"
                                    description={
                                        filtres?.q || filtres?.statut
                                            ? 'Aucune demande ne correspond à ces critères.'
                                            : 'Aucune demande soumise pour le moment.'
                                    }
                                />
                            )}

                            {demandes.data.map((demande) => (
                                <tr key={demande.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                        {demande.reference}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {demande.demandeur
                                            ? `${demande.demandeur.prenom} ${demande.demandeur.nom}`
                                            : '—'}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {demande.commune?.nom_fr ?? '—'}
                                    </td>
                                    <td className="px-6 py-4">
                                        <StatutBadge statut={demande.statut} />
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {formatDate(demande.soumise_at)}
                                    </td>
                                    <td className="px-6 py-4">
                                        <div className="flex items-center justify-end">
                                            <Link
                                                href={route('agent.demandes.show', demande.id)}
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
