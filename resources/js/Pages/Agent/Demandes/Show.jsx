import AppLayout from '@/Layouts/AppLayout';
import Modal from '@/Components/Modal';
import SignaturePad from '@/Components/SignaturePad';
import { Alert, Badge, Button, Card, CardHeader, Field, Textarea } from '@/Components/UI';
import {
    PieceStatutBadge,
    StatutBadge,
    formatDate,
    formatDateHeure,
    formatTaille,
    statutsDemande,
} from '@/Components/DemandeUi';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const concerneLabels = {
    heberge: 'Hébergé',
    hebergeur: 'Hébergeur',
    logement: 'Logement',
};

function Ligne({ libelle, valeur }) {
    return (
        <div className="flex flex-col gap-1 py-2 sm:flex-row sm:justify-between sm:gap-6">
            <dt className="text-sm text-gray-500 dark:text-gray-400">{libelle}</dt>
            <dd className="text-sm text-gray-900 dark:text-gray-100 sm:text-right">{valeur || '—'}</dd>
        </div>
    );
}

function PieceItem({ demande, piece, peutVerifier }) {
    const [motifOuvert, setMotifOuvert] = useState(false);
    const [motif, setMotif] = useState('');

    const marquer = (statutVerification, motifNonConformite = undefined) => {
        router.patch(
            route('agent.pieces.verifier', [demande.id, piece.id]),
            {
                statut_verification: statutVerification,
                ...(motifNonConformite ? { motif_non_conformite: motifNonConformite } : {}),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setMotifOuvert(false);
                    setMotif('');
                },
            },
        );
    };

    const signalerNonConforme = (event) => {
        event.preventDefault();

        if (motif.trim().length < 3) return;

        marquer('non_conforme', motif.trim());
    };

    return (
        <div className="py-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-medium text-gray-900 dark:text-gray-100">
                        {piece.type_piece?.libelle ?? `Pièce #${piece.id}`}
                    </p>
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {piece.type_piece
                            ? `${concerneLabels[piece.type_piece.concerne] ?? piece.type_piece.concerne} · `
                            : ''}
                        {piece.nom_original} · {formatTaille(piece.taille)}
                    </p>
                    {piece.motif_non_conformite && (
                        <p className="mt-1 text-xs text-red-600 dark:text-red-400">
                            Motif : {piece.motif_non_conformite}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <PieceStatutBadge statut={piece.statut_verification} />
                    <a
                        href={route('pieces.download', [demande.id, piece.id])}
                        className="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-300"
                    >
                        Télécharger
                    </a>
                </div>
            </div>

            {peutVerifier && (
                <div className="mt-3 flex flex-wrap items-center gap-2">
                    <Button size="sm" onClick={() => marquer('conforme')}>
                        Marquer conforme
                    </Button>
                    <Button variant="dangerGhost" size="sm" onClick={() => setMotifOuvert((valeur) => !valeur)}>
                        Signaler non conforme
                    </Button>
                </div>
            )}

            {peutVerifier && motifOuvert && (
                <form onSubmit={signalerNonConforme} className="mt-3 space-y-2 rounded-md border border-red-200 bg-red-50 p-3 dark:border-red-800 dark:bg-red-900/20">
                    <Field label="Motif de non-conformité" htmlFor={`motif-${piece.id}`} required>
                        <Textarea
                            id={`motif-${piece.id}`}
                            rows={2}
                            value={motif}
                            onChange={(event) => setMotif(event.target.value)}
                            required
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="secondary" size="sm" onClick={() => setMotifOuvert(false)}>
                            Annuler
                        </Button>
                        <Button type="submit" variant="danger" size="sm">
                            Confirmer
                        </Button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function Show({ demande, signatureSignataire = null, errors = {} }) {
    const { auth } = usePage().props;
    const role = auth?.user?.role?.nom;

    const peutVerifier = ['agent_accueil', 'chef_service'].includes(role);
    const peutDecider = role === 'chef_service';
    const peutDelivrer = role === 'signataire';
    const peutPrendre = ['agent_accueil', 'chef_service'].includes(role) && demande.statut === 'soumise';

    const decision = useForm({
        decision: demande.statut === 'soumise' ? 'rejetee' : 'validee',
        motif: '',
    });

    const delivrance = useForm({ signature: '' });
    const [delivranceOuverte, setDelivranceOuverte] = useState(false);

    const prendreEnCharge = () => {
        router.post(route('agent.demandes.prendre', demande.id), {}, { preserveScroll: true });
    };

    const ouvrirDelivrance = () => {
        delivrance.setData('signature', signatureSignataire ?? '');
        delivrance.clearErrors();
        setDelivranceOuverte(true);
    };

    const fermerDelivrance = () => {
        setDelivranceOuverte(false);
        delivrance.clearErrors();
    };

    const envoyerDelivrance = (event) => {
        event.preventDefault();

        delivrance.post(route('agent.demandes.delivrer', demande.id), {
            preserveScroll: true,
            onSuccess: () => setDelivranceOuverte(false),
        });
    };

    const envoyerDecision = (event) => {
        event.preventDefault();
        decision.post(route('agent.demandes.decider', demande.id), { preserveScroll: true });
    };

    const hebergeur = demande.hebergeur ?? {};
    const pieces = demande.pieces_jointes ?? [];
    const decisions = demande.decisions ?? [];
    const historique = demande.historique ?? [];
    const certificat = demande.certificat;

    return (
        <AppLayout title="Traitement de la demande">
            <Head title={`Demande ${demande.reference}`} />

            <div className="space-y-6">
                <Card>
                    <CardHeader
                        title={demande.reference}
                        description={
                            demande.demandeur
                                ? `${demande.demandeur.prenom} ${demande.demandeur.nom} · ${demande.commune?.nom_fr ?? ''}`
                                : demande.commune?.nom_fr
                        }
                        actions={
                            <div className="flex flex-wrap items-center gap-2">
                                <StatutBadge statut={demande.statut} />
                                {peutPrendre && (
                                    <Button variant="secondary" onClick={prendreEnCharge}>
                                        Prendre en charge
                                    </Button>
                                )}
                                {peutDelivrer && demande.statut === 'validee' && (
                                    <Button onClick={ouvrirDelivrance}>Délivrer le certificat</Button>
                                )}
                                {certificat && (
                                    <a
                                        href={route('agent.certificat.download', demande.id)}
                                        className="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                                    >
                                        Télécharger le certificat
                                    </a>
                                )}
                            </div>
                        }
                    />

                    <div className="space-y-2 px-6 py-3">
                        {errors.statut && <Alert variant="error">{errors.statut}</Alert>}
                        {errors.decision && <Alert variant="error">{errors.decision}</Alert>}

                        {demande.statut === 'delivree' && (
                            <Alert variant="info">Cette demande a été traitée et le certificat a été délivré.</Alert>
                        )}
                        {demande.statut === 'rejetee' && (
                            <Alert variant="error">Cette demande a été rejetée. Consultez la décision ci-dessous.</Alert>
                        )}
                    </div>
                </Card>

                <Card>
                    <CardHeader title="Demandeur" description="Identité du citoyen à l'origine de la demande." />
                    <dl className="divide-y divide-gray-100 px-6 py-3 dark:divide-gray-700">
                        <Ligne
                            libelle="Nom et prénom"
                            valeur={demande.demandeur ? `${demande.demandeur.prenom} ${demande.demandeur.nom}` : null}
                        />
                        <Ligne libelle="E-mail" valeur={demande.demandeur?.email} />
                        <Ligne libelle="Téléphone" valeur={demande.demandeur?.telephone} />
                        <Ligne libelle="NIN" valeur={demande.demandeur?.nin} />
                        <Ligne libelle="Adresse de résidence" valeur={demande.adresse_residence} />
                        <Ligne libelle="Début d'hébergement" valeur={formatDate(demande.date_debut_hebergement)} />
                        <Ligne libelle="Observations" valeur={demande.observations} />
                    </dl>
                </Card>

                <Card>
                    <CardHeader title="Hébergeur" description="Personne qui héberge le demandeur." />
                    <dl className="divide-y divide-gray-100 px-6 py-3 dark:divide-gray-700">
                        <Ligne libelle="Nom et prénom" valeur={`${hebergeur.prenom ?? ''} ${hebergeur.nom ?? ''}`.trim()} />
                        <Ligne
                            libelle="Date et lieu de naissance"
                            valeur={[formatDate(hebergeur.date_naissance), hebergeur.lieu_naissance].filter(Boolean).join(' à ')}
                        />
                        <Ligne libelle="NIN" valeur={hebergeur.nin} />
                        <Ligne libelle="Pièce d'identité" valeur={hebergeur.num_piece_identite} />
                        <Ligne libelle="Délivrée le" valeur={formatDate(hebergeur.date_delivrance_piece)} />
                        <Ligne libelle="Autorité de délivrance" valeur={hebergeur.autorite_delivrance} />
                        <Ligne libelle="Adresse" valeur={hebergeur.adresse} />
                        <Ligne libelle="Téléphone" valeur={hebergeur.telephone} />
                        <Ligne libelle="Lien de parenté" valeur={hebergeur.lien_parente} />
                    </dl>
                </Card>

                <Card>
                    <CardHeader
                        title="Pièces justificatives"
                        description={
                            peutVerifier
                                ? 'Vérifiez chaque pièce : une pièce non conforme doit être motivée.'
                                : 'Pièces jointes au dossier.'
                        }
                    />
                    <div className="divide-y divide-gray-100 px-6 dark:divide-gray-700">
                        {pieces.map((piece) => (
                            <PieceItem key={piece.id} demande={demande} piece={piece} peutVerifier={peutVerifier} />
                        ))}

                        {pieces.length === 0 && (
                            <p className="py-4 text-sm text-gray-500 dark:text-gray-400">
                                Aucune pièce n'a été jointe à cette demande.
                            </p>
                        )}
                    </div>
                </Card>

                {peutDecider && demande.statut !== 'validee' && demande.statut !== 'delivree' && demande.statut !== 'rejetee' && demande.statut !== 'archivee' && (
                    <Card>
                        <CardHeader title="Décision" description="La décision doit toujours être motivée." />
                        <form onSubmit={envoyerDecision} className="space-y-4 px-6 py-5">
                            {demande.statut === 'soumise' && (
                                <Alert variant="warning">
                                    Prenez d'abord la demande en charge pour pouvoir la valider. Vous pouvez toutefois la
                                    rejeter directement.
                                </Alert>
                            )}

                            <div className="flex flex-wrap gap-4">
                                {demande.statut !== 'soumise' && (
                                    <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                        <input
                                            type="radio"
                                            name="decision"
                                            value="validee"
                                            checked={decision.data.decision === 'validee'}
                                            onChange={() => decision.setData('decision', 'validee')}
                                            className="border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        Valider la demande
                                    </label>
                                )}
                                <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input
                                        type="radio"
                                        name="decision"
                                        value="rejetee"
                                        checked={decision.data.decision === 'rejetee'}
                                        onChange={() => decision.setData('decision', 'rejetee')}
                                        className="border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                                    />
                                    Rejeter la demande
                                </label>
                            </div>

                            <Field
                                label="Motif de la décision"
                                htmlFor="motif"
                                required
                                error={decision.errors.motif}
                                hint="10 caractères minimum. Ce motif est communiqué au demandeur."
                            >
                                <Textarea
                                    id="motif"
                                    rows={3}
                                    value={decision.data.motif}
                                    onChange={(event) => decision.setData('motif', event.target.value)}
                                    required
                                />
                            </Field>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={decision.processing}>
                                    {decision.processing ? 'Enregistrement…' : 'Enregistrer la décision'}
                                </Button>
                            </div>
                        </form>
                    </Card>
                )}

                {decisions.length > 0 && (
                    <Card>
                        <CardHeader title="Décisions rendues" />
                        <div className="divide-y divide-gray-100 px-6 dark:divide-gray-700">
                            {decisions.map((item) => (
                                <div key={item.id} className="py-4">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge color={item.decision === 'validee' ? 'green' : 'red'}>
                                            {item.decision === 'validee' ? 'Validée' : 'Rejetée'}
                                        </Badge>
                                        <span className="text-xs text-gray-500 dark:text-gray-400">
                                            {formatDateHeure(item.created_at)}
                                            {item.agent ? ` · ${item.agent.prenom} ${item.agent.nom}` : ''}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm text-gray-700 dark:text-gray-300">{item.motif}</p>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

                <Card>
                    <CardHeader title="Historique" description="Chronologie des changements de statut." />
                    <div className="px-6 py-4">
                        <ol className="space-y-4">
                            {historique.map((etape, index) => {
                                const meta = statutsDemande[etape.nouveau_statut] ?? { label: etape.nouveau_statut };
                                const auteur = etape.auteur ? `${etape.auteur.prenom} ${etape.auteur.nom}` : 'Système';

                                return (
                                    <li key={`${etape.created_at}-${index}`} className="flex gap-3">
                                        <span className="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-indigo-500" />
                                        <div>
                                            <p className="text-sm font-medium text-gray-900 dark:text-gray-100">{meta.label}</p>
                                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                                {formatDateHeure(etape.created_at)} · {auteur}
                                            </p>
                                            {etape.commentaire && (
                                                <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">{etape.commentaire}</p>
                                            )}
                                        </div>
                                    </li>
                                );
                            })}

                            {historique.length === 0 && (
                                <li className="text-sm text-gray-500 dark:text-gray-400">Aucun évènement enregistré.</li>
                            )}
                        </ol>
                    </div>
                </Card>

                {certificat && (
                    <Card>
                        <CardHeader title="Certificat" description="Certificat émis pour cette demande." />
                        <div className="px-6 py-4">
                            <dl className="divide-y divide-gray-100 dark:divide-gray-700">
                                <Ligne libelle="Numéro" valeur={certificat.numero} />
                                <Ligne libelle="Date de délivrance" valeur={formatDate(certificat.date_emission)} />
                                <Ligne libelle="Date d'expiration" valeur={formatDate(certificat.date_expiration)} />
                            </dl>
                            <div className="mt-4 flex flex-wrap items-center gap-3">
                                <a
                                    href={route('agent.certificat.download', demande.id)}
                                    className="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                                >
                                    Télécharger le PDF
                                </a>
                                {certificat.code_verification && (
                                    <a
                                        href={route('certificats.verifier', certificat.code_verification)}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-300"
                                    >
                                        Vérifier en ligne
                                    </a>
                                )}
                            </div>
                        </div>
                    </Card>
                )}
            </div>

            <Modal
                open={delivranceOuverte}
                onClose={fermerDelivrance}
                title="Délivrer le certificat"
                description="Apposez votre signature électronique de signataire délégué : elle sera intégrée au certificat PDF."
                footer={
                    <>
                        <Button variant="secondary" onClick={fermerDelivrance}>
                            Annuler
                        </Button>
                        <Button
                            type="submit"
                            form="form-delivrance"
                            disabled={delivrance.processing || !delivrance.data.signature}
                        >
                            {delivrance.processing ? 'Délivrance…' : 'Signer et délivrer'}
                        </Button>
                    </>
                }
            >
                <form id="form-delivrance" onSubmit={envoyerDelivrance} className="space-y-4">
                    {delivrance.errors.signature && <Alert variant="error">{delivrance.errors.signature}</Alert>}

                    <p className="text-sm text-gray-600 dark:text-gray-300">
                        Le certificat de résidence sera généré et le demandeur pourra le télécharger. Votre signature
                        sera apposée sur le document avec la date de délivrance.
                    </p>

                    <SignaturePad
                        label={`Signature de ${auth?.user?.prenom ?? ''} ${auth?.user?.nom ?? ''}`.trim()}
                        value={delivrance.data.signature || null}
                        onChange={(valeur) => delivrance.setData('signature', valeur ?? '')}
                        error={delivrance.errors.signature}
                        hint={
                            signatureSignataire
                                ? 'Votre signature enregistrée est préremplie. Vous pouvez la remplacer en la redessinant.'
                                : 'Signez dans le cadre avec la souris ou le doigt.'
                        }
                    />
                </form>
            </Modal>
        </AppLayout>
    );
}
