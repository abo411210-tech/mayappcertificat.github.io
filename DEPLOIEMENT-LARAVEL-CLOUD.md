# Mise en ligne sur Laravel Cloud avec un domaine .dz

Ce guide complète [`DEPLOIEMENT.md`](DEPLOIEMENT.md) pour le cas réel de
l'application : hébergement **Laravel Cloud** et domaine officiel
**`.dz` enregistré auprès du NIC.DZ**.

## 0. Pourquoi le QR code affiche « Ce site est inaccessible »

Le domaine encodé dans les certificats actuellement (`certificats.apc.dz`)
n'existe pas dans le DNS public :

```
certificats.apc.dz → NXDOMAIN
apc.dz             → NXDOMAIN (aucune délégation .dz)
```

`NXDOMAIN` signifie qu'aucun enregistrement DNS n'existe : le nom de domaine
n'est pas enregistré. Aucune configuration de l'application ne peut corriger
cela ; il faut **un domaine réellement enregistré** et **une application
déployée**.

## 1. Vue d'ensemble

1. Pousser le code sur un dépôt GitHub privé.
2. Déployer sur Laravel Cloud et tester avec le **domaine par défaut**
   (`https://<application>.laravel.cloud`).
3. Enregistrer le domaine `.dz` au NIC.DZ, configurer le DNS, puis brancher
   ce domaine dans Laravel Cloud.
4. Mettre à jour `CERTIFICAT_VERIFICATION_URL`, régénérer les PDF et
   **réimprimer** les certificats.

> Les certificats déjà imprimés (nos 22 et 23) restent invalides tant qu'ils
> contiennent l'ancienne URL. Ils doivent être régénérés puis réimprimés.

---

## 2. Étape 1 — Dépôt GitHub privé

1. Créer un dépôt **privé** sur GitHub (ne pas initialiser avec un README).
2. Dans le projet local :

```bash
git remote add origin https://github.com/<compte>/<depot>.git
git push -u origin main
```

3. Activer la protection de `main` : pull request obligatoire, CI verte,
   2FA sur le compte GitHub.

Le workflow `.github/workflows/ci.yml` exécute Pint, les tests et le build.
Le workflow `.github/workflows/deploy.yml` peut appeler un webhook de
déploiement (secret `DEPLOY_WEBHOOK`). Avec Laravel Cloud, le déploiement
automatique sur `main` peut aussi être activé directement dans la plateforme.

---

## 3. Étape 2 — Déployer sur Laravel Cloud (domaine par défaut)

### 3.1 Créer l'application

1. Se connecter à <https://cloud.laravel.com> avec GitHub.
2. **Create application** → sélectionner le dépôt et la branche `main`.
3. Région : la plus proche de l'Algérie (Europe).
4. PHP : **8.4** (le projet exige `^8.2` ; 8.4 est recommandé).

### 3.2 Base de données

1. Dans l'application : **Resources → Database → Create database**
   (MySQL ou PostgreSQL managé).
2. Attacher la base à l'environnement `production`.

### 3.3 Variables d'environnement

Coller les variables de [`.env.production.example`](.env.production.example)
dans **Environment → Variables**, en adaptant :

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...            # php artisan key:generate --show
APP_URL=https://<application>.laravel.cloud
CERTIFICAT_VERIFICATION_URL=https://<application>.laravel.cloud

DB_CONNECTION=mysql
DB_HOST=...                   # fourni par Laravel Cloud
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
TRUSTED_PROXIES=*

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=...
MAIL_PASSWORD=...             # mot de passe d'application Gmail
MAIL_FROM_ADDRESS=...         # identique à MAIL_USERNAME
```

### 3.4 Commandes de build et de déploiement

**Build** (ordre conseillé) :

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

**Deploy** :

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan queue:restart

# Une seule fois, si des comptes ont été créés avant le SMTP :
php artisan utilisateurs:verifier-emails --tous
```

### 3.5 Worker et planificateur

1. **Workers** : ajouter un worker de file (`php artisan queue:work`).
   Les notifications de changement de statut sont mises en file.
2. **Scheduler** : activer le planificateur Laravel Cloud
   (`php artisan schedule:run` chaque minute).

### 3.6 Premier déploiement et test

1. Lancer le déploiement, attendre que la CI et les migrations passent.
2. Ouvrir `https://<application>.laravel.cloud` : la page d'accueil doit
   s'afficher.
3. Tester la vérification :
   `https://<application>.laravel.cloud/verification/<code>`.
4. Pour valider les QR codes **avant** le domaine définitif :

```bash
# Dans le terminal Laravel Cloud de l'environnement
php artisan certificats:regenerer
```

Les PDF régénérés contiennent alors l'URL `*.laravel.cloud`. C'est une URL
**provisoire** : ne pas distribuer ces certificats définitivement.

---

## 4. Étape 3 — Enregistrer le domaine .dz

L'enregistrement se fait auprès du **NIC.DZ** (<https://www.nic.dz>).

1. Choisir un nom explicite pour la commune, par exemple :

   | Nom | Remarque |
   | --- | --- |
   | `apc-isser.dz` | recommandé, lisible et non ambigu |
   | `apcisser.dz` | variante sans tiret |
   | `isser.dz` | plus court, mais souvent déjà pris |

2. Constituer le dossier demandé par le NIC.DZ : formulaire d'enregistrement,
   courrier officiel de l'APC, justificatif de la structure et pièce
   d'identité du signataire.
3. Effectuer le paiement et attendre la validation (délai administratif).
4. Une fois le domaine délégué, choisir un serveur DNS :
   - **Cloudflare** (gratuit) : ajouter le site, puis remplacer les NS chez
     le NIC.DZ par ceux fournis par Cloudflare ;
   - ou le DNS du registrar.

> Le nom retenu doit être décidé **avant** de générer les certificats
> définitifs. L'URL des QR codes est figée dans chaque PDF.

---

## 5. Étape 4 — Brancher le domaine définitif

### 5.1 Dans Laravel Cloud

1. **Settings → Domains → Add domain** : `certificats.apc-isser.dz`
   (ou `certificats.<domaine>.dz`).
2. Laravel Cloud affiche la cible DNS (CNAME ou A). La créer chez le
   gestionnaire DNS :

   ```text
   Type   Nom            Valeur
   CNAME  certificats    <cible-fournie-par-laravel-cloud>
   ```

3. Attendre la propagation puis activer/forcer HTTPS (certificat TLS
   automatique).

### 5.2 Mettre à jour l'application

Dans les variables d'environnement :

```env
APP_URL=https://certificats.apc-isser.dz
CERTIFICAT_VERIFICATION_URL=https://certificats.apc-isser.dz
```

Puis, dans le terminal de l'environnement :

```bash
php artisan optimize:clear
php artisan config:cache
php artisan certificats:regenerer
php artisan queue:restart
```

La commande refuse de régénérer en production si le domaine ne résout pas
(garde-fou anti-`NXDOMAIN`). En cas de besoin exceptionnel :
`php artisan certificats:regenerer --force`.

### 5.3 Vérifier et réimprimer

1. Vérifier que `https://certificats.<domaine>.dz` s'ouvre en HTTPS.
2. Scanner le QR d'un certificat régénéré depuis un téléphone **hors du
   réseau local**.
3. Réimprimer les certificats 22 et 23, puis les remplacer dans les dossiers.

---

## 6. Contrôles avant mise en service

```bash
php artisan app:verifier-production
```

Cette commande vérifie notamment que :

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en HTTPS ;
- `CERTIFICAT_VERIFICATION_URL` est en HTTPS ;
- **le domaine des QR codes résout dans le DNS** ;
- **la page de vérification répond publiquement en 2xx** ;
- les cookies de session sont sécurisés, le SMTP est configuré, la base
  répond, `storage/` et `bootstrap/cache/` sont accessibles en écriture.

## 7. Dépannage

| Symptôme | Cause probable | Action |
| --- | --- | --- |
| `DNS_PROBE_FINISHED_NXDOMAIN` | domaine non enregistré ou non délégué | enregistrer le domaine au NIC.DZ, vérifier les NS |
| `NXDOMAIN` sur le sous-domaine seul | enregistrement `certificats` absent | créer le CNAME/A chez le gestionnaire DNS |
| Page Laravel en erreur 500 | `APP_KEY`, migrations, droits | consulter les logs Laravel Cloud |
| QR code ancien domaine | PDF non régénéré | `php artisan certificats:regenerer` |
| Emails non reçus | SMTP / worker | `php artisan mail:test`, vérifier le worker |
