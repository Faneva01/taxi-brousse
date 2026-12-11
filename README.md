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

Par défaut, les erreurs n'affichent aucun détail technique (mode production).
Pour développer avec la barre de debug Tracy :

```bash
APP_DEBUG=1 php -S localhost:8000 -t public
```

## E-mails (envoi simulé)

L'application n'envoie pas de vrais e-mails. Chaque message (par exemple le lien « Mot de passe oublié ») est écrit à la fin du fichier `app/log/mails.log`. Pour la démonstration :

```bash
tail -n 20 app/log/mails.log
```

Puis copier le lien dans le navigateur. Le lien commence par `http://localhost:8000`. Si le site tourne à une autre adresse, la donner au lancement :

```bash
APP_URL=http://localhost:8080 php -S localhost:8080 -t public
```

Après une mise à jour du dépôt, lancer `php db/init.php` pour créer les nouvelles tables.

## Comptes de démonstration

Mot de passe pour tous : `password123`

| Rôle | Email |
|---|---|
| Administrateur | admin@taxi-brousse.mg |
| Gestionnaire | gestionnaire@taxi-brousse.mg |
| Utilisateur | utilisateur@taxi-brousse.mg |

## Fonctionnalités

- Connexion, inscription, profil (nom, email, mot de passe), mot de passe oublié
- Clients, trajets et réservations : liste avec tri, recherche et filtres, détail, création, modification, suppression
- Tableau de bord : départs du jour, chiffre d'affaires, réservations en attente, graphique par jour
- Corbeille (administrateur) : restaurer ou supprimer définitivement

| Rôle | Droits |
|---|---|
| Utilisateur | voit les trajets, gère ses propres réservations et les clients |
| Gestionnaire | en plus : trajets, toutes les réservations, annulation, suppression |
| Administrateur | en plus : corbeille (suppression définitive) |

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
| `docs/charte.md` | Charte graphique (couleurs, contraste, ton) |
| `db/schema.md` | Schéma de la base |
