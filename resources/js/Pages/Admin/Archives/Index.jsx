import AppLayout from '@/Layouts/AppLayout';
import { formatDate, formatTaille } from '@/Components/DemandeUi';
import Pagination from '@/Components/Pagination';
import { Badge, Button, Card, CardHeader, EmptyRow, Field, Input, Toolbar, buttonClass } from '@/Components/UI';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ archives, filtres = {} }) {
    const [q, setQ] = useState(filtres.q ?? '');

    const filtrer = (event) => {
        event.preventDefault();
        router.get(route('admin.archives.index'), { q }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="Archives">
            <Head title="Archives" />

            <Toolbar>
                <form onSubmit={filtrer} className="flex flex-wrap items-end gap-2">
                    <Field label="Rechercher une demande" htmlFor="q" className="w-64">
                        <Input
                            id="q"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder="Référence de la demande…"
                        />
                    </Field>
                    <Button type="submit">Filtrer</Button>
                </form>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Archives des dossiers"
                    description={`${archives.total} archive${archives.total > 1 ? 's' : ''} conservée${archives.total > 1 ? 's' : ''}.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Demande</th>
                                <th scope="col" className="px-6 py-3">Commune</th>
                                <th scope="col" className="px-6 py-3">Archivée le</th>
                                <th scope="col" className="px-6 py-3">Purge prévue</th>
                                <th scope="col" className="px-6 py-3">Intégrité</th>
                                <th scope="col" className="px-6 py-3">Taille</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {archives.data.length === 0 && (
                                <EmptyRow
                                    colSpan={7}
                                    title="Aucune archive"
                                    description="Les dossiers clos sont archivés automatiquement après le délai configuré."
                                />
                            )}

                            {archives.data.map((archive) => (
                                <tr key={archive.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                        {archive.demande?.reference ?? `Demande #${archive.demande?.id ?? '—'}`}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">{archive.commune ?? '—'}</td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {formatDate(archive.archivee_at)}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {formatDate(archive.purge_prevue_le)}
                                    </td>
                                    <td className="px-6 py-4">
                                        {!archive.fichier_existe ? (
                                            <Badge color="gray">Fichier absent</Badge>
                                        ) : archive.integre ? (
                                            <Badge color="green">Intègre (SHA-256)</Badge>
                                        ) : (
                                            <Badge color="red">Altérée</Badge>
                                        )}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {formatTaille(archive.taille)}
                                    </td>
                                    <td className="px-6 py-4">
                                        <div className="flex items-center justify-end">
                                            <a
                                                href={route('admin.archives.download', archive.id)}
                                                className={buttonClass('secondary', 'sm')}
                                            >
                                                Télécharger
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={archives} className="mt-4" />
        </AppLayout>
    );
}
