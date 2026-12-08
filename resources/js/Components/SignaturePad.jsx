import { useEffect, useRef, useState } from 'react';

const LARGEUR = 640;
const HAUTEUR = 200;

/**
 * Zone de signature électronique dessinée à la souris, au doigt ou au stylet.
 * La valeur transmise est une data URL PNG (ou null si le cadre est vide).
 */
export default function SignaturePad({ label, value = null, onChange, error, hint, disabled = false }) {
    const canvasRef = useRef(null);
    const dessine = useRef(false);
    const dernierPoint = useRef(null);
    const valeurEmise = useRef(null);
    const [vide, setVide] = useState(!value);

    useEffect(() => {
        const canvas = canvasRef.current;

        if (!canvas) return;

        // La valeur vient du tracé en cours : le canvas est déjà à jour.
        if (value && value === valeurEmise.current) return;

        const contexte = canvas.getContext('2d');
        contexte.clearRect(0, 0, canvas.width, canvas.height);

        if (!value) {
            setVide(true);
            return;
        }

        const image = new Image();
        image.onload = () => {
            const ratio = Math.min(canvas.width / image.width, canvas.height / image.height);
            const largeur = image.width * ratio;
            const hauteur = image.height * ratio;
            contexte.drawImage(
                image,
                (canvas.width - largeur) / 2,
                (canvas.height - hauteur) / 2,
                largeur,
                hauteur,
            );
            setVide(false);
        };
        image.src = value;
    }, [value]);

    const preparerContexte = () => {
        const contexte = canvasRef.current.getContext('2d');
        contexte.lineWidth = 2.4;
        contexte.lineCap = 'round';
        contexte.lineJoin = 'round';
        contexte.strokeStyle = '#111827';
        contexte.fillStyle = '#111827';

        return contexte;
    };

    const position = (event) => {
        const canvas = canvasRef.current;
        const rect = canvas.getBoundingClientRect();

        return {
            x: ((event.clientX - rect.left) / rect.width) * canvas.width,
            y: ((event.clientY - rect.top) / rect.height) * canvas.height,
        };
    };

    const commencer = (event) => {
        if (disabled) return;

        event.preventDefault();
        canvasRef.current.setPointerCapture?.(event.pointerId);
        dessine.current = true;

        const point = position(event);
        dernierPoint.current = point;

        const contexte = preparerContexte();
        contexte.beginPath();
        contexte.arc(point.x, point.y, 1.3, 0, Math.PI * 2);
        contexte.fill();
    };

    const tracer = (event) => {
        if (!dessine.current || disabled) return;

        event.preventDefault();

        const point = position(event);
        const contexte = preparerContexte();
        contexte.beginPath();
        contexte.moveTo(dernierPoint.current.x, dernierPoint.current.y);
        contexte.lineTo(point.x, point.y);
        contexte.stroke();
        dernierPoint.current = point;
    };

    const terminer = () => {
        if (!dessine.current) return;

        dessine.current = false;
        dernierPoint.current = null;
        setVide(false);

        const valeur = canvasRef.current.toDataURL('image/png');
        valeurEmise.current = valeur;
        onChange?.(valeur);
    };

    const effacer = () => {
        if (disabled) return;

        const canvas = canvasRef.current;
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        valeurEmise.current = null;
        setVide(true);
        onChange?.(null);
    };

    return (
        <div>
            <div className="flex items-center justify-between gap-3">
                {label && <span className="block text-sm font-medium text-gray-700 dark:text-gray-300">{label}</span>}
                <button
                    type="button"
                    onClick={effacer}
                    disabled={disabled || vide}
                    className="text-xs font-medium text-indigo-600 hover:underline disabled:cursor-not-allowed disabled:text-gray-400 dark:text-indigo-300 dark:disabled:text-gray-600"
                >
                    Effacer
                </button>
            </div>

            <div
                className={`mt-1 overflow-hidden rounded-md border bg-white ${
                    error ? 'border-red-400' : 'border-gray-300 dark:border-gray-600'
                }`}
            >
                <canvas
                    ref={canvasRef}
                    width={LARGEUR}
                    height={HAUTEUR}
                    onPointerDown={commencer}
                    onPointerMove={tracer}
                    onPointerUp={terminer}
                    onPointerLeave={terminer}
                    onPointerCancel={terminer}
                    className="block h-36 w-full touch-none bg-white"
                    aria-label={label ?? 'Zone de signature'}
                />
            </div>

            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {vide ? hint ?? 'Signez dans le cadre avec la souris ou le doigt.' : 'Signature apposée.'}
            </p>

            {error && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{error}</p>}
        </div>
    );
}
