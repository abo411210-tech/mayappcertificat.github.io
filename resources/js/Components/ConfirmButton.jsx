import { useState } from 'react';
import Modal from '@/Components/Modal';
import { Button } from '@/Components/UI';

export default function ConfirmButton({
    children,
    title,
    message,
    confirmLabel = 'Confirmer',
    cancelLabel = 'Annuler',
    variant = 'primary',
    actionVariant = 'danger',
    size = 'md',
    className = '',
    disabled = false,
    onConfirm,
}) {
    const [ouvert, setOuvert] = useState(false);

    const confirmer = () => {
        setOuvert(false);
        onConfirm?.();
    };

    return (
        <>
            <Button
                variant={variant}
                size={size}
                className={className}
                disabled={disabled}
                onClick={() => setOuvert(true)}
            >
                {children}
            </Button>

            <Modal
                open={ouvert}
                onClose={() => setOuvert(false)}
                title={title}
                maxWidth="max-w-md"
                footer={
                    <>
                        <Button variant="secondary" onClick={() => setOuvert(false)}>
                            {cancelLabel}
                        </Button>
                        <Button variant={actionVariant} onClick={confirmer}>
                            {confirmLabel}
                        </Button>
                    </>
                }
            >
                <p className="text-sm text-gray-600 dark:text-gray-300">{message}</p>
            </Modal>
        </>
    );
}
