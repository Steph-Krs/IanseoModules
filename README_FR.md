# IanseoModules

*English version: [README.md](README.md)*

Modules pour le projet I@nseo :
- https://www.ianseo.net/
- https://www.facebook.com/ianseoarchery

## Modules disponibles

<!-- À TENIR À JOUR : une ligne par module publié, format « [Nom](DOSSIER/README_DOSSIER_FR.md) — résumé », README français du module s'il existe ; même ligne en anglais dans README.md. -->

- [Trophée National des Mixtes](TNM/README_TNM.md) — Gestion d'une compétition par équipes
  mixtes : qualifications, poules en Round Robin (2 tours) puis Big Shoot Off final, impressions
  (feuilles de poules, classements, feuilles de marques) et saisie / vue commentateur des BSO.
- [Guide interactif](GUIDE/README_GUIDE_FR.md) — Panneau d'aide pas à pas affiché sur toutes les
  pages de ianseo : formations multi-étapes, QCM et défis, surbrillance des éléments et suivi de
  progression. Pensé pour les clubs qui débutent sur ianseo.
- [Poules — vue commentateur](POULES/README_POULES_FR.md) — Affichage live des enjeux d'une phase
  de poules Round Robin par équipes : classement en temps réel, fourchette de classement final
  atteignable par équipe, détection des matchs décisifs, fiches équipe (enjeux, forme, tir,
  potentiel, parcours) et feuilles de marque des matchs en direct.
- [Passerelle extranet FFTA](SYNCHRO_FFTA/README_SYNCHRO_FFTA.md) — Dépôt des résultats (fichier
  TXT) et création d'une compétition ianseo depuis une épreuve de l'extranet FFTA.
- [Pronostics en direct](PRONO/README_PRONO.md) — Jeu de pronostics à points (aucune mise, aucun
  argent) sur les qualifications et les éliminatoires, individuelles comme par équipes : cotes
  calculées flèche par flèche depuis les qualifications (et depuis le classement national FFTA si
  le module REPARTITION_EPREUVES est installé) et mises à jour volée après volée, face publique
  installable pour téléphone, écran de salle.
- [Export liste](EXPORT_LISTE/README_EXPORT_LISTE.md) — Export CSV des participants au format de
  l'import par liste (10 colonnes), enrichi du N° d'agrément et du nom du club. Lecture seule.
- [Multi-comptes & inscriptions en ligne](AUTH/README_AUTH_FR.md) — Transforme un serveur ianseo
  hébergé en ligne en **serveur partagé multi-organisateurs** (chaque structure ne voit que ses
  compétitions, partage contrôlé, connexion centralisée, 2FA, journal) **avec inscriptions en
  ligne** : les licenciés se connectent avec leurs identifiants fédéraux (aucun mot de passe
  stocké), consultent le calendrier des compétitions ouvertes et s'inscrivent eux-mêmes.
  Attribution automatique des cibles (règles fédérales, dont cohabitation des blasons), inscription
  groupée par un camarade de club, suivi des paiements, mandat et feuilles de marque. Sur place :
  buvette et boutique avec commandes par téléphone, greffe et contrôle du matériel, équipe de
  bénévoles sur téléphone. Inclut le sous-module `booking/` (ex-« Inscriptions en ligne »).
- [Sélection Équipe de France](SELEC/README_SELEC.md) — Calcul des classements d'une épreuve de
  sélection nationale : qualifications, journées à points cumulés, tournois montante/descendante,
  poules et duels simulés. Les règlements sont de simples fichiers de configuration ; chaque
  classement conserve ses valeurs intermédiaires et le critère qui a départagé.
- [Répartition des épreuves](REPARTITION_EPREUVES/README_REPARTITION_EPREUVES.md) — Attribution
  des cibles en masse pour les grandes compétitions : téléchargement des classements nationaux,
  plan des départs par blocs d'épreuve, règles de placement (classement, ordre des clubs, serpentin)
  et contrôles avant affectation.
- [Tirage au sort en direct](TIRAGE/README_TIRAGE_FR.md) — Écrans d'un tirage au sort en public
  (ordre des équipes d'une division…), sans compétition ouverte : écran public animé qui révèle
  chaque équipe tirée, régie, et écran des commentateurs avec l'historique de chaque équipe et sa
  saison N-1 lue dans ianseo (classement, matchs, archers et leur classement national).
- [Feuilles de marque par club ou archer](SCORECARD_SPLITTER/README_SCORECARD_SPLITTER_FR.md) —
  Impression des feuilles de marque découpée en fichiers, un PDF par club ou un par archer, réunis
  dans une archive ZIP : aucune page vide même avec plus de quatre emplacements par cible, QR code
  de saisie ISK sur chaque page, numéro de cible et texte d'en-tête masquables. L'impression du
  cœur n'est pas modifiée. Lecture seule.
- [Envoi automatique](AUTO_SEND/README_AUTO_SEND_FR.md) — Ouverture et fermeture de la saisie
  ISK-NG et envoi des résultats sur ianseo.net à heures fixées, sans navigateur ouvert : tâche
  planifiée du serveur, changements d'heure gérés, mêmes listes que la page d'envoi du cœur, mode
  simulation, historique, et surveillance extérieure (healthchecks.io) qui prévient quand les
  envois s'arrêtent.
- [Lite Monitor](LITE_MONITOR/README_LITE_MONITOR_FR.md) — Les écrans « Résultats » et « Contrôle du
  terrain » d'ISK Pro / Live, à l'identique, pour les compétitions marquées avec ISK Lite : un bloc
  par cible ou par duel, une lettre par place, volée choisie à la main, appareils de saisie,
  correction d'une volée de qualification par la saisie d'ianseo, verrouillage des feuilles et des
  départs par les fonctions du cœur.
- [Contrôle du TXT](CONTROLE_TXT/README_CONTROLE_TXT_FR.md) — Vérification du fichier de résultats
  FFTA avant son dépôt : le fichier produit par l'export d'ianseo lui-même, relu colonne par colonne
  selon la description de la fédération, archers écartés avec la raison, chaque archer comparé au
  fichier des licences (étrangers en 999999, catégorie d'âge, surclassements). Pour chaque problème,
  comment le corriger et l'écran d'ianseo où le faire. Ne modifie rien. Aucune table.
- [TXT international](TXT_INTER/README_TXT_INTER_FR.md) — Fichier de résultats FFTA des archers
  français d'une compétition internationale, à partir des résultats publiés par World Archery :
  choisir la compétition, vérifier les archers dont la licence n'est pas certaine, télécharger le
  fichier produit par l'export d'ianseo lui-même. Extérieur, salle, campagne et 3D, para compris.
  Une table.
- [Import FFTA](IMPORT_FFTA/README_IMPORT_FFTA_FR.md) — Compétitions déjà tirées créées dans ianseo à
  partir du fichier de résultats FFTA (TXT) ou d'une sauvegarde Result'Arc, plusieurs fichiers à la
  fois, vérifiées à l'écran avant la création. Archers, scores, places, départs, arbitres et duels, les
  tableaux étant reconstitués quand le fichier ne donne pas les adversaires. Épreuve retrouvée au
  calendrier fédéral avec SYNCHRO_FFTA. Fonctionne seul. Aucune table.
- [Thème](THEME/README_THEME_FR.md) — Mode sombre (automatique, clair ou sombre) et huit couleurs
  pour distinguer ses installations d'un coup d'œil, chaque couleur en version claire et sombre.
  Réglage propre à chaque navigateur, impressions inchangées, aucune modification du cœur. Aucune
  table.
- [Niveaux d'affichage](BEGINNER/README_BEGINNER_FR.md) — Le menu de ianseo limité à ce dont
  chacun a besoin : novice (l'indispensable), intermédiaire (les fonctions courantes) ou expert
  (tout). Un niveau pour tous sur un poste local, un par compte sur un serveur partagé. Une page
  suit la compétition étape par étape : ce qui est fait, ce qui reste, les pages utiles. Droits
  d'accès et pages inchangés. Une table.
- [Lecture des feuilles de marque](OCR/README_OCR_FR.md) — Photographier une feuille de marque
  imprimée par ianseo (caméra de l'ordinateur ou téléphone) : grille retrouvée et redressée, archer
  identifié par le code-barres ou la cible, chaque case lue et vérifiée, puis écrite dans ianseo ;
  et les feuilles de duel (tableaux et poules) : match reconnu par le code-barres ou les noms, points
  de set et vainqueur contrôlés sur les deux cartes, match confirmé comme par la vérification par
  code-barres. En développement. Aucune table.
- [Entraînement](TRAINING/README_TRAINING_FR.md) — Entraînements créés en quelques clics depuis des
  formats de référence (copie enregistrée d'une compétition entière sans ses archers) : date et heure
  de départ, tous les horaires du programme décalés d'autant, archers habituels cochés, catégorie
  par archer, équipes et équipes mixtes composées à tout moment, qualifications simulées pour des
  duels seuls, concurrents fictifs tirés autour d'une moyenne, ISK-Lite configuré. Un tableau de bord
  pour l'entraîneur, un menu simplifié par navigateur, et le suivi de chaque archer (entraînements
  et compétitions, par situation, CSV).
- [Habillage vidéo](GFX/README_GFX_FR.md) — Habillage à l'écran des
  finales filmées, directement depuis ianseo : régie dans le navigateur, trois sorties (télévision,
  écrans du site par-dessus la caméra, affichage plein écran) pour CasparCG (remplissage et découpe
  SDI), OBS, vMix ou un navigateur, synchronisées ou chacune à part. Scores, présentations,
  tableaux, cérémonies, drapeaux, arbitres et leur rotation, texte libre, aux formats TV et réseaux
  sociaux ; apparence réglée sans code.

## Installation automatique (Mac / Linux)

Une **seule commande** à copier dans le terminal. Elle télécharge puis lance l'installateur.

```bash
curl -fsSL https://raw.githubusercontent.com/Steph-Krs/IanseoModules/main/install.sh | bash
```

## Installation automatique (Windows)

Équivalent Windows, à coller dans **PowerShell**.

```powershell
irm https://raw.githubusercontent.com/Steph-Krs/IanseoModules/main/install.ps1 | iex
```

## Installation manuelle (Windows, Mac, Linux)

Un module ianseo est simplement un **dossier** à placer dans `Modules/Custom/` de votre
installation ianseo. Ce dossier `Custom/` est le **seul que ianseo ne réécrit jamais** lors de
ses mises à jour officielles.

Installer un module revient donc à copier, dans `…/Modules/Custom/` :
- le **dossier du module** (ex. `GUIDE/` ou `TNM/`) ;
- le **dossier commun `_shared/`**, utilisé par tous les modules.

Où se trouve `Modules/Custom/` selon votre système :

| Système | Emplacement typique |
|---|---|
| Windows (XAMPP) | `C:\ianseo\htdocs\Modules\Custom\` |
| Linux | `/opt/ianseo/Modules/Custom/` ou `/var/www/ianseo/Modules/Custom/` |
| Mac (MAMP) | `/Applications/MAMP/htdocs/Modules/Custom/` |

Sans terminal, cette méthode fonctionne partout :

1. Téléchargez le dépôt en ZIP : bouton **Code → Download ZIP** sur
   https://github.com/Steph-Krs/IanseoModules
   (ou directement https://github.com/Steph-Krs/IanseoModules/archive/refs/heads/main.zip).
2. Décompressez l'archive.
3. Copiez le **dossier du module** voulu (ex. `GUIDE`) **et** le dossier **`_shared`** dans
   votre `…/Modules/Custom/` (voir le tableau des emplacements ci-dessus).
4. C'est prêt : ouvrez ianseo, l'entrée du module apparaît dans le menu.

## Mise à jour d'un module

Une fois installé, un module se met à jour **depuis ianseo**, sans ligne de commande : page
d'administration du module → **Vérifier / Mettre à jour** (`admin/update.php`, réservé au
profil **Root**). Le module compare sa version locale (`version.json`) à celle du dépôt et
re-télécharge les fichiers modifiés.

Relancer `install.sh` réinstalle proprement (idempotent : votre `module.json` local, avec son
éventuel token GitHub, est conservé).

## Désinstallation d'un module

La désinstallation se fait **depuis ianseo**, sans ligne de commande, réservée à
l'**administrateur** : page d'administration du module → **Mise à jour** → zone repliée
**« Désinstaller le module »**.

Déroulé et garde-fous :

- Confirmation par **saisie du nom du module**.
- **Pas de sauvegarde par défaut** : les fichiers restent récupérables depuis GitHub (une
  réinstallation les restaure). Un module sensible peut proposer une **sauvegarde ZIP
  téléchargeable**, supprimée du serveur dès le téléchargement.
- Seuls les dossiers contenant un `module.json` sont concernés ; `_shared/` n'est jamais supprimé.
- Si le module crée des tables, une case **décochée par défaut** propose de les supprimer aussi
  (sinon elles sont conservées et une réinstallation retrouve les données).

> Avec le module de comptes **AUTH** actif, cette page — comme la mise à jour et l'installation
> d'autres modules — n'est **visible et accessible qu'à l'administrateur du serveur**.
