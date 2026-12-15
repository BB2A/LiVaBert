# CHANGELOG BB2A FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## [Dev] /2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

- NEW - 11/12/2026 - Étiquette CR80 produit : affichage du code-barres de la référence produit en complément du code-barres existant

## [1.0.11] 11/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18
- NEW - 09/10/2026 - Affichage d'un message (setEventMessages) lors d'une modification de commande avec le nom, prénom et email des personnes notifiées, le statut de chaque envoi (réussi ou échoué) et une notification si aucune notification n'a été envoyée
- NEW - 15/11/2026 - Ajout d'un vérificateur de fichier Schiever pour supprimer les lignes avec TVA à 0


- FIX - 08/10/2026 - Erreur 500 lors du changement de la date de livraison avec l'heure (chemin incorrect du require de tools_bb2a.class.php dans le trigger ORDER_MODIFY, remplacé par dol_buildpath())
- FIX - 16/10/2026 - Correction de l'ajout de champ supplémentaire pour le centrale d'achat dans le module BB2A
- FIX - 11/11/2026 - Mise à jour de la date de livraison sans utiliser setDeliveryDate pour respecter les permissions utilisateur
- FIX - 13/11/2026 - Suppression du retour -1 dans la méthode doActions pour éviter des erreurs de traitement
- FIX - 11/12/2026 - Correction de la visibilité des sélecteurs dans le formulaire de construction de documents
- FIX - 11/12/2026 - Renommage du champ extrafield propale « detaille » en « pdf_propal_detaille » (migration des données incluse, script sql/update_1.0.11-1.0.12.sql) et correction de l'enregistrement de l'option PDF générique (updateExtraField)

## [1.0.10] 07/10/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18
- NEW - 07/10/2026 - Ajouter des notifications pour les mises à jour des notes de commande
- NEW - 07/10/2026 - Modèle PDF de mandat de prélèvement SEPA éditable depuis une fiche tiers
- NEW - 07/10/2026 - Génération du mandat SEPA depuis une ligne BAN/SEPA sur la page des modes de paiement (societe/paymentmodes.php) avec IBAN/BIC/RUM de la ligne

- FIX - 02/10/2026 - Ajouter l'option 'Sans logistique' au statut de progression dans les commandes
- FIX - 17/09/2026 - Commenter une ligne de code et réorganiser l'affichage de l'adresse de l'entrepôt dans le PDF
- FIX - 10/09/2026 - Remplacement de la vérification de l'activation du module bb2a par une fonction dédiée
- FIX - 31/08/2026 - Mise a jour de la date de livraison avec l'heure
- FIX - 16/09/2026 - Correction de l'écran blanc lors de l'enregistrement des dates de préparation et de livraison
- FIX - 16/09/2026 - La date de préparation était affichée a 02:00 au lieu de 00:00

## [1.0.9] 29/08/2026 Dolibarr 24

- PHP min 8.0
- Dolibarr min 18

- NEW - 29/08/2026 - Ajout de la fonctionnalité d'affichage des nouveaux employés embauchés dans le mois précédent et le mois actuel
- NEW - 29/08/2026 - Ajout de la gestion de la date de facture lors de l'envoi de la facture

- FIX - 28/08/2026 - Utilisation des fonction dolibarr pour conditions d'activation pour les champs extrafields dans la migration de la version 1.0.8 à 1.0.9
- FIX - 05/08/2026 - Correction du chemin dans la génération de PDF pour les mandats SEPA sur les propositions

## [1.0.8] 02/08/2026 Dolibarr 23

- PHP min 8.0
- Dolibarr min 18

FIX - 02/08/2026 - Correction affectation de la catégories a un devis de réparation

## [1.0.7] 02/08/2026 Dolibarr 23

- PHP min 7.4
- Dolibarr min 18

- FIX - 12/07/2026 - Correction sur mandat SEPA
- FIX - 02/04/2026 - Ne pas afficher le bouton envoyer proposition réparation dans commande 
- FIX - 02/04/2026 - Propal document for function only V23

- NEW - 02/08/2026 - Ajout de la gestion des catégories pour les devis de réparation et mise à jour des traductions associées
- NEW - 12/07/2026 - Ajout de CSS pour l'agenda afin de l'afficher en complet
- NEW - 19/03/2026 - Ajout subtitution pour acompte
- NEW - 18/03/2026 - Modification pour devis de réparation
- NEW - 18/03/2026 - Mise à jour de l'affichege des options sur proposition et commande
- NEW - 09/03/2026 - Ajout de coins arrondis pour l'entete du tableau sur la proposition GM
- NEW - 26/02/2026 - Ajout action de mass pour modifier le statut de livraison confirmé avec le client

## [1.0.6] 02/2026 Dolibarr 22
- NEW - 26/02/2026 - Ajout d'une option sur les commandes pour indiquer si le rendez-vous est confirmé
- NEW - 26/02/2026 - Ajout d'extrafields pour les véhicules dans resource et un dictionnaire pour la liste des marques et modéles de véhicule
- NEW - 25/02/2026 - Ajout d'une option pour désactiver le css
- NEW - 25/02/2026 - Update doc order (QRCode and cbarr reff)
- NEW - 03/01/2026 - Amélioration de l'etiquette CR80 pour les produits
- NEW - 27/01/2026 - Ajout de paramettres pour l'edition de documents globale pour tout type de doc globalcard
- NEW - 08/01/2026 - Ajout d'une tache planifier pour détruire les sessions stocké en base de donnée
- NEW - 21/12/2025 - Vérification saisie centrale d'achat
- NEW - 21/12/2025 - Ajout du paramettre pour afficher le nom de l'application
- NEW - 10/12/2025 - Ajout des fichier pour mettre en mode maintenance
- NEW - 10/12/2025 - Ajout de css pour doli test en V22
- NEW - 05/12/2025 - subtitution utilisateur avec dol_print_phone
- NEW - 04/12/2025 - Ajout des substitutions sur l'entrepot utilisateur
- NEW - 27/10/2025 - Ajout etiquette produit CR80 pour rayonnage

- FIX - 25/02/2026 - CSS pour onglet fichiers joints
- FIX - 23/01/2026 - Ajout du chargement des traductions BB2A dans les triggers
- FIX - 26/12/2025 - PHP Erreur pour les documents utilisateurs
- FIX - 04/12/2025 - Amélioration controle d'acces aux commandes
- FIX - 04/12/2025 - Amélioration sur restriction affichage commande (restrictedArea)
- FIX - 27/10/2025 - Position encart adresse de livraison sur le document commande
- FIX - 03/10/2025 - Document proposition modification location TPE trimestriel par mensuel

## [1.0.5] 09/2025 Dolibarr 22
- FIX - 03/09/2025 - Document label address on thirdparthy


## [1.0.4] 04/2025
- NEW - 27/04/2025 - Ajout param pour l'indication qu'il sagis d'un renouvellent

- FIX - 28/04/2025 - Constante miodifier pour affichage du bouton date de livraison dans les commandes 
- FIX - 27/04/2025 - Erreur à la génération du document pour facturation récupération des informations sur le financement
- FIX - 27/04/2025 - Erreur lors de l'envoie pour facturation le bon document n'etait pas joint
- FIX - 22/04/2025 - Génération du document avec action_bb2a lors de l'action create ce qui provoqué une erreur
- FIX - 19/04/2025 - Les indicateurs d'accompte recu et de mail envoyer sont réinitialisé quand une commande est cloné
- FIX - 19/04/2025 - Les indicateurs d'accompte recu et de mail envoyer sont réinitialisé quand une proposition est cloné
- FIX - 19/04/2025 - Génération des documents faite dans les listes provoqués de erreurs
- FIX - 03/04/2025 - Changement du nom de l'editeur
- FIX - 03/04/2025 - Changement d'un libelle sur la proposition GM


## [1.0.3] 
- NEW - 12/11/2024 - Ajout information prise de rendez-vous avec le client sur une commande
- NEW - 12/11/2024 - Ajout du trigger récéption d'un accompte
- NEW - 12/11/2024 - Ajout information renouvellemnt dans devis et commande ajout sur les documents



## [1.0.2] 
- NEW - 26/06/2024 - Ajout des position de la signature sur les propositions
- NEW - 15/05/2024 - Ajout pointage récéption acompte sur proposition avec modification du montant et en masse mais sans changer le montant
- NEW - 13/05/2024 - Ajout la liste des contacts sur bon de facturation et bon contact
- NEW - 10/04/2024 - Ajout pointage récéption acompte sur commande avec modification du montant et en masse mais sans changer le montant
- NEW - 22/02/2024 - Ajout modification en masse du statut d'avancement
- NEW - 22/02/2024 - Ajout pour les commandes du statut d'avancement "Livré partiellement"

- FIX - Retrait des fichier sql du dossier sql pour eviter le traitement à chaque activation ralenti le systéme et recreer les template mail à chaque activation. Todo prévoir bouton "Initialisation" dans les paramettres pour intégration des données.

## [1.0.1]
- NEW - Amélioration de la gestion des acomptes à partir V17 option BB2A_DEPOSIT_REG_EXLUDE avec le code des réglement à exclure pour les acomptes
- NEW - Ajout message pas de mail
- NEW - Ajout de trigger pour les modifications de date et du status progression des commandes
- NEW - Ajout d'une option pour désactiver les lignes libre des documents
- NEW - Ajout du script sql lors de la mise à jour du module
- NEW - Ajout du positionement de la colonne de selection à gauche avec l'option MAIN_CHECKBOX_LEFT_COLUMN
- NEW - Ajout du script sql lors de la mise à jour de dolibarr
- NEW - Options propal pdf hide price in documents options
- NEW - ADD email template to activate module
- NEW - ADD dictionary ziptown to activate module
- NEW - Génération du document apres mise à jour des dates
- NEW - Ajout de droit pour status avancement et maj date
- NEW - Ajout touche status avancement + affichage dans le head
- NEW - Ajout touche pour mettre à jour date d'installation et date de préparation
- NEW - Ajout des extrafields pdf_no_detail_price, date_prepadelivery à l'activation du module mais non visible
- NEW - Ajout droit pour n'afficher que ses commande
- NEW - Ajout option MAIN_OPTIMIZE_SPEED
- NEW - Page de configuration pour les produits
- NEW - Page de configuration pour les PDF
- NEW - Ajout modéle etiquette PDF sur les tiers
- NEW - Ajout de changelog dans param du module
- NEW - Ajout option pour nettoyer les numéros de téléphone
    - Tiers
    - Contacts
    - Membres

- FIX - Ajout du trigger ORDER_MODIFY au changement de date de livraison pour les autres modules
- FIX - Substitution __DATE_DELIVERY_GOOGLE__ moi du jour suivant sur 2 chiffres
- FIX - Renomé les fichiers PDF
- FIX - Modification de la page à propo dans param du module
- FIX - Enregistrement date de livraison et prépa prend la date local et non celle du serveur
- FIX - Lors du changement de progression prend par default la valeur déja enregistré pour le document.
- FIX - Pas de restriction sur la liste des commandes lorsque celui-ci est admin

## [1.0.0]
- Initial version
