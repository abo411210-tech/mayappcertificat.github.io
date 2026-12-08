import { Link, usePage } from '@inertiajs/react';

export default function AppLayout({ title, children }) {
    const { auth, flash } = usePage().props;
    const role = auth?.user?.role?.nom;

    const liens = [
        { href: route('dashboard'), label: 'Tableau de bord', actif: route().current('dashboard') },
        role === 'citoyen' && {
            href: route('citoyen.demandes.index'),
            label: 'Mes demandes',
            actif: route().current('citoyen.demandes.*'),
        },
        ['agent_accueil', 'chef_service', 'signataire', 'admin'].includes(role) && {
            href: route('agent.demandes.index'),
            label: 'Demandes',
            actif: route().current('agent.demandes.*'),
        },
        role === 'admin' && {
            href: route('admin.users.index'),
            label: 'Utilisateurs',
            actif: route().current('admin.users.*'),
        },
        role === 'admin' && {
            href: route('admin.communes.index'),
            label: 'Communes',
            actif: route().current('admin.communes.*'),
        },
        role === 'admin' && {
            href: route('admin.type-pieces.index'),
            label: 'Types de pièces',
            actif: route().current('admin.type-pieces.*'),
        },
        role === 'admin' && {
            href: route('admin.certificats.index'),
            label: 'Certificats',
            actif: route().current('admin.certificats.*'),
        },
        role === 'admin' && {
            href: route('admin.archives.index'),
            label: 'Archives',
            actif: route().current('admin.archives.*'),
        },
        role === 'admin' && {
            href: route('admin.audit.index'),
            label: 'Journal d’audit',
            actif: route().current('admin.audit.*'),
        },
        {
            href: route('profile.edit'),
            label: 'Mon profil',
            actif: route().current('profile.*'),
        },
    ].filter(Boolean);

    return (
        <div className="min-h-screen bg-gray-50 dark:bg-gray-900 dark:text-gray-100">
            <header className="bg-white shadow dark:bg-gray-800">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-3">
                    <Link href={route('dashboard')} className="font-bold">
                        APC – Certificats de résidence
                    </Link>

                    <div className="flex items-center gap-4 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">
                            {auth?.user?.prenom} {auth?.user?.nom}
                        </span>
                        <Link href={route('logout')} method="post" as="button" className="text-red-600 hover:underline">
                            Déconnexion
                        </Link>
                    </div>
                </div>

                <nav className="border-t border-gray-100 dark:border-gray-700">
                    <div className="mx-auto flex max-w-7xl flex-wrap gap-1 px-6">
                        {liens.map((lien) => (
                            <Link
                                key={lien.href}
                                href={lien.href}
                                className={
                                    'border-b-2 px-3 py-2 text-sm font-medium transition ' +
                                    (lien.actif
                                        ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300'
                                        : 'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white')
                                }
                            >
                                {lien.label}
                            </Link>
                        ))}
                    </div>
                </nav>
            </header>

            {flash?.success && (
                <div className="bg-green-100 p-3 text-center text-sm text-green-800 dark:bg-green-900 dark:text-green-100">
                    {flash.success}
                </div>
            )}

            {flash?.error && (
                <div className="bg-red-100 p-3 text-center text-sm text-red-800 dark:bg-red-900 dark:text-red-100">
                    {flash.error}
                </div>
            )}

            <main className="mx-auto max-w-6xl p-6">
                {title && <h1 className="mb-4 text-2xl font-semibold">{title}</h1>}
                {children}
            </main>
        </div>
    );
}
