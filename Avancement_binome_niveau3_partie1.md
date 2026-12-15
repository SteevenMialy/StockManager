# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-11 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-11 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 2026-12-11 |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | ETU00412 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | ETU004112 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-11 | ETU004112 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | ETU004112 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | ETU004112 |
| Message identique que le compte existe ou non | [x] | 2026-12-11 | ETU004112 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | ETU004112 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes. C'est assez long pour ouvrir sa boîte mail et changer son mot de passe, et assez court pour limiter le risque si le lien est intercepté ou retrouvé plus tard (boîte mail partagée, historique du navigateur). Quand une nouvelle demande est faite, les anciens liens du compte sont invalidés.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256. Le jeton en clair n'existe que dans l'e-mail. Si la base fuit, les hachés ne permettent pas de reconstruire un lien valable. Un hachage rapide suffit ici, car le jeton fait 64 caractères aléatoires (`random_bytes(32)`) : il est impossible à deviner par force brute, contrairement à un mot de passe.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé. Le service `app/Utils/Mailer.php` écrit chaque e-mail dans `app/log/mails.log`, un fichier ignoré par Git. Le lien est construit avec l'URL de la configuration (`app.url`) et jamais avec l'en-tête `Host`, qu'un attaquant pourrait falsifier pour envoyer un lien piégé.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton remplace le mot de passe : la personne qui possède le lien peut prendre le contrôle du compte.
S'il expire, un lien oublié dans une boîte mail, un historique ou un journal ne reste dangereux que quelques minutes.
S'il ne sert qu'une fois (`used_at` renseigné dans la même transaction que le changement de mot de passe), un lien déjà utilisé, ou intercepté après usage, ne permet pas de changer le mot de passe une deuxième fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-11 | ETU004112 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-11 | ETU004112 |
| Renvoi possible du lien | [x] | 2026-12-11 | ETU004112 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | ETU004112 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | ETU004112 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | ETU004112 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Le compte non vérifié peut se connecter et **consulter** l'application (boutique, ses commandes, son profil), mais **aucune action d'écriture** n'est acceptée : passer ou annuler une commande, créer, modifier ou supprimer. Seules les actions qui servent à gérer son propre compte restent ouvertes : déconnexion, modification du profil, renvoi du lien, changement d'adresse.

La règle est appliquée côté serveur par `VerifiedEmailMiddleware` sur toutes les routes protégées. Une requête bloquée est redirigée vers `/profil`, avec un message et un bouton « Renvoyer le lien ». Un bandeau prévient aussi l'utilisateur dans la boutique.

Justification : bloquer complètement la connexion empêcherait de renvoyer le lien ou de corriger une adresse mal saisie. À l'inverse, laisser passer une commande avec une adresse fausse ou appartenant à quelqu'un d'autre créerait des commandes qu'on ne peut pas confirmer au client. Les lectures ne présentent pas ce risque.

Autres choix :
- le lien est valable 24 heures et ne sert qu'une fois, et seul son haché SHA-256 est stocké ;
- le renvoi est limité à 1 lien par minute et 5 par heure ;
- le changement d'adresse demande le mot de passe actuel ;
- la nouvelle adresse est stockée dans `email_en_attente` et ne remplace `email` qu'une fois confirmée, et l'ancienne adresse reçoit un avertissement ;
- les comptes qui existaient avant la mise à jour sont considérés comme vérifiés lors de la migration.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | ETU004179 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | ETU004179 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | ETU004179 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | ETU004179 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | ETU004179 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | ETU004179 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | ETU004179 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login_failed` | Repérer les tentatives de connexion répétées (attaque par force brute) sur un compte |
| `login_success` / `logout` | Savoir qui était connecté au moment d'une action et retracer une session |
| `password_reset_requested` / `password_reset_done` | Détecter une demande non sollicitée ou une prise de contrôle de compte |
| `email_verified` / `email_change_requested` / `email_changed` | L'adresse e-mail sert à récupérer le compte : tout changement doit être traçable |
| `role_changed` | Une élévation de droits est l'action la plus sensible : on garde l'ancien et le nouveau rôle et l'auteur |
| `soft_delete` / `restore` | Savoir qui a mis un élément à la corbeille ou l'a restauré |
| `hard_delete` | Action irréversible : le nom de l'élément est copié dans le journal car la ligne n'existe plus |
| `order_status_changed` | Suivre qui a fait avancer ou annuler une commande (litige avec un client) |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | ETU004179 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | ETU004179 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-11 | ETU004179 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-11 | ETU004179 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| *(création)* | `nouvelle` | Client (visiteur) au moment de la commande |
| `nouvelle` | `confirmee`, `annulee` | Gestionnaire, administrateur ; le client peut seulement annuler sa propre commande |
| `confirmee` | `preparation`, `annulee` | Gestionnaire, administrateur ; le client peut seulement annuler sa propre commande |
| `preparation` | `expediee`, `annulee` | Gestionnaire, administrateur |
| `expediee` | `livree` | Gestionnaire, administrateur |
| `livree` | aucun (statut final) | — |
| `annulee` | aucun (statut final, le stock réservé est remis en stock) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé (400) avec le message « Ce lien de réinitialisation a expiré. Faites une nouvelle demande. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (400) : « Ce lien de réinitialisation a déjà été utilisé » |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message et même code HTTP ; aucun e-mail écrit dans `app/log/mails.log` |
| Plusieurs demandes rapprochées | Limite appliquée | La 4e demande pour la même adresse en moins d'une heure est refusée (429) |
| Accès au journal avec un compte non administrateur | Refus (403) | 403 pour un compte utilisateur, redirection vers /login sans session |
| Changement de statut non autorisé par un utilisateur | Refus | Refusé : `confirmee` → `livree` et un statut inconnu sont rejetés ; le client ne peut pas annuler une commande en préparation ; le rôle utilisateur reçoit 403 sur /commandes |

**Autres tests réalisés :** jeton invalide refusé (400) ; lien de vérification d'e-mail expiré ou déjà utilisé refusé ; changement d'adresse refusé avec un mauvais mot de passe ou une adresse déjà prise ; renvoi du lien de vérification limité (1 par minute) ; commande bloquée tant que l'adresse n'est pas vérifiée ; aucun mot de passe ni jeton dans le journal ; scénario complet rejoué sur une base recréée à partir des scripts : 21 vérifications sur 21 réussies.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 | Claude  | Implémenter le mot de passe oublié  | testé avec curl : adresse connue ou inconnue | … |
| Étape 2 | Claude  | Implémenter la vérification de l'adresse e-mail | testé avec curl : mauvais mot de passe, adresse déjà prise, confirmation, annulation, connexion avec la nouvelle adresse | … |
| Étape 3 | Claude | Pour apprentissage | testé avec curl : connexion échouée, suppression, changement de rôle, filtres, accès refusé à un non-admin, aucun mot de passe ni jeton dans le journal | … |
| Étape 4 | Claude | Pour apprentissage | testé avec curl : transitions autorisées et refusées, annulation par le client, affichage de l'historique | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | … | Étape 1 : mot de passe oublié (jeton haché, expiration, usage unique, limite des demandes) ; envoi des e-mails simulé dans `app/log/mails.log` (Steeven) | Étapes 2 à 6 | Comprendre comment tester les e-mails sans serveur de messagerie : résolu avec l'envoi simulé |
| 2026-12-11 | … | Étape 2 : vérification de l'adresse e-mail à l'inscription et au changement d'adresse (Steeven) ; commit, fusion dans `dev` puis `main` | Étapes 3 à 6 | — |
| 2026-12-11 | … | Étape 3 : table `audit_log`, journalisation des actions sensibles, écran `/admin/journal` ; étape 4 : historique des statuts vérifié et documenté (Houssena) | Tests de sécurité, jalon | `redirect()` de Flight n'arrête pas le script : une suppression de produit bloquée était quand même faite ; corrigé avec `return` |
| 2026-12-11 | … | Étape 5 : tests de sécurité ; README, `schema.sql` et `seed.sql` mis à jour ; scénario rejoué sur une base neuve | Commits et adresse du dernier commit | — |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004112) | Mot de passe oublié (étape 1), vérification de l'adresse e-mail (étape 2), envoi d'e-mails simulé, README |
| Membre 2 (ETU004179) | Journal des actions sensibles et écran `/admin/journal` (étape 3), historique et transitions des statuts de commande (étape 4) |

---

## Bilan de la partie 1

**Points réussis :** les trois fonctions demandées marchent de bout en bout et sont démontrables sans serveur de messagerie. Les jetons ne sont jamais stockés en clair, ils expirent et ne servent qu'une fois. Le journal permet de retrouver qui a fait quoi, sans y écrire de secret.

**Difficultés principales :** tester des e-mails sans vraie messagerie ; gérer le cas d'un changement d'adresse (l'ancienne reste active tant que la nouvelle n'est pas confirmée) ; s'assurer qu'une redirection arrête bien le traitement ; choisir quelles actions journaliser sans y mettre de données sensibles.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un lien de réinitialisation est une clé du compte. On ne garde en base que son empreinte (hachage), pour qu'une fuite de la base ne donne pas de lien valable. Le lien expire vite et ne marche qu'une fois. On répond la même chose que l'adresse existe ou non, sinon le formulaire permettrait de deviner quels e-mails ont un compte.

**Points à reprendre avec l'enseignant :**
