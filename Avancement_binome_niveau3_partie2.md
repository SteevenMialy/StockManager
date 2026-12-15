# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | SteevenMialy |
| ETU 1 (numéro étudiant du membre 1) | ETU004112 |
| Membre 2 (user git) | Houssie|
| ETU 2 (numéro étudiant du membre 2) | ETU004179 |
| Contexte choisi (gargote, papeterie, autre) | Gestion de Stock |
| Nom du projet | StockManager |
| Adresse du dépôt Git | https://github.com/SteevenMialy/StockManager |


**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun point bloquant. Les e-mails restent simulés (fichier `app/log/mails.log`).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-11 |
| 2 | Alertes du tableau de bord | Terminé | 2026-12-11 |
| 3 | Préférences de l'utilisateur | Terminé | 2026-12-11 |
| 4 | Gestion de la perte de connexion | Terminé | 2026-12-11 |
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | En cours | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-11 | ETU004179 |
| Restauration d'un élément | [x] | 2026-12-11 | ETU004179 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-11 | ETU004179 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-11 | ETU004179 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-11 | ETU004179 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

- Un produit dont la catégorie est encore dans la corbeille **ne peut pas être restauré** : le serveur refuse avec le message « Restaurez d'abord la catégorie X », et le bouton est désactivé dans la corbeille. Sinon, on aurait un produit actif rattaché à une catégorie invisible dans les listes et les filtres.
- Restaurer une catégorie **ne restaure pas** ses produits : ils ont pu être supprimés pour une autre raison, c'est à l'administrateur de choisir lesquels reviennent.
- Les fournisseurs sont indépendants : leurs mouvements de stock n'ont jamais été supprimés, ils restent visibles dans l'historique.
- La suppression définitive reste bloquée tant qu'un élément a des données liées (produits pour une catégorie, mouvements pour un produit ou un fournisseur).
- Les comptes utilisateurs n'ont pas de suppression logique dans le projet (on change leur rôle) : ils sont hors du périmètre de la corbeille.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La suppression définitive est irréversible : elle doit rester une décision consciente de l'administrateur, faite depuis l'écran et inscrite dans le journal avec son auteur. Une purge automatique effacerait des éléments sans que personne ne l'ait décidé. De plus, la plupart des éléments de la corbeille ont des mouvements liés et ne peuvent pas être supprimés sans perdre l'historique du stock. Si la corbeille devenait trop grande, on ajouterait plutôt une purge **manuelle** des éléments supprimés depuis plus de 30 jours.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-11 | ETU004112 |
| Alerte de commandes en retard | [x] | 2026-12-11 | ETU004112 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-11 | ETU004112 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-11 | ETU004112 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-11 | ETU004112 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : **propre à chaque produit** (`produit.seuil_alerte`), parce qu'un seuil commun n'a pas de sens entre un sac de riz et un stylo.
  - Un produit est « En alerte » quand 0 < stock actuel ≤ son seuil, et en « Rupture » quand le stock actuel est ≤ 0.
  - Le tableau de bord affiche les deux alertes séparément, avec un lien vers `/stock?statut=En+alerte` et vers `/stock?statut=Rupture`.
  - La définition est écrite une seule fois (`app/models/StockStatus.php`) et sert à la fois au tableau de bord et à la page `/stock`. Le nombre affiché par l'alerte est donc toujours égal au nombre de lignes de la liste filtrée.
- Critère d'une commande en retard : une commande non finale (ni `livree`, ni `annulee`) est en retard quand elle reste trop longtemps dans le même statut depuis son **dernier changement de statut**. La date de ce changement vient de `historique_commande`, ou de la date de création si l'historique est vide.
  - Délais (constante `Order::LATE_AFTER_DAYS`) : `nouvelle` 2 jours, `confirmee` 2 jours, `preparation` 3 jours, `expediee` 5 jours.
  - Justification : une commande doit être traitée rapidement au début, alors que la livraison dépend d'un transporteur.
  - L'alerte renvoie vers `/commandes?retard=1`, qui utilise la même condition SQL. Elle n'est visible que des gestionnaires et administrateurs, les seuls à avoir accès aux commandes.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Définition du statut (StockStatus::QUERY), partagée par /stock et le tableau de bord
SELECT p.id AS id_produit, p.reference, p.nom AS nom_produit, c.nom AS categorie,
       p.seuil_alerte, COALESCE(v.stock_actuel, 0) AS stock_actuel,
       CASE WHEN COALESCE(v.stock_actuel, 0) <= 0 THEN 'Rupture'
            WHEN COALESCE(v.stock_actuel, 0) <= p.seuil_alerte THEN 'En alerte'
            ELSE 'Disponible' END AS statut
FROM produit p
LEFT JOIN categorie c ON c.id = p.id_categorie
LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
WHERE p.actif = 1 AND p.deleted_at IS NULL;

-- Compteurs de l'alerte (Dashboard::alertSummary)
SELECT SUM(CASE WHEN statut = 'Rupture'   THEN 1 ELSE 0 END) AS rupture,
       SUM(CASE WHEN statut = 'En alerte' THEN 1 ELSE 0 END) AS low
FROM ( /* requête ci-dessus */ ) AS stock;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-11 | ETU004112 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-11 | ETU004112 |
| Activation et désactivation des notifications | [x] | 2026-12-11 | ETU004112 |
| Préférences enregistrées côté serveur | [x] | 2026-12-11 | ETU004112 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-11 | ETU004112 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

**Un fichier de langue par langue**, `app/lang/fr.php` et `app/lang/en.php`. Chacun renvoie un tableau PHP `clé => texte` (par exemple `'nav.products' => 'Produits'`). Les vues appellent `t('nav.products')`, défini dans `app/Utils/Lang.php`. Les paramètres sont remplacés dans le texte : `t('dashboard.alert_low', ['count' => 3])`. Si une clé manque dans la langue choisie, le **texte français est utilisé**, et la page ne casse jamais.

Justification :
- **Ajouter une langue** se résume à copier un fichier et traduire les valeurs, sans toucher aux vues.
- **Les vues restent uniques** : il n'y a pas une vue par langue à maintenir.
- **Un tableau PHP suffit** pour la taille du projet. Il ne demande ni extension (`gettext`), ni dépendance Composer, et chaque clé reste lisible.

Libellés traduits : menu, en-tête, tableau de bord (indicateurs, alertes, graphique), profil et préférences, statuts de commande, e-mail de suivi. L'attribut `<html lang>` suit la langue choisie.

**Préférences** : elles sont enregistrées dans la table `preference_utilisateur` (`langue` limitée à `fr`/`en`, `notifications` 0/1). Elles sont relues **depuis la base** à la connexion et à chaque requête (`AuthMiddleware`), et non depuis un cookie : on les retrouve donc depuis un autre navigateur.

**Notifications** : elles commandent l'e-mail de suivi envoyé au client quand un gestionnaire change le statut de sa commande. Cet e-mail est rédigé dans la langue du client. Les e-mails de sécurité (mot de passe oublié, vérification d'adresse) partent toujours.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-11 | ETU004179 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-11 | ETU004179 |
| Bouton pour réessayer | [x] | 2026-12-11 | ETU004179 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-11 | ETU004179 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-11 | ETU004179 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

- Côté serveur, avec curl : le même formulaire est envoyé deux fois avec la même `idempotency_key`, comme le ferait « Réessayer » après une réponse perdue. Entrée de stock : 1 seul mouvement créé. Sortie : 1 seule. Commande passée : 1 seule commande, et les deux envois redirigent vers la même commande. Changement de statut : 1 seule ligne d'historique, avec le message « Cette demande avait déjà été reçue ». Avec une nouvelle clé, une nouvelle sortie est bien créée.
- Trois envois lancés en même temps avec la même clé : 1 seule sortie en base (le serveur de développement `php -S` traite les requêtes l'une après l'autre ; la clé primaire de `requete_traitee` protège aussi le cas vraiment simultané).
- **À faire dans le navigateur** (outils de développement, onglet Réseau, mode « Hors ligne ») : vérifier que le bandeau « Vous êtes hors ligne » apparaît puis disparaît au retour du réseau ; envoyer une sortie hors ligne et vérifier que la page ne se recharge pas, que la saisie reste et que le message et le bouton « Réessayer » s'affichent ; remettre le réseau, cliquer « Réessayer » et vérifier qu'une seule sortie est enregistrée. Résultat constaté : …

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

La requête peut arriver au serveur et être enregistrée alors que c'est la réponse qui se perd : l'utilisateur croit que rien n'a été fait.
S'il réessaie, la même action est envoyée une deuxième fois et serait enregistrée en double (deux sorties de stock, deux commandes).
Chaque formulaire porte une clé unique qui ne change pas entre les essais ; le serveur l'enregistre dans la même transaction que l'action (table `requete_traitee`) et, s'il la reconnaît, renvoie le premier résultat sans refaire l'action.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :**

- **Vérifications faites :** aucun secret dans l'historique Git (`config.php`, la base `.sqlite`, `mails.log` et `User.txt` n'ont jamais été commités ; les seuls hachages sont ceux du mot de passe de démonstration, documenté dans le README). Droits testés avec `curl` sur toutes les routes pour les 5 cas (sans compte, visiteur, utilisateur, gestionnaire, administrateur) : 186 vérifications conformes ; les 4 autres étaient une erreur de notre attente (un utilisateur déjà connecté qui ouvre `/login` est renvoyé vers son accueil, ce qui est voulu). Base recréée avec `init.php` puis `seed.php`, et `schema.sql` + `seed.sql` chargés dans une base vide : aucune erreur.
- Les e-mails sont simulés dans `app/log/mails.log` : aucun envoi réel.
- Le test de la perte de connexion dans le navigateur n'est pas encore fait ; seule la partie serveur (aucun doublon) est testée. Le test d'envois vraiment simultanés est limité, car le serveur de développement `php -S` traite une requête à la fois.
- Pas de tests automatisés dans le dépôt : les parcours ont été vérifiés avec des scripts `curl` lancés à la main.
- Restes du squelette FlightPHP : `/api/users` (données d'exemple fictives, accessible à tout employé connecté) et `/hello-world/@name` (public) ne servent à rien et pourraient être retirés.
- Les fichiers `schema.sql` et `seed.sql` à la racine sont l'ancienne version MySQL, plus utilisée.
- Dans les contrôleurs des produits et des fournisseurs, `requireAdmin()` redirige sans arrêter le script ; ce n'est pas exploitable car les routes concernées sont déjà protégées par `AdminMiddleware`, mais le code devrait être corrigé.
- La relecture des parcours sur téléphone et sur ordinateur reste à faire par le binôme.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 2 | Claude | Alertes du tableau de bord : stock bas et rupture, commandes en retard, liens vers les listes filtrées, définition partagée en SQL | Tests avec curl | … |
| Étape 3 | Claude | Pour apprentissage | Tests avec curl : langue invalide et CSRF absent refusés, passage en anglais, langue retrouvée dans une nouvelle session, e-mail de suivi en anglais quand les notifications sont activées, aucun e-mail quand elles sont désactivées | … |
| Étape 1 | Claude | Pour apprentissage | Tests avec curl : liste et filtre par type, auteur de la suppression, produit refusé tant que sa catégorie est dans la corbeille, élément déjà restauré, CSRF invalide, accès refusé (403) au gestionnaire, restauration et suppression définitive dans le journal | … |
| Étape 4 | Claude | Pour apprentissage | Tests avec curl : même clé envoyée deux fois pour une entrée, une sortie, une commande et un changement de statut (un seul enregistrement), nouvelle clé acceptée, envois simultanés | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | … | Étape 2 : alertes du tableau de bord (stock bas, rupture, commandes en retard) avec liens vers les listes filtrées (Steeven) | Étapes 1, 3 et 4 | Avoir le même nombre sur le tableau de bord et dans la liste filtrée : résolu avec une seule définition SQL partagée |
| 2026-12-11 | … | Étape 3 : préférences (langue français ou anglais, notifications) conservées en base (Steeven) | Étapes 1 et 4 | — |
| 2026-12-11 | … | Étape 1 : corbeille paginée et filtrable, règle des données liées ; étape 4 : bandeau hors ligne, bouton « Réessayer », clé d'idempotence (Houssena) | Test hors ligne dans le navigateur, jalon | La confirmation avant suppression définitive était bloquée par la politique de sécurité (CSP) : remplacée par `data-confirm` |
| 2026-12-11 | … | README, `schema.sql` et `seed.sql` à jour ; base recréée à partir des scripts ; scénario de démonstration rejoué : 21 vérifications sur 21 réussies | Test hors ligne dans le navigateur, note de recherche, commits | — |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004112) | Alertes du tableau de bord (étape 2), préférences de langue et de notifications avec la traduction de l'interface (étape 3), README |
| Membre 2 (ETU004179) | Corbeille et restauration (étape 1), gestion de la perte de connexion et idempotence des formulaires (étape 4) |

---

## Bilan final du projet

**Points réussis :** l'application couvre tout le cahier des charges : stock, commandes, rôles, sécurité du compte, journal, corbeille, alertes, préférences et reprise après une coupure. La base se recrée entièrement à partir des scripts, et le scénario de démonstration passe sur une base neuve.

**Difficultés principales du projet :** garder les droits cohérents entre quatre rôles ; synchroniser nos branches Git ; faire correspondre les compteurs du tableau de bord et les listes filtrées ; éviter les doublons quand une requête est renvoyée ; tester des e-mails sans vraie messagerie.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route associe une méthode HTTP et une adresse à un contrôleur, et un middleware vérifie les droits avant. Les données d'un formulaire arrivent dans la requête : on les valide toujours côté serveur et on les protège par un jeton CSRF. La base est accessible par des requêtes préparées, et une transaction garantit qu'une action est faite entièrement ou pas du tout.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** au niveau 3, nous avons utilisé l'IA pour apprendre, étape par étape. Chaque étape a été relue et testée avec des requêtes `curl` avant d'être cochée, et nous avons noté les erreurs repérées.

**Points à reprendre avec l'enseignant :** 