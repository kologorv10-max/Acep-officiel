# Site ACEP Burkina

Site institutionnel de la microfinance ACEP Burkina (publication sur acep.bf), réalisé par GENYX SARL :
**Laravel 13 + Filament 5** (back office sous `/admin`).

## Organisation du dépôt

| Dossier | Contenu |
|---|---|
| racine | le site Laravel (`app/`, `config/`, `database/`, `resources/`, `routes/`, `tests/`…) |
| `public/` | **racine web** : c'est le seul dossier que le serveur doit servir |
| `doc/` | documentation : guide d'installation et d'exploitation, manuel d'utilisation du back office, cahier des charges, TDR |
| `doc/maquette/` | maquette HTML validée (référence visuelle, non servie en production) |
| `doc/outils/` | scripts de travail (import de la maquette, découpe des photos) |

## Installer une version de test

Prérequis : PHP 8.3, Composer 2, Node.js 24, MySQL 8 ou MariaDB 10.6+.

```bash
git clone <dépôt> acep && cd acep
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env          # puis renseigner base de données, APP_URL, ADMIN_EMAIL / ADMIN_PASSWORD…
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # données de départ et compte administrateur
php artisan storage:link
```

Faire pointer l'hôte virtuel sur le dossier `public/`. La procédure complète (réglages de production, e-mails,
sauvegardes, tâches planifiées, bascule de l'ancien site) est dans **[doc/exploitation.md](doc/exploitation.md)**.

## Documentation

- [doc/exploitation.md](doc/exploitation.md) : installation, exploitation, sauvegardes, mise en ligne.
- [doc/manuel-utilisation.md](doc/manuel-utilisation.md) : manuel du back office pour les équipes d'ACEP.
- [GUIDE_EDITEUR.md](GUIDE_EDITEUR.md) : guide de l'éditeur visuel des pages.
