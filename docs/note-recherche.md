# Note de recherche : taxi-brousse

Une réponse courte par piste du cahier des charges, avec sa source.

## 1. Fonctionnalités

| Piste | Réponse | Source |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | Jamais en clair. On stocke le hash de `password_hash()`. À la connexion, `password_verify()` compare. | [php.net, password_hash](https://www.php.net/manual/fr/function.password-hash.php) |
| Session ou jeton : quelle différence ? | Session : le serveur garde les données, le navigateur garde un identifiant. Jeton : les données signées sont chez le client. Nous utilisons la session. | [php.net, Sessions](https://www.php.net/manual/fr/book.session.php) |
| Authentification et autorisation : quelle différence ? | Authentification : qui est-ce ? Autorisation : a-t-il le droit ? On se connecte une fois, les droits se vérifient à chaque action. | [OWASP, Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| Où vérifier les droits ? | Côté serveur, à chaque route (middleware). Cacher un bouton ne suffit pas. | [FlightPHP, Middleware](https://docs.flightphp.com/learn/middleware) |
| Que désigne une route ? | Une méthode HTTP + une adresse, reliées à un contrôleur. Ex : `GET /clients/@id`. | [FlightPHP, Routing](https://docs.flightphp.com/learn/routing) |
| Comment traiter une adresse inexistante ? | Page 404 « Page introuvable » avec un lien de retour. | [MDN, 404](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404) |
| Pagination côté client ou côté serveur ? | Côté serveur, avec `LIMIT` et `OFFSET` : on ne charge pas toute la table. | [SQLite, SELECT](https://www.sqlite.org/lang_select.html) |
| Comment trier et filtrer sans tout charger ? | Dans la requête SQL (`WHERE`, `ORDER BY`), avant le `LIMIT`. Colonnes de tri dans une liste blanche. | [SQLite, SELECT](https://www.sqlite.org/lang_select.html) |
| En quoi consiste le problème N+1 ? | 1 requête pour la liste, puis 1 par élément. On l'évite avec une jointure. | [SQLite, SELECT](https://www.sqlite.org/lang_select.html) |
| Comment réagir à un identifiant inexistant ? | Renvoyer une 404, pas une erreur PHP. | [MDN, Codes HTTP](https://developer.mozilla.org/fr/docs/Web/HTTP/Status) |
| Où valider les données ? | Toujours côté serveur. En cas d'erreur, on réaffiche le formulaire avec un message par champ. | [OWASP, Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) |
| Comment éviter le double envoi ? | Redirection après un POST réussi, bouton bloqué pendant l'envoi, jeton unique par formulaire. | [MDN, Redirections](https://developer.mozilla.org/fr/docs/Web/HTTP/Redirections) |
| Suppression logique ou définitive ? Que devient une donnée liée ? | Logique (`deleted_at`) pour garder l'historique. On ne peut pas effacer un client qui a des réservations. | [SQLite, Foreign Keys](https://www.sqlite.org/foreignkeys.html) |
| Quels indicateurs pour ce métier ? | Départs du jour, réservations, chiffre d'affaires, réservations à confirmer. Chaque indicateur mène à une action. | [NN/g, Dashboards](https://www.nngroup.com/articles/dashboards-preattentive/) |
| Quel graphique pour quelle donnée ? | Évolution dans le temps : barres ou courbe. Comparaison : barres. | [From Data to Viz](https://www.data-to-viz.com/) |
| Quelles modifications demandent une vérification supplémentaire ? | Mot de passe et e-mail : on redemande le mot de passe actuel, et la nouvelle adresse est confirmée par un lien. | [OWASP, Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) |
| Quels états prévoir pour chaque écran ? | Chargement, vide, erreur, succès, contenu normal. | [NN/g, Visibility of System Status](https://www.nngroup.com/articles/visibility-system-status/) |
| Comment présenter une erreur sans détail technique ? | Une phrase simple qui dit quoi faire. Le détail technique reste dans le journal du serveur. | [OWASP, Error Handling](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html) |

## 2. Design d'interface

| Piste | Réponse | Source |
|---|---|---|
| Que désigne un persona ? | Un utilisateur type fictif : son métier, ses buts, ses contraintes. Le nôtre : un agent de gare routière, sur téléphone. | [NN/g, Personas](https://www.nngroup.com/articles/persona/) |
| Que désigne un parcours utilisateur ? | Les étapes pour atteindre un but. Ex : client → réservation → confirmation. | [NN/g, Journey Mapping](https://www.nngroup.com/articles/journey-mapping-101/) |
| Comment organiser un menu ? | Peu d'entrées, avec les mots de l'utilisateur, les plus utilisées d'abord. | [NN/g, Menu Design](https://www.nngroup.com/articles/menu-design/) |
| Que montre un tri par cartes ? | Comment les utilisateurs regroupent et nomment les contenus. Utile pour le menu. | [NN/g, Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/) |
| Que contient une charte graphique ? | Logo, couleurs, polices, composants, ton des messages. La nôtre : `docs/charte.md`. | [Wikipédia, Charte graphique](https://fr.wikipedia.org/wiki/Charte_graphique) |
| Grille, espacement, typographie : quelles pratiques ? | Espacements multiples de 4 ou 8 px, peu de tailles de texte. | [Material Design, Spacing](https://m2.material.io/design/layout/spacing-methods.html) |
| Quel contraste minimal recommandé ? | 4,5:1 pour le texte normal (WCAG AA). | [W3C, Contrast Minimum](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html) |
| Quelle taille pour une zone tactile ? | Au moins 44 × 44 px. | [W3C, Target Size](https://www.w3.org/WAI/WCAG21/Understanding/target-size.html) |
| Que désigne un design system ? | Des composants et des règles réutilisés partout dans l'application. | [NN/g, Design Systems 101](https://www.nngroup.com/articles/design-systems-101/) |
| Quels états dessiner pour un composant ? | Normal, survol, focus, actif, désactivé, erreur. | [Material Design, States](https://m3.material.io/foundations/interaction/states/overview) |
| Quels outils de maquette existent ? | Papier, Figma, Penpot. Nous avons fait nos maquettes en HTML (`docs/maquettes/`). | [Penpot](https://penpot.app/) |
| Comment mener un test avec peu d'utilisateurs ? | 5 personnes suffisent. On donne une tâche réelle et on observe sans aider. | [NN/g, Test with 5 Users](https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/) |

## 3. Niveau 3

| Piste | Réponse | Source |
|---|---|---|
| Comment faire un lien de réinitialisation sûr ? | Jeton aléatoire, haché en base, valable 30 minutes, une seule fois. Même message que l'adresse existe ou non. | [OWASP, Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html) |
| Que mettre dans un journal des actions ? | Qui, quoi, quand, sur quoi. Jamais de mot de passe ni de jeton. | [OWASP, Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html) |
| Comment savoir si le navigateur est en ligne ? | `navigator.onLine` et les événements `online` / `offline`. Nous testons aussi `/ping` avant d'envoyer. | [MDN, Navigator.onLine](https://developer.mozilla.org/fr/docs/Web/API/Navigator/onLine) |
| Comment traduire l'interface ? | Un tableau PHP par langue (`app/lang/`). Plus simple que `gettext`. | [php.net, Gettext](https://www.php.net/manual/fr/book.gettext.php) |
