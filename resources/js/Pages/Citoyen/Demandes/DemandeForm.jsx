import SignaturePad from '@/Components/SignaturePad';
import { Card, CardHeader, Checkbox, Field, Input, Textarea, buttonClass } from '@/Components/UI';
import { valeurDateInput } from '@/Components/DemandeUi';

const aujourdhui = new Date().toISOString().slice(0, 10);

const nomComplet = (personne = {}) => `${personne.prenom ?? ''} ${personne.nom ?? ''}`.trim();

export function valeursInitialesDemande(demandeur = {}) {
    return {
        commune: '',
        wilaya: '',
        adresse_residence: '',
        date_debut_hebergement: '',
        observations: '',
        pieces: {
            cni_heberge: null,
            cni_hebergeur: null,
            acte_naissance: null,
            justif_logement: null,
        },
        signataire_nom: '',
        signataire_heberge_nom: nomComplet(demandeur),
        signature_hebergeur: null,
        signature_heberge: null,
        lieu_signature: '',
        date_signature: aujourdhui,
        lien_parente: '',
        consentement_hebergeur: false,
        consentement_heberge: false,
        hebergeur: {
            nom: '',
            prenom: '',
            date_naissance: '',
            lieu_naissance: '',
            nin: '',
            num_piece_identite: '',
            date_delivrance_piece: '',
            autorite_delivrance: '',
            adresse: '',
            telephone: '',
            lien_parente: '',
        },
    };
}

export function valeursDepuisDemande(demande) {
    const hebergeur = demande.hebergeur ?? {};

    return {
        commune: demande.commune?.nom_fr ?? '',
        wilaya: demande.commune?.wilaya ?? '',
        adresse_residence: demande.adresse_residence ?? '',
        date_debut_hebergement: valeurDateInput(demande.date_debut_hebergement),
        observations: demande.observations ?? '',
        pieces: {},
        hebergeur: {
            nom: hebergeur.nom ?? '',
            prenom: hebergeur.prenom ?? '',
            date_naissance: valeurDateInput(hebergeur.date_naissance),
            lieu_naissance: hebergeur.lieu_naissance ?? '',
            nin: hebergeur.nin ?? '',
            num_piece_identite: hebergeur.num_piece_identite ?? '',
            date_delivrance_piece: valeurDateInput(hebergeur.date_delivrance_piece),
            autorite_delivrance: hebergeur.autorite_delivrance ?? '',
            adresse: hebergeur.adresse ?? '',
            telephone: hebergeur.telephone ?? '',
            lien_parente: hebergeur.lien_parente ?? '',
        },
    };
}

export default function DemandeForm({
    communes = [],
    wilayas = [],
    documents = [],
    demandeur = {},
    form,
    avecScan = false,
    avecAttestation = false,
}) {
    const { data, setData, errors } = form;

    const majHebergeur = (champ, valeur) => {
        setData('hebergeur', { ...data.hebergeur, [champ]: valeur });
    };

    const majDocument = (code, fichier) => {
        setData('pieces', { ...(data.pieces ?? {}), [code]: fichier });
    };

    return (
        <div className="space-y-6">
            <Card>
                <CardHeader title="Informations sur la demande" description="Commune et logement concernés par la demande." />

                <div className="space-y-5 px-6 py-5">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field
                            label="Commune"
                            htmlFor="commune"
                            required
                            error={errors.commune}
                            hint="Saisissez le nom de votre commune (ex. Corso)."
                        >
                            <Input
                                id="commune"
                                list="communes-suggestions"
                                value={data.commune}
                                onChange={(event) => setData('commune', event.target.value)}
                                placeholder="Ex. Corso"
                                autoComplete="off"
                                required
                            />
                            <datalist id="communes-suggestions">
                                {communes.map((commune) => (
                                    <option key={commune.id} value={commune.nom_fr} />
                                ))}
                            </datalist>
                        </Field>

                        <Field
                            label="Wilaya"
                            htmlFor="wilaya"
                            required
                            error={errors.wilaya}
                            hint="Saisissez la wilaya de la commune (ex. Boumerdès)."
                        >
                            <Input
                                id="wilaya"
                                list="wilayas-suggestions"
                                value={data.wilaya}
                                onChange={(event) => setData('wilaya', event.target.value)}
                                placeholder="Ex. Boumerdès"
                                autoComplete="off"
                                required
                            />
                            <datalist id="wilayas-suggestions">
                                {wilayas.map((wilaya) => (
                                    <option key={wilaya} value={wilaya} />
                                ))}
                            </datalist>
                        </Field>
                    </div>

                    <Field
                        label="Date de début d'hébergement"
                        htmlFor="date_debut_hebergement"
                        required
                        error={errors.date_debut_hebergement}
                        hint="Date depuis laquelle vous résidez au domicile de l'hébergeur."
                    >
                        <Input
                            id="date_debut_hebergement"
                            type="date"
                            value={data.date_debut_hebergement}
                            max={new Date().toISOString().slice(0, 10)}
                            onChange={(event) => setData('date_debut_hebergement', event.target.value)}
                            required
                        />
                    </Field>

                    <Field label="Adresse de résidence" htmlFor="adresse_residence" required error={errors.adresse_residence}>
                        <Input
                            id="adresse_residence"
                            value={data.adresse_residence}
                            onChange={(event) => setData('adresse_residence', event.target.value)}
                            placeholder="Ex. 12 rue des Oliviers, cité Les Palmiers"
                            required
                        />
                    </Field>

                    <Field label="Observations" htmlFor="observations" error={errors.observations} hint="Facultatif, 2 000 caractères maximum.">
                        <Textarea
                            id="observations"
                            rows={3}
                            value={data.observations}
                            onChange={(event) => setData('observations', event.target.value)}
                        />
                    </Field>
                </div>
            </Card>

            <Card>
                <CardHeader
                    title="Informations sur l'hébergeur"
                    description="Personne qui vous héberge et justificatif de son identité."
                />

                <div className="space-y-5 px-6 py-5">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="Prénom" htmlFor="hebergeur_prenom" required error={errors['hebergeur.prenom']}>
                            <Input
                                id="hebergeur_prenom"
                                value={data.hebergeur.prenom}
                                onChange={(event) => majHebergeur('prenom', event.target.value)}
                                autoComplete="given-name"
                                required
                            />
                        </Field>

                        <Field label="Nom" htmlFor="hebergeur_nom" required error={errors['hebergeur.nom']}>
                            <Input
                                id="hebergeur_nom"
                                value={data.hebergeur.nom}
                                onChange={(event) => majHebergeur('nom', event.target.value)}
                                autoComplete="family-name"
                                required
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="Date de naissance" htmlFor="hebergeur_date_naissance" error={errors['hebergeur.date_naissance']}>
                            <Input
                                id="hebergeur_date_naissance"
                                type="date"
                                value={data.hebergeur.date_naissance}
                                max={new Date().toISOString().slice(0, 10)}
                                onChange={(event) => majHebergeur('date_naissance', event.target.value)}
                            />
                        </Field>

                        <Field label="Lieu de naissance" htmlFor="hebergeur_lieu_naissance" error={errors['hebergeur.lieu_naissance']}>
                            <Input
                                id="hebergeur_lieu_naissance"
                                value={data.hebergeur.lieu_naissance}
                                onChange={(event) => majHebergeur('lieu_naissance', event.target.value)}
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field label="NIN" htmlFor="hebergeur_nin" error={errors['hebergeur.nin']} hint="15 à 18 chiffres (numéro d'identification national).">
                            <Input
                                id="hebergeur_nin"
                                value={data.hebergeur.nin}
                                onChange={(event) => majHebergeur('nin', event.target.value)}
                                inputMode="numeric"
                                maxLength={18}
                                placeholder="000000000000000000"
                            />
                        </Field>

                        <Field
                            label="Numéro de pièce d'identité"
                            htmlFor="hebergeur_num_piece_identite"
                            required
                            error={errors['hebergeur.num_piece_identite']}
                        >
                            <Input
                                id="hebergeur_num_piece_identite"
                                value={data.hebergeur.num_piece_identite}
                                onChange={(event) => majHebergeur('num_piece_identite', event.target.value)}
                                required
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field
                            label="Date de délivrance de la pièce"
                            htmlFor="hebergeur_date_delivrance_piece"
                            error={errors['hebergeur.date_delivrance_piece']}
                        >
                            <Input
                                id="hebergeur_date_delivrance_piece"
                                type="date"
                                value={data.hebergeur.date_delivrance_piece}
                                max={new Date().toISOString().slice(0, 10)}
                                onChange={(event) => majHebergeur('date_delivrance_piece', event.target.value)}
                            />
                        </Field>

                        <Field
                            label="Autorité de délivrance"
                            htmlFor="hebergeur_autorite_delivrance"
                            error={errors['hebergeur.autorite_delivrance']}
                        >
                            <Input
                                id="hebergeur_autorite_delivrance"
                                value={data.hebergeur.autorite_delivrance}
                                onChange={(event) => majHebergeur('autorite_delivrance', event.target.value)}
                                placeholder="Ex. APC d'Oran"
                            />
                        </Field>
                    </div>

                    <Field label="Adresse de l'hébergeur" htmlFor="hebergeur_adresse" required error={errors['hebergeur.adresse']}>
                        <Input
                            id="hebergeur_adresse"
                            value={data.hebergeur.adresse}
                            onChange={(event) => majHebergeur('adresse', event.target.value)}
                            required
                        />
                    </Field>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field
                            label="Téléphone de l'hébergeur"
                            htmlFor="hebergeur_telephone"
                            error={errors['hebergeur.telephone']}
                            hint="Format : 05/06/07 XX XX XX XX ou +213 5/6/7 XX XX XX XX."
                        >
                            <Input
                                id="hebergeur_telephone"
                                value={data.hebergeur.telephone}
                                onChange={(event) => majHebergeur('telephone', event.target.value)}
                                autoComplete="tel"
                                placeholder="+213 5 55 12 34 56"
                            />
                        </Field>

                        <Field label="Lien de parenté" htmlFor="hebergeur_lien_parente" error={errors['hebergeur.lien_parente']}>
                            <Input
                                id="hebergeur_lien_parente"
                                value={data.hebergeur.lien_parente}
                                onChange={(event) => majHebergeur('lien_parente', event.target.value)}
                                placeholder="Ex. Père, frère, ami…"
                            />
                        </Field>
                    </div>
                </div>
            </Card>

            {avecScan && (
                <Card>
                    <CardHeader
                        title="Pièces justificatives à scanner"
                        description="Scannez chaque document séparément : PDF, JPG ou PNG (5 Mo maximum par fichier)."
                    />

                    <div className="space-y-3 px-6 py-5">
                        {documents.map((document) => {
                            const champ = `pieces.${document.code}`;
                            const fichier = data.pieces?.[document.code] ?? null;

                            return (
                                <div
                                    key={document.code}
                                    className="rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {document.libelle}
                                                {document.obligatoire && <span className="ml-0.5 text-red-500">*</span>}
                                            </p>
                                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {fichier
                                                    ? `${fichier.name}${fichier.size ? ` (${Math.ceil(fichier.size / 1024)} Ko)` : ''}`
                                                    : 'Aucun fichier sélectionné.'}
                                            </p>
                                        </div>

                                        <div className="flex items-center gap-3">
                                            <input
                                                id={`document_${document.code}`}
                                                type="file"
                                                accept=".pdf,.jpg,.jpeg,.png"
                                                className="sr-only"
                                                onChange={(event) => {
                                                    majDocument(document.code, event.target.files?.[0] ?? null);
                                                    event.target.value = '';
                                                }}
                                            />
                                            <label
                                                htmlFor={`document_${document.code}`}
                                                className={buttonClass('secondary', 'sm', 'cursor-pointer')}
                                            >
                                                {fichier ? 'Remplacer' : 'Scanner'}
                                            </label>
                                            {fichier && (
                                                <button
                                                    type="button"
                                                    onClick={() => majDocument(document.code, null)}
                                                    className="text-xs font-medium text-red-600 hover:underline dark:text-red-400"
                                                >
                                                    Retirer
                                                </button>
                                            )}
                                        </div>
                                    </div>

                                    {errors[champ] && (
                                        <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors[champ]}</p>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </Card>
            )}

            {avecAttestation && (
                <Card>
                    <CardHeader
                        title="Attestation d'hébergement"
                        description="Formulaire à remplir conjointement par l'hébergé et l'hébergeur. Les deux parties signent en ligne ; le PDF signé est joint au dossier."
                    />

                    <div className="space-y-5 px-6 py-5">
                        <div className="rounded-md border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-200">
                            <p>
                                <span className="font-medium">Hébergé(e) :</span>{' '}
                                {nomComplet(demandeur) || data.signataire_heberge_nom || '—'}
                                {demandeur.nin ? ` — NIN ${demandeur.nin}` : ''}
                            </p>
                            <p className="mt-1">
                                <span className="font-medium">Hébergeur :</span>{' '}
                                {`${data.hebergeur.prenom} ${data.hebergeur.nom}`.trim() || '—'}
                                {data.hebergeur.nin ? ` — NIN ${data.hebergeur.nin}` : ''}
                            </p>
                            <p className="mt-1">
                                <span className="font-medium">Adresse :</span> {data.adresse_residence || '—'}
                            </p>
                            <p className="mt-1">
                                <span className="font-medium">Hébergé(e) depuis le :</span>{' '}
                                {valeurDateInput(data.date_debut_hebergement) || '—'}
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <Field
                                label="Nom et prénom du signataire (hébergeur)"
                                htmlFor="signataire_nom"
                                required
                                error={errors.signataire_nom}
                            >
                                <Input
                                    id="signataire_nom"
                                    value={data.signataire_nom ?? ''}
                                    onChange={(event) => setData('signataire_nom', event.target.value)}
                                    required
                                />
                            </Field>

                            <Field
                                label="Nom et prénom du signataire (hébergé)"
                                htmlFor="signataire_heberge_nom"
                                required
                                error={errors.signataire_heberge_nom}
                            >
                                <Input
                                    id="signataire_heberge_nom"
                                    value={data.signataire_heberge_nom ?? ''}
                                    onChange={(event) => setData('signataire_heberge_nom', event.target.value)}
                                    required
                                />
                            </Field>

                            <Field
                                label="Lien de parenté"
                                htmlFor="lien_parente"
                                error={errors.lien_parente}
                                hint="Facultatif."
                            >
                                <Input
                                    id="lien_parente"
                                    value={data.lien_parente ?? ''}
                                    onChange={(event) => setData('lien_parente', event.target.value)}
                                />
                            </Field>

                            <Field
                                label="Lieu de signature"
                                htmlFor="lieu_signature"
                                required
                                error={errors.lieu_signature}
                            >
                                <Input
                                    id="lieu_signature"
                                    value={data.lieu_signature ?? ''}
                                    onChange={(event) => setData('lieu_signature', event.target.value)}
                                    placeholder={data.commune || 'Ex. Oran'}
                                    required
                                />
                            </Field>

                            <Field
                                label="Date de signature"
                                htmlFor="date_signature"
                                required
                                error={errors.date_signature}
                            >
                                <Input
                                    id="date_signature"
                                    type="date"
                                    value={data.date_signature ?? ''}
                                    max={aujourdhui}
                                    onChange={(event) => setData('date_signature', event.target.value)}
                                    required
                                />
                            </Field>
                        </div>

                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <SignaturePad
                                label="Signature électronique de l'hébergeur"
                                value={data.signature_hebergeur}
                                onChange={(valeur) => setData('signature_hebergeur', valeur)}
                                error={errors.signature_hebergeur}
                                hint="L'hébergeur signe ici avec la souris ou le doigt."
                            />
                            <SignaturePad
                                label="Signature électronique de l'hébergé"
                                value={data.signature_heberge}
                                onChange={(valeur) => setData('signature_heberge', valeur)}
                                error={errors.signature_heberge}
                                hint="L'hébergé signe ici avec la souris ou le doigt."
                            />
                        </div>

                        <div className="space-y-3">
                            <div>
                                <Checkbox
                                    id="consentement_hebergeur"
                                    checked={data.consentement_hebergeur}
                                    onChange={(event) => setData('consentement_hebergeur', event.target.checked)}
                                    label="L'hébergeur signe et certifie sur l'honneur l'exactitude des informations."
                                />
                                {errors.consentement_hebergeur && (
                                    <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                        {errors.consentement_hebergeur}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Checkbox
                                    id="consentement_heberge"
                                    checked={data.consentement_heberge}
                                    onChange={(event) => setData('consentement_heberge', event.target.checked)}
                                    label="L'hébergé signe et certifie sur l'honneur l'exactitude des informations."
                                />
                                {errors.consentement_heberge && (
                                    <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                        {errors.consentement_heberge}
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>
                </Card>
            )}
        </div>
    );
}
