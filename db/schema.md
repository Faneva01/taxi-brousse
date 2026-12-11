# Modèle de données — taxi-brousse

| Entité du cahier | Table | Sens dans taxi-brousse |
|---|---|---|
| User | `users` (+ `roles`) | Employé qui utilise l'application |
| Customer | `customers` | Voyageur |
| Category | `categories` | Type de prestation (Standard, VIP, Colis) |
| Product | `products` | Trajet vendu (départ → arrivée, tarif) |
| Order | `orders` (+ `order_status`) | Réservation et son statut |
| OrderLine | `order_lines` | Ligne de réservation (trajet × nombre de places) |
| — (niveau 3) | `password_resets`, `password_reset_requests` | Mot de passe oublié : jetons et limite des demandes |
| — (niveau 3) | `email_verifications` | Liens de vérification d'adresse (inscription, changement d'adresse) |
| AuditLog | `audit_logs` | Journal des actions sensibles |
| — (niveau 3) | `order_status_history` | Historique des changements de statut |
| UserPreference | `user_preferences` | Langue et notifications de chaque compte |

```mermaid
erDiagram
    roles ||--o{ users : "a"
    users ||--o{ orders : "saisit"
    customers ||--o{ orders : "passe"
    orders ||--|{ order_lines : "contient"
    products ||--o{ order_lines : "concerne"
    categories ||--o{ products : "classe"
    order_status ||--o{ orders : "qualifie"
    users ||--o{ password_resets : "demande"
    users ||--o{ email_verifications : "confirme"
    orders ||--o{ order_status_history : "historique"
    users ||--o| user_preferences : "règle"

    roles {
        INTEGER id PK
        TEXT libelle UK
    }
    users {
        INTEGER id PK
        TEXT nom
        TEXT prenom
        TEXT email UK
        TEXT mot_de_passe "hash"
        INTEGER id_role FK
        INTEGER actif
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at "suppression logique"
        TEXT email_verified_at "NULL = non vérifiée"
    }
    customers {
        INTEGER id PK
        TEXT nom
        TEXT prenom
        TEXT telephone UK
        TEXT cin UK "facultatif"
        TEXT email
        TEXT adresse
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at "suppression logique"
    }
    categories {
        INTEGER id PK
        TEXT libelle UK
        TEXT description
        TEXT deleted_at
    }
    products {
        INTEGER id PK
        TEXT code UK
        TEXT ville_depart
        TEXT ville_arrivee
        INTEGER prix "Ariary"
        INTEGER duree_minutes
        INTEGER places_max
        INTEGER actif
        INTEGER id_categorie FK
        TEXT deleted_at
    }
    orders {
        INTEGER id PK
        TEXT reference UK
        INTEGER id_customer FK
        INTEGER id_user FK
        TEXT date_depart
        INTEGER id_statut FK
        TEXT deleted_at
    }
    order_status {
        INTEGER id PK
        TEXT libelle UK "en_attente, confirmee, annulee, terminee"
    }
    password_resets {
        INTEGER id PK
        INTEGER id_user FK
        TEXT token_hash UK "SHA-256 du jeton"
        TEXT expires_at "création + 30 min"
        TEXT used_at "rempli = inutilisable"
        TEXT created_at
    }
    password_reset_requests {
        INTEGER id PK
        TEXT email "même si aucun compte"
        TEXT ip
        TEXT created_at
    }
    order_status_history {
        INTEGER id PK
        INTEGER id_order FK
        INTEGER ancien_statut FK "NULL = création"
        INTEGER nouveau_statut FK
        INTEGER id_user FK
        TEXT created_at
    }
    email_verifications {
        INTEGER id PK
        INTEGER id_user FK
        TEXT email "adresse à confirmer"
        TEXT token_hash UK
        TEXT expires_at "création + 24 h"
        TEXT used_at
        TEXT created_at
    }
    audit_logs {
        INTEGER id PK
        INTEGER id_user "auteur, sans clé étrangère"
        TEXT user_label "nom et email de l'auteur"
        TEXT action
        TEXT cible_type
        INTEGER cible_id
        TEXT details "jamais de mot de passe ni de jeton"
        TEXT ip
        TEXT created_at
    }
    user_preferences {
        INTEGER id_user PK, FK
        TEXT langue "fr ou mg"
        INTEGER notifications "0 ou 1"
        TEXT updated_at
    }
    order_lines {
        INTEGER id PK
        INTEGER id_order FK
        INTEGER id_product FK
        INTEGER quantite "> 0"
        INTEGER prix_unitaire "copie du prix"
    }
```

## Choix importants

- **Suppression logique** (`deleted_at`) sur users, customers, categories, products et orders : on garde l'historique des réservations.
- **Clés étrangères en `RESTRICT`** : impossible de supprimer définitivement un voyageur, un trajet ou une catégorie encore utilisés. Seules les lignes suivent leur réservation (`order_lines` en `ON DELETE CASCADE`).
- **`prix_unitaire` recopié** dans `order_lines` : un changement de tarif ne modifie pas les anciennes réservations.
- **Montants en `INTEGER` (Ariary)** : pas de décimales, donc pas d'erreurs d'arrondi.
- **Total d'une réservation non stocké** : il se calcule par `SUM(quantite * prix_unitaire)`, ce qui évite une donnée en double qui pourrait devenir incohérente.
- **Statut dans une table `order_status`** : on peut ajouter un statut sans modifier la structure de `orders`, et la clé étrangère empêche un statut inconnu.
- **Contraintes `CHECK`** : quantité > 0, prix ≥ 0, ville de départ ≠ ville d'arrivée.
- **SQLite** : les clés étrangères ne sont vérifiées qu'avec `PRAGMA foreign_keys = ON` (activé dans `db/init.php` et à activer aussi à la connexion de l'application).
- **Jetons de réinitialisation hachés** (`password_resets.token_hash`) : si la base fuite, les liens ne sont pas utilisables. Un jeton expire après 30 minutes et ne sert qu'une fois (`used_at`). Les jetons d'un compte supprimé définitivement sont effacés avec lui (`ON DELETE CASCADE`).
- **`password_reset_requests` sans clé étrangère** : on enregistre aussi les demandes pour une adresse sans compte, pour appliquer la même limite (3 par adresse et 10 par IP en une heure) sans révéler quelles adresses existent.
- **Changement d'adresse e-mail en deux temps** : la nouvelle adresse est gardée dans `email_verifications`. `users.email` ne change qu'au clic sur le lien. L'ancienne adresse reste donc utilisable jusque-là.
- **`audit_logs` sans clé étrangère** : le journal garde la trace d'une action même si le compte de l'auteur est effacé ensuite. `user_label` garde le nom et l'email au moment de l'action.
- **Table `migrations`** (créée par `db/init.php`) : liste des migrations déjà appliquées. Une migration n'est jamais relancée, ce qui permet les `ALTER TABLE`.
- **`user_preferences` : une ligne par compte**, créée au premier enregistrement. Sans ligne, on prend les valeurs par défaut (français, notifications actives), donc pas de seed nécessaire.
- **Historique des statuts** : une ligne par changement (ancien statut, nouveau, qui, quand), écrite dans la même transaction que le changement. Elle est supprimée avec sa réservation (`ON DELETE CASCADE`).
