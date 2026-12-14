import AppLayout from '@/Layouts/AppLayout';
import { Alert, Button } from '@/Components/UI';
import DemandeForm, { valeursDepuisDemande } from './DemandeForm';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Edit({ demande, communes = [], wilayas = [] }) {
    const form = useForm(valeursDepuisDemande(demande));
    const { errors, processing } = form;

    const soumettre = (event) => {
        event.preventDefault();
        form.put(route('citoyen.demandes.update', demande.id));
    };

    return (
        <AppLayout title="Modifier la demande">
            <Head title="Modifier la demande" />

            <form onSubmit={soumettre} className="space-y-6">
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Modifiez les informations de votre demande ({demande.reference}). Seul un brouillon peut être modifié.
                </p>

                {Object.keys(errors).length > 0 && (
                    <Alert variant="error">Certains champs sont invalides. Merci de vérifier le formulaire ci-dessous.</Alert>
                )}

                <DemandeForm communes={communes} wilayas={wilayas} form={form} />

                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Link
                        href={route('citoyen.demandes.show', demande.id)}
                        className="text-sm text-gray-600 hover:underline dark:text-gray-300"
                    >
                        Annuler
                    </Link>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Enregistrement…' : 'Enregistrer les modifications'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
