# Déploiement en production

Ce document décrit la procédure sécurisée de mise en ligne de l'application
sur un domaine fixe (`https://certificats.<domaine>.dz`) avec GitHub et une
plateforme d'hébergement managée (Laravel Cloud, Forge, etc.).

> Pour Laravel Cloud et l'enregistrement du domaine `.dz`, suivre le guide
> détaillé [`DEPLOIEMENT-LARAVEL-CLOUD.md`](DEPLOIEMENT-LARAVEL-CLOUD.md).

> Règle d'or : **aucun secret dans Git**. Les mots de passe, clés et webhooks
> vivent uniquement dans les secrets GitHub et dans l'interface de la
> plateforme d'hébergement.

---

## 1. Prérequis

- Un dépôt GitHub **privé** contenant le projet.
- L'accès administrateur au gestionnaire DNS du domaine `apc.dz`.
- Un compte sur la plateforme d'hébergement (Laravel Cloud, Forge…).
- PHP 8.4 et Node.js 22 côté plateforme (ou build géré par la plateforme).
- Une base de données MySQL (ou PostgreSQL) de production.

## 2. Domaine et certificat TLS

1. Créer l'enregistrement DNS du domaine fixe :
   - `certificats.<domaine>.dz` → adresse fournie par la plateforme (CNAME ou A).
2. Ajouter le domaine dans la plateforme d'hébergement.
3. Activer le certificat TLS automatique (Let's Encrypt) et forcer HTTPS.
4. Vérifier que `https://certificats.<domaine>.dz` répond sans avertissement.

Le domaine ne doit **jamais** être un tunnel temporaire : les QR codes des
certificats sont générés à partir de `CERTIFICAT_VERIFICATION_URL` et
resteraient valables plusieurs mois.

## 3. Secrets GitHub

Dans **Settings → Secrets and variables → Actions**, créer :

| Secret | Rôle |
| --- | --- |
| `DEPLOY_WEBHOOK` | URL de déploiement fournie par la plateforme (Laravel Cloud, Forge…). Utilisée par `.github/workflows/deploy.yml`. |

Puis, dans **Settings → Environments**, créer l'environnement `production` et
y ajouter une règle de protection (validation manuelle si souhaité). Le job de
déploiement utilise cet environnement.

Ne jamais écrire un secret en clair dans un workflow, un fichier `.env`
versionné, un ticket ou une capture d'écran.

## 4. Variables d'environnement de la plateforme

Ne pas envoyer `.env` sur le serveur : renseigner les variables dans
l'interface de la plateforme, à partir du modèle
[`.env.production.example`](.env.production.example).

Valeurs indispensables :

```env
APP_NAME="APC Résidence"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://certificats.<domaine>.dz
CERTIFICAT_VERIFICATION_URL=https://certificats.<domaine>.dz
APP_KEY=            # générer avec : php artisan key:generate --show
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=…
DB_PORT=3306
DB_DATABASE=…
DB_USERNAME=…
DB_PASSWORD=…
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=…
MAIL_PASSWORD=…        # mot de passe d'application Gmail
# Avec Gmail, l'expéditeur doit être identique à MAIL_USERNAME.
MAIL_FROM_ADDRESS=…
```

Points d'attention :

- `APP_DEBUG=false` en production (ne jamais exposer les traces).
- `APP_KEY` différente de celle du poste local, conservée dans un coffre-fort.
- `CERTIFICAT_VERIFICATION_URL` doit correspondre exactement au domaine public.
- Le worker de file d'attente et le planificateur doivent être activés sur la
  plateforme (les notifications de changement de statut sont mises en file).

## 5. Procédure de déploiement

1. Pousser sur la branche `main` (ou lancer manuellement le workflow
   **Déploiement en production** depuis l'onglet *Actions*).
2. Le workflow **CI** s'exécute : Pint, tests PHP, build des assets.
3. Si la CI réussit, le workflow de déploiement appelle le webhook de la
   plateforme avec le secret `DEPLOY_WEBHOOK`.
4. La plateforme récupère le commit, installe les dépendances, compile les
   assets et exécute les commandes de post-déploiement.

Commandes de post-déploiement recommandées (à déclarer dans la plateforme) :

```bash
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Après la mise en ligne, si le domaine a changé :

```bash
php artisan certificats:regenerer
```

Cette commande réécrit les PDF existants avec l'URL de vérification courante.

## 6. Vérifications après déploiement

- [ ] `https://certificats.<domaine>.dz` s'ouvre en HTTPS.
- [ ] Connexion administrateur / citoyen fonctionnelle.
- [ ] Page publique `/verification/{code}` affiche les informations du certificat.
- [ ] Un QR code imprimé ouvre bien cette page depuis un téléphone.
- [ ] Un email de test part réellement : `php artisan mail:test adresse@exemple.dz`.
- [ ] Le worker de file consomme les jobs (`php artisan queue:monitor` ou logs).
- [ ] Les PDF contiennent signature, cachet et QR code.
- [ ] Les logs ne contiennent ni secret ni donnée personnelle superflue.

## 7. Sécurité

- **Dépôt privé** + protection de `main` : pull request obligatoire, CI verte,
  revue avant fusion.
- **2FA obligatoire** sur GitHub et sur la plateforme d'hébergement.
- **Moindre privilège** : un token de déploiement par environnement, révocable.
- `.env`, dumps SQL et clés privées sont ignorés par Git (voir `.gitignore`).
- Rotation des secrets (mot de passe SMTP, webhook, base de données) après tout
  départ ou incident.
- Sauvegardes chiffrées de la base et du disque `storage/app/private`
  (certificats, signatures) avec tests de restauration.
- Mises à jour de sécurité suivies via Dependabot (`.github/dependabot.yml`).
- Journalisation des accès et alertes sur les erreurs 5xx.
- Ne pas exposer les certificats autrement que par la page de vérification
  publique et les téléchargements authentifiés.

## 8. Retour arrière

1. Dans la plateforme, redéployer le dernier commit stable (rollback intégré).
2. Si une migration est en cause, restaurer la sauvegarde de base de données
   correspondante **avant** de redéployer.
3. Vérifier de nouveau les points de la section 6.

## 9. Dépannage

| Symptôme | Piste |
| --- | --- |
| QR code pointe vers un domaine local | `CERTIFICAT_VERIFICATION_URL` absent → relancer `php artisan certificats:regenerer`. |
| Aucun email reçu | Vérifier `MAIL_*`, tester `php artisan mail:test`, consulter les logs. |
| Notification de demande non reçue | Worker de file arrêté → `php artisan queue:restart`, vérifier la plateforme. |
| Erreur 500 après déploiement | Vérifier `APP_KEY`, les migrations, les droits sur `storage/` et `bootstrap/cache/`. |
| Assets absents | `npm ci && npm run build` (ou build de la plateforme) puis redéploiement. |
