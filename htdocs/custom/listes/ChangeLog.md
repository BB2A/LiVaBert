# CHANGELOG LISTES FOR <a href="https://www.dolibarr.org">Dolibarr ERP CRM</a>

## [Dev] - /2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

### Commun

- NEW - 
- FIX - 

### Spareparts

- NEW -
- FIX - 16/11/2026 - Update status constants for spare parts in setStatusCommon method

### Identifiants

- NEW - 

- FIX - 

### Domiciliations

- NEW -
- FIX -

### Logiciels

- NEW -
- FIX -


## [1.1.7] - 11/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

### Commun

- NEW - 
- FIX - 15/11/2026 - Security

### Spareparts

- NEW -
- FIX - 06/09/2026 - Ajout d'un tableau pour les actions de masse dans spareparts_list.php

### Identifiants

- NEW - 

- FIX - 15/11/2026 - Ajout de jeton pour la sécurité lors de l'affichage des mots de passe dans la liste des identifiants

### Domiciliations

- NEW -
- FIX -

### Logiciels

- NEW -
- FIX -

## [1.1.6] - 09/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

### Commun

- NEW - 
- FIX - 

### Spareparts

- NEW -

- FIX - 18/09/2026 - Amélioration des vérifications d'accès en fonction de l'entrepôt
- FIX - 17/09/2026 - Correction de la vérification de l'entrepôt et persmission de tout voir 
- FIX - 04/09/2026 - ThirdParty n'est plus obligatoire dans la class spareparts

### Identifiants

- NEW - 

- FIX - 18/09/2026 - Amélioration de la vérification du port par défaut
- FIX - 04/09/2026 - Ajout de la gestion des identifiants sans espace et des mots de passe par défaut
- FIX - 31/08/2026 - Open link http or ftp un new tab

### Domiciliations

- NEW -
- FIX -

### Logiciels

- NEW -
- FIX -

---
## [1.1.5] - 30/08/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

### Commun

- NEW - 10/08/2026 - Ajout des API REST
- FIX - 19/08/2026 - Mise à jour des définitions des champs 'fk_soc' et 'port' dans plusieurs classes pour améliorer la cohérence et la visibilité

### Spareparts

- NEW -
- FIX -

### Identifiants

- NEW - 30/08/2026 - Possibilité de se connecter avec des matrices définies dans le dictionnaire des types d'identifiants
- NEW - 19/08/2026 - Renommer le champ 'mdp' en 'password' dans la classe Identifiants et la base de données
- FIX -

### Domiciliations

- NEW -
- FIX -

### Logiciels

- NEW -
- FIX -

---
## [1.1.4] - 08/2026 Dolibarr 23

- PHP min 8.1
- Dolibarr min 18

### Commun

- NEW - 10/08/2026 - Mise à jour de la structure HTML pour l'affichage des titres dans setup.php
- NEW - 10/08/2026 - Mise à jour des versions minimales requises pour PHP et Dolibarr, et mise au standard des fonctions
- NEW - 10/08/2026 - Ajout d'un fichier de règles pour le standard de codage Dolibarr dans ruleset.xml
- NEW - 18/03/2026 - Ordre des listes en DESC
- FIX - 17/06/2026 - Désactivation de l'édition des fiches dans une popup à partir des listes

### Spareparts

- NEW - 10/08/2026 - Ajout du contrôle sur l'entrepôt sauf si droit de voir tout
- NEW - 31/01/2026 - Ajout d'un droit pour afficher les pièces détachées clôturées
- NEW - 29/01/2026 - Ajout d'un droit pour envoyer les pièces détachées par mail
- FIX - 02/03/2026 - Cron : la référence fournisseur des pièces détachées n'était pas affichée
- FIX - 29/01/2026 - Prise en compte des droits utilisateur
- FIX - 16/01/2026 - Référence objet visible uniquement dans la liste si non dans l'en-tête

### Identifiants

- NEW - 10/08/2026 - Ajout bouton presse-papiers pour certains champs
- FIX -

### Domiciliations

- NEW - 10/08/2026 - Ajout bouton presse-papiers pour certains champs
- FIX -

### Logiciels

- NEW -
- FIX -

---

## [1.1.3] - 01/2026 Dolibarr 22

### Commun

- NEW - 20/12/2025 - Look and feel des titres et pictos
- NEW - 20/12/2025 - Préparation pour l'affichage de l'agenda au format message
- NEW - 19/12/2025 - Édition dans la liste avec affichage dans une popup
- NEW - 14/12/2025 - Nouvelles permissions pour chaque objet. Anciennes permissions toujours actives le temps de la migration mais dépréciées
- FIX - 05/01/2026 - Suppression des problèmes d'accents dans les sujets de mail
- FIX - 05/01/2026 - Redéfinition des codes pour les droits
- FIX - 04/01/2026 - Ajout des traductions en en-US car langue prise par défaut pour les tâches planifiées
- FIX - 20/12/2025 - Correction erreur PHP sur la page agenda
- FIX - 07/12/2025 - Ajout d'un script SQL pour la mise à jour de Dolibarr 18.0.0 à 19.0.0 pour que les corrections d'événement llx_actioncomm s'appliquent

### Spareparts

- NEW - 05/12/2025 - N'affiche pas les pièces dont le statut est annulé ou clôturé
- NEW - 05/12/2025 - Affichage de la description dans le popup de la référence (class getTooltipContentArray)
- NEW - 05/12/2025 - Dans la liste, pour l'action de masse 'urgent', une inversion est faite avant l'action : active seulement le statut urgent mais ne le désactive pas
- NEW - 24/11/2025 - Après l'ajout d'une pièce détachée, reste sur la fiche pour l'ajout de fichiers
- NEW - 24/11/2025 - Dans la liste, changement d'ordre pour avoir les dernières pièces ajoutées en haut de la liste
- NEW - 23/11/2025 - Une seule tâche planifiée pour tous les entrepôts
- NEW - 23/11/2025 - Ajout des paramètres pour les adresses mail par entrepôt
- NEW - 17/11/2025 - Look and feel du mail
- FIX - 26/12/2025 - Chargement des langues
- FIX - 15/12/2025 - Lors de la modification d'une pièce détachée, le libellé et la description sont repris uniquement si les champs sont vides
- FIX - 02/12/2025 - Amélioration de la description lorsque une pièce détachée est modifiée
- FIX - 23/11/2025 - Affichage des paramètres

### Identifiants

-

### Domiciliations

-

### Logiciels

-

---

## [1.1.2] - 11/2025 Dolibarr 22

### Commun

- NEW - 09/11/2025 - Ajout bouton pour éditer une fiche directement depuis la liste
- FIX - 12/11/2025 - Amélioration du HTML dans la page admin
- FIX - 09/11/2025 - Ajout CSS pour application des ombres et uniformisation avec le corps
- FIX - 09/11/2025 - Correction warning PHP pour la fonction LibStatus

### Spareparts

- NEW - 12/11/2025 - Ajout des paramètres pour choisir le destinataire de chaque envoi de mail et la couleur des lignes urgentes
- NEW - 12/11/2025 - Dans la liste, changement de la couleur lorsque la demande est urgente
- NEW - 10/11/2025 - Lorsque la pièce détachée est passée en disponible et la qty livrée est vide, recopie de la qty dans qty livrée
- NEW - 10/11/2025 - Ajout du champ numéro de série
- NEW - 10/11/2025 - Ajout du champ fournisseur obligatoire pour avoir une liste chez un fournisseur
- NEW - 09/11/2025 - Ajout cronjob pour envoi par mail
- NEW - 09/11/2025 - Ajout action de masse 'emergency'
- NEW - 09/11/2025 - Ajout du champ emergency
- NEW - 29/09/2025 - Ajout des champs qty_delivery et qty_total dans la classe spareparts et mise à jour des méthodes associées
- NEW - 29/09/2025 - Début ajout modification qty_delivery dans les listes
- FIX - 12/11/2025 - Amélioration du mail envoyé
- FIX - 12/11/2025 - Correction envoi mail : mails séparés par une virgule et non un point-virgule
- FIX - 12/11/2025 - Correction calcul qty total lorsque le produit est créé
- FIX - 12/11/2025 - Lors d'une modification, ne reprend pas le libellé du produit pièce détachée s'il est identique
- FIX - 10/11/2025 - Correction calcul qty total lorsque le produit est modifié
- FIX - 10/11/2025 - Champ urgent : modification du type dans la base de données

### Identifiants

-

### Domiciliations

- FIX - 29/09/2025 - Augmentation du champ domiciliation : passage de 7 à 10 caractères

### Logiciels

-

---

## [1.1.1] - 04/2025

- NEW - 16/04/2025 - Ajout masque personnalisé pour les ref sur tous les objets (listes)
- FIX - 16/04/2025 - Activation 'models' => 1 dans descripteur module pour activer la gestion des ref
- FIX - 16/04/2025 - Affichage des pièces jointes sur fiche pièces détachées

---

## [1.1.0] - 04/2025

- NEW - 15/04/2025 - Ajout de la liste des pièces détachées
- FIX - 15/04/2025 - Format des constantes globales uniformisé et ajout de CSS pour les pictos
- NEW - 03/04/2025 - Ajout du champ entity dans les tables
- FIX - 03/04/2025 - Modification des triggers : nouveau fonctionnement (nom de l'élément myobject@mymodule)

---

## [1.0.4] - 07/2024

- NEW - 25/07/2024 - Début ajout liste Needs + changement paramètre enable liste

---

## [1.0.4] - 04/2024

- FIX - Correction d'une erreur depuis la V19 du formselect en ajoutant la variable public $module = 'listes' dans chaque classe

---

## [1.0.3] - 05/2023

- NEW - Ajout des triggers
- NEW - Icône pour l'affichage des mots de passe sur liste Dolibarr V17
- NEW - Cryptage des mots de passe en base pour Dolibarr V17
- NEW - Ajout du script SQL lors de la mise à jour du module
- NEW - Ajout du positionnement de la colonne de sélection à gauche avec l'option MAIN_CHECKBOX_LEFT_COLUMN
- NEW - Ajout du script SQL lors de la mise à jour de Dolibarr

---

## [1.0.2] - 13/01/2022

- FIX - Mise à jour vérification sécurité
- FIX - Reste dans la fiche client lorsque l'on trie les colonnes. Mémorisation des filtres au chargement de la page
- FIX - Le badge nombre d'enregistrements sur les domiciliations s'affiche correctement pour les banques
- FIX - Correction à la vérification d'un doublon : si l'identifiant était vide, la requête s'exécutait quand même
- FIX - Sécurité : si utilisateur externe, ne voit rien
- NEW - Cryptage des mots de passe Dolibarr V17 avec un bouton pour mettre à jour la base
- NEW - Vérification des versions
- NEW - Ajout d'un paramètre pour définir un numéro logique par défaut à la création d'une domiciliation
- NEW - Changement des noms des dictionnaires pour être plus conventionnels
- NEW - Paramètres par défaut pris en compte
- NEW - Paramètres du module plus conviviaux
- NEW - Ajout des en-têtes tiers lors de la création dans une fiche client
- NEW - Ajout retour à la liste
- NEW - Ajout du badge nombre d'enregistrements dans les onglets
- NEW - Ajout du positionnement de la colonne de sélection à gauche avec l'option MAIN_CHECKBOX_LEFT_COLUMN

---

## [1.0.1] - 16/04/2021

- Vérification des doublons : un enregistrement modifié indiquait une erreur de doublon qui était lui-même
- La suppression d'un tiers supprime les enregistrements qui lui correspondent
- Ajout des variables de substitution
- Ajout onglet sur les tiers :
    - Identifiants
    - Domiciliations
    - Logiciels
- Paramètres (désactiver et réactiver le module pour prise en compte) :
    - LISTES_DOMICILIATIONS_ACTIVE -> Activation de la liste des domiciliations sur tiers
    - LISTES_DEFAULT_DOMICILIATION_TYPE -> Définit le type par défaut à la création d'une domiciliation. Saisir le code en paramètre
    - LISTES_DEFAULT_DOMICILIATION_BANQUE -> Définit le type de tiers à afficher dans le champ banque. Saisir le code type de tiers en paramètre
    
    - LISTES_NUM_DOMICILIATION
    - LISTES_IDENTIFIANTS_ACTIVE -> Activation de la liste d'identifiants sur tiers
    - LISTES_DEFAULT_IDENTIFIANT_TYPE -> Définit le type par défaut à la création d'un identifiant. Saisir le code en paramètre
    
    - LISTES_NUM_IDENTIFIANT
    - LISTES_LOGICIELS_ACTIVE -> Activation de la liste des logiciels sur tiers
    - LISTES_DEFAULT_LOGICIEL_TYPE -> Définit le type par défaut à la création d'un logiciel. Saisir le code en paramètre
    - LISTES_NUM_LOGICIEL
