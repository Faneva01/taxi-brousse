# API Taxi-Brousse

## v1

> **Dépréciée.** Retrait prévu le 30 juin 2027. Utilisez la v2.

Base : `/api/v1`. Réponses en JSON.

**Accès** : même session et mêmes droits que le site. Pour se connecter et définir `$B`, voir le début des exemples de la v2. `POST` et `PUT` exigent `Content-Type: application/json`.

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/reservations` | Liste complète, triée par référence | 200, 401 |
| GET | `/reservations/{id}` | Une réservation avec ses lignes | 200, 401, 403, 404 |
| POST | `/reservations` | Créer (en attente) | 201 + `Location`, 400, 401, 403 |
| PUT | `/reservations/{id}` | Remplacer client, départ et lignes | 200, 400, 401, 403, 404, 409 |
| DELETE | `/reservations/{id}` | Supprimer (suppression logique) | 204, 401, 403, 404, 409 |

**Corps de `POST` et `PUT`** : `id_customer`, `date_depart` (`AAAA-MM-JJ HH:MM`), `lignes` (1 à 10 lignes `{ "id_product": id du trajet, "quantite": places }`).

`id_statut` : 1 en attente, 2 confirmée, 3 annulée, 4 terminée.

**Erreur** : `{ "erreur": "message" }`. Pour une erreur de validation : `{ "erreur": "champ : message" }`.

**En-têtes de chaque réponse v1**

```
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

### Exemples

**Liste**

```bash
curl -i -b cookies.txt $B/api/v1/reservations
```

```
HTTP/1.1 200 OK

[{"id":1,"reference":"RES-20261211-0001","date_depart":"2026-12-12 06:00","id_statut":2,"id_user":3,"id_customer":1,"client_nom":"Rakoto","client_prenom":"Jean","saisi_par":"Taxi Utilisateur","total":130000}, ... ]
```

**Un élément**

```bash
curl -i -b cookies.txt $B/api/v1/reservations/1
```

```
HTTP/1.1 200 OK

{"id":1,"reference":"RES-20261211-0001", ... ,"total":130000,"lignes":[ ... ]}
```

**Introuvable**

```bash
curl -i -b cookies.txt $B/api/v1/reservations/99999
```

```
HTTP/1.1 404 Not Found

{"erreur":"Réservation introuvable"}
```

**Création**

```bash
curl -i -b cookies.txt -X POST $B/api/v1/reservations -H 'Content-Type: application/json' \
  -d '{"id_customer":2,"date_depart":"2027-01-10 08:00","lignes":[{"id_product":1,"quantite":2}]}'
```

```
HTTP/1.1 201 Created
Location: /api/v1/reservations/8

{"id":8, ... ,"id_statut":1,"total":30000,"lignes":[ ... ]}
```

**Modification**

```bash
curl -i -b cookies.txt -X PUT $B/api/v1/reservations/8 -H 'Content-Type: application/json' \
  -d '{"id_customer":2,"date_depart":"2027-01-10 08:00","lignes":[{"id_product":1,"quantite":3}]}'
```

```
HTTP/1.1 200 OK

{"id":8, ... ,"total":45000,"lignes":[ ... ]}
```

**Suppression** (réservation annulée)

```bash
curl -i -b cookies.txt -X DELETE $B/api/v1/reservations/5
```

```
HTTP/1.1 204 No Content
```

**Erreur de validation**

```bash
curl -i -b cookies.txt -X POST $B/api/v1/reservations -H 'Content-Type: application/json' \
  -d '{"id_customer":"","date_depart":"hier","lignes":[]}'
```

```
HTTP/1.1 400 Bad Request

{"erreur":"id_customer : Choisissez un client de la liste."}
```

### Autres réponses

| Cas | Code | Corps |
|---|---|---|
| Pas connecté | 401 | `{"erreur":"Connexion requise"}` |
| Rôle insuffisant ou réservation d'un autre utilisateur | 403 | `{"erreur":"Accès refusé"}` |
| Adresse inconnue (ex : `/api/v9/...`) | 404 | `{"erreur":"Route introuvable"}` |
| Verbe non autorisé (ex : `PATCH`) | 405 | `{"erreur":"Méthode non autorisée"}` |
| Erreur interne | 500 | `{"erreur":"Erreur interne"}` |

### Liste des versions

```bash
curl -i $B/api
```

```
HTTP/1.1 200 OK

[{"version":"v1","etat":"dépréciée","retrait":"2027-06-30","adresse":"/api/v1"},{"version":"v2","etat":"stable","adresse":"/api/v2"}]
```

## v2

Base : `/api/v2`. Réponses en JSON.

**Accès** : même session et mêmes droits que le site (cookie obtenu à la connexion). Un utilisateur simple ne voit que ses réservations. `POST` et `PUT` exigent `Content-Type: application/json`.

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/reservations` | Liste, départ le plus récent d'abord | 200, 400, 401 |
| GET | `/reservations/{id}` | Une réservation avec ses lignes | 200, 401, 403, 404 |
| POST | `/reservations` | Créer (en attente) | 201 + `Location`, 400, 401, 403 |
| PUT | `/reservations/{id}` | Remplacer client, départ et lignes | 200, 400, 401, 403, 404, 409 |
| DELETE | `/reservations/{id}` | Supprimer (suppression logique) | 204, 401, 403, 404, 409 |

`409` : on ne modifie qu'une réservation en attente, on ne supprime qu'une réservation annulée.

**Paramètres de la liste**

| Paramètre | Valeur | Défaut |
|---|---|---|
| `page` | entier à partir de 1 | 1 |
| `limite` | 1 à 100 | 10 |
| `statut` | 1 en attente, 2 confirmée, 3 annulée, 4 terminée | tous |

**Corps de `POST` et `PUT`** : `id_customer`, `date_heure_depart` (`AAAA-MM-JJ HH:MM`), `lines` (1 à 10 lignes `{ "product": id du trajet, "quantite": places }`).

### Exemples

Se connecter (une fois), le cookie est gardé dans `cookies.txt` :

```bash
B=http://localhost:8000
TOKEN=$(curl -s -c cookies.txt -b cookies.txt $B/login | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | cut -d'"' -f4)
curl -s -c cookies.txt -b cookies.txt -d "csrf_token=$TOKEN" -d email=admin@taxi-brousse.mg -d password=password123 $B/login
```

(Mot de passe de la base de démonstration.)

**Liste**

```bash
curl -i -b cookies.txt "$B/api/v2/reservations?page=1&limite=1&statut=2"
```

```
HTTP/1.1 200 OK

{"data":[{"id":6,"reference":"RES-20261211-0006","id_customer":5,"client_nom":"Razafy","client_prenom":"Nirina","id_user":2,"saisi_par":"Taxi Gestionnaire","id_statut":2,"date_heure_depart":"2026-12-19 08:00","montant":{"valeur":600000,"devise":"MGA"}}],"meta":{"page":1,"limite":1,"total":3}}
```

**Un élément**

```bash
curl -i -b cookies.txt $B/api/v2/reservations/1
```

```
HTTP/1.1 200 OK

{"id":1,"reference":"RES-20261211-0001", ... ,"montant":{"valeur":130000,"devise":"MGA"},"lines":[{"id":1,"id_product":3,"code":"TNR-FIA-VIP","ville_depart":"Antananarivo","ville_arrivee":"Fianarantsoa","categorie":"VIP","quantite":2,"prix_unitaire":60000,"sous_total":120000}, ... ]}
```

**Création**

```bash
curl -i -b cookies.txt -X POST $B/api/v2/reservations -H 'Content-Type: application/json' \
  -d '{"id_customer":1,"date_heure_depart":"2027-03-15 08:00","lines":[{"product":1,"quantite":2}]}'
```

```
HTTP/1.1 201 Created
Location: /api/v2/reservations/8

{"id":8, ... ,"id_statut":1,"date_heure_depart":"2027-03-15 08:00","montant":{"valeur":30000,"devise":"MGA"},"lines":[ ... ]}
```

**Modification**

```bash
curl -i -b cookies.txt -X PUT $B/api/v2/reservations/8 -H 'Content-Type: application/json' \
  -d '{"id_customer":1,"date_heure_depart":"2027-03-15 08:00","lines":[{"product":1,"quantite":3}]}'
```

```
HTTP/1.1 200 OK

{"id":8, ... ,"montant":{"valeur":45000,"devise":"MGA"},"lines":[ ... ]}
```

**Suppression** (réservation annulée)

```bash
curl -i -b cookies.txt -X DELETE $B/api/v2/reservations/8
```

```
HTTP/1.1 204 No Content
```

**Erreur de validation**

```bash
curl -i -b cookies.txt -X POST $B/api/v2/reservations -H 'Content-Type: application/json' \
  -d '{"id_customer":999,"date_heure_depart":"2020-01-01 08:00","lines":[]}'
```

```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Données invalides.","champs":{"id_customer":"Choisissez un client de la liste.","date_heure_depart":"Le départ ne peut pas être dans le passé.","lines":"Ajoutez au moins une ligne (un trajet et un nombre de places)."}}}
```

Codes d'erreur : `NON_AUTHENTIFIE` (401), `INTERDIT` (403), `INTROUVABLE` (404), `CONFLIT` (409), `VALIDATION` et `JSON_INVALIDE` (400).

## Différences

| # | Sujet | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la liste | `[ {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Date du départ | `date_depart` | `date_heure_depart` |
| 3 | Montant | `"total": 130000` | `"montant": { "valeur": 130000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=2` |
| 6 | Erreur | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |

## Calendrier

| Date | Événement |
|---|---|
| 18 décembre 2026 | v2 disponible. v1 dépréciée : en-têtes `Deprecation`, `Sunset` et `Link` sur chaque réponse. |
| Jusqu'au 30 juin 2027 | v1 et v2 fonctionnent en même temps. La v1 ne change plus. |
| 30 juin 2027 | Retrait de la v1 : ses adresses renverront 404. |

## Migration

1. Remplacer `/api/v1` par `/api/v2`, puis lire la liste dans `data` et parcourir les pages avec `meta`.
2. Lire et envoyer `date_heure_depart` au lieu de `date_depart`.
3. Lire `montant.valeur` au lieu de `total`.
4. Lire les erreurs dans `erreur.message` et `erreur.champs`.
