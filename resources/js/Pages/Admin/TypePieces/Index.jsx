import AppLayout from '@/Layouts/AppLayout';
import ConfirmButton from '@/Components/ConfirmButton';
import Modal from '@/Components/Modal';
import { Badge, Button, Card, CardHeader, Checkbox, EmptyRow, Field, Input, Select, Toolbar } from '@/Components/UI';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const concerneMeta = {
    heberge: { label: 'Hébergé', color: 'indigo' },
    hebergeur: { label: 'Hébergeur', color: 'amber' },
    logement: { label: 'Logement', color: 'blue' },
};

const valeursInitiales = {
    code: '',
    libelle: '',
    concerne: 'heberge',
    obligatoire: false,
    est_actif: true,
};

export default function Index({ types = [], creation = false, edition = null }) {
    const [modalOuverte, setModalOuverte] = useState(false);
    const [typeEnEdition, setTypeEnEdition] = useState(null);

    const form = useForm({ ...valeursInitiales });
    const { data, setData, post, put, processing, errors } = form;

    const ouvrirCreation = () => {
        setTypeEnEdition(null);
        form.reset();
        form.clearErrors();
        setModalOuverte(true);
    };

    const ouvrirEdition = (type) => {
        setTypeEnEdition(type);
        form.setData({
            code: type.code ?? '',
            libelle: type.libelle ?? '',
            concerne: type.concerne ?? 'heberge',
            obligatoire: Boolean(type.obligatoire),
            est_actif: Boolean(type.est_actif),
        });
        form.clearErrors();
        setModalOuverte(true);
    };

    const fermer = () => {
        setModalOuverte(false);
        form.clearErrors();
    };

    // Ouverture directe depuis /admin/type-pieces/create ou /admin/type-pieces/{id}/edit.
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

        if (typeEnEdition) {
            put(route('admin.type-pieces.update', typeEnEdition.id), options);
        } else {
            post(route('admin.type-pieces.store'), options);
        }
    };

    return (
        <AppLayout title="Types de pièces">
            <Head title="Types de pièces" />

            <Toolbar>
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    Pièces justificatives exigées selon le profil (hébergé, hébergeur ou logement).
                </p>
                <Button onClick={ouvrirCreation}>
                    <span aria-hidden="true">+</span> Nouveau type de pièce
                </Button>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Référentiel des pièces"
                    description={`${types.length} type${types.length > 1 ? 's' : ''} de pièce${types.length > 1 ? 's' : ''}.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Code</th>
                                <th scope="col" className="px-6 py-3">Libellé</th>
                                <th scope="col" className="px-6 py-3">Concerne</th>
                                <th scope="col" className="px-6 py-3">Obligatoire</th>
                                <th scope="col" className="px-6 py-3">Statut</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {types.length === 0 && (
                                <EmptyRow
                                    colSpan={6}
                                    title="Aucun type de pièce"
                                    description="Ajoutez un premier type de pièce au référentiel."
                                />
                            )}

                            {types.map((type) => {
                                const concerne = concerneMeta[type.concerne] ?? {
                                    label: type.concerne,
                                    color: 'gray',
                                };

                                return (
                                    <tr key={type.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                        <td className="px-6 py-4">
                                            <Badge color="gray">{type.code}</Badge>
                                        </td>
                                        <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                            {type.libelle}
                                        </td>
                                        <td className="px-6 py-4">
                                            <Badge color={concerne.color}>{concerne.label}</Badge>
                                        </td>
                                        <td className="px-6 py-4">
                                            {type.obligatoire ? (
                                                <Badge color="amber">Obligatoire</Badge>
                                            ) : (
                                                <Badge color="gray">Facultatif</Badge>
                                            )}
                                        </td>
                                        <td className="px-6 py-4">
                                            {type.est_actif ? (
                                                <Badge color="green">Actif</Badge>
                                            ) : (
                                                <Badge color="red">Désactivé</Badge>
                                            )}
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex items-center justify-end gap-2">
                                                <Button variant="secondary" size="sm" onClick={() => ouvrirEdition(type)}>
                                                    Modifier
                                                </Button>
                                                <ConfirmButton
                                                    variant="dangerGhost"
                                                    actionVariant="danger"
                                                    size="sm"
                                                    title="Supprimer le type de pièce"
                                                    message={`Supprimer définitivement le type « ${type.libelle} » ? Cette action est refusée si des pièces jointes l’utilisent.`}
                                                    confirmLabel="Supprimer"
                                                    onConfirm={() =>
                                                        router.delete(route('admin.type-pieces.destroy', type.id), {
                                                            preserveScroll: true,
                                                        })
                                                    }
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

            <Modal
                open={modalOuverte}
                onClose={fermer}
                title={typeEnEdition ? 'Modifier le type de pièce' : 'Nouveau type de pièce'}
                description={
                    typeEnEdition
                        ? 'Mettez à jour les informations du type de pièce sélectionné.'
                        : 'Renseignez les informations du type de pièce à ajouter.'
                }
                footer={
                    <>
                        <Button variant="secondary" onClick={fermer} disabled={processing}>
                            Annuler
                        </Button>
                        <Button type="submit" form="formulaire-type-piece" disabled={processing}>
                            {processing ? 'Enregistrement…' : typeEnEdition ? 'Enregistrer' : 'Créer le type'}
                        </Button>
                    </>
                }
            >
                <form id="formulaire-type-piece" onSubmit={soumettre} className="space-y-5">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="Code" htmlFor="code" required error={errors.code} hint="Identifiant unique, 50 caractères maximum.">
                            <Input
                                id="code"
                                value={data.code}
                                onChange={(event) => setData('code', event.target.value)}
                                maxLength={50}
                                required
                            />
                        </Field>

                        <Field label="Concerne" htmlFor="concerne" required error={errors.concerne}>
                            <Select
                                id="concerne"
                                value={data.concerne}
                                onChange={(event) => setData('concerne', event.target.value)}
                                required
                            >
                                <option value="heberge">Hébergé</option>
                                <option value="hebergeur">Hébergeur</option>
                                <option value="logement">Logement</option>
                            </Select>
                        </Field>
                    </div>

                    <Field label="Libellé" htmlFor="libelle" required error={errors.libelle}>
                        <Input
                            id="libelle"
                            value={data.libelle}
                            onChange={(event) => setData('libelle', event.target.value)}
                            required
                        />
                    </Field>

                    <div className="space-y-3 rounded-md border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900/40">
                        <Checkbox
                            label="Pièce obligatoire pour constituer le dossier"
                            checked={Boolean(data.obligatoire)}
                            onChange={(event) => setData('obligatoire', event.target.checked)}
                        />
                        <Checkbox
                            label="Type actif (proposé aux citoyens)"
                            checked={Boolean(data.est_actif)}
                            onChange={(event) => setData('est_actif', event.target.checked)}
                        />
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
