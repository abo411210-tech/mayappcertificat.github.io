<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Configuration de l'application

### Envoi des emails

En local, `MAIL_MAILER=log` écrit les messages dans `storage/logs/laravel.log`
sans les envoyer. Pour un envoi réel via Gmail :

1. Activer la validation en deux étapes sur le compte Google.
2. Créer un [mot de passe d'application](https://myaccount.google.com/apppasswords)
   (16 caractères, sans espaces).
3. Dans `.env`, renseigner `MAIL_USERNAME` (adresse Gmail) et `MAIL_PASSWORD`.
4. Passer `MAIL_MAILER` à `smtp` et `MAIL_FROM_ADDRESS` à la même adresse Gmail.
5. Vérifier avec `php artisan mail:test votre-adresse@gmail.com`.

La configuration `smtp.gmail.com:465` (`MAIL_SCHEME=smtps`) est déjà préparée.
Les notifications de changement de statut passent par la file d'attente :
le worker doit tourner (`php artisan queue:work`, ou le processus « queue » de Herd).

### QR codes des certificats

Les QR codes pointent par défaut vers `APP_URL`. Pour qu'ils soient scannables
depuis un téléphone, définir une adresse publique dans `.env` :

```env
CERTIFICAT_VERIFICATION_URL=https://votre-domaine.example
```

Puis régénérer les certificats : `php artisan certificats:regenerer`.

### Déploiement

La procédure complète (domaine fixe `certificats.<domaine>.dz`, secrets GitHub,
variables de production, vérifications et sécurité) est décrite dans
[DEPLOIEMENT.md](DEPLOIEMENT.md). Pour Laravel Cloud et l'enregistrement d'un
domaine `.dz`, voir le guide pas à pas
[DEPLOIEMENT-LARAVEL-CLOUD.md](DEPLOIEMENT-LARAVEL-CLOUD.md). Les workflows
CI/CD se trouvent dans [`.github/workflows`](.github/workflows).

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
