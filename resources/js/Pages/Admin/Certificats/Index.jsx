import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/Components/DemandeUi';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import { Badge, Button, Card, CardHeader, EmptyRow, Field, Input, Select, Textarea, Toolbar, buttonClass } from '@/Components/UI';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const statuts = {
    valide: { label: 'Valide', color: 'green' },
    revoque: { label: 'Révoqué', color: 'red' },
    expire: { label: 'Expiré', color: 'amber' },
};

export default function Index({ certificats, filtres = {} }) {
    const [q, setQ] = useState(filtres.q ?? '');
    const [statut, setStatut] = useState(filtres.statut ?? '');
    const [certificatARevoquer, setCertificatARevoquer] = useState(null);

    const form = useForm({ motif_revocation: '' });
    const { data, setData, post, processing, errors, reset, clearErrors } = form;

    const filtrer = (event) => {
        event.preventDefault();
        router.get(route('admin.certificats.index'), { q, statut }, { preserveState: true, replace: true });
    };

    const ouvrirRevocation = (certificat) => {
        setCertificatARevoquer(certificat);
        reset();
        clearErrors();
    };

    const fermerRevocation = () => {
        setCertificatARevoquer(null);
        reset();
        clearErrors();
    };

    const confirmerRevocation = (event) => {
        event.preventDefault();

        post(route('admin.certificats.revoquer', certificatARevoquer.id), {
            preserveScroll: true,
            onSuccess: () => fermerRevocation(),
        });
    };

    return (
        <AppLayout title="Certificats">
            <Head title="Certificats" />

            <Toolbar>
                <form onSubmit={filtrer} className="flex flex-wrap items-end gap-2">
                    <Field label="Rechercher" htmlFor="q" className="w-64">
                        <Input
                            id="q"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder="Numéro, référence, nom…"
                        />
                    </Field>
                    <Field label="Statut" htmlFor="statut" className="w-40">
                        <Select id="statut" value={statut} onChange={(event) => setStatut(event.target.value)}>
                            <option value="">Tous</option>
                            <option value="valide">Valides</option>
                            <option value="revoque">Révoqués</option>
                            <option value="expire">Expirés</option>
                        </Select>
                    </Field>
                    <Button type="submit">Filtrer</Button>
                </form>
            </Toolbar>

            <Card>
                <CardHeader
                    title="Certificats délivrés"
                    description={`${certificats.total} certificat${certificats.total > 1 ? 's' : ''} enregistré${certificats.total > 1 ? 's' : ''}.`}
                />

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead className="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                            <tr>
                                <th scope="col" className="px-6 py-3">Numéro</th>
                                <th scope="col" className="px-6 py-3">Demande</th>
                                <th scope="col" className="px-6 py-3">Citoyen</th>
                                <th scope="col" className="px-6 py-3">Émission</th>
                                <th scope="col" className="px-6 py-3">Expiration</th>
                                <th scope="col" className="px-6 py-3">Statut</th>
                                <th scope="col" className="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                            {certificats.data.length === 0 && (
                                <EmptyRow
                                    colSpan={7}
                                    title="Aucun certificat"
                                    description="Les certificats apparaîtront ici après leur délivrance."
                                />
                            )}

                            {certificats.data.map((certificat) => {
                                const meta = statuts[certificat.statut] ?? { label: certificat.statut, color: 'gray' };

                                return (
                                    <tr key={certificat.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                        <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                            {certificat.numero}
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {certificat.demande?.reference ?? '—'}
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {certificat.demandeur ?? '—'}
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {formatDate(certificat.date_emission)}
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {formatDate(certificat.date_expiration)}
                                        </td>
                                        <td className="px-6 py-4">
                                            <Badge color={meta.color}>{meta.label}</Badge>
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex items-center justify-end gap-2">
                                                <a
                                                    href={route('admin.certificats.download', certificat.id)}
                                                    className={buttonClass('secondary', 'sm')}
                                                >
                                                    Télécharger
                                                </a>
                                                {certificat.statut !== 'revoque' && (
                                                    <Button
                                                        variant="dangerGhost"
                                                        size="sm"
                                                        onClick={() => ouvrirRevocation(certificat)}
                                                    >
                                                        Révoquer
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Pagination paginator={certificats} className="mt-4" />

            <Modal
                open={certificatARevoquer !== null}
                onClose={fermerRevocation}
                title="Révoquer le certificat"
                description={
                    certificatARevoquer
                        ? `Le certificat ${certificatARevoquer.numero} ne sera plus considéré comme valide lors des vérifications.`
                        : undefined
                }
                footer={
                    <>
                        <Button variant="secondary" onClick={fermerRevocation} disabled={processing}>
                            Annuler
                        </Button>
                        <Button
                            variant="danger"
                            type="submit"
                            form="formulaire-revocation"
                            disabled={processing}
                        >
                            {processing ? 'Révocation…' : 'Confirmer la révocation'}
                        </Button>
                    </>
                }
            >
                <form id="formulaire-revocation" onSubmit={confirmerRevocation} className="space-y-5">
                    <Field
                        label="Motif de la révocation"
                        htmlFor="motif_revocation"
                        required
                        error={errors.motif_revocation}
                        hint="Ce motif est conservé dans le journal d’audit (10 caractères minimum)."
                    >
                        <Textarea
                            id="motif_revocation"
                            rows={3}
                            value={data.motif_revocation}
                            onChange={(event) => setData('motif_revocation', event.target.value)}
                            required
                        />
                    </Field>
                </form>
            </Modal>
        </AppLayout>
    );
}
