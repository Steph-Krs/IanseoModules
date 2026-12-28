# Inscriptions en ligne

English version: [README_BOOKING.md](README_BOOKING.md).

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion de compétitions de tir à
l'arc.

Ouvre les inscriptions aux archers eux-mêmes : chaque licencié se connecte avec les identifiants
de son espace licencié fédéral, consulte le calendrier des compétitions ouvertes et s'inscrit en
quelques clics. Pensé pour les serveurs ianseo accessibles en ligne.

## Fonctionnalités

### Pour l'archer

- 👤 **Connexion sans nouveau mot de passe** : les identifiants de l'espace licencié fédéral
  sont transmis à la fédération, qui seule les vérifie. **Aucun mot de passe n'est conservé par
  ce site.** Double authentification prise en charge. Le compte est créé automatiquement à la
  première connexion.
- 🌍 **Archers d'une autre fédération** (sans licence FFTA) : compte propre, en deux étapes, le pays
  d'abord. Si la fédération publie le fichier de ses licenciés (Italie, Canada, Slovénie, pays baltes
  — téléchargés chaque nuit), l'archer donne sa licence, contrôlée au format du pays : identité et
  club viennent du fichier et ne sont pas modifiables, seul le mot de passe est demandé ; une licence
  absente du fichier n'ouvre pas de compte, une licence archivée ouvre un compte sans inscription
  possible. Sinon l'identité est cherchée chez World Archery (compétitions internationales, fautes de
  frappe tolérées ; identifiant WA, lien vers la fiche WA et photo chargée directement chez WA), puis
  année de naissance, club et mot de passe. Identifiant de connexion : pays et licence (ITA-00000) ou
  identifiant World Archery (WA-00000) — le numéro seul suffit. Doublons refusés ; club modifiable
  s'il a été saisi. Personne ne contrôle leur identité comme la fédération le fait pour un licencié
  FFTA : l'organisateur est prévenu de chacun d'eux inscrit en ligne (page d'accueil de la
  compétition, page des inscriptions en ligne). Suppression automatique un mois après la
  dernière connexion et la dernière compétition. Mot de passe oublié : redonné par l'administrateur,
  aucun contact n'étant conservé.
- 🗑️ **Supprimer mon compte** (tout archer) : efface définitivement ce qui est à venir — inscriptions
  aux compétitions pas commencées, demandes en liste d'attente, le compte ; rien de ce qui est passé
  ou en cours ne change (compétitions commencées, résultats, sommes dues).
- 🎯 **Épreuves au choix** : à l'inscription, participer ou non aux duels (oui par défaut ; la place
  pour les qualifications reste réservée), et s'inscrire à l'épreuve par équipe et/ou par équipe
  mixte proposées à sa catégorie. **Modifier son inscription** jusqu'à la clôture (arme, catégorie,
  blason, départ, épreuves, souhaits) sans perdre sa date ni ses paiements.
- 📈 **Statistiques d'une compétition** : score volée par volée (cible par cible en parcours),
  moyenne par flèche, zones de réussite de la qualification et des duels au pourcentage choisi,
  répartition des flèches, comparées à la compétition, à la catégorie ou à un archer de la
  compétition une fois les résultats publics.
- 📅 **Calendrier** des compétitions ouvertes aux inscriptions : filtres (nom, lieu, dates,
  type) et places restantes par départ.
- 🗺️ **Carte** des compétitions et **itinéraire** vers le lieu (Google Maps, Waze, Plans) ; avec le
  module SYNCHRO_FFTA, le lieu exact lu sur l'extranet FFTA. Plan et photos aériennes de l'IGN,
  chargés par le navigateur de l'archer directement chez l'IGN (sans clé, sans cookie, rien ne
  passe par le serveur), affichés avec Leaflet (livré avec le module, licence BSD-2).
- 📝 **Inscription en quelques clics** : nom, club et date de naissance repris du fichier des
  licences ; armes, catégories, blasons et départs proposés d'après la configuration de la
  compétition.
- 🙋 **Souhaits pris en compte automatiquement** : position sur la cible, « sur la même cible
  que » (archers de son club inscrits sur ce départ, et ceux d'autres clubs qui l'ont permis dans
  leur profil) et demande libre, toujours proposés. Le placement se recalcule à chaque inscription
  pour satisfaire le maximum de demandes, sans jamais enfreindre le règlement ni les contraintes du
  terrain.
- ➕ **Plusieurs départs possibles** : avec la même arme, seule la première inscription compte
  pour les épreuves, les suivantes sont des tirs supplémentaires ; une arme différente ouvre sa
  propre épreuve.
- 📋 **Mes inscriptions** : consultation, modification et annulation jusqu'aux limites du départ,
  cible affichée dès qu'elle est attribuée — pour toutes les compétitions, ou pour une seule depuis
  sa page.
- ⏳ **Liste d'attente**, toujours proposée : depuis le formulaire habituel quand un départ est
  complet, ou pour toute inscription d'un départ que l'organisateur valide à la main. Une place libérée va
  toujours au premier de la liste qui peut la prendre, avant toute nouvelle inscription.
- 🏷️ **Compétition officielle ou non** : un choix de l'organisateur, en haut à droite de la page des
  réglages. Une compétition non officielle reste dans le calendrier et dans les inscriptions des
  archers, avec ses documents, mais ne compte dans aucune statistique. Celles du calendrier de la
  FFTA (lu par SYNCHRO_FFTA) sont officielles d'office, sauf les épreuves « Loisir » ; toute autre
  est non officielle tant que l'organisateur ne dit pas le contraire.
- 📈 **Statistiques** : tous les tirs des compétitions officielles de ce serveur, par discipline et par combinaison
  arme, distance et blason (ou piquet) — les scores ne se comparent qu'à l'intérieur d'une même
  combinaison. Pour chacune : graphique de tous les scores avec les paliers des distinctions
  nationales, record personnel, distinctions obtenues et prochaine à atteindre avec l'écart
  (calculées d'après le règlement fédéral, à titre indicatif), chiffres de la saison, tous les tirs
  volée par volée avec les zones de réussite des tirs affichés, et historique. Les badges sont
  dessinés à partir de gabarits modifiables (`booking/distinctions/`).
- 🎯 **Objectifs de saison** (Mon suivi, page d'accueil) : un objectif par saison et par catégorie
  (discipline, arme, distance, blason prévus par le règlement fédéral pour la classe d'âge), fait de
  critères au choix — niveau de compétition (reconnu d'après le nom de la compétition), nombre de
  compétitions, score (honneurs et points en beursault), moyenne des 3 meilleurs scores, et en duels
  moyenne par flèche et matchs gagnés. Où en est l'archer se lit dans les compétitions du serveur, le
  palmarès fédéral importé et World Archery. Table `BookingSeasonGoals` ; catégories du règlement dans
  `booking/lib/goal-categories.json`.
- 🌍 **Résultats World Archery** : l'archer relie son compte à sa fiche d'athlète World Archery
  (recherche par nom dans tous les pays) et ses résultats internationaux s'ajoutent, avec le détail
  des flèches quand World Archery le publie. World Archery ne donne ni la distance ni le blason : un
  résultat n'entre dans une combinaison que si sa catégorie correspond avec certitude à une épreuve
  fédérale (règles écrites à la main, `booking/lib/wa-rules.json`), et ne compte jamais pour les
  distinctions nationales. Un résultat déjà dans le palmarès fédéral garde sa place et reçoit
  seulement le détail des flèches ; rien n'est compté deux fois. Chaque résultat a sa page de
  statistiques (volées, zones de réussite de la qualification et des duels), jamais comparée aux
  autres athlètes : rien n'est récupéré sur des personnes absentes du serveur. Un compte créé
  depuis une fiche World Archery ne peut relier que celle-ci. Délier supprime la copie ; elle part
  aussi avec le compte.
- 🏅 **Distinctions World Archery** : Target, Silver Target, Star et Silver Star (arc classique et à
  poulies, épreuve 1440), Arrowhead (campagne, 24 ou 48 cibles), aux barèmes du règlement World
  Archery (livre 2, 2026). Comptent les compétitions World Archery, les compétitions du serveur
  déclarées au calendrier international avec la distinction (lue sur l'extranet par SYNCHRO_FFTA) et
  les compétitions nationales, toutes déclarées à World Archery (championnats de France, TNJ, D1,
  French Tour, finales DR et D2), sur le serveur ou dans le palmarès importé.
  Règles et visuels modifiables comme ceux des distinctions nationales (`booking/distinctions/`).
- 📥 **Import du palmarès fédéral** : l'archer ajoute à ses statistiques tous ses résultats
  officiels depuis sa première licence. Une page le guide en 4 étapes illustrées : il ouvre
  « Mon Palmarès » sur l'extranet de la FFTA dans un nouvel onglet, avec sa propre session, choisit
  toutes les saisons, exporte en Excel (.xlsx) et choisit le fichier. Le fichier est lu par son
  navigateur : seuls les résultats sont envoyés au serveur, qui ne se connecte jamais à l'extranet
  et ne demande aucun identifiant. Le palmarès ne donne ni la distance ni le blason : ils sont
  déduits saison par saison des résultats nationaux (`booking/lib/palmares-map.json`, sans donnée
  personnelle) ; avant 2017, de règles écrites à la main (`booking/lib/palmares-rules.json`),
  sûres une fois vérifiées. Un résultat officiel au placement certain compte aussi pour les distinctions.
  Une compétition déjà présente sur le serveur n'est pas comptée deux fois. L'archer peut tout
  supprimer ; les résultats importés partent aussi avec son compte.
- 💶 **Compte sur chaque compétition**, sur sa page : dû, payé, moyens de paiement (une adresse
  de paiement en ligne donnée par l'organisateur est un lien), reçu.
- 🖨️ **Feuille de marque individuelle** : la feuille officielle produite par ianseo (PDF), pour
  l'archer seul, remplie de ses résultats — si l'organisateur active l'option ; dans les
  documents de la compétition.
- 🧾 **Reçu** par archer, ou groupé pour tout un club.

### Pour l'organisateur

Tout se trouve dans l'onglet **Inscriptions en ligne** du menu (à côté de **Modules**), compétition ouverte.

- ⚙️ **Ouvrir / configurer les inscriptions** : un tableau des départs porte le début, la fin des
  inscriptions et les limites de modification et d'annulation (saisie groupée pour tous les départs,
  dates incohérentes refusées) ; ouvertures anticipées ou inscription réservée à certains clubs,
  départements ou régions (agréments vérifiés dans le fichier des licences), tarif, et ce que les
  archers ont le droit de voir.
- 🏆 **Championnat départemental ou régional** : épreuves individuelles et, séparément, épreuves par
  équipe réservées aux archers des clubs du département ou de la région de l'organisateur ; les
  autres s'inscrivent et tirent sans y participer, leurs scores remontent tout de même au
  classement national. Réglé dans le même bloc que la restriction géographique, qui explique la
  différence.
- ⏱️ **Modification et annulation** : jusqu'aux dates de chaque départ, par défaut 1 h avant son
  début (la veille si l'heure n'est pas saisie) : la dernière heure appartient à l'organisateur
  (feuilles de marque, blasonnage). Les délais sont rappelés à l'archer.
- 🗓️ **Départ par départ** : selon ses dates, verrouillé (quelles que soient les dates : ni inscription, ni
  modification, ni annulation), ou ouvert tout seul quand le départ de votre choix est complet
  (il suit ensuite ses dates) ; liste d'attente pour toutes les inscriptions (l'organisateur valide) et validation
  automatique de la liste après la clôture. Option **une seule inscription par archer**, tous
  départs confondus.
- 🪪 **Contrôle des licences chaque nuit** : avant la compétition, une inscription dont la licence
  n'est plus dans le fichier fédéral est suspendue (sans cible) puis reprend sa place dès que la
  licence est prise ; ensuite, l'organisateur est simplement prévenu.
- 📄 **Invitation** conforme au règlement, remplie depuis la compétition : forme du concours
  (avec ou sans duels), épreuves, blasons, **programme complet** et **équipe de terrain** de ianseo ;
  dates d'inscription départ par départ (ouverture, clôture, modification, annulation), un ou deux
  types de ciblerie ; à l'écran et en PDF.
- 📣 **Faire connaître la compétition** : un texte et une image prêts pour les réseaux sociaux, remplis
  depuis la compétition (« Inscriptions ouvertes », « Il reste des places »,
  « Résultats en ligne »). Un bouton par
  réseau : WhatsApp, X et l'e-mail s'ouvrent avec le texte déjà écrit ; pour Facebook, LinkedIn et
  Instagram, il est copié et reste à coller. Sur téléphone, partage direct vers l'application choisie.
  Le lien d'une invitation affiche son image sur Facebook, WhatsApp, etc.
- 🏹 **Contraintes du terrain** : éditeur graphique des possibilités de chaque cible, départ par
  départ. Chaque cible est une **boîte verticale** sur un axe de distances partagé : on y règle
  la distance mini, maxi et par défaut en glissant les poignées. Les blasons autorisés se
  glissent depuis la palette. Sélection multiple au clic-glissé pour traiter une rangée d'un
  seul geste, copie d'un départ à l'autre, et curseur de taille pour afficher 50 à 70 cibles
  d'un coup d'œil. Une cible sans réglage accepte tout. (« Plan de cible » désigne le plan visuel
  du module DragDropTarget.)
- 🎯 Page **État des inscriptions** : attribution des cibles (placement automatique par blason puis
  par catégorie — distance, blason du plus grand, arme, âge, sexe, ordre modifiable —, règles dans
  [REGLES_PLACEMENT_FR.md](REGLES_PLACEMENT_FR.md), selon les contraintes du terrain et les moitiés
  de butte, clubs répartis, plan de chaque départ), **contrôle du règlement** sur les cibles telles
  qu'elles sont, inscriptions et demandes en attente (valider, refuser, désinscrire) et places
  restantes par catégorie. Le menu signale un départ à corriger ou une demande validable.
- 📦 **Export et import avec AUTH** : un seul fichier contient la compétition et toutes ses données
  d'inscription en ligne (réglages, inscriptions, listes d'attente, paiements, boutique,
  bénévoles), pour la passer d'un serveur à un autre. Réservé à l'administrateur et à
  l'organisateur propriétaire.
- 🏛️ **Gestionnaires de club** : un licencié désigné peut inscrire les archers de son club (ou
  de son département / sa région). Fonctionne avec un module de comptes comme sans.

## Base de données

Tables créées automatiquement, toutes préfixées `BK_` : `BookingArchers` (comptes licenciés),
`BookingSessions`, `BookingLog` (journal et limitation des tentatives), `BookingCompetitions` (ouverture des
inscriptions), `BookingRegistrations` (traçabilité), `BookingSessionRules` (ouverture de chaque départ), `BookingClubManagers`, `BookingFedLicences`
(fichiers des licenciés des fédérations étrangères qui en publient un, mis à jour chaque nuit),
`BookingPalmares` (palmarès fédéral importé par l'archer, une ligne par tir),
`BookingWaAthletes` (fiche World Archery reliée par l'archer et copie de ses résultats publics).

Les inscriptions elles-mêmes sont écrites dans les tables **de ianseo** (participants et cibles),
exactement comme une saisie manuelle : elles apparaissent normalement dans tous les écrans et
exports du logiciel.

La configuration du terrain n'est **pas** redemandée : le module lit celle déjà saisie dans
ianseo (départs, nombre de cibles, distances, blasons, rythme de tir).

## Connexion des archers

Les archers utilisent les **identifiants de leur espace licencié fédéral** (l'identifiant peut
être un numéro de licence ou un identifiant nominatif). Un mot de passe oublié se récupère
auprès de la fédération.

Le numéro de licence est ensuite lu sur l'espace licencié lui-même — jamais demandé à l'archer —
afin que chaque compte soit rattaché au bon licencié.

Réglages facultatifs dans `config.local.json` (non versionné) :

```json
{ "sso": { "enabled": true, "base": "https://monespace.ffta.fr", "debug": false } }
```

## Accès

- **Espace licencié** (archers) : `Modules/Custom/AUTH/booking/public/` — accessible sans compte
  organisateur. Communiquez ce lien à vos licenciés ; il est rappelé sur la page d'ouverture
  des inscriptions.
- **Tous les écrans organisateur** : onglet **Inscriptions en ligne** du menu. L'ouverture des
  inscriptions et l'attribution des cibles n'apparaissent que lorsqu'une compétition est
  ouverte ; les gestionnaires de club et la mise à jour sont réservés à l'administrateur.

## Installation, mise à jour, désinstallation

Voir le [README général](../../README_FR.md). En résumé : copier le dossier `BOOKING/` et `_shared/`
dans `Modules/Custom/` (ou `install.sh` / `install.ps1`). Mises à jour et désinstallation depuis
ianseo : menu **Modules › Multi-comptes › Mise à jour module**.
