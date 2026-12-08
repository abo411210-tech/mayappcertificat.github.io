import AppLayout from '@/Layouts/AppLayout';
import ConfirmButton from '@/Components/ConfirmButton';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import { Badge, Button, Card, CardHeader, EmptyRow, Field, Input, Toolbar } from '@/Components/UI';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const valeursInitiales = {
    code: '',
    nom_fr: '',
    nom_ar: '',
    wilaya: '',
    daira: '',
};

export default function Index({ communes, creation = false, edition = null }) {
    const [modalOuverte, setModalOuverte] = useState(false);
    const [communeEnEdition, setCommuneEnEdition] = useState(null);

    const form = useForm({ ...valeursInitiales });
    const { data, setData, post, put, processing, errors } = form;

    const ouvrirCreation = () => {
        setCommuneEnEdition(null);
        form.reset();
        form.clearErrors();
        setModalOuverte(true);
    };

    const ouvrirEdition = (commune) => {
        setCommuneEnEdition(commune);
        form.setData({
            code: commune.code ?? '',
            nom_fr: commune.nom_fr ?? '',
            nom_ar: commune.nom_ar ?? '',
            wilaya: commune.wilaya ?? '',
            daira: commune.daira ?? '',
        });
        form.clearErrors();
        setModalOuverte(true);
    };

    const fermer = () => {
        setModalOuverte(false);
        form.clearErrors();
    };

    // Ouverture directe depuis /admin/communes/create ou /admin/communes/{id}/edit.
    useEffect(() => {
        if (edition) {
            ouvrirEdition(edition);
        } else if (creation) {
            ouvrirCreation();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const soumettre = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setModalOuverte(false);
                form.reset();
            },
        };

        if (communeEnEdition) {
            put(route('admin.communes.update', communeEnEdition.id), options);
        } else {
            post(route('admin.communes.store'), options);
        }
    };

    const supprimer = (commune) => {
        router.delete(route('admin.communes.destroy', commune.id), { preserveScroll: true });
    };

    return (
        <AppLayout title="Communes">
            <Head title="Communes" />

            <Toolbar>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Référentiel des communes utilisées pour le rattachement des demandes.
                </p>
                <Button onClick={ouvrirCreation}>
                    <span aria-hidden="true">+</span> Nouvelle commune
                </Button>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Liste des communes"
                    description={`${communes.total} commune${communes.total > 1 ? 's' : ''} enregistrée${communes.total > 1 ? 's' : ''}.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Code</th>
                                <th scope="col" className="px-6 py-3">Nom (FR)</th>
                                <th scope="col" className="px-6 py-3">Nom (AR)</th>
                                <th scope="col" className="px-6 py-3">Wilaya</th>
                                <th scope="col" className="px-6 py-3">Daïra</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {communes.data.length === 0 && (
                                <EmptyRow
                                    colSpan={6}
                                    title="Aucune commune"
                                    description="Ajoutez une première commune au référentiel."
                                />
                            )}

                            {communes.data.map((commune) => (
                                <tr key={commune.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td className="px-6 py-4">
                                        <Badge color="indigo">{commune.code}</Badge>
                                    </td>
                                    <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">{commune.nom_fr}</td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300" dir="rtl">
                                        {commune.nom_ar || '—'}
                                    </td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">{commune.wilaya}</td>
                                    <td className="px-6 py-4 text-gray-600 dark:text-gray-300">{commune.daira || '—'}</td>
                                    <td className="px-6 py-4">
                                        <div className="flex items-center justify-end gap-2">
                                            <Button variant="secondary" size="sm" onClick={() => ouvrirEdition(commune)}>
                                                Modifier
                                            </Button>
                                            <ConfirmButton
                                                variant="dangerGhost"
                                                actionVariant="danger"
                                                size="sm"
                                                title="Supprimer la commune"
                                                message={`Supprimer définitivement la commune ${commune.nom_fr} ? Cette action est irréversible.`}
                                                confirmLabel="Supprimer"
                                                onConfirm={() => supprimer(commune)}
                                            >
                                                Supprimer
                                            </ConfirmButton>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={communes} className="mt-4" />

            <Modal
                open={modalOuverte}
                onClose={fermer}
                title={communeEnEdition ? 'Modifier la commune' : 'Nouvelle commune'}
                description={
                    communeEnEdition
                        ? 'Mettez à jour les informations de la commune sélectionnée.'
                        : 'Renseignez les informations de la commune à ajouter au référentiel.'
                }
                footer={
                    <>
                        <Button variant="secondary" onClick={fermer} disabled={processing}>
                            Annuler
                        </Button>
                        <Button type="submit" form="formulaire-commune" disabled={processing}>
                            {processing ? 'Enregistrement…' : communeEnEdition ? 'Enregistrer' : 'Créer la commune'}
                        </Button>
                    </>
                }
            >
                <form id="formulaire-commune" onSubmit={soumettre} className="space-y-5">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="Code" htmlFor="code" required error={errors.code} hint="Identifiant court (ex. ALG-01), 10 caractères maximum.">
                            <Input
                                id="code"
                                value={data.code}
                                onChange={(event) => setData('code', event.target.value)}
                                maxLength={10}
                                required
                            />
                        </Field>

                        <Field label="Wilaya" htmlFor="wilaya" required error={errors.wilaya}>
                            <Input
                                id="wilaya"
                                value={data.wilaya}
                                onChange={(event) => setData('wilaya', event.target.value)}
                                required
                            />
                        </Field>
                    </div>

                    <Field label="Nom (français)" htmlFor="nom_fr" required error={errors.nom_fr}>
                        <Input
                            id="nom_fr"
                            value={data.nom_fr}
                            onChange={(event) => setData('nom_fr', event.target.value)}
                            required
                        />
                    </Field>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="Nom (arabe)" htmlFor="nom_ar" error={errors.nom_ar}>
                            <Input
                                id="nom_ar"
                                dir="rtl"
                                value={data.nom_ar}
                                onChange={(event) => setData('nom_ar', event.target.value)}
                            />
                        </Field>

                        <Field label="Daïra" htmlFor="daira" error={errors.daira}>
                            <Input
                                id="daira"
                                value={data.daira}
                                onChange={(event) => setData('daira', event.target.value)}
                            />
                        </Field>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
