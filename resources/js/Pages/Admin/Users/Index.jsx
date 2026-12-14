import AppLayout from '@/Layouts/AppLayout';
import ConfirmButton from '@/Components/ConfirmButton';
import Pagination from '@/Components/Pagination';
import { Badge, Card, CardHeader, EmptyRow, Toolbar, buttonClass } from '@/Components/UI';
import { Head, Link, router, usePage } from '@inertiajs/react';

const roleMeta = {
    citoyen: { label: 'Citoyen', color: 'blue' },
    agent_accueil: { label: "Agent d'accueil", color: 'indigo' },
    chef_service: { label: 'Chef de service', color: 'amber' },
    signataire: { label: 'Signataire', color: 'green' },
    admin: { label: 'Administrateur', color: 'red' },
};

function initiales(user) {
    return `${user.prenom?.[0] ?? ''}${user.nom?.[0] ?? ''}`.toUpperCase();
}

export default function Index({ users }) {
    const { auth } = usePage().props;

    const supprimer = (user) => {
        if (user.id === auth?.user?.id) return;

        router.delete(route('admin.users.destroy', user.id), { preserveScroll: true });
    };

    return (
        <AppLayout title="Utilisateurs">
            <Head title="Utilisateurs" />

            <Toolbar>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Gestion des comptes et des rôles de l'application.
                </p>
                <Link href={route('admin.users.create')} className={buttonClass('primary')}>
                    <span aria-hidden="true">+</span> Nouvel utilisateur
                </Link>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Comptes utilisateurs"
                    description={`${users.total} utilisateur${users.total > 1 ? 's' : ''} enregistré${users.total > 1 ? 's' : ''}.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Utilisateur</th>
                                <th scope="col" className="px-6 py-3">Rôle</th>
                                <th scope="col" className="px-6 py-3">Commune</th>
                                <th scope="col" className="px-6 py-3">Statut</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {users.data.length === 0 && (
                                <EmptyRow
                                    colSpan={5}
                                    title="Aucun utilisateur"
                                    description="Créez un premier compte pour commencer."
                                />
                            )}

                            {users.data.map((user) => {
                                const role = roleMeta[user.role?.nom] ?? { label: user.role?.nom ?? '—', color: 'gray' };
                                const estMoi = user.id === auth?.user?.id;

                                return (
                                    <tr key={user.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                        <td className="px-6 py-4">
                                            <div className="flex items-center gap-3">
                                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-200">
                                                    {initiales(user)}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="font-medium text-gray-900 dark:text-gray-100">
                                                        {user.prenom} {user.nom}
                                                        {estMoi && (
                                                            <span className="ml-2 text-xs font-normal text-gray-400">(vous)</span>
                                                        )}
                                                    </p>
                                                    <p className="truncate text-xs text-gray-500 dark:text-gray-400">{user.email}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4">
                                            <Badge color={role.color}>{role.label}</Badge>
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {user.commune?.nom_fr ?? '—'}
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex flex-wrap items-center gap-2">
                                                {user.est_actif ? (
                                                    <Badge color="green">Actif</Badge>
                                                ) : (
                                                    <Badge color="red">Désactivé</Badge>
                                                )}
                                                {user.email_verified_at ? (
                                                    <Badge color="green">E-mail vérifié</Badge>
                                                ) : (
                                                    <Badge color="amber">E-mail non vérifié</Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex items-center justify-end gap-2">
                                                {!user.email_verified_at && (
                                                    <button
                                                        type="button"
                                                        className={buttonClass('secondary', 'sm')}
                                                        onClick={() =>
                                                            router.post(
                                                                route('admin.users.verifier-email', user.id),
                                                                {},
                                                                { preserveScroll: true },
                                                            )
                                                        }
                                                    >
                                                        Valider l'e-mail
                                                    </button>
                                                )}
                                                <Link
                                                    href={route('admin.users.edit', user.id)}
                                                    className={buttonClass('secondary', 'sm')}
                                                >
                                                    Modifier
                                                </Link>
                                                <ConfirmButton
                                                    variant="dangerGhost"
                                                    actionVariant="danger"
                                                    size="sm"
                                                    disabled={estMoi}
                                                    title="Supprimer l'utilisateur"
                                                    message={`Supprimer définitivement le compte de ${user.prenom} ${user.nom} ? Cette action est irréversible.`}
                                                    confirmLabel="Supprimer"
                                                    onConfirm={() => supprimer(user)}
                                                >
                                                    Supprimer
                                                </ConfirmButton>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={users} className="mt-4" />
        </AppLayout>
    );
}
