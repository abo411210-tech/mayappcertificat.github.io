const controlClass =
    'block w-full rounded-md border-gray-300 bg-white text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:placeholder-gray-400';

const buttonBase =
    'inline-flex items-center justify-center gap-1.5 rounded-md font-medium transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800';

const buttonSizes = {
    sm: 'px-2.5 py-1.5 text-xs',
    md: 'px-3.5 py-2 text-sm',
    lg: 'px-4 py-2.5 text-sm',
};

const buttonVariants = {
    primary: 'bg-indigo-600 text-white hover:bg-indigo-700 focus:ring-indigo-500',
    secondary:
        'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
    danger: 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
    dangerGhost:
        'text-red-600 hover:bg-red-50 hover:text-red-700 focus:ring-red-500 dark:text-red-400 dark:hover:bg-red-900/30 dark:hover:text-red-300',
    ghost: 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:ring-indigo-500 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white',
};

export function buttonClass(variant = 'primary', size = 'md', className = '') {
    return `${buttonBase} ${buttonSizes[size] ?? buttonSizes.md} ${buttonVariants[variant] ?? buttonVariants.primary} ${className}`;
}

export function Button({ variant = 'primary', size = 'md', className = '', type = 'button', ...props }) {
    return <button type={type} className={buttonClass(variant, size, className)} {...props} />;
}

export function Card({ className = '', children }) {
    return <div className={`overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800 ${className}`}>{children}</div>;
}

export function CardHeader({ title, description, actions }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4 dark:border-gray-700">
            <div>
                <h2 className="font-medium text-gray-800 dark:text-gray-100">{title}</h2>
                {description && <p className="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Toolbar({ className = '', children }) {
    return <div className={`mb-4 flex flex-wrap items-center justify-between gap-3 ${className}`}>{children}</div>;
}

export function Input({ className = '', ...props }) {
    return <input className={`${controlClass} ${className}`} {...props} />;
}

export function Select({ className = '', children, ...props }) {
    return (
        <select className={`${controlClass} ${className}`} {...props}>
            {children}
        </select>
    );
}

export function Textarea({ className = '', ...props }) {
    return <textarea className={`${controlClass} ${className}`} {...props} />;
}

export function Field({ label, htmlFor, error, hint, required, children, className = '' }) {
    return (
        <div className={className}>
            {label && (
                <label htmlFor={htmlFor} className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {label}
                    {required && <span className="ml-0.5 text-red-500">*</span>}
                </label>
            )}
            <div className={label ? 'mt-1' : ''}>{children}</div>
            {error ? (
                <p className="mt-1 text-sm text-red-600 dark:text-red-400">{error}</p>
            ) : (
                hint && <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{hint}</p>
            )}
        </div>
    );
}

export function Checkbox({ label, className = '', ...props }) {
    return (
        <label className={`inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300 ${className}`}>
            <input
                type="checkbox"
                className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                {...props}
            />
            {label}
        </label>
    );
}

const badgeColors = {
    gray: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-900/60 dark:text-green-200',
    red: 'bg-red-100 text-red-800 dark:bg-red-900/60 dark:text-red-200',
    amber: 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200',
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-200',
    indigo: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200',
};

export function Badge({ color = 'gray', className = '', children }) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ${badgeColors[color] ?? badgeColors.gray} ${className}`}
        >
            {children}
        </span>
    );
}

export function EmptyRow({ colSpan = 1, title = 'Aucun résultat', description }) {
    return (
        <tr>
            <td colSpan={colSpan} className="px-6 py-10 text-center">
                <p className="text-sm font-medium text-gray-600 dark:text-gray-300">{title}</p>
                {description && <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{description}</p>}
            </td>
        </tr>
    );
}

export function EmptyState({ title = 'Aucun résultat', description, action }) {
    return (
        <div className="rounded-lg border border-dashed border-gray-300 px-6 py-12 text-center dark:border-gray-600">
            <p className="text-sm font-medium text-gray-600 dark:text-gray-300">{title}</p>
            {description && <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{description}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

export function Alert({ variant = 'info', className = '', children }) {
    const colors = {
        info: 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
        warning: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
        error: 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200',
    };
    return <div className={`rounded-md border px-4 py-3 text-sm ${colors[variant] ?? colors.info} ${className}`}>{children}</div>;
}
