import AppLayout from '@/Layouts/AppLayout';
import { StatutBadge } from '@/Components/DemandeUi';
import { Head, Link, usePage } from '@inertiajs/react';

const Carte = ({ titre, valeur, couleur }) => (
    <div className="overflow-hidden rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <p className="text-sm text-gray-500 dark:text-gray-400">{titre}</p>
        <p className={`mt-2 text-3xl font-semibold ${couleur}`}>{valeur}</p>
    </div>
);

export default function Dashboard({ stats, recentes }) {
    const { auth } = usePage().props;
    const role = auth?.user?.role?.nom;

    const lienDemande = (demande) =>
        role === 'citoyen'
            ? route('citoyen.demandes.show', demande.id)
            : route('agent.demandes.show', demande.id);

    return (
        <AppLayout title="Tableau de bord">
            <Head title="Tableau de bord" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800 dark:text-gray-100">
                        Bienvenue, <strong>{auth.user.prenom} {auth.user.nom}</strong>.
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Carte titre="Total des demandes" valeur={stats.total} couleur="text-gray-900 dark:text-gray-100" />
                        <Carte titre="En attente" valeur={stats.en_attente} couleur="text-amber-600" />
                        <Carte titre="Validées" valeur={stats.validees} couleur="text-green-600" />
                        <Carte titre="Rejetées" valeur={stats.rejetees} couleur="text-red-600" />
                    </div>

                    <div className="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800">
                        <div className="border-b border-gray-200 px-6 py-4 font-medium text-gray-800 dark:border-gray-700 dark:text-gray-100">
                            Dernières demandes
                        </div>
                        <table className="min-w-full text-sm text-gray-700 dark:text-gray-200">
                            <thead className="bg-gray-50 text-left dark:bg-gray-700">
                                <tr>
                                    <th className="px-6 py-3">Référence</th>
                                    <th className="px-6 py-3">Statut</th>
                                    <th className="px-6 py-3">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentes.length === 0 && (
                                    <tr>
                                        <td colSpan="3" className="px-6 py-4 text-center text-gray-500">
                                            Aucune demande pour le moment.
                                        </td>
                                    </tr>
                                )}
                                {recentes.map((d) => (
                                    <tr key={d.id} className="border-t border-gray-100 dark:border-gray-700">
                                        <td className="px-6 py-3">
                                            <Link
                                                href={lienDemande(d)}
                                                className="font-medium text-indigo-600 hover:underline dark:text-indigo-300"
                                            >
                                                {d.reference}
                                            </Link>
                                        </td>
                                        <td className="px-6 py-3">
                                            <StatutBadge statut={d.statut} />
                                        </td>
                                        <td className="px-6 py-3">
                                            {new Date(d.created_at).toLocaleDateString('fr-DZ')}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}