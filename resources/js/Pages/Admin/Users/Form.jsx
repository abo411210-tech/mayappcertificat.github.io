import AppLayout from '@/Layouts/AppLayout';
import { Alert, Button, Card, CardHeader, Checkbox, Field, Input, Select } from '@/Components/UI';
import { Head, Link, useForm } from '@inertiajs/react';

const roleLabels = {
    citoyen: 'Citoyen',
    agent_accueil: "Agent d'accueil",
    chef_service: 'Chef de service',
    signataire: 'Signataire',
    admin: 'Administrateur',
};

export default function Form({ user = null, roles = [], communes = [] }) {
    const enEdition = Boolean(user?.id);

    const form = useForm({
        role_id: user?.role_id ?? '',
        commune_id: user?.commune_id ?? '',
        nom: user?.nom ?? '',
        prenom: user?.prenom ?? '',
        email: user?.email ?? '',
        telephone: user?.telephone ?? '',
        nin: user?.nin ?? '',
        password: '',
        est_actif: user?.est_actif ?? true,
    });

    const { data, setData, post, put, processing, errors } = form;

    const soumettre = (event) => {
        event.preventDefault();

        if (enEdition) {
            put(route('admin.users.update', user.id), { preserveScroll: true });
        } else {
            post(route('admin.users.store'), { preserveScroll: true });
        }
    };

    const aDesErreurs = Object.keys(errors).length > 0;

    return (
        <AppLayout title={enEdition ? 'Modifier un utilisateur' : 'Nouvel utilisateur'}>
            <Head title={enEdition ? 'Modifier un utilisateur' : 'Nouvel utilisateur'} />

            <form onSubmit={soumettre} className="space-y-6">
                <p className="text-sm text-gray-500 dark:text-gray-400">
                    {enEdition
                        ? "Mettez à jour les informations du compte. Laissez le mot de passe vide pour le conserver."
                        : "Renseignez les informations du nouveau compte. Les champs marqués d'un astérisque sont obligatoires."}
                </p>

                {aDesErreurs && (
                    <Alert variant="error">Certains champs sont invalides. Merci de vérifier le formulaire ci-dessous.</Alert>
                )}

                <Card>
                    <CardHeader title="Informations personnelles" description="Identité et coordonnées de l'utilisateur." />
                    <div className="space-y-5 px-6 py-5">
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <Field label="Prénom" htmlFor="prenom" required error={errors.prenom}>
                                <Input
                                    id="prenom"
                                    value={data.prenom}
                                    onChange={(event) => setData('prenom', event.target.value)}
                                    autoComplete="given-name"
                                    required
                                />
                            </Field>

                            <Field label="Nom" htmlFor="nom" required error={errors.nom}>
                                <Input
                                    id="nom"
                                    value={data.nom}
                                    onChange={(event) => setData('nom', event.target.value)}
                                    autoComplete="family-name"
                                    required
                                />
                            </Field>
                        </div>

                        <Field label="Adresse e-mail" htmlFor="email" required error={errors.email}>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(event) => setData('email', event.target.value)}
                                autoComplete="email"
                                required
                            />
                        </Field>

                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <Field
                                label="Téléphone"
                                htmlFor="telephone"
                                error={errors.telephone}
                                hint="Format : 05/06/07 XX XX XX XX ou +213 5/6/7 XX XX XX XX."
                            >
                                <Input
                                    id="telephone"
                                    value={data.telephone}
                                    onChange={(event) => setData('telephone', event.target.value)}
                                    autoComplete="tel"
                                    placeholder="+213 5 55 12 34 56"
                                />
                            </Field>

                            <Field label="NIN" htmlFor="nin" error={errors.nin} hint="18 chiffres (numéro d'identification national).">
                                <Input
                                    id="nin"
                                    value={data.nin}
                                    onChange={(event) => setData('nin', event.target.value)}
                                    inputMode="numeric"
                                    placeholder="000000000000000000"
                                />
                            </Field>
                        </div>
                    </div>
                </Card>

                <Card>
                    <CardHeader title="Compte et accès" description="Rôle, rattachement et sécurité du compte." />
                    <div className="space-y-5 px-6 py-5">
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <Field label="Rôle" htmlFor="role_id" required error={errors.role_id}>
                                <Select
                                    id="role_id"
                                    value={data.role_id}
                                    onChange={(event) => setData('role_id', event.target.value)}
                                    required
                                >
                                    <option value="">— Sélectionner un rôle —</option>
                                    {roles.map((role) => (
                                        <option key={role.id} value={role.id}>
                                            {roleLabels[role.nom] ?? role.nom}
                                        </option>
                                    ))}
                                </Select>
                            </Field>

                            <Field label="Commune" htmlFor="commune_id" error={errors.commune_id} hint="Optionnel pour les comptes sans rattachement communal.">
                                <Select
                                    id="commune_id"
                                    value={data.commune_id ?? ''}
                                    onChange={(event) => setData('commune_id', event.target.value)}
                                >
                                    <option value="">— Aucune commune —</option>
                                    {communes.map((commune) => (
                                        <option key={commune.id} value={commune.id}>
                                            {commune.nom_fr}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                        </div>

                        <Field
                            label="Mot de passe"
                            htmlFor="password"
                            required={!enEdition}
                            error={errors.password}
                            hint={
                                enEdition
                                    ? 'Laisser vide pour conserver le mot de passe actuel.'
                                    : 'Au moins 10 caractères, avec majuscule, minuscule et chiffre.'
                            }
                        >
                            <Input
                                id="password"
                                type="password"
                                value={data.password}
                                onChange={(event) => setData('password', event.target.value)}
                                autoComplete="new-password"
                                required={!enEdition}
                            />
                        </Field>

                        <div className="rounded-md border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900/40">
                            <Checkbox
                                label="Compte actif (l'utilisateur peut se connecter)"
                                checked={Boolean(data.est_actif)}
                                onChange={(event) => setData('est_actif', event.target.checked)}
                            />
                        </div>
                    </div>
                </Card>

                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Link href={route('admin.users.index')} className="text-sm text-gray-600 hover:underline dark:text-gray-300">
                        Annuler
                    </Link>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Enregistrement…' : enEdition ? 'Enregistrer les modifications' : "Créer l'utilisateur"}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
