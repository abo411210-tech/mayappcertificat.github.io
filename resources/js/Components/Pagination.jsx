import { Link } from '@inertiajs/react';

function labelFor(link) {
    if (link.label.includes('Previous')) return 'Précédent';
    if (link.label.includes('Next')) return 'Suivant';
    return link.label;
}

export default function Pagination({ paginator, className = '' }) {
    if (!paginator) return null;

    const { data = [], links = [], from, to, total } = paginator;
    const hasMultiplePages = (paginator.last_page ?? 1) > 1;

    // Les listes affichent déjà leur propre état vide : inutile d'ajouter un compteur.
    if (total === 0) return null;

    return (
        <div className={`flex flex-wrap items-center justify-between gap-3 ${className}`}>
            <p className="text-sm text-gray-500 dark:text-gray-400">
                Affichage de <strong>{from ?? 0}</strong> à <strong>{to ?? 0}</strong> sur{' '}
                <strong>{total}</strong> résultat{total > 1 ? 's' : ''}.
            </p>

            {hasMultiplePages && (
                <nav className="inline-flex flex-wrap items-center gap-1" aria-label="Pagination">
                    {links.map((link, index) => {
                        const label = labelFor(link);

                        if (!link.url) {
                            return (
                                <span
                                    key={index}
                                    className="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-sm text-gray-400 dark:border-gray-700 dark:text-gray-500"
                                    aria-disabled="true"
                                >
                                    {label}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={index}
                                href={link.url}
                                preserveScroll
                                preserveState
                                className={
                                    'inline-flex items-center rounded-md border px-3 py-1.5 text-sm transition ' +
                                    (link.active
                                        ? 'border-indigo-600 bg-indigo-600 font-medium text-white'
                                        : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700')
                                }
                                aria-current={link.active ? 'page' : undefined}
                            >
                                {label}
                            </Link>
                        );
                    })}
                </nav>
            )}

            {!hasMultiplePages && data.length > 0 && <span className="text-xs text-gray-400">Page 1 sur 1</span>}
        </div>
    );
}
