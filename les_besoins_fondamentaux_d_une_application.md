# Les besoins fondamentaux d'une application

**Dix besoins : présenter, détailler, repérer les pièges**  
*Auteur : Rojo RABENANAHARY — ITUniversity*

---

## Méthodologie d'approche

Chaque besoin se déroule en trois temps :
1. **Présenter et questionner** : Une question pour la salle.
2. **Lister les éléments typiques** : Les écrans et fonctions attendus.
3. **Repérer les pièges** : Les erreurs fréquentes en projet.

---

## Besoin 1 sur 10 : Authentification

> *« Toute application commence par savoir qui est devant l'écran »*

### Pour échanger
* **Question :** Pourquoi ne jamais stocker un mot de passe en clair ?

### Les éléments typiques
* Inscription
* Connexion et déconnexion
* Mot de passe oublié
* Session ou jeton (JWT)
* Vérification de l'adresse e-mail

### Les pièges à éviter
* Mot de passe en clair en base
* Jeton sans date d'expiration
* Erreur trop précise (« e-mail inconnu »)
* Aucune limite de tentatives
* Secret JWT écrit dans le code

---

## Besoin 2 sur 10 : Autorisation

> *« Être connecté ne donne pas tous les droits »*

### Pour échanger
* **Question :** Masquer un bouton suffit-il à protéger une action ?

### Les éléments typiques
* Rôles (`admin`, `utilisateur`)
* Pages protégées
* Routes d'API protégées
* Droits par action
* Propriété des données

### Les pièges à éviter
* Contrôle uniquement côté interface
* Rôle envoyé par le client
* Route d'API oubliée
* Accès aux données d'autrui par l'ID
* Trop de rôles à maintenir

---

## Besoin 3 sur 10 : Navigation

> *« L'utilisateur doit toujours savoir où il est et comment repartir »*

### Pour échanger
* **Question :** Que voit un visiteur qui tape une adresse inexistante ?

### Les éléments typiques
* Menu principal
* Routes (une adresse par écran)
* Fil d'Ariane
* Page d'accueil
* Page 404

### Les pièges à éviter
* Même menu pour tous les rôles
* Aucun retour arrière possible
* Liens morts
* État perdu au rafraîchissement
* Trop de niveaux à traverser

---

## Besoin 4 sur 10 : Liste

> *« Une liste inutilisable rend l'application inutilisable »*

### Pour échanger
* **Question :** Que se passe-t-il avec 100 000 lignes à afficher ?

### Les éléments typiques
* Tableau ou cartes
* Tri par colonne
* Recherche
* Filtres
* Pagination

### Les pièges à éviter
* Tout charger d'un seul coup
* Recherche à chaque frappe sans délai
* Tri limité à la page courante
* Liste vide sans message
* Filtres perdus au retour

---

## Besoin 5 sur 10 : Détail

> *« Le détail relie un élément à tout son contexte »*

### Pour échanger
* **Question :** Quelles données liées afficher sans ralentir la page ?

### Les éléments typiques
* Informations principales
* Données liées
* Historique
* Actions possibles
* Retour vers la liste

### Les pièges à éviter
* Identifiant inexistant non géré
* Requêtes multiples pour une page ($N+1$)
* Données sensibles exposées
* Actions visibles sans droit
* Lien impossible à partager

---

## Besoin 6 sur 10 : Formulaire

> *« Un formulaire transforme une intention en données fiables »*

### Pour échanger
* **Question :** Qui valide en dernier : le client ou le serveur ?

### Les éléments typiques
* Champs typés
* Validation
* Messages d'erreur
* Valeurs par défaut
* Annuler et enregistrer

### Les pièges à éviter
* Validation côté client seulement
* Message d'erreur vague
* Double envoi du formulaire
* Saisie perdue après une erreur
* Trop de champs d'un coup

---

## Besoin 7 sur 10 : Suppression

> *« Supprimer est l'action la plus difficile à rattraper »*

### Pour échanger
* **Question :** Faut-il vraiment effacer la ligne en base ?

### Les éléments typiques
* Confirmation
* Suppression logique
* Suppression définitive
* Corbeille
* Journal de l'action

### Les pièges à éviter
* Aucune confirmation
* Données liées orphelines
* Cascade mal maîtrisée
* Suppression sans contrôle de droit
* Restauration impossible

---

## Besoin 8 sur 10 : Tableau de bord

> *« Un tableau de bord répond en un coup d'œil aux questions du métier »*

### Pour échanger
* **Question :** Quels trois chiffres le directeur veut-il voir en premier ?

### Les éléments typiques
* Indicateurs clés
* Graphiques
* Période choisie
* Alertes
* Raccourcis vers les actions

### Les pièges à éviter
* Trop d'indicateurs
* Chiffres sans date ni source
* Calculs lourds à chaque ouverture
* Graphique inadapté aux données
* Totaux différents de ceux des listes

---

## Besoin 9 sur 10 : Profil et paramètres

> *« L'utilisateur garde la main sur son compte »*

### Pour échanger
* **Question :** Quelles modifications exigent de retaper le mot de passe ?

### Les éléments typiques
* Informations personnelles
* Changement de mot de passe
* Préférences
* Langue
* Notifications

### Les pièges à éviter
* Mot de passe changé sans vérifier l'ancien
* Rôle modifiable depuis le profil
* Préférences perdues à la déconnexion
* E-mail modifié sans vérification
* Paramètres éparpillés

---

## Besoin 10 sur 10 : Retour utilisateur

> *« Sans retour, l'utilisateur doute de chaque clic »*

### Pour échanger
* **Question :** Comment l'utilisateur sait-il qu'une action a réussi ?

### Les éléments typiques
* Message de succès
* Message d'erreur
* Indicateur de chargement
* État « liste vide »
* Notifications

### Les pièges à éviter
* Erreur technique affichée telle quelle
* Chargement sans fin
* Message qui disparaît trop vite
* Couleur seule pour signaler
* Aucun retour après une action

---

## Conclusion & Réflexion

* Quel besoin est le plus souvent oublié ?
* Quel piège avez-vous déjà rencontré dans vos projets ?