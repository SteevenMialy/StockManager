# Cahier des charges : application de gestion

* **Organisation :** Travail en binôme
* **Établissement :** ITUniversity
* **Date :** Décembre 2026

---

## 1. Contexte et objectif

Une petite structure souhaite une application web pour gérer ses clients, ses produits ou services et ses commandes. Le cadre est volontairement général : le binôme choisit un contexte concret (gargote, papeterie, clinique vétérinaire, taxi-brousse) et adapte les noms et les libellés.

Ce document fixe l'essentiel. Les détails sont à rechercher, à décider et à justifier par le binôme.

---

## 2. Organisation et consignes

* **Travail en binôme :** Les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
* **Pistes de recherche :** Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
* **Justifications :** Justifier chaque choix technique (outil, méthode, bibliothèque).
* **Sources chiffrées :** Appuyer toute valeur chiffrée (taille, contraste, durée) sur une source citée.
* **Points ouverts :** Signaler clairement les points laissés ouverts ou non résolus.

---

## 3. Rôles

* **Visiteur :** personne non connectée.
* **Utilisateur :** employé qui saisit les commandes.
* **Gestionnaire :** responsable de l'activité.
* **Administrateur :** responsable des comptes et des droits.

> **À définir :** les droits précis de chaque rôle, sous forme de tableau.

---

## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités attendues | Pistes de recherche |
| :--- | :--- | :--- |
| **Authentification** | Inscription, connexion, déconnexion, réinitialisation du mot de passe | Comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? |
| **Autorisation** | Quatre rôles, pages et actions réservées selon le rôle | Authentification et autorisation : quelle différence ? Où vérifier les droits ? |
| **Navigation** | Menu, une adresse par écran, page introuvable | Que désigne une route ? Comment traiter une adresse inexistante ? |
| **Liste** | Listes des clients, produits et commandes avec pagination, tri, recherche et filtres | Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? |
| **Détail** | Fiche détaillée d'un élément avec ses données liées | En quoi consiste le problème $N+1$ ? Comment réagir à un identifiant inexistant ? |
| **Formulaire** | Création et modification avec validation | Où valider les données ? Comment éviter le double envoi ? |
| **Suppression** | Suppression avec confirmation | Suppression logique ou définitive ? Que devient une donnée liée ? |
| **Tableau de bord** | Quelques indicateurs clés et un graphique | Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? |
| **Profil et paramètres** | Modification du profil et du mot de passe | Quelles modifications demandent une vérification supplémentaire ? |
| **Retour utilisateur** | Messages de succès et d'erreur, chargement, état vide | Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? |

---

## 5. Données

* **Entités à prévoir :** `User`, `Customer`, `Category`, `Product`, `Order`, `OrderLine`. Une entité `AuditLog` (journal des actions) est possible en niveau avancé.
* **Règles de gestion :** Un client passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un produit.

> **À produire :** les attributs, les types, les clés, les contraintes et un schéma du modèle de données.

---

## 6. Design d'interface

| Besoin de design | Pistes de recherche |
| :--- | :--- |
| **Comprendre l'utilisateur** | Que désigne un persona ? Que désigne un parcours utilisateur ? |
| **Structurer l'information** | Comment organiser un menu ? Que montre un tri par cartes ? |
| **Identité visuelle** | Que contient une charte graphique ? |
| **Mise en forme** | Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ? |
| **Couleur et accessibilité** | Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ? |
| **Composants cohérents** | Que désigne un design system ? |
| **Retour visuel et états** | Quels états faut-il dessiner pour un composant ? |
| **Prototyper et tester** | Quels outils de maquette existent ? Comment mener un test avec peu d'utilisateurs ? |

---

## 7. Niveaux de réalisation

* **Niveau 1 (socle) :** inscription, connexion, rôles, gestion des clients (liste, détail, formulaire, suppression).
* **Niveau 2 (complet) :** produits et commandes, tri, recherche, filtres, tableau de bord, profil.
* **Niveau 3 (avancé) :** mot de passe oublié par e-mail, historique, corbeille, journal des actions.

---

## 8. Livrables

* Dépôt Git avec un `README`
* Script SQL du schéma et jeu de données de démonstration
* Maquettes de l'interface
* Application fonctionnelle
* Note de recherche : une réponse courte par piste, avec les sources consultées

### Démonstration attendue
S'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord.