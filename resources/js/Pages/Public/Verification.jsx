import { Head, Link } from '@inertiajs/react';

const formatDate = (valeur) => {
    if (!valeur) return '—';

    const date = new Date(`${valeur}T00:00:00`);

    return Number.isNaN(date.getTime()) ? valeur : date.toLocaleDateString('fr-DZ');
};

const messages = {
    valide: {
        titre: 'Certificat authentique',
        texte: "Ce certificat de résidence a bien été délivré par l'Assemblée Populaire Communale indiquée ci-dessous.",
        classes: 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200',
        icone: '✓',
    },
    revoque: {
        titre: 'Certificat révoqué',
        texte: "Ce certificat a été révoqué par l'administration. Il ne doit plus être considéré comme valable.",
        classes: 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200',
        icone: '✕',
    },
    expire: {
        titre: 'Certificat expiré',
        texte: "La période de validité de ce certificat est terminée.",
        classes: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
        icone: '!',
    },
    introuvable: {
        titre: 'Certificat introuvable',
        texte: "Aucun certificat ne correspond à ce code de vérification. Vérifiez le lien ou le QR code scanné.",
        classes: 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200',
        icone: '?',
    },
};

export default function Page({ valide, statut = 'introuvable', certificat }) {
    const etat = messages[statut] ?? messages.introuvable;

    return (
        <div className="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
            <Head title="Vérification d'un certificat" />

            <header className="border-b border-gray-100 bg-white dark:border-gray-800 dark:bg-gray-800">
                <div className="mx-auto flex max-w-3xl items-center justify-between px-4 py-4 sm:px-6">
                    <Link href="/" className="flex items-center gap-3">
                        <span className="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">
                            APC
                        </span>
                        <span className="text-sm font-semibold sm:text-base">Vérification de certificat</span>
                    </Link>

                    <Link
                        href="/"
                        className="text-sm text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white"
                    >
                        Accueil
                    </Link>
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-4 py-10 sm:px-6">
                <div className="space-y-6">
                    <div className={`flex items-start gap-3 rounded-lg border px-5 py-4 ${etat.classes}`} role="status">
                        <span
                            aria-hidden="true"
                            className="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/70 text-base font-bold dark:bg-black/20"
                        >
                            {etat.icone}
                        </span>
                        <div>
                            <p className="font-semibold">{etat.titre}</p>
                            <p className="mt-1 text-sm">{etat.texte}</p>
                        </div>
                    </div>

                    {certificat && (
                        <div className="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800">
                            <div className="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                                <h1 className="font-semibold">Informations du certificat</h1>
                            </div>

                            <dl className="divide-y divide-gray-100 dark:divide-gray-700">
                                <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                    <dt className="text-sm text-gray-500 dark:text-gray-400">Numéro</dt>
                                    <dd className="font-mono text-sm">{certificat.numero}</dd>
                                </div>
                                <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                    <dt className="text-sm text-gray-500 dark:text-gray-400">Titulaire</dt>
                                    <dd className="text-sm font-medium">{certificat.titulaire}</dd>
                                </div>
                                <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                    <dt className="text-sm text-gray-500 dark:text-gray-400">Commune</dt>
                                    <dd className="text-sm">{certificat.commune}</dd>
                                </div>
                                <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                    <dt className="text-sm text-gray-500 dark:text-gray-400">Date de délivrance</dt>
                                    <dd className="text-sm">{formatDate(certificat.date_emission)}</dd>
                                </div>
                                <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                    <dt className="text-sm text-gray-500 dark:text-gray-400">Date d'expiration</dt>
                                    <dd className="text-sm">{formatDate(certificat.date_expiration)}</dd>
                                </div>
                                {certificat.date_revocation && (
                                    <div className="flex flex-col gap-1 px-6 py-3 sm:flex-row sm:justify-between">
                                        <dt className="text-sm text-gray-500 dark:text-gray-400">Date de révocation</dt>
                                        <dd className="text-sm">{formatDate(certificat.date_revocation)}</dd>
                                    </div>
                                )}
                            </dl>
                        </div>
                    )}

                    <p className="text-center text-xs text-gray-500 dark:text-gray-400">
                        Cette page est générée automatiquement à partir du QR code présent sur le certificat.
                        <br />
                        République Algérienne Démocratique et Populaire.
                    </p>
                </div>
            </main>
        </div>
    );
}
