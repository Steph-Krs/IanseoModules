# Multi-comptes

English version: [README_AUTH.md](README_AUTH.md).

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion de compétitions de tir à
l'arc.

Transforme une installation ianseo hébergée en ligne en **serveur multi-organisateurs**
**avec inscriptions en ligne** : chaque structure dispose de son compte et ne voit / ne modifie
que ses propres compétitions (partage possible pour l'entraide à la saisie), et **les licenciés
s'inscrivent eux-mêmes** aux compétitions ouvertes depuis leur propre espace. Sur place, il tient
aussi la **buvette et la boutique**, le **greffe** et le **contrôle du matériel**, avec une équipe de
bénévoles sur téléphone.

L'interface suit la langue choisie par ianseo pour le visiteur. Les textes sont dans `languages/`
(format du cœur, l'anglais servant de repli pour toute clé manquante). Langues disponibles : anglais,
français, espagnol, allemand et italien.

> Ce README volontairement **ne détaille pas** le fonctionnement interne ni les mécanismes de sécurité.

## ⚠️ À savoir avant de déployer — sécurité des comptes utilisés

Il n'existe pas encore de **SSO officiel** (OAuth / OpenID Connect) fourni par la fédération.
La connexion fonctionne donc par **relais de crédentiels** : à chaque login, l'identifiant et le
mot de passe de l'utilisateur **transitent par CE serveur** pour être vérifiés auprès des espaces
en ligne (dirigeant / licencié). Le mot de passe n'est **jamais stocké ni journalisé**, mais il
passe par la mémoire du serveur le temps de la requête.

**Conséquence, tant qu'un vrai SSO n'est pas en place : la sécurité des comptes des utilisateurs
dépend directement de la sécurité ET de la fiabilité de ce serveur (et de son exploitant).** Les
utilisateurs en sont informés sur la page de connexion. C'est pourquoi le déploiement doit suivre
le durcissement décrit dans `SERVEUR.md`, et pourquoi un vrai OIDC reste à demander au prestataire
des espaces en ligne (le module est prêt à basculer le jour venu).

## Fonctionnalités

### Côté organisateur (multi-comptes)
- 👤 Un compte par organisateur ; chaque compte ne voit que ses compétitions
- 🤝 Partage contrôlé d'une compétition (aide à la saisie, visibilité pour la structure de tutelle)
- 🔑 Connexion centralisée, avec repli sur des comptes locaux
- 🛠️ Administration des comptes et journal d'activité, chaque événement expliqué ; les comptes
  connectés par l'espace dirigeant sont nommés d'eux-mêmes (« Kraus S. (SSO) »)
- 📦 Export et import **avec AUTH** : une compétition et toutes ses données d'inscription en ligne
  dans un seul fichier, pour la passer d'un serveur à un autre
- 📥 **Importer une compétition : une seule page** pour les fichiers `.ianseo` et, avec le module
  [IMPORT_FFTA](../IMPORT_FFTA/README_IMPORT_FFTA_FR.md), les fichiers de résultats FFTA et les sauvegardes
  Result'Arc. Chaque fichier est contrôlé avant d'entrer sur le serveur ; une compétition déjà présente est
  remplacée en gardant inscriptions, paiements et liens, et remise en place si l'import n'aboutit pas
- 🗓️ Dates d'inscription départ par départ (ouverture, clôture, modification, annulation) et page
  **État des inscriptions** : attribution des cibles, contrôle du règlement, demandes à valider,
  places restantes
- 🔁 Une personne, deux espaces : passer de l'espace organisateur à son espace archer depuis la
  barre du haut, sans se reconnecter (comptes reliés une fois, automatiquement quand l'identifiant
  de l'espace dirigeant est le numéro de licence)
- 🎨 Le **dossard par défaut** posé à la création d'une compétition prend la couleur de l'invitation
  (choisie par l'organisateur, sinon celle du logo du club) ; une couleur réglée à la main est gardée
- 📰 **Nouveautés** sur l'accueil d'ianseo, et une page qui garde toutes les annonces
- 🧭 Menus rangés dans l'ordre d'usage (inscriptions en ligne, greffe, arbitres, buvette et
  boutique, bénévoles, multi-comptes) ; les pages d'organisation ont la même présentation, une
  barre de navigation par rubrique et un bouton Enregistrer fixé en bas à droite (les pages
  Multi-comptes gardent l'aspect compact de ianseo)
- 📅 **Reporter une compétition** : une page montre les dates actuelles à côté des nouvelles ; départs, programme,
  duels, dates limites des inscriptions et précommandes suivent, inscriptions, places et paiements restent ;
  les archers déjà inscrits voient l'ancienne et la nouvelle date

### Côté compétiteur (inscriptions en ligne — sous-module `booking/`)
- 🎯 Espace licencié : calendrier des compétitions ouvertes, inscription en quelques clics
- 📰 Encart **Nouveautés** sur l'accueil (« J'ai compris » par nouveauté, encart entier masquable)
  et une page qui garde toutes les annonces
- 🌗 **Thème clair ou sombre**, d'après le réglage de l'appareil ; bouton dans le coin de la page de
  connexion, puis dans le menu du compte. Le choix est gardé avec le compte, retrouvé sur tous les
  appareils. L'invitation des compétitions le suit aussi
- 🧩 Attribution automatique départ/cible selon les règles fédérales (dont cohabitation des blasons)
- 🎟️ **Catégories admises** : l'organisateur choisit dans une grille arme × classe, départ par
  départ, les catégories ouvertes à l'inscription en ligne, et voit dans l'état des inscriptions les
  places restantes de chacune sur chaque départ ; la page des contraintes du terrain montre en direct les épreuves
  possibles sur chaque départ, avec leurs distances, leurs blasons et leurs places maximum
- 🔄 **Licences et clubs suivis chaque nuit** jusqu'au début de la compétition : une inscription
  sans licence active est suspendue, et un archer qui change de club passe sous son nouveau club
  (tarif du nouveau club, remboursement à l'ancien club de ce qu'il avait payé, inscription annulée
  ou mise en attente si le nouveau club ne respecte pas les règles de la compétition)
- ⏳ Listes d'attente, toujours proposées : depuis le formulaire d'inscription habituel quand un
  départ est complet (ou quand l'organisateur valide ce départ à la main) ; dès qu'une place se
  libère, le premier archer compatible est inscrit automatiquement et prévenu dans son espace
- 👥 Inscription groupée d'un camarade de club ; précommandes à la buvette et à la boutique
- 🙋 Accès direct à son espace bénévole quand l'organisateur l'a mis dans l'équipe
- 💶 **Paiements** : un compte par participant (inscrit en ligne ou saisi dans ianseo) — total dû
  d'après les tarifs de la compétition, déjà payé, reste à payer ; historique des encaissements,
  annulations et remboursements ; règlement d'un club en une fois, du montant choisi ; reçus et liste
  en PDF. Inscriptions offertes dans le tarif au club organisateur ou à une liste de clubs, et
  « Offrir le reste » sur un compte (page Paiements et greffe, motif obligatoire) : le compte est
  soldé sans compter dans l'encaissé, la caisse ni un remboursement. L'archer voit son compte et imprime son reçu à tout moment ; avant
  d'annuler ou de modifier une inscription déjà payée, il voit ce qui lui sera rendu ou ce qu'il reste
  à payer, et l'organisateur est prévenu de ce qu'il doit rendre, aussi quand il désinscrit lui-même
  quelqu'un qui a payé. Ce qui reste à payer sépare les commandes servies de celles qui attendent, avec
  un lien vers elles. L'accueil lui rappelle ce
  qu'il doit encore pour une compétition terminée. Aussi pour une compétition **fermée** sur le
  serveur (participants importés dans ianseo) : une case active tarifs, paiements et boutique sans
  ouvrir les inscriptions en ligne
- 🧾 Invitation, documents et feuilles de marque de la compétition consultables par les archers
- 🗳️ Questionnaire de satisfaction après la compétition (moins de 2 minutes, rien d'obligatoire) ;
  l'organisateur en voit les résultats anonymes, en graphiques simples, comparés aux autres compétitions. Une
  dernière partie, une fois par saison, porte sur l'inscription en ligne elle-même (connexion, inscription,
  documents, statistiques, téléphone ou ordinateur, calendrier ou carte) : seul l'administrateur la lit, page
  « Avis des archers »

### Buvette & boutique — points de vente en ligne
Gestion complète des points de vente (buvette, restauration, boutique) d'une compétition, avec
commande par téléphone des archers et des visiteurs, et caisse mobile pour les bénévoles.

- 🏪 **Configuration et catalogue** : création de points de vente (mode direct ou file d'attente,
  paiement avant ou au retrait), produits avec variantes, stocks, limite par commande et par personne
- 🚦 **Ouverture par étapes** : tout se prépare à l'avance ; on ouvre ensuite séparément les
  **précommandes** (espace archer, avant la compétition, jusqu'à une date ou la veille), la
  **buvette et la boutique en direct** aux clients (commandes par téléphone le jour J) et l'**accès
  des bénévoles** (vente au point de vente, préparation, remise des précommandes) ; ouvrir un moyen
  de commande ouvre aussi les bénévoles ; l'organisateur vend toujours depuis son appareil
- 🛒 **Commande** : sélection des produits, panier mémorisé par téléphone, suivi en direct du statut
  (« reçue » → « préparation » → « prête »), estimation du temps d'attente, annulation avant retrait ;
  commande ou précommande **pour un jour et une heure** (le repas de midi commandé le matin n'est pas
  préparé trop tôt)
- 🔔 **Notification sur le téléphone** quand la commande est prête, même page fermée (Android ;
  iPhone une fois la page ajoutée à l'écran d'accueil, iOS 16.4 ou plus ; site en HTTPS)
- 📺 **Écran public** comme en restauration rapide : commandes en attente (avec l'état du paiement),
  en préparation (avec le temps estimé), prêtes ; chaque colonne affiche son nombre de commandes, et
  chaque commande le prénom et l'initiale du nom, ou le pseudo, du client
- 👥 **Clients** : archers connectés à leur espace licencié, ou visiteurs à pseudo (enregistrement
  automatique à la première commande ; accès fermé le lendemain de la compétition, le pseudo reste
  sur les commandes pour savoir lesquelles ont été honorées)
- 🧾 **Caisse des bénévoles** : vente, encaissement, file des commandes classée par heure demandée,
  **temps d'attente propre à chaque commande** (saisi à l'encaissement, ajusté par le préparateur
  par boutons +2 / +5 / −2 / −5 min) ; adresse stable et affiche avec QR code pour revenir à la caisse
- 📱 **Espace bénévole sur téléphone** : un seul bandeau pour la caisse, le greffe et l'arbitrage,
  avec un sélecteur des postes ouverts au bénévole ; son nom ouvre un menu (son espace licencié, se
  déconnecter — de l'espace bénévole et de l'espace licencié) ; un poste fermé mène au poste ouvert
  suivant. Un licencié bénévole y entre depuis son **espace licencié** (bandeau et encart d'accueil dès
  qu'un de ses postes est ouvert), sans l'adresse de l'organisateur
- 💰 **Paiements** : espèces, chèque, terminal bancaire, autre moyen défini par l'organisateur ;
  sur-compte pour les licenciés connectés (règlement à la fin de la compétition) ; aucune donnée
  bancaire n'est stockée sur le serveur
- 👔 **Bénévoles** : invitation par code QR avec validation et code de vérification à 4 chiffres
  pour l'organisateur, ou **ajout d'un licencié à distance et à l'avance** (recherche par numéro de
  licence ou par nom dans le fichier des licences, puis ses droits), ou d'un **officiel déjà saisi
  dans l'équipe de terrain d'ianseo** ; accès préréglés (arbitre responsable, arbitre, DOS, boutique,
  greffe) et **fonction** d'ianseo, l'un proposant l'autre, la fonction écrite dans l'équipe de terrain ;
  plafonds de remboursement, droits donnés **par stand** pour une meilleure autonomie, révocation
  immédiate possible et annulable (l'accès revient avec ses droits) ; comptes non licenciés ouverts
  de la veille à la fin (effacés automatiquement le lendemain)
- 📊 **Bilans** en onglets (comptes encore ouverts, encaissement, ventes, stock, documents) :
  synthèse par stand, par jour, par moyen de paiement, par bénévole ; clôture de caisse PDF et
  exports CSV ; comptes ouverts (« sur compte ») liés à la page Paiements
- 👕 **Boutique : on réserve, puis on achète au stand** : depuis un téléphone, avant ou pendant la compétition, un article
  est seulement réservé, sans payer et sans engagement ; le client le voit au stand, décide et paie sur place
- ↩️ **Article rendu** (boutique seulement) : retiré d'une commande déjà remise, remis en stock au choix, avec le montant à
  rembourser
- 📋 **Copie** : reproduire les paramètres et le catalogue d'une compétition précédente ; stocks
  conservent la quantité initiale ; bénévoles licenciés et leurs droits sur demande ; les ouvertures
  restent à faire à chaque compétition
- 🔐 **Indice de confiance des payeurs** : impayés et retards calculés chaque nuit sur les
  compétitions dont l'organisateur enregistre les paiements ; ne freine que le paiement différé
  (inscription payée plus tard, précommande, sur compte), jamais un paiement immédiat ; modes :
  désactivé, observation (administrateur seul, par défaut), alerte (organisateurs), blocage (crédit
  refusé à un archer ou un club rouge, sauf acceptation par l'organisateur) ; l'archer voit son niveau
- 🔁 **Reprise de la boutique des inscriptions en ligne** : articles, options, stocks et commandes
  passent automatiquement dans la buvette & boutique à la mise à jour, sans changer ce que doit
  chaque archer ; les anciens liens et QR codes mènent à la nouvelle boutique

### Greffe — contrôle des participants sur place
Le greffe et le contrôle du matériel d'une compétition, sur le téléphone des bénévoles et des
arbitres ou sur l'ordinateur de l'organisateur.

- 🗂️ **Deux postes séparés**, greffe (documents, paiements) et arbitrage (matériel) : chacun affiche
  d'emblée la **liste des archers à contrôler** (ou déjà contrôlés), filtrée par départ, arme, classe
  et épreuve — filtres repliés par défaut, un filtre ne propose que les choix où il reste quelqu'un
- 🔎 **Recherche** indépendante de la liste, dans un seul champ : nom, prénom, licence ou club, dans
  n'importe quel ordre, sans tenir compte des accents ; lecture du **QR code du dossard** à l'appareil photo (Android) ou par une
  douchette ; un seul archer trouvé : sa fiche s'ouvre directement
- 🪪 **Fiche de l'archer** : identité, date de naissance, club, licence (présente ou non dans le
  fichier fédéral du jour), inscriptions avec départ, cible, arme, catégorie et épreuves ; puis ce que
  contrôle le poste — documents et paiements au greffe, matériel à l'arbitrage
- ✅ **Greffe** : « Documents conformes » passe l'archer au statut « Peut participer »,
  « Documents non conformes » au statut « Ne peut pas participer - Documentation incomplète » ; une
  licence qui ne permet pas la pratique garde son statut
- 🏹 **Contrôle du matériel** arme par arme : conforme ou non conforme (même statut que le greffe),
  **puissance mesurée** en livres, toutes les mesures conservées avec l'heure et l'arbitre
- 💬 **Commentaires** du greffe et des arbitres, et historique des décisions, communs aux deux postes
  (une décision peut être annulée)
- 💰 **Paiements** : ce que doit l'archer (inscriptions, buvette et boutique), encaissé comme à la
  caisse des bénévoles
- 🧾 **Caisse du greffe** : ce qui a été encaissé au greffe, par moyen de paiement et par bénévole ;
  à la fin d'un départ, l'organisateur compte le tiroir et **clôture la caisse** sur ce départ (la
  dernière clôture s'annule) ; feuille de caisse en PDF pour la caisse en cours ou un départ
- 🔓 **Toujours disponible pour l'organisateur**, depuis son ordinateur ou son téléphone ; le greffe
  et le contrôle du matériel s'ouvrent **séparément aux bénévoles** (« Ouvrir la modification aux
  bénévoles ») — sans cette option, seuls les organisateurs interviennent
- 👔 **Droits par personne**, donnés sur la page Bénévoles (mêmes invitations que la buvette) :
  greffe (contrôle des inscriptions, paiements) et arbitres (contrôle du matériel) ; réglages tout
  faits « Greffe » et « Arbitre » ; le greffe fonctionne même sans la buvette
- 📋 **Liste de l'organisateur** : chaque participant avec l'état du greffe et du matériel (validé,
  refusé, pas encore passé), filtres et totaux ; les archers refusés apparaissent dans les
  anomalies de la page d'accueil de la compétition ; le contrôle nocturne des licences ne revient
  jamais sur un refus

### Bénévoles dans ianseo — résultats, impressions, présentateur
Des bénévoles sans droit d'organisateur travaillent dans ianseo lui-même, avec ses écrans
habituels, pour aider à la bonne tenue de la compétition — sans pouvoir modifier ses informations
essentielles.

- 🧩 **Cinq groupes d'écrans**, cochés pour chaque bénévole sur la page Bénévoles (mêmes invitations
  que la buvette et le greffe, licencié ou non) :
  - **Impressions** : listes des participants, statistiques, feuilles de marque (qualifications,
    finales individuelles et par équipes, poules), classements, impression des autres tirs
    (règlement français), tours finaux, récompenses, écriteaux ;
  - **Présentateur (speaker)** : les écrans du présentateur (participants, qualifications, finales,
    poules) ;
  - **Participants** : la liste simple, avec ajout, modification et suppression d'un archer ;
  - **Saisie et vérification des scores** : tableau standard des qualifications, saisie des duels
    (grille et tableau ; individuels, équipes, poules), vérification des feuilles de marque par
    code-barres (qualifications, duels, poules) ;
  - **Envoi des résultats** sur ianseo.net, une fois les codes en ligne réglés par l'organisateur.

  La page d'accueil de la compétition et le programme restent toujours visibles, en lecture seule,
  et chacun choisit la langue de ses écrans.
- 🎭 **Accès tout faits** : « Commentateur » (impressions et présentateur) et « Résultats » (tous
  les groupes), proposés d'après la fonction de la personne dans l'équipe de terrain d'ianseo
- 🔒 **Tout le reste est refusé** : les menus ne montrent que les écrans donnés ; une page demandée
  en dehors, même par son adresse, est refusée — y compris ce que le même droit d'ianseo ouvrirait
  d'habitude — et le bénévole ne peut pas changer de compétition. Les verrous de la compétition
  (Compétition › Sécurité) s'appliquent aussi aux bénévoles
- 🚪 **Entrée** depuis l'espace bénévole, choix « ianseo (résultats) », de préférence sur un
  ordinateur ; **sortie** par la barre en haut à droite. Un accès retiré, un groupe enlevé ou ianseo
  refermé arrêtent le bénévole à la page suivante ; fin automatique le lendemain de la compétition
- 📋 Page **Bénévoles dans ianseo** (organisateur, menu « Résultats ») : ouverture aux bénévoles,
  ce que donne chaque groupe, bénévoles concernés, et pages refusées (ce qui manquerait à un groupe)
- ⏳ Les écrans de l'application ISK-NG (contrôle des scores sur le terrain) suivront, quand
  l'application fonctionnera sur un serveur en ligne

### Assistants connectés — fermé par défaut
- 💬 Un archer ou un organisateur relie l'assistant qu'il utilise déjà (Claude, ChatGPT) et lui pose des questions
  sur ses propres données. **Lecture seule** : pour s'inscrire, annuler ou payer, l'assistant donne le lien de la page
- 🏹 **Archer** : le calendrier, une compétition en détail, ses inscriptions et listes d'attente, ses scores,
  distinctions et objectifs, son minimum pour une compétition — jamais les données d'un autre archer
- 📊 **Organisateur, comité, fédération** : les chiffres des compétitions que voit leur structure — remplissage, points
  à vérifier, paiements par club, bilan de la saison, moyennes du questionnaire à partir de cinq réponses. Ni nom, ni licence,
  ni date de naissance ; les résultats seulement une fois la compétition terminée et publiée, avec des initiales pour les
  mineurs et les archers dont l'âge n'est pas connu
- 🔐 La personne prépare d'abord la connexion sur le site, dans le quart d'heure qui suit sa connexion, reçoit une adresse
  qui n'est qu'à elle à coller dans l'assistant, puis l'autorise sur une page du site. Elle voit et coupe ses
  connexions à tout moment ; un mot de passe changé les coupe toutes
- 🚦 L'administrateur ouvre le service (page **Assistants**), séparément pour les archers et les organisateurs, voit
  toutes les connexions, et ferme tout avec une case. Les assistants acceptés forment une liste fermée
- 📱 **La santé du serveur sur le téléphone de l'administrateur** : une couleur (vert, orange, rouge) par thème, pour un widget
  qui lit une adresse avec sa propre clé — ni version, ni faille, ni chemin, et aucun assistant ne la lit

### Côté administrateur du serveur
- 🌙 Maintenance nocturne automatique : mise à jour d'ianseo et des modules, synchronisations
- 💾 Sauvegarde nocturne de la base et des fichiers, plus une copie de la base toutes les
  6 heures sans rien bloquer, avec copie en ligne chiffrée facultative (Google Drive, Dropbox,
  OneDrive, NAS…) — sans sauvegarde valide, ianseo n'est pas mis à jour
- ♻️ Restauration guidée, et vérification d'une copie sans toucher au site
- 🚨 Alerte à l'administrateur quand la nuit échoue ou ne tourne plus ; signal de vie facultatif
  vers un service de supervision
- 🩺 Page **État du serveur** : signale les réglages qui ralentissent ou bloquent un serveur ianseo
  en ligne (MySQL 8, connexions, mémoire, sessions, taille des imports, départs surdimensionnés,
  PHP mis à jour mais pas encore chargé, failles de sécurité de PHP publiées et non corrigées dans
  la version en service, fichiers donnés à tort par le serveur web, protections du cookie de connexion…), les fichiers système manquants ou périmés par rapport
  aux gabarits du module, et la durée de fermeture du site la dernière nuit, avec la correction à
  appliquer
- 🌙 **Maintenance de nuit sans fermeture inutile** : le site ne ferme que le temps de mettre en
  place une mise à jour du cœur ou d'un module (quelques secondes, téléchargée à l'avance) ;
  sauvegarde, licences, logos et autres synchronisations se font site ouvert, en priorité basse
- 📒 **Journal des tâches** sur la même page : résultat de chaque tâche planifiée des 14 derniers
  jours (maintenance de nuit étape par étape, licences FFTA, fichiers des licenciés étrangers),
  avec le détail de chaque erreur — le serveur se suit sans ligne de commande
- 🔒 Avec le système de connexion, la **synchronisation des données des athlètes** de ianseo
  (Participants) est réservée à l'administrateur : un fichier vide ou fabriqué remplacerait les
  licences de tout le serveur
- 🌐 De même pour l'**installation et la mise à jour des langues** de ianseo et son éditeur de
  traductions, qui écrivent des fichiers pour tout le serveur ; chacun garde le choix de sa langue
- 🕶️ **Anonymiser un licencié** sur toutes les compétitions du serveur (demande d'effacement) :
  inscriptions à venir supprimées (l'organisateur est prévenu d'un remboursement à faire si un
  paiement avait été enregistré) ; ailleurs, licence remplacée par « ANON », nom, prénom, date de naissance
  et photo retirés, résultats sportifs conservés ; compte en ligne supprimé
- 📰 Page **Nouveautés (gestion)** : annonces pour les archers et les organisateurs en cinq langues
  (titre, description courte, image, lien), à la une ou récentes, avec le nombre de personnes qui
  les ont ouvertes
- ❄️ Page **Décor de saison** : quelques touches d'animation autour de la page de connexion et de
  l'espace archer, seize thèmes au fil de l'année (neige, Noël, nouvel an, Saint-Sébastien, Pâques,
  14 juillet, Halloween, saisons, anniversaires des médailles olympiques françaises…), avec les dates
  de chaque thème, un essai réservé aux administrateurs et un aperçu ; désactivé par défaut, chaque
  archer peut le masquer
- ⚙️ Page **Configuration du serveur** : réglages modifiables sans ligne de commande
  (mots de passe jamais affichés ; commandes et chemins réservés à la ligne de commande)

## Base de données

Tables internes créées automatiquement : préfixe `Auth` (comptes organisateurs), `Booking`
(comptes licenciés, inscriptions, boutique, paiements, greffe) et `Shop` (buvette & boutique,
bénévoles). Seule table du cœur modifiée par les bénévoles : l'équipe de terrain de la compétition
ouverte (`TournamentInvolved`, celle du menu « Equipe de terrain »), quand l'organisateur donne une
fonction à un bénévole licencié.

Jusqu'à la version 1.1.17, elles s'appelaient `AUT_*` et `BK_*`. Un serveur mis à jour depuis une
telle version bascule de lui-même, à la première page ouverte : chaque table est renommée sur
place (lignes, index et compteurs conservés), et une vue garde l'ancien nom, pour que les fichiers
déployés dans `Modules/Authentication` continuent de fonctionner jusqu'au prochain déploiement.
Si le compte MySQL de ianseo n'a pas le droit `CREATE VIEW`, les vues sont omises : redéployer
aussitôt après la mise à jour. `ianseo-restore` restaure aussi une copie prise avant le
renommage, et la migre avant de rouvrir le site.

## Accès

- Gestion des comptes et administration : **administrateur du serveur**.
- Chaque organisateur : uniquement ses compétitions (et celles qu'on lui a partagées).
- Chaque licencié : son propre espace d'inscription (connexion par son compte fédéral).
- Chaque bénévole : sur son téléphone, les seuls postes que l'organisateur lui a donnés (caisse,
  greffe, arbitrage), le temps de la compétition ; dans ianseo, les seuls écrans des groupes qu'il
  lui a donnés, sur cette compétition seulement.
- Avec le module SYNCHRO_FFTA, l'administrateur peut réserver la création des compétitions à
  l'extranet FFTA (menu **Modules activés**, ligne de ce module) : « Nouveau » est alors masqué et
  renvoie vers SYNCHRO_FFTA pour tous sauf lui, et l'import d'un fichier `.ianseo` n'accepte qu'une
  compétition déjà présente sur le serveur. Les fichiers de résultats lus par IMPORT_FFTA restent permis.
- Page **Modules activés** : l'administrateur désactive un autre module sur ce serveur, sans le
  désinstaller. Ses menus disparaissent, ses pages et ses tâches planifiées s'arrêtent ; ses
  fichiers, ses réglages et ses données restent, et tout revient dès qu'il le réactive. Tant qu'un
  module est désactivé, AUTH ajoute quelques lignes au fichier `Common/DebugOverrides.php` de
  ianseo et les retire ensuite ; sans AUTH, tous les modules sont actifs.
- **Téléphones de marque (ISK) séparés par compétition** : ianseo tient une seule liste de téléphones
  pour tout le serveur. Avec AUTH, chaque compétition ne voit et ne modifie que les téléphones qui ont
  scanné son code QR en dernier, y compris pour « tout effacer » et l'export.
- **ISK Pro pour tous ou pour personne** : fermé au départ, l'administrateur l'ouvre à tous les
  organisateurs du serveur par une seule case (page **Modules activés**). Chaque organisateur le choisit
  ensuite sur la page de sa compétition et y saisit sa clé de licence. Un téléphone qui arrive d'une
  autre compétition n'y garde pas son ancienne cible. ISK Live reste fermé en ligne ; ISK Lite est
  toujours ouvert.

## Installation, mise à jour, désinstallation

Voir le [README général](../README_FR.md) pour le principe commun.

Quand une nouvelle version est publiée, la page d'accueil d'ianseo le signale à l'administrateur,
avec un lien vers la page de mise à jour. La vérification ne lit que le numéro de version, une fois
la page chargée, au plus toutes les 12 heures. Elle se désactive sur la page de mise à jour
(« Avis sur la page d'accueil »).

Après la mise à jour d'une version antérieure vers la 1.4.20 ou une suivante, l'administrateur
déploie une fois de plus les fichiers du module (Multi-comptes › Déploiement) : tant que ce n'est pas fait, l'accès des bénévoles à
ianseo reste fermé, et rien d'autre ne change. Les versions suivantes n'en auront plus besoin pour
les règles d'accès.

> **Module sensible** : il porte l'authentification du serveur. Son installation, sa mise à jour
> et son retrait doivent être réalisés par l'administrateur.
> Un retrait effectué sans précaution peut rendre le site inaccessible.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `DELETE FROM` | `LookUpEntries` | `admin/config.php:42` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `admin/index.php:270` | review scope by hand |
| `DELETE FROM` | `TournamentInvolved` | `anonymise-lib.php:250` | — |
| `UPDATE` | `Entries` | `anonymise-lib.php:408` | review scope by hand |
| `DELETE FROM` | `Photos` | `anonymise-lib.php:413` | — |
| `DELETE FROM` | `ExtraData` | `anonymise-lib.php:415` | — |
| `UPDATE` | `ExtraData` | `anonymise-lib.php:417` | — |
| `UPDATE` | `TournamentInvolved` | `anonymise-lib.php:422` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/adopt.php:276` | review scope by hand |
| `UPDATE` | `IdCardElements` | `booking/lib/bib-colour.php:73` | review scope by hand |
| `INSERT INTO` | `ModulesParameters` | `booking/lib/bib-colour.php:81` | — |
| `UPDATE` | `Entries` | `booking/lib/clubmoves.php:94` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/compose.php:161` | — |
| `UPDATE` | `Qualifications` | `booking/lib/compose.php:167` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/fedlic.php:222` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/licences.php:76` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/licences.php:104` | — |
| `UPDATE` | `Entries` | `booking/lib/licences.php:107` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/licences.php:144` | — |
| `UPDATE` | `Entries` | `booking/lib/licences.php:147` | review scope by hand |
| `UPDATE` | `IdCards` | `booking/lib/mandate.php:1515` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/modify.php:151` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/modify.php:162` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:215` | review scope by hand |
| `INSERT INTO` | `LookUpEntries` | `booking/lib/other.php:237` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:410` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:457` | review scope by hand |
| `UPDATE` | `Tournament` | `booking/lib/postpone.php:211` | review scope by hand |
| `UPDATE` | `Session` | `booking/lib/postpone.php:223` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `booking/lib/postpone.php:233` | review scope by hand |
| `UPDATE` | `Session` | `booking/lib/postpone.php:239` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `booking/lib/postpone.php:240` | review scope by hand |
| `UPDATE` | `Scheduler` | `booking/lib/postpone.php:241` | review scope by hand |
| `UPDATE` | `FinSchedule` | `booking/lib/postpone.php:243` | review scope by hand |
| `UPDATE` | `FinWarmup` | `booking/lib/postpone.php:244` | review scope by hand |
| `UPDATE` | `RoundRobinMatches` | `booking/lib/postpone.php:245` | review scope by hand |
| `UPDATE` | `RoundRobinGroup` | `booking/lib/postpone.php:246` | review scope by hand |
| `UPDATE` | `RoundRobinLevel` | `booking/lib/postpone.php:247` | review scope by hand |
| `UPDATE` | `RunArcheryRank` | `booking/lib/postpone.php:248` | review scope by hand |
| `UPDATE` | `Classes` | `booking/lib/postpone.php:260` | — |
| `INSERT INTO` | `Countries` | `booking/lib/registration.php:392` | — |
| `UPDATE` | `Countries` | `booking/lib/registration.php:396` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/registration.php:455` | review scope by hand |
| `INSERT INTO` | `Entries` | `booking/lib/registration.php:754` | — |
| `INSERT INTO` | `Qualifications` | `booking/lib/registration.php:761` | — |
| `UPDATE` | `Entries` | `booking/lib/schema.php:1052` | — |
| `UPDATE` | `Qualifications` | `booking/lib/targets.php:256` | — |
| `UPDATE` | `Qualifications` | `booking/lib/targets.php:900` | — |
| `UPDATE` | `Tournament` | `isk-lib.php:91` | review scope by hand |
| `DELETE FROM` | `IskDevices` | `isk-lib.php:158` | review scope by hand |
| `UPDATE` | `IskDevices` | `isk-lib.php:317` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `licsync-lib.php:283` | review scope by hand |
| `INSERT INTO` | `LookUpEntries` | `licsync-lib.php:299` | — |
| `UPDATE` | `LookUpPaths` | `licsync-lib.php:303` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `licsync-lib.php:339` | review scope by hand |
| `INSERT IGNORE INTO` | `LookUpEntries` | `licsync-lib.php:350` | — |
| `INSERT INTO` | `LookUpPaths` | `licsync-lib.php:386` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:404` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:417` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:427` | — |
| `INSERT INTO` | `Flags` | `logos-lib.php:271` | — |
| `INSERT INTO` | `Flags` | `logos-lib.php:330` | — |
| `INSERT INTO` | `Parameters` | `news-lib.php:117` | — |
| `UPDATE` | `Entries` | `shop/lib/desk.php:261` | review scope by hand |
| `INSERT INTO` | `Countries` | `shop/lib/officials.php:130` | — |
| `DELETE FROM` | `TournamentInvolved` | `shop/lib/officials.php:165` | — |
| `UPDATE` | `TournamentInvolved` | `shop/lib/officials.php:167` | review scope by hand |
| `INSERT INTO` | `TournamentInvolved` | `shop/lib/officials.php:194` | — |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `AuthUsers` | `admin/index.php:129` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:152` | — |
| `UPDATE` | `AuthSessions` | `admin/index.php:163` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:174` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:185` | — |
| `DELETE FROM` | `AuthUsers` | `admin/index.php:209` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:226` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:227` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:232` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:237` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:243` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:244` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:252` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:253` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:258` | — |
| `DELETE FROM` | `BookingPalmares` | `admin/index.php:262` | — |
| `DELETE FROM` | `BookingWaAthletes` | `admin/index.php:264` | — |
| `DELETE FROM` | `BookingDelegates` | `admin/index.php:265` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `admin/index.php:267` | — |
| `DELETE FROM` | `BookingArchers` | `admin/index.php:273` | — |
| `DELETE FROM` | `AuthNewsSeen` | `admin/news.php:32` | — |
| `DELETE FROM` | `AuthNews` | `admin/news.php:33` | — |
| `UPDATE` | `AuthNews` | `admin/news.php:77` | — |
| `INSERT INTO` | `AuthNews` | `admin/news.php:79` | — |
| `DELETE FROM` | `BookingShopOrders` | `anonymise-lib.php:251` | — |
| `DELETE FROM` | `BookingPayments` | `anonymise-lib.php:252` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:288` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:289` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:290` | — |
| `DELETE FROM` | `BookingOrgWishes` | `anonymise-lib.php:294` | — |
| `UPDATE` | `BookingOrgWishes` | `anonymise-lib.php:295` | — |
| `UPDATE` | `BookingLedger` | `anonymise-lib.php:300` | — |
| `UPDATE` | `BookingLedger` | `anonymise-lib.php:301` | — |
| `DELETE FROM` | `BookingPalmares` | `anonymise-lib.php:304` | — |
| `DELETE FROM` | `BookingWaAthletes` | `anonymise-lib.php:306` | — |
| `DELETE FROM` | `BookingDelegates` | `anonymise-lib.php:307` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `anonymise-lib.php:309` | — |
| `UPDATE IGNORE` | `BookingPayments` | `anonymise-lib.php:311` | — |
| `DELETE FROM` | `BookingPayments` | `anonymise-lib.php:312` | — |
| `UPDATE IGNORE` | `BookingShopOrders` | `anonymise-lib.php:315` | — |
| `DELETE FROM` | `BookingShopOrders` | `anonymise-lib.php:316` | — |
| `UPDATE` | `ShopOrders` | `anonymise-lib.php:319` | — |
| `DELETE FROM` | `ShopStaffSessions` | `anonymise-lib.php:322` | — |
| `UPDATE` | `ShopStaff` | `anonymise-lib.php:324` | — |
| `UPDATE` | `BookingSurveys` | `anonymise-lib.php:330` | — |
| `DELETE FROM` | `BookingSurveyVoters` | `anonymise-lib.php:332` | — |
| `UPDATE` | `BookingSiteSurveys` | `anonymise-lib.php:334` | — |
| `DELETE FROM` | `BookingSiteVoters` | `anonymise-lib.php:336` | — |
| `UPDATE` | `BookingLog` | `anonymise-lib.php:338` | — |
| `UPDATE` | `BookingLog` | `anonymise-lib.php:340` | — |
| `UPDATE` | `AuthTickets` | `anonymise-lib.php:343` | — |
| `UPDATE` | `AuthLog` | `anonymise-lib.php:344` | — |
| `UPDATE` | `BookingClubMoves` | `anonymise-lib.php:346` | — |
| `UPDATE` | `BookingRefunds` | `anonymise-lib.php:347` | — |
| `UPDATE` | `BookingReimportConflicts` | `anonymise-lib.php:349` | — |
| `DELETE FROM` | `BookingChecks` | `anonymise-lib.php:352` | — |
| `DELETE FROM` | `BookingCheckLog` | `anonymise-lib.php:353` | — |
| `DELETE FROM` | `BookingWaitlist` | `anonymise-lib.php:391` | — |
| `DELETE FROM` | `BookingSessions` | `anonymise-lib.php:430` | — |
| `DELETE FROM` | `BookingClubManagers` | `anonymise-lib.php:433` | — |
| `DELETE FROM` | `BookingArchers` | `anonymise-lib.php:434` | — |
| `UPDATE` | `BookingWaitlist` | `anonymise-lib.php:439` | — |
| `UPDATE` | `BookingWaitlist` | `anonymise-lib.php:440` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/admin/competition.php:97` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:124` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:140` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:292` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/adopt.php:95` | — |
| `INSERT INTO` | `BookingReimportConflicts` | `booking/lib/adopt.php:156` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:225` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:229` | — |
| `UPDATE` | `BookingReimportConflicts` | `booking/lib/adopt.php:240` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:295` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:329` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:352` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:370` | — |
| `UPDATE` | `BookingMoved` | `booking/lib/adopt.php:464` | — |
| `REPLACE INTO` | `BookingMoved` | `booking/lib/adopt.php:465` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/adopt.php:512` | — |
| `DELETE FROM` | `ShopSettings` | `booking/lib/adopt.php:515` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:593` | — |
| `INSERT INTO` | `BookingRegistrations` | `booking/lib/adopt.php:645` | — |
| `INSERT INTO` | `BookingLog` | `booking/lib/archer.php:47` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/archer.php:216` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/archer.php:220` | — |
| `INSERT INTO` | `BookingSessions` | `booking/lib/archer.php:234` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:238` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/archer.php:240` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:258` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:326` | — |
| `UPDATE` | `BookingSessions` | `booking/lib/archer.php:331` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:343` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/caps.php:201` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/caps.php:208` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/caps.php:276` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/caps.php:282` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/caps.php:382` | — |
| `INSERT INTO` | `BookingTargetCaps` | `booking/lib/caps.php:387` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/caps.php:395` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/clubmoves.php:100` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/clubmoves.php:106` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/clubmoves.php:125` | — |
| `INSERT INTO` | `BookingClubMoves` | `booking/lib/clubmoves.php:146` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/clubmoves.php:195` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/clubmoves.php:286` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/competition.php:529` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:538` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:567` | — |
| `DELETE FROM` | `BookingSessionRules` | `booking/lib/competition.php:576` | — |
| `INSERT INTO` | `BookingSessionRules` | `booking/lib/competition.php:577` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/competition.php:627` | — |
| `INSERT INTO` | `BookingTargetCaps` | `booking/lib/competition.php:635` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:760` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:923` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:946` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:949` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:954` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:994` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:1013` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1022` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1026` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1030` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1035` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1037` | — |
| `REPLACE INTO` | `BookingFieldUndo` | `booking/lib/compose.php:204` | — |
| `DELETE FROM` | `BookingAutoPlaces` | `booking/lib/compose.php:241` | — |
| `REPLACE INTO` | `BookingAutoPlaces` | `booking/lib/compose.php:246` | — |
| `DELETE FROM` | `BookingFieldUndo` | `booking/lib/compose.php:247` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/delegates.php:84` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/delegates.php:97` | — |
| `INSERT IGNORE INTO` | `BookingDelegates` | `booking/lib/delegates.php:156` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/delegates.php:162` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/events.php:319` | — |
| `DELETE FROM` | `BookingFedLicences` | `booking/lib/fedlic.php:188` | — |
| `INSERT IGNORE INTO` | `BookingFedLicences` | `booking/lib/fedlic.php:189` | — |
| `INSERT INTO` | `BookingFedSources` | `booking/lib/fedlic.php:241` | — |
| `DELETE FROM` | `BookingFedLicences` | `booking/lib/fedlic.php:334` | — |
| `DELETE FROM` | `BookingFedSources` | `booking/lib/fedlic.php:335` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/fedlic.php:376` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/ffta-event.php:109` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ffta.php:116` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/geo.php:198` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/geo.php:202` | — |
| `INSERT INTO` | `BookingSeasonGoals` | `booking/lib/goals.php:413` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `booking/lib/goals.php:426` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `booking/lib/goals.php:432` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ics.php:193` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ics.php:200` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/licences.php:108` | — |
| `INSERT INTO` | `BookingWaitlist` | `booking/lib/licences.php:126` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/licences.php:151` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/licences.php:152` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/mandate.php:281` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/modify.php:196` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/orgwishes.php:76` | — |
| `INSERT INTO` | `BookingOrgWishes` | `booking/lib/orgwishes.php:83` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/orgwishes.php:175` | — |
| `DELETE FROM` | `BookingOrgWishes` | `booking/lib/orgwishes.php:182` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/other.php:267` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/other.php:307` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/other.php:405` | — |
| `DELETE FROM` | `BookingClubManagers` | `booking/lib/other.php:408` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/other.php:415` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/other.php:416` | — |
| `DELETE FROM` | `BookingArchers` | `booking/lib/other.php:419` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/other.php:449` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/other.php:452` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/other.php:453` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/other.php:454` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/other.php:455` | — |
| `DELETE FROM` | `BookingArchers` | `booking/lib/other.php:459` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/palmares.php:420` | — |
| `INSERT INTO` | `BookingPalmares` | `booking/lib/palmares.php:429` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/palmares.php:442` | — |
| `INSERT INTO` | `BookingPayments` | `booking/lib/payment.php:233` | — |
| `UPDATE` | `BookingPayments` | `booking/lib/payment.php:379` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/payment.php:865` | — |
| `INSERT INTO` | `BookingLedger` | `booking/lib/payment.php:872` | — |
| `INSERT INTO` | `BookingLedger` | `booking/lib/payment.php:928` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/payment.php:944` | — |
| `INSERT INTO` | `BookingRefunds` | `booking/lib/payment.php:1075` | — |
| `UPDATE` | `BookingRefunds` | `booking/lib/payment.php:1104` | — |
| `UPDATE` | `ShopOrders` | `booking/lib/postpone.php:249` | — |
| `UPDATE` | `ShopSettings` | `booking/lib/postpone.php:253` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/postpone.php:283` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/postpone.php:293` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/postpone.php:313` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/postpone.php:394` | — |
| `INSERT INTO` | `BookingRankCatalogs` | `booking/lib/rankings.php:514` | — |
| `INSERT INTO` | `BookingRankLists` | `booking/lib/rankings.php:522` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:536` | — |
| `DELETE FROM` | `BookingRankLists` | `booking/lib/rankings.php:537` | — |
| `INSERT INTO` | `BookingRankCatalogs` | `booking/lib/rankings.php:539` | — |
| `UPDATE` | `BookingRankLists` | `booking/lib/rankings.php:582` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:595` | — |
| `INSERT IGNORE INTO` | `BookingRankEntries` | `booking/lib/rankings.php:604` | — |
| `UPDATE` | `BookingRankLists` | `booking/lib/rankings.php:607` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:621` | — |
| `DELETE FROM` | `BookingRankLists` | `booking/lib/rankings.php:622` | — |
| `DELETE FROM` | `BookingRankCatalogs` | `booking/lib/rankings.php:624` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/registration.php:510` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/registration.php:640` | — |
| `INSERT INTO` | `BookingRegistrations` | `booking/lib/registration.php:764` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/registration.php:906` | — |
| `DELETE FROM` | `BookingOrgWishes` | `booking/lib/registration.php:907` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:216` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:227` | — |
| `ALTER TABLE` | `BookingCompetitions` | `booking/lib/schema.php:231` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:237` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/schema.php:298` | — |
| `UPDATE` | `BookingTargetCaps` | `booking/lib/schema.php:334` | — |
| `INSERT IGNORE INTO` | `BookingSurveyVoters` | `booking/lib/schema.php:479` | — |
| `UPDATE` | `BookingSiteSurveys` | `booking/lib/schema.php:512` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:603` | — |
| `ALTER TABLE` | `BookingSessionRules` | `booking/lib/schema.php:647` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:657` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/schema.php:793` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/schema.php:797` | — |
| `ALTER TABLE` | `BookingCompetitions` | `booking/lib/schema.php:1002` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/schema.php:1102` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:1120` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:1190` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/sessionrules.php:168` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/sessionrules.php:198` | — |
| `DELETE FROM` | `BookingSessionRules` | `booking/lib/sessionrules.php:463` | — |
| `INSERT INTO` | `BookingSessionRules` | `booking/lib/sessionrules.php:468` | — |
| `DELETE FROM` | `BookingSiteSurveys` | `booking/lib/site-survey.php:100` | — |
| `DELETE FROM` | `BookingSiteVoters` | `booking/lib/site-survey.php:101` | — |
| `INSERT INTO` | `BookingSiteSurveys` | `booking/lib/site-survey.php:111` | — |
| `INSERT IGNORE INTO` | `BookingSiteVoters` | `booking/lib/site-survey.php:114` | — |
| `UPDATE` | `BookingSiteSurveys` | `booking/lib/site-survey.php:185` | — |
| `DELETE FROM` | `BookingSurveys` | `booking/lib/survey.php:202` | — |
| `DELETE FROM` | `BookingSurveyVoters` | `booking/lib/survey.php:203` | — |
| `INSERT INTO` | `BookingSurveys` | `booking/lib/survey.php:210` | — |
| `INSERT IGNORE INTO` | `BookingSurveyVoters` | `booking/lib/survey.php:213` | — |
| `UPDATE` | `BookingSurveys` | `booking/lib/survey.php:312` | — |
| `REPLACE INTO` | `BookingAutoPlaces` | `booking/lib/targets.php:267` | — |
| `INSERT IGNORE INTO` | `BookingAutoPlaces` | `booking/lib/targets.php:271` | — |
| `DELETE FROM` | `BookingAutoPlaces` | `booking/lib/targets.php:277` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/targets.php:874` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/targets.php:890` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/targets.php:1106` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/targets.php:1120` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/transfer.php:515` | — |
| `INSERT INTO` | `AuthShare` | `booking/lib/transfer.php:537` | — |
| `INSERT IGNORE INTO` | `AuthShareClub` | `booking/lib/transfer.php:544` | — |
| `REPLACE INTO` | `BookingWaAthletes` | `booking/lib/wahistory.php:276` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/wahistory.php:285` | — |
| `INSERT INTO` | `BookingWaitlist` | `booking/lib/waitlist.php:123` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:156` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:310` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:330` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:351` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:407` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:416` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:431` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:511` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/waitlist.php:519` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/waitlist.php:542` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:565` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:591` | — |
| `UPDATE` | `BookingArchers` | `booking/public/licence.php:26` | — |
| `UPDATE` | `BookingArchers` | `booking/public/other.php:35` | — |
| `UPDATE` | `BookingArchers` | `booking/public/profile.php:75` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/profile.php:78` | — |
| `UPDATE` | `BookingArchers` | `booking/public/security.php:34` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/security.php:35` | — |
| `UPDATE` | `BookingArchers` | `booking/public/security.php:55` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/security.php:57` | — |
| `INSERT INTO` | `AuthShare` | `guard-lib.php:124` | — |
| `INSERT INTO` | `AuthShare` | `index.php:43` | — |
| `DELETE FROM` | `AuthShareClub` | `index.php:53` | — |
| `INSERT IGNORE INTO` | `AuthShareClub` | `index.php:55` | — |
| `UPDATE` | `AuthShare` | `index.php:64` | — |
| `ALTER TABLE` | `AuthUsers` | `legal-lib.php:352` | — |
| `UPDATE` | `AuthUsers` | `legal-lib.php:370` | — |
| `UPDATE` | `BookingArchers` | `legal-lib.php:386` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:185` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:193` | — |
| `ALTER TABLE` | `AuthShare` | `lib.php:214` | — |
| `ALTER TABLE` | `AuthShare` | `lib.php:221` | — |
| `UPDATE` | `AuthShare` | `lib.php:223` | — |
| `ALTER TABLE` | `AuthClaim` | `lib.php:248` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:279` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:288` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:295` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:299` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:304` | — |
| `ALTER TABLE` | `AuthTickets` | `lib.php:335` | — |
| `ALTER TABLE` | `AuthTickets` | `lib.php:345` | — |
| `INSERT INTO` | `AuthJobs` | `lib.php:423` | — |
| `INSERT INTO` | `AuthLog` | `lib.php:485` | — |
| `DELETE FROM` | `AuthLog` | `lib.php:519` | — |
| `DELETE FROM` | `AuthJobs` | `lib.php:520` | — |
| `DELETE FROM` | `BookingLog` | `lib.php:523` | — |
| `INSERT INTO` | `AuthTickets` | `lib.php:611` | — |
| `UPDATE` | `AuthTickets` | `lib.php:652` | — |
| `UPDATE` | `AuthTickets` | `lib.php:674` | — |
| `UPDATE` | `AuthTickets` | `lib.php:689` | — |
| `DELETE FROM` | `AuthTickets` | `lib.php:695` | — |
| `INSERT INTO` | `AuthSessions` | `lib.php:983` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:988` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:1016` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1020` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:1029` | — |
| `UPDATE` | `BookingCompetitions` | `lib.php:1154` | — |
| `DELETE FROM` | `AuthShare` | `lib.php:1162` | — |
| `DELETE FROM` | `AuthShareClub` | `lib.php:1163` | — |
| `INSERT INTO` | `AuthClaim` | `lib.php:1205` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1237` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1543` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1554` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1619` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1628` | — |
| `UPDATE` | `AuthUsers` | `lib.php:1878` | — |
| `UPDATE` | `AuthUsers` | `lib.php:2011` | — |
| `UPDATE` | `AuthUsers` | `lib.php:2973` | — |
| `UPDATE` | `AuthUsers` | `lib.php:3014` | — |
| `INSERT INTO` | `AuthUsers` | `lib.php:3020` | — |
| `UPDATE` | `BookingArchers` | `login.php:99` | — |
| `INSERT INTO` | `AuthClubLogos` | `logos-lib.php:158` | — |
| `UPDATE` | `AuthClubLogos` | `logos-lib.php:166` | — |
| `UPDATE` | `AuthClubLogos` | `logos-lib.php:177` | — |
| `DELETE FROM` | `AuthClubLogos` | `logos-lib.php:353` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:35` | — |
| `INSERT INTO` | `AuthMcpGrants` | `mcp/lib/grants.php:38` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:68` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/grants.php:71` | — |
| `INSERT IGNORE INTO` | `AuthMcpTokens` | `mcp/lib/grants.php:80` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:92` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:103` | — |
| `UPDATE` | `AuthMcpTokens` | `mcp/lib/grants.php:120` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:177` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:228` | — |
| `INSERT INTO` | `AuthMcpCalls` | `mcp/lib/grants.php:245` | — |
| `UPDATE` | `AuthMcpCalls` | `mcp/lib/grants.php:264` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/hooks.php:22` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/hooks.php:29` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/hooks.php:30` | — |
| `DELETE FROM` | `AuthMcpGrants` | `mcp/lib/hooks.php:40` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/hooks.php:48` | — |
| `DELETE FROM` | `AuthMcpCalls` | `mcp/lib/hooks.php:49` | — |
| `DELETE FROM` | `AuthMcpGrants` | `mcp/lib/hooks.php:50` | — |
| `UPDATE` | `BookingSessions` | `mcp/lib/hooks.php:62` | — |
| `UPDATE` | `AuthSessions` | `mcp/lib/hooks.php:64` | — |
| `UPDATE` | `BookingSessions` | `mcp/lib/hooks.php:76` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/page.php:174` | — |
| `UPDATE` | `BookingCompetitions` | `mcp/lib/state.php:47` | — |
| `INSERT INTO` | `AuthNews` | `news-lib.php:110` | — |
| `INSERT INTO` | `AuthNewsSeen` | `news-lib.php:241` | — |
| `UPDATE` | `AuthUsers` | `prefs-lib.php:63` | — |
| `UPDATE` | `BookingArchers` | `prefs-lib.php:89` | — |
| `UPDATE` | `ShopStands` | `shop/lib/catalog-admin.php:170` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/catalog-admin.php:172` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/catalog-admin.php:188` | — |
| `DELETE FROM` | `ShopStands` | `shop/lib/catalog-admin.php:189` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:202` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:203` | — |
| `DELETE FROM` | `ShopProducts` | `shop/lib/catalog-admin.php:204` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/catalog-admin.php:370` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/catalog-admin.php:373` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:389` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:390` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/catalog-admin.php:397` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/catalog-admin.php:400` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:412` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:413` | — |
| `INSERT IGNORE INTO` | `ShopSettings` | `shop/lib/common.php:111` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/common.php:150` | — |
| `UPDATE IGNORE` | `ShopSettings` | `shop/lib/common.php:162` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/copy.php:162` | — |
| `DELETE FROM` | `ShopStands` | `shop/lib/copy.php:163` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/copy.php:167` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/copy.php:175` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/copy.php:187` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/copy.php:200` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:46` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:79` | — |
| `INSERT INTO` | `ShopGuests` | `shop/lib/customer.php:85` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:98` | — |
| `UPDATE` | `ShopDeskCloses` | `shop/lib/desk-cash.php:126` | — |
| `INSERT INTO` | `ShopDeskCloses` | `shop/lib/desk-cash.php:214` | — |
| `UPDATE` | `BookingLedger` | `shop/lib/desk-cash.php:217` | — |
| `UPDATE` | `BookingLedger` | `shop/lib/desk-cash.php:235` | — |
| `DELETE FROM` | `ShopDeskCloses` | `shop/lib/desk-cash.php:236` | — |
| `INSERT IGNORE INTO` | `BookingCheckEntries` | `shop/lib/desk.php:259` | — |
| `INSERT INTO` | `BookingCheckLog` | `shop/lib/desk.php:494` | — |
| `DELETE FROM` | `BookingChecks` | `shop/lib/desk.php:545` | — |
| `REPLACE INTO` | `BookingChecks` | `shop/lib/desk.php:548` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:46` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:51` | — |
| `INSERT INTO` | `ShopInvites` | `shop/lib/invite.php:57` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:100` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:111` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/legacy.php:118` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/legacy.php:134` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/legacy.php:145` | — |
| `UPDATE` | `ShopStands` | `shop/lib/legacy.php:155` | — |
| `INSERT INTO` | `ShopOrders` | `shop/lib/legacy.php:165` | — |
| `INSERT INTO` | `ShopOrderLines` | `shop/lib/legacy.php:175` | — |
| `INSERT INTO` | `ShopStockMoves` | `shop/lib/legacy.php:180` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/legacy.php:186` | — |
| `UPDATE` | `ShopStands` | `shop/lib/orders.php:329` | — |
| `INSERT INTO` | `ShopOrders` | `shop/lib/orders.php:341` | — |
| `INSERT INTO` | `ShopOrderLines` | `shop/lib/orders.php:366` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:371` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:433` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:460` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:484` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:499` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:539` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:549` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:634` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:640` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/pay.php:160` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/pay.php:257` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/purge.php:64` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/purge.php:65` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:66` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:72` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:100` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:103` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:107` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/purge.php:108` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/purge.php:125` | — |
| `DELETE FROM` | `ShopStaff` | `shop/lib/purge.php:145` | — |
| `DELETE FROM` | `ShopStaffLog` | `shop/lib/purge.php:147` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:149` | — |
| `DELETE FROM` | `ShopGuests` | `shop/lib/purge.php:151` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/purge.php:153` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/purge.php:155` | — |
| `INSERT IGNORE INTO` | `ShopPushKeys` | `shop/lib/push.php:89` | — |
| `INSERT INTO` | `ShopPush` | `shop/lib/push.php:171` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:182` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:191` | — |
| `UPDATE` | `ShopPush` | `shop/lib/push.php:247` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:249` | — |
| `UPDATE` | `ShopPush` | `shop/lib/push.php:251` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:252` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:353` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:362` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:365` | — |
| `INSERT INTO` | `ShopStaffSessions` | `shop/lib/staff-session.php:36` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:42` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:45` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:55` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:99` | — |
| `UPDATE` | `ShopStaffSessions` | `shop/lib/staff-session.php:118` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:120` | — |
| `INSERT INTO` | `ShopStaffSessions` | `shop/lib/staff-session.php:140` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:144` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:147` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:155` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:182` | — |
| `UPDATE` | `ShopStaffSessions` | `shop/lib/staff-session.php:200` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:202` | — |
| `INSERT INTO` | `ShopStaffLog` | `shop/lib/staff.php:388` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:435` | — |
| `INSERT INTO` | `ShopStaffStands` | `shop/lib/staff.php:437` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:467` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:493` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:496` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:518` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:534` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/staff.php:537` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:547` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:564` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:589` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:595` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:645` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:675` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:676` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:679` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:812` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:813` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:815` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:884` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:908` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff.php:912` | — |
| `INSERT INTO` | `ShopStockMoves` | `shop/lib/stock.php:28` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:56` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:59` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:75` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:78` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:134` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:137` | — |
| `UPDATE` | `ShopStockMoves` | `shop/lib/till.php:525` | — |
| `UPDATE` | `ShopStands` | `shop/lib/till.php:538` | — |
| `DELETE FROM` | `ShopGuests` | `shop/public/api/order.php:66` | — |
| `UPDATE` | `ShopOrders` | `shop/public/api/seen.php:16` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:113` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:122` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:123` | — |
| `UPDATE` | `BookingSessions` | `space-lib.php:77` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:99` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:104` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:114` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:160` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:161` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:166` | — |
| `ALTER TABLE` | `AuthUsage` | `stats-usage.php:128` | — |
| `ALTER TABLE` | `AuthUsageSeen` | `stats-usage.php:132` | — |
| `INSERT INTO` | `AuthUsage` | `stats-usage.php:241` | — |
| `INSERT IGNORE INTO` | `AuthUsageSeen` | `stats-usage.php:253` | — |
| `DELETE FROM` | `AuthUsageSeen` | `stats-usage.php:279` | — |
| `DELETE FROM` | `AuthUsage` | `stats-usage.php:280` | — |
| `UPDATE` | `AuthSessions` | `switch-view.php:25` | — |
| `UPDATE` | `AuthUsers` | `switch-view.php:28` | — |
| `INSERT INTO` | `AuthTrust` | `trust-lib.php:299` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:314` | — |
| `INSERT INTO` | `AuthTrust` | `trust-lib.php:362` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:378` | — |
| `DELETE FROM` | `AuthTrustEvents` | `trust-lib.php:398` | — |
| `INSERT INTO` | `AuthTrustEvents` | `trust-lib.php:429` | — |
| `DELETE FROM` | `AuthTrustEvents` | `trust-lib.php:445` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:448` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:449` | — |

<!-- END DATABASE WRITES -->
