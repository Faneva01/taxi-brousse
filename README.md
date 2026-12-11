# Taxi-brousse

Application web de gestion pour une coopérative de taxi-brousse : voyageurs (clients), trajets et réservations.
Réalisée avec FlightPHP et SQLite.

## Prérequis

- PHP 8.x avec l'extension `pdo_sqlite` (vérifier avec `php -m`)
- Composer

## Installation

```bash
git clone https://github.com/Faneva01/taxi-brousse.git
cd taxi-brousse
composer install
php db/init.php
```

`php db/init.php` crée la base `db/taxi_brousse.sqlite` avec les tables et les données de démonstration.
Pour repartir d'une base neuve : `php db/init.php --fresh`.

## Lancement

```bash
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000

## Comptes de démonstration

Mot de passe pour tous : `password123`

| Rôle | Email |
|---|---|
| Administrateur | admin@taxi-brousse.mg |
| Gestionnaire | gestionnaire@taxi-brousse.mg |
| Utilisateur | utilisateur@taxi-brousse.mg |

## Organisation

| Dossier | Contenu |
|---|---|
| `app/config/routes.php` | Toutes les routes |
| `app/controllers/` | Contrôleurs |
| `app/models/` | Accès à la base |
| `app/views/` | Pages HTML |
| `app/middlewares/` | Contrôle de connexion et des droits |
| `db/Migrations/` | Création des tables |
| `db/Seeds/` | Données de démonstration |
| `docs/maquettes/` | Maquettes des écrans |
