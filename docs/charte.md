# Charte graphique : Taxi-brousse

## Logo

Logo : un dessin de bus (`public/images/logo.jpeg`), suivi du texte **Taxi-brousse** en gras et en vert principal. Le tiret est en orange, la couleur d'accent.
Il est placé en haut à gauche de chaque page connectée et ramène au tableau de bord. Il sert aussi d'icône d'onglet.

## Photos

| Image | Où | Affichage |
|---|---|---|
| `fond_principal.jpeg` | Pages publiques (connexion, inscription, mot de passe oublié) | Panneau de gauche sur ordinateur, bandeau en haut sur téléphone |
| `dashboard.jpeg` | Bannière du tableau de bord, sous le titre | Bloc arrondi de 240 px de haut |

Les photos remplissent tout leur bloc (`object-fit: cover`), sans être déformées. Un dégradé sombre en bas garde le texte blanc lisible.

## Bordures et liens

- Pas de bordure colorée à gauche des cartes, des alertes ni des boutons : la couleur de fond et l'icône suffisent.
- Pas de soulignement dans la barre du haut ni dans les en-têtes : au survol, un fond vert clair apparaît.

## Couleurs

| Rôle | Couleur | Usage |
|---|---|---|
| Principale | `#0b6e4f` (vert) | boutons principaux, liens, barres du graphique |
| Accent | `#c05621` (orange) | tiret du logo, barre survolée du graphique |
| Texte | `#1f2933` | texte courant |
| Texte secondaire | `#52606d` | aides sous les champs, libellés |
| Fond | `#f4f5f7` (page), `#ffffff` (cartes, tableaux) | |
| Danger | `#b42318` (rouge) | bouton de suppression, erreurs de champ |

Les statuts des réservations ont toujours un texte dans un badge, en plus de la couleur :
En attente (jaune), Confirmée (vert), Terminée (gris), Annulée (rouge).

## Contraste mesuré

Mesuré avec la formule WCAG 2.1, la même que celle du WebAIM Contrast Checker.
Minimum demandé : 4,5:1 pour le texte normal.

| Texte / fond | Rapport |
|---|---|
| Texte `#1f2933` / fond `#f4f5f7` | 13,53:1 |
| Lien vert `#0b6e4f` / blanc | 6,25:1 |
| Bouton principal : blanc / `#0b6e4f` | 6,25:1 |
| Bouton danger : blanc / `#b42318` | 6,57:1 |
| Bouton secondaire : `#1f2933` / `#e4e7eb` | 11,89:1 |
| Texte secondaire `#52606d` / fond `#f4f5f7` | 5,92:1 |
| Accent orange `#c05621` / blanc | 4,57:1 |
| Badge « En attente » `#723b13` / `#fdf6b2` | 8,08:1 |
| Badge « Annulée » `#9b1c1c` / `#fde8e8` | 6,94:1 |

Toutes les combinaisons dépassent 4,5:1. Le plus faible est l'accent orange, réservé au logo et au graphique.

## Composants

- **Boutons, trois niveaux seulement :**

  | Niveau | Apparence | Exemples |
  |---|---|---|
  | Principal | vert plein | Enregistrer, Nouvelle réservation |
  | Secondaire | gris | Annuler, Ce mois-ci |
  | Danger | rouge | Supprimer |

  Hauteur minimale 44 px (cible tactile).
- **Champs :** pleine largeur, libellé au-dessus, aide en gris, erreur en rouge gras juste sous le champ.
- **Tableaux :** même style partout, tri par clic sur l'en-tête, défilement horizontal sur téléphone.
- **Messages :** icône SVG (coche ou croix), puis le mot « Succès : » ou « Erreur : », puis la phrase. Ils ne dépendent jamais seulement de la couleur.

## Ton des messages

- **Phrases courtes, au vouvoiement, sans jargon technique.** Par exemple : « Réservation créée. »
- **Une erreur dit quoi corriger.** Par exemple : « Format attendu : 10 chiffres commençant par 032 à 038 ».
- **Une liste vide donne une action.** Par exemple : « Aucune réservation pour le moment » avec un bouton « Créer la première réservation ».
- **Une erreur serveur n'affiche aucun détail technique.** La page dit simplement « Une erreur est survenue ».
