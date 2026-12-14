import { Card, CardHeader, Field, Input, Textarea } from '@/Components/UI';
import { valeurDateInput } from '@/Components/DemandeUi';

export function valeursInitialesDemande() {
    return {
        commune: '',
        wilaya: '',
        adresse_residence: '',
        date_debut_hebergement: '',
        observations: '',
        piece_scannee: null,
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

export default function DemandeForm({ communes = [], wilayas = [], form, avecScan = false, pieceScannee = null }) {
    const { data, setData, errors } = form;

    const majHebergeur = (champ, valeur) => {
        setData('hebergeur', { ...data.hebergeur, [champ]: valeur });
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
                        title="Les pièces justificatives scannées"
                        description="Document scanné fourni par l'hébergé. Ce champ est obligatoire pour constituer le dossier."
                    />

                    <div className="space-y-4 px-6 py-5">
                        <Field
                            label="Les pièces justificatives scannées"
                            htmlFor="piece_scannee"
                            required
                            error={errors.piece_scannee}
                            hint="Scannez l'ensemble des pièces justificatives en un seul fichier PDF, JPG ou PNG (5 Mo maximum)."
                        >
                            <input
                                id="piece_scannee"
                                name="piece_scannee"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                onChange={(event) => setData('piece_scannee', event.target.files?.[0] ?? null)}
                                required
                                className="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:file:bg-indigo-900/40 dark:file:text-indigo-200"
                            />
                        </Field>

                        {data.piece_scannee && (
                            <p className="text-sm text-gray-600 dark:text-gray-300">
                                Fichier sélectionné : <strong>{data.piece_scannee.name}</strong>
                                {data.piece_scannee.size ? ` (${Math.ceil(data.piece_scannee.size / 1024)} Ko)` : ''}
                            </p>
                        )}

                        {pieceScannee?.libelle && (
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Type de pièce enregistré : {pieceScannee.libelle}.
                            </p>
                        )}
                    </div>
                </Card>
            )}
        </div>
    );
}
