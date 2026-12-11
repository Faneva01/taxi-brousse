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

L'application n'envoie pas de vrais e-mails. Chaque message (lien « Mot de passe oublié », lien de vérification de l'adresse) est écrit à la fin du fichier `app/log/mails.log`. Pour la démonstration :

```bash
tail -n 20 app/log/mails.log
```

Puis copier le lien dans le navigateur. Le lien commence par `http://localhost:8000`. Si le site tourne à une autre adresse, la donner au lancement :

```bash
APP_URL=http://localhost:8080 php -S localhost:8080 -t public
```

Après une mise à jour du dépôt, lancer `php db/init.php` : seules les nouvelles migrations sont appliquées, les données sont gardées.

## Comptes de démonstration

Mot de passe pour tous : `password123`

| Rôle | Email |
|---|---|
| Administrateur | admin@taxi-brousse.mg |
| Gestionnaire | gestionnaire@taxi-brousse.mg |
| Utilisateur | utilisateur@taxi-brousse.mg |

## Fonctionnalités

- Connexion, inscription avec vérification de l'adresse e-mail, profil (nom, email, mot de passe), mot de passe oublié
- Clients, trajets et réservations : liste avec tri, recherche et filtres, détail, création, modification, suppression
- Historique des statuts dans le détail de chaque réservation
- Tableau de bord : départs du jour, chiffre d'affaires, réservations en attente, graphique par jour
- Alertes du tableau de bord : départs presque complets (3 places ou moins dans les 7 jours) et réservations en retard, avec un lien vers la liste filtrée
- Préférences dans le profil : langue (français ou malagasy) et alertes affichées ou non, gardées sur le compte
- Corbeille (administrateur) : restaurer ou supprimer définitivement. Une restauration ne ramène jamais les données liées
- Administration (administrateur) : rôle des comptes, journal des actions sensibles (`/admin/journal`)
- Perte de connexion : bandeau « Hors ligne », message et bouton « Réessayer » si l'envoi d'un formulaire échoue, saisie gardée, pas de doublon en réessayant

| Rôle | Droits |
|---|---|
| Utilisateur | voit les trajets, gère ses propres réservations et les clients |
| Gestionnaire | en plus : trajets, toutes les réservations, annulation, suppression |
| Administrateur | en plus : corbeille (suppression définitive), rôles des comptes, journal |

Un compte dont l'adresse e-mail n'est pas vérifiée peut seulement consulter les données.

## Démonstration (niveau 3, partie 1)

1. **Mot de passe oublié** : sur la page de connexion, cliquer « Mot de passe oublié ? » et saisir `gestionnaire@taxi-brousse.mg`. Ouvrir le lien écrit dans `app/log/mails.log`, choisir un nouveau mot de passe, puis se connecter avec.
2. **Vérification de l'e-mail** : créer un compte avec « S'inscrire ». Une fois connecté, le compte peut seulement consulter. Ouvrir le lien de `mails.log` : le bandeau disparaît et la création est possible.
3. **Journal** : se connecter en `admin@taxi-brousse.mg`, menu « Journal ». Les actions précédentes y sont, filtrables par action, utilisateur et date.

## Démonstration (niveau 3, partie 2)

1. **Corbeille** : supprimer un client puis une de ses réservations. Dans « Corbeille », restaurer la réservation : refusé, le client est encore supprimé. Restaurer le client, puis la réservation.
2. **Alertes** : sur le tableau de bord, cliquer une alerte. La liste des réservations s'ouvre avec le bon filtre. Après `php db/init.php --fresh`, les données de démonstration donnent toujours une alerte de stock bas (départ dans 2 jours) et une alerte de retard (départ d'hier).
3. **Langue** : dans « Mon profil », choisir « Malagasy ». Se déconnecter, se reconnecter depuis un autre navigateur : le menu est toujours en malagasy.
4. **Perte de connexion** : ouvrir « Nouveau client », remplir le formulaire. Outils du navigateur (F12) → Réseau → « Hors ligne ». Cliquer « Enregistrer » : message, saisie gardée. Repasser en ligne, cliquer « Réessayer » : le client est créé une seule fois.

Seuls le menu, le tableau de bord et le profil sont traduits. Les autres pages restent en français.

Les heures de départ sont à l'heure de Madagascar (`Indian/Antananarivo`, dans `app/config/config.php`).

Pour revenir aux données de départ : `php db/init.php --fresh`.

## Tests

`tests/droits.sh` appelle chaque page avec chaque rôle (anonyme, utilisateur, gestionnaire, administrateur) et vérifie le code HTTP. Il essaie aussi des actions interdites (POST forgés). Il ne modifie aucune donnée.

```bash
php db/init.php --fresh                 # base de démonstration
php -S 127.0.0.1:8000 -t public         # dans un autre terminal
bash tests/droits.sh
```

## Fonctions non terminées ou limitées

| Fonction | État |
|---|---|
| Envoi des e-mails | Simulé : les messages sont écrits dans `app/log/mails.log`. Pas de vrai serveur d'envoi. |
| Traduction | Partielle : menu, tableau de bord, profil et messages réseau. Les autres pages restent en français. Le malagasy est à relire. |
| Mode hors ligne | Pas de consultation sans réseau (pas de service worker). On garde seulement la saisie et on réessaie. |
| Protection contre les doublons | Seulement pour les créations (clients, trajets, réservations), et dans la même session. |
| Tests automatisés | Seulement les droits (`tests/droits.sh`). Les parcours sont testés à la main. |
| Comptes de démonstration | Mot de passe connu (`password123`) : à changer avant une vraie utilisation. |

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
| `docs/note-recherche.md` | Note de recherche : une réponse par piste, avec ses sources |
| `tests/` | Test des droits par rôle |
