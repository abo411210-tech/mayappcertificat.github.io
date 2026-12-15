import AppLayout from '@/Layouts/AppLayout';
import { Alert, Button } from '@/Components/UI';
import DemandeForm, { valeursInitialesDemande } from './DemandeForm';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Create({ communes = [], wilayas = [], documents = [], demandeur = {} }) {
    const form = useForm(valeursInitialesDemande(demandeur));
    const { errors, processing } = form;

    const soumettre = (event) => {
        event.preventDefault();
        form.post(route('citoyen.demandes.store'), { forceFormData: true });
    };

    return (
        <AppLayout title="Nouvelle demande">
            <Head title="Nouvelle demande" />

            <form onSubmit={soumettre} className="space-y-6">
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Renseignez les informations de la demande et de votre hébergeur. Les champs marqués d'un astérisque
                    sont obligatoires. Chaque pièce justificative est à scanner séparément, puis l'attestation
                    d'hébergement est signée en ligne par l'hébergé et l'hébergeur.
                </p>

                {Object.keys(errors).length > 0 && (
                    <Alert variant="error">Certains champs sont invalides. Merci de vérifier le formulaire ci-dessous.</Alert>
                )}

                <DemandeForm
                    communes={communes}
                    wilayas={wilayas}
                    documents={documents}
                    demandeur={demandeur}
                    form={form}
                    avecScan
                    avecAttestation
                />

                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Link
                        href={route('citoyen.demandes.index')}
                        className="text-sm text-gray-600 hover:underline dark:text-gray-300"
                    >
                        Annuler
                    </Link>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Enregistrement…' : 'Enregistrer le brouillon'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
