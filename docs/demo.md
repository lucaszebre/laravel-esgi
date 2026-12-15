# Scénario de démo (4 minutes)

À jouer sur la slide « Démonstration ». Les valeurs ci-dessous ont été testées sur la base de démo :
en les suivant, on obtient toujours **10 tomates**.

## Avant de passer (10 minutes)

1. Remettre la base à zéro et lancer le site :
   ```sh
   php artisan migrate:fresh --seed
   php artisan storage:link        # une seule fois
   npm run build
   php artisan serve
   ```
   `migrate:fresh` efface toutes les données : à faire seulement sur la base de démo.
2. **Fenêtre A** (normale) : ouvrir http://localhost:8000, sans se connecter, en anglais.
3. **Fenêtre B** (navigation privée) : créer le compte `Camille`, `camille@example.com`, mot de passe `password`,
   puis passer en français avec le bouton **FR**.
4. **Terminal** : préparer `php artisan meal-plan:reminders --dry-run`, sans le lancer.
5. Mettre une photo de soupe sur le bureau (jpg ou png, 2 Mo maximum).
6. Zoomer le navigateur à 125 %, couper les notifications de l'ordinateur.

## Pendant la démo

### 1. Parcourir (Lucas, 30 s) : fenêtre A

- Cliquer sur **FR** : le site passe en français.
- **Recettes**, chercher `pasta` : une recette. Réinitialiser, cocher « Prêt en 30 min ou moins », filtrer : cinq recettes.
- *À dire : « Pas besoin de compte pour parcourir. La recherche et les filtres restent dans l'adresse de la page. »*

### 2. Publier (Lucas, 50 s) : fenêtre A

- Se connecter : `demo@example.com` / `password`.
- **Nouvelle recette** :

  | Champ | Valeur |
  |---|---|
  | Titre | Soupe à l'oignon |
  | Description | Gratinée au four |
  | Portions / Temps | 4 / 65 |
  | Photo | l'image du bureau |
  | Instructions | Faire fondre les oignons *(entrée)* Gratiner |
  | Ingrédient 1 | `Onion`, 6, pièce |

- Publier.
- *À dire : « 65 minutes s'affiche 1h05, et "Onion" avec une majuscule retrouve l'ingrédient "onion" qui existait déjà. »*

### 3. Réagir (Lucas, 40 s) : fenêtre B, puis A

- Fenêtre B (Camille) : ouvrir la soupe depuis l'accueil, mettre 5 étoiles, publier l'avis, puis l'ajouter aux favoris.
- Fenêtre A : recharger la page. Le menu affiche **2** notifications, les ouvrir.
- *À dire : « Un avis envoie une notification. Un favori déclenche un événement, et un listener prévient l'auteur. »*

### 4. Planifier (Pauline, 1 min 20) : fenêtre A

- Ouvrir **Planning des repas**, puis cliquer sur **Semaine suivante** (elle est vide).
- Lundi, **Déjeuner** : choisir `Tomato basil pasta`, saisir **4** dans **Portions**, puis cliquer sur **Ajouter le repas**.
- Mardi, **Dîner** : choisir `Ratatouille`, saisir **2** dans **Portions**, puis cliquer sur **Ajouter le repas**.
- Ouvrir **Liste de courses**, puis cliquer sur **Semaine suivante** : montrer la ligne **tomato : 10**.
- *À dire : « Les pâtes sont écrites pour 2 et prévues pour 4, donc 8 tomates. La ratatouille est écrite pour 4
  et prévue pour 2, donc 2 tomates. Total : 10. »*

### 5. Rappeler (Pauline, 40 s) : terminal

- Lancer `php artisan meal-plan:reminders --dry-run`.
- Montrer que **Demo User n'est pas dans la liste** (sa semaine est planifiée), alors que Camille y est.
- *À dire : « Chaque dimanche à 18 h, cette commande envoie un e-mail à ceux qui n'ont rien prévu.
  Ici, --dry-run affiche la liste sans rien envoyer. »*

## Si on manque de temps

Garder les étapes 2 et 4, sauter la 3 puis la 5.

## Si quelque chose bloque

- Ne pas réparer en direct : passer à l'étape suivante.
- Formulaire refusé : lire l'erreur à voix haute, elle montre la validation en français.
- Photo absente : `php artisan storage:link` n'a pas été lancé. Continuer sans.
- Plus rien ne répond : passer à la slide de la liste de courses, elle reprend le même exemple.

## En plus, si le jury demande

- **Administration** : menu Admin, catégories et corbeille. Supprimer la soupe, la restaurer depuis la corbeille.
- **API** : ouvrir http://localhost:8000/api/recipes/1 dans le navigateur.
- **Événements** : `php artisan event:list`.
- **Tests** : `php artisan test` (quelques secondes).
