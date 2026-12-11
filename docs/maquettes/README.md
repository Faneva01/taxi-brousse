# Maquettes — taxi-brousse

Maquettes fil de fer des écrans principaux du niveau 1, en HTML (ouvrir les fichiers dans un navigateur).

| Écran | Fichier |
|---|---|
| Connexion | [01-connexion.html](01-connexion.html) |
| Liste des clients | [02-liste-clients.html](02-liste-clients.html) |
| Fiche client | [03-fiche-client.html](03-fiche-client.html) |
| Formulaire client | [04-formulaire-client.html](04-formulaire-client.html) |
| Confirmation de suppression | [05-confirmation-suppression.html](05-confirmation-suppression.html) |

## Décisions de design

**Couleurs**

| Rôle | Couleur | Contraste mesuré |
|---|---|---|
| Couleur principale (boutons, liens) | vert `#0b6e4f` | 6.3:1 sur blanc |
| Action dangereuse (supprimer, erreurs) | rouge `#b42318` | 6.6:1 sur blanc |
| Texte | `#1f2933` sur fond `#f4f5f7` | 13.5:1 |
| Texte secondaire | `#52606d` | 5.9:1 |
| Message de succès | `#03543f` sur `#def7ec` | 7.9:1 |
| Message d'erreur | `#9b1c1c` sur `#fde8e8` | 6.9:1 |
| Avertissement | `#723b13` sur `#fdf6b2` | 8.1:1 |

Tous les textes dépassent le contraste minimal de **4.5:1** demandé par les WCAG 2.2 (critère 1.4.3, niveau AA).
Source : https://www.w3.org/TR/WCAG22/#contrast-minimum

**Police** : police système (`system-ui`, Segoe UI, Roboto). Aucun fichier à télécharger, donc un affichage rapide et lisible sur chaque appareil.

**Zones cliquables** : boutons et numéros de pagination de **44 px** de haut minimum.
Source : WCAG 2.2, critère 2.5.5 « Target Size (Enhanced) », niveau AAA (le niveau AA, critère 2.5.8, ne demande que 24 px) — https://www.w3.org/TR/WCAG22/#target-size-enhanced

**Composants réutilisés sur tous les écrans**
- barre du haut avec menu (Tableau de bord, Clients) et déconnexion ;
- carte blanche à coins arrondis pour les formulaires et les états vides ;
- bouton principal vert, bouton danger rouge, bouton secondaire gris ;
- tableau avec en-tête gris clair et ligne survolée ;
- message en bandeau coloré (succès, erreur, avertissement).

**Retours visuels prévus pour chaque écran**
- *succès* : bandeau vert après une création, modification ou suppression (affiché une seule fois) ;
- *erreur* : bandeau rouge en haut du formulaire + bordure rouge et message sous chaque champ concerné, valeurs saisies conservées, aucun détail technique affiché ;
- *liste vide* : message explicatif + bouton pour ajouter le premier élément ;
- *chargement* : le bouton envoyé se désactive et affiche « Enregistrement… » avec une animation (évite aussi le double envoi) ;
- *introuvable / interdit* : pages « Page introuvable » (404) et « Accès refusé » (403) avec un lien de retour.
