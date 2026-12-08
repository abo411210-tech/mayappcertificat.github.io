import AppLayout from '@/Layouts/AppLayout';
import ConfirmButton from '@/Components/ConfirmButton';
import Modal from '@/Components/Modal';
import SignaturePad from '@/Components/SignaturePad';
import { Alert, Badge, Button, Card, CardHeader, Checkbox, Field, Input, Select } from '@/Components/UI';
import {
    PieceStatutBadge,
    StatutBadge,
    formatDate,
    formatDateHeure,
    statutsDemande,
} from '@/Components/DemandeUi';
import { Head, Link, router, useForm } from '@inertiajs/react';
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

export default function Show({ demande, typesPieces = [], attestation = null, errors = {} }) {
    const modifiable = demande.statut === 'brouillon';
    const certificat = demande.certificat;
    const pieces = demande.pieces_jointes ?? [];
    const piecesParType = new Map(pieces.map((piece) => [piece.type_piece_id, piece]));

    const hebergeur = demande.hebergeur ?? {};
    const demandeur = demande.demandeur ?? {};
    const historique = demande.historique ?? [];
    const decisions = demande.decisions ?? [];

    const [attestationOuverte, setAttestationOuverte] = useState(false);

    const nomDemandeur = `${demandeur.prenom ?? ''} ${demandeur.nom ?? ''}`.trim();
    const nomHebergeur = `${hebergeur.prenom ?? ''} ${hebergeur.nom ?? ''}`.trim();
    const aujourdhui = new Date().toISOString().slice(0, 10);

    const valeursAttestation = () => ({
        signataire_nom: attestation?.signataire_nom ?? nomHebergeur,
        signataire_heberge_nom: attestation?.signataire_heberge_nom ?? nomDemandeur,
        signature_hebergeur: attestation?.signature_hebergeur ?? null,
        signature_heberge: attestation?.signature_heberge ?? null,
        lieu_signature: attestation?.lieu_signature ?? demande.commune?.nom_fr ?? '',
        date_signature: attestation?.date_signature ?? aujourdhui,
        lien_parente: attestation?.lien_parente ?? hebergeur.lien_parente ?? '',
        consentement_hebergeur: false,
        consentement_heberge: false,
    });

    const attestationForm = useForm(valeursAttestation());

    const ouvrirAttestation = () => {
        attestationForm.setData(valeursAttestation());
        attestationForm.clearErrors();
        setAttestationOuverte(true);
    };

    const fermerAttestation = () => {
        setAttestationOuverte(false);
        attestationForm.clearErrors();
    };

    const envoyerAttestation = (event) => {
        event.preventDefault();

        attestationForm.post(route('citoyen.attestation.store', demande.id), {
            preserveScroll: true,
            onSuccess: () => {
                setAttestationOuverte(false);
            },
        });
    };

    const upload = useForm({ type_piece_id: '', fichier: null });

    const envoyerPiece = (event) => {
        event.preventDefault();

        upload.post(route('citoyen.pieces.store', demande.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => upload.reset(),
        });
    };

    const supprimerPiece = (piece) => {
        router.delete(route('citoyen.pieces.destroy', [demande.id, piece.id]), { preserveScroll: true });
    };

    const soumettreDemande = () => {
        router.post(route('citoyen.demandes.soumettre', demande.id), {}, { preserveScroll: true });
    };

    const supprimerDemande = () => {
        router.delete(route('citoyen.demandes.destroy', demande.id));
    };

    return (
        <AppLayout title="Détail de la demande">
            <Head title={`Demande ${demande.reference}`} />

            <div className="space-y-6">
                <Card>
                    <CardHeader
                        title={demande.reference}
                        description={`Créée le ${formatDate(demande.created_at)}`}
                        actions={
                            <div className="flex flex-wrap items-center gap-2">
                                <StatutBadge statut={demande.statut} />
                                {modifiable && (
                                    <>
                                        <Link
                                            href={route('citoyen.demandes.edit', demande.id)}
                                            className="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                        >
                                            Modifier
                                        </Link>
                                        <ConfirmButton
                                            variant="secondary"
                                            actionVariant="danger"
                                            title="Supprimer le brouillon"
                                            message="Supprimer définitivement ce brouillon de demande ? Cette action est irréversible."
                                            confirmLabel="Supprimer le brouillon"
                                            onConfirm={supprimerDemande}
                                        >
                                            Supprimer
                                        </ConfirmButton>
                                        <ConfirmButton
                                            actionVariant="primary"
                                            title="Soumettre la demande"
                                            message="Une fois soumise, la demande ne pourra plus être modifiée. Confirmez-vous l'envoi ?"
                                            confirmLabel="Soumettre la demande"
                                            onConfirm={soumettreDemande}
                                        >
                                            Soumettre la demande
                                        </ConfirmButton>
                                    </>
                                )}
                            </div>
                        }
                    />

                    <div className="px-6 py-3">
                        {errors.pieces && <Alert variant="error">{errors.pieces}</Alert>}
                        {errors.statut && <Alert variant="error" className="mt-3">{errors.statut}</Alert>}

                        {!modifiable && (
                            <p className="py-2 text-sm text-gray-500 dark:text-gray-400">
                                Cette demande n'est plus modifiable. Suivez son avancement ci-dessous.
                            </p>
                        )}
                    </div>
                </Card>

                <Card>
                    <CardHeader title="Informations sur la demande" description="Commune et logement concernés." />
                    <dl className="divide-y divide-gray-100 px-6 py-3 dark:divide-gray-700">
                        <Ligne libelle="Commune" valeur={demande.commune?.nom_fr} />
                        <Ligne libelle="Adresse de résidence" valeur={demande.adresse_residence} />
                        <Ligne libelle="Début d'hébergement" valeur={formatDate(demande.date_debut_hebergement)} />
                        <Ligne libelle="Observations" valeur={demande.observations} />
                        <Ligne libelle="Soumise le" valeur={formatDateHeure(demande.soumise_at)} />
                        <Ligne libelle="Traitée le" valeur={formatDateHeure(demande.traitee_at)} />
                    </dl>
                </Card>

                <Card>
                    <CardHeader title="Hébergeur" description="Personne qui vous héberge." />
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
                        description="Formats acceptés : PDF, JPG ou PNG (5 Mo maximum par fichier)."
                    />

                    <div className="px-6 py-4">
                        <ul className="divide-y divide-gray-100 dark:divide-gray-700">
                            {typesPieces.map((type) => {
                                const piece = piecesParType.get(type.id);
                                const statutPiece = piece?.statut_verification ?? 'en_attente';
                                const estAttestation = type.code === 'attestation_hebergement';

                                return (
                                    <li key={type.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {type.libelle}
                                            </p>
                                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {concerneLabels[type.concerne] ?? type.concerne}
                                                {type.obligatoire ? ' · Obligatoire' : ' · Facultatif'}
                                            </p>
                                            {estAttestation && (
                                                <p className="mt-0.5 text-xs text-indigo-600 dark:text-indigo-300">
                                                    Formulaire et signatures en ligne des deux parties.
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            {piece ? (
                                                <>
                                                    <PieceStatutBadge statut={statutPiece} />
                                                    <a
                                                        href={route('pieces.download', [demande.id, piece.id])}
                                                        className="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-300"
                                                    >
                                                        Télécharger
                                                    </a>
                                                    {estAttestation && modifiable && (
                                                        <Button id="btn-attestation" size="sm" variant="secondary" onClick={ouvrirAttestation}>
                                                            Modifier l'attestation
                                                        </Button>
                                                    )}
                                                    {modifiable && (
                                                        <ConfirmButton
                                                            variant="dangerGhost"
                                                            actionVariant="danger"
                                                            size="sm"
                                                            title="Supprimer la pièce"
                                                            message={`Supprimer la pièce « ${piece.nom_original} » ? Vous pourrez en joindre une nouvelle ensuite.`}
                                                            confirmLabel="Supprimer"
                                                            onConfirm={() => supprimerPiece(piece)}
                                                        >
                                                            Supprimer
                                                        </ConfirmButton>
                                                    )}
                                                </>
                                            ) : (
                                                <>
                                                    <Badge color={type.obligatoire ? 'amber' : 'gray'}>
                                                        {type.obligatoire ? 'À fournir' : 'Non fournie'}
                                                    </Badge>
                                                    {estAttestation && modifiable && (
                                                        <Button id="btn-attestation" size="sm" onClick={ouvrirAttestation}>
                                                            Remplir l'attestation
                                                        </Button>
                                                    )}
                                                </>
                                            )}
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>

                    {modifiable && (
                        <form onSubmit={envoyerPiece} className="space-y-4 border-t border-gray-200 px-6 py-5 dark:border-gray-700">
                            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <Field label="Type de pièce" htmlFor="type_piece_id" required error={upload.errors.type_piece_id}>
                                    <Select
                                        id="type_piece_id"
                                        value={upload.data.type_piece_id}
                                        onChange={(event) => upload.setData('type_piece_id', event.target.value)}
                                        required
                                    >
                                        <option value="">— Sélectionner un type —</option>
                                        {typesPieces
                                            .filter((type) => type.code !== 'attestation_hebergement')
                                            .map((type) => (
                                                <option key={type.id} value={type.id}>
                                                    {type.libelle}
                                                    {type.obligatoire ? ' *' : ''}
                                                </option>
                                            ))}
                                    </Select>
                                </Field>

                                <Field label="Fichier" htmlFor="fichier" required error={upload.errors.fichier}>
                                    <input
                                        id="fichier"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        onChange={(event) => upload.setData('fichier', event.target.files?.[0] ?? null)}
                                        className="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:file:bg-indigo-900/40 dark:file:text-indigo-200"
                                        required
                                    />
                                </Field>
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={upload.processing}>
                                    {upload.processing ? 'Envoi…' : 'Ajouter la pièce'}
                                </Button>
                            </div>
                        </form>
                    )}

                    {pieces.length === 0 && (
                        <p className="px-6 pb-5 text-sm text-gray-500 dark:text-gray-400">
                            Aucune pièce n'a encore été jointe à cette demande.
                        </p>
                    )}
                </Card>

                <Card>
                    <CardHeader title="Suivi de la demande" description="Historique des changements de statut." />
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
                                <li className="text-sm text-gray-500 dark:text-gray-400">Aucun évènement pour le moment.</li>
                            )}
                        </ol>
                    </div>
                </Card>

                {decisions.length > 0 && (
                    <Card>
                        <CardHeader title="Décisions" description="Motivation des décisions rendues." />
                        <div className="divide-y divide-gray-100 px-6 dark:divide-gray-700">
                            {decisions.map((decision) => (
                                <div key={decision.id} className="py-4">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge color={decision.decision === 'validee' ? 'green' : 'red'}>
                                            {decision.decision === 'validee' ? 'Validée' : 'Rejetée'}
                                        </Badge>
                                        <span className="text-xs text-gray-500 dark:text-gray-400">
                                            {formatDateHeure(decision.created_at)}
                                            {decision.agent
                                                ? ` · ${decision.agent.prenom} ${decision.agent.nom}`
                                                : ''}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm text-gray-700 dark:text-gray-300">{decision.motif}</p>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

                {certificat && (
                    <Card>
                        <CardHeader title="Certificat de résidence" description="Votre certificat a été délivré." />
                        <div className="px-6 py-4">
                            <dl className="divide-y divide-gray-100 dark:divide-gray-700">
                                <Ligne libelle="Numéro" valeur={certificat.numero} />
                                <Ligne libelle="Date de délivrance" valeur={formatDate(certificat.date_emission)} />
                                <Ligne libelle="Date d'expiration" valeur={formatDate(certificat.date_expiration)} />
                            </dl>

                            <div className="mt-4 flex flex-wrap items-center gap-3">
                                <a
                                    href={route('citoyen.certificat.download', demande.id)}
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

                {pieces.length > 0 && (
                    <p className="text-center text-xs text-gray-400 dark:text-gray-500">
                        Les pièces jointes sont conservées de manière sécurisée et ne sont accessibles qu'aux agents habilités.
                    </p>
                )}
            </div>

            <Modal
                open={attestationOuverte}
                onClose={fermerAttestation}
                title="Attestation d'hébergement"
                description="Formulaire à remplir par l'hébergé. L'hébergeur et l'hébergé signent en ligne ; le PDF signé est joint au dossier."
                footer={
                    <>
                        <Button variant="secondary" onClick={fermerAttestation}>
                            Annuler
                        </Button>
                        <Button type="submit" form="form-attestation" disabled={attestationForm.processing}>
                            {attestationForm.processing ? 'Enregistrement…' : "Enregistrer l'attestation"}
                        </Button>
                    </>
                }
            >
                <form id="form-attestation" onSubmit={envoyerAttestation} className="space-y-5">
                    <div className="rounded-md border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-200">
                        <p>
                            <span className="font-medium">Hébergé(e) :</span> {nomDemandeur || '—'}
                            {demandeur.nin ? ` — NIN ${demandeur.nin}` : ''}
                        </p>
                        <p className="mt-1">
                            <span className="font-medium">Hébergeur :</span> {nomHebergeur || '—'}
                            {hebergeur.nin ? ` — NIN ${hebergeur.nin}` : ''}
                        </p>
                        <p className="mt-1">
                            <span className="font-medium">Adresse :</span> {demande.adresse_residence || '—'}
                        </p>
                        <p className="mt-1">
                            <span className="font-medium">Hébergé(e) depuis le :</span>{' '}
                            {formatDate(demande.date_debut_hebergement)}
                        </p>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field
                            label="Nom et prénom du signataire (hébergeur)"
                            htmlFor="signataire_nom"
                            required
                            error={attestationForm.errors.signataire_nom}
                        >
                            <Input
                                id="signataire_nom"
                                value={attestationForm.data.signataire_nom ?? ''}
                                onChange={(event) => attestationForm.setData('signataire_nom', event.target.value)}
                                required
                            />
                        </Field>

                        <Field
                            label="Nom et prénom du signataire (hébergé)"
                            htmlFor="signataire_heberge_nom"
                            required
                            error={attestationForm.errors.signataire_heberge_nom}
                        >
                            <Input
                                id="signataire_heberge_nom"
                                value={attestationForm.data.signataire_heberge_nom ?? ''}
                                onChange={(event) =>
                                    attestationForm.setData('signataire_heberge_nom', event.target.value)
                                }
                                required
                            />
                        </Field>

                        <Field
                            label="Lien de parenté"
                            htmlFor="lien_parente"
                            error={attestationForm.errors.lien_parente}
                            hint="Facultatif."
                        >
                            <Input
                                id="lien_parente"
                                value={attestationForm.data.lien_parente ?? ''}
                                onChange={(event) => attestationForm.setData('lien_parente', event.target.value)}
                            />
                        </Field>

                        <Field
                            label="Lieu de signature"
                            htmlFor="lieu_signature"
                            required
                            error={attestationForm.errors.lieu_signature}
                        >
                            <Input
                                id="lieu_signature"
                                value={attestationForm.data.lieu_signature ?? ''}
                                onChange={(event) => attestationForm.setData('lieu_signature', event.target.value)}
                                required
                            />
                        </Field>

                        <Field
                            label="Date de signature"
                            htmlFor="date_signature"
                            required
                            error={attestationForm.errors.date_signature}
                        >
                            <Input
                                id="date_signature"
                                type="date"
                                value={attestationForm.data.date_signature ?? ''}
                                max={aujourdhui}
                                onChange={(event) => attestationForm.setData('date_signature', event.target.value)}
                                required
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <SignaturePad
                            label="Signature électronique de l'hébergeur"
                            value={attestationForm.data.signature_hebergeur}
                            onChange={(valeur) => attestationForm.setData('signature_hebergeur', valeur)}
                            error={attestationForm.errors.signature_hebergeur}
                            hint="L'hébergeur signe ici avec la souris ou le doigt."
                        />
                        <SignaturePad
                            label="Signature électronique de l'hébergé"
                            value={attestationForm.data.signature_heberge}
                            onChange={(valeur) => attestationForm.setData('signature_heberge', valeur)}
                            error={attestationForm.errors.signature_heberge}
                            hint="L'hébergé signe ici avec la souris ou le doigt."
                        />
                    </div>

                    <div className="space-y-3">
                        <div>
                            <Checkbox
                                id="consentement_hebergeur"
                                checked={attestationForm.data.consentement_hebergeur}
                                onChange={(event) =>
                                    attestationForm.setData('consentement_hebergeur', event.target.checked)
                                }
                                label="L'hébergeur signe et certifie sur l'honneur l'exactitude des informations."
                            />
                            {attestationForm.errors.consentement_hebergeur && (
                                <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                    {attestationForm.errors.consentement_hebergeur}
                                </p>
                            )}
                        </div>

                        <div>
                            <Checkbox
                                id="consentement_heberge"
                                checked={attestationForm.data.consentement_heberge}
                                onChange={(event) =>
                                    attestationForm.setData('consentement_heberge', event.target.checked)
                                }
                                label="L'hébergé signe et certifie sur l'honneur l'exactitude des informations."
                            />
                            {attestationForm.errors.consentement_heberge && (
                                <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                    {attestationForm.errors.consentement_heberge}
                                </p>
                            )}
                        </div>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
