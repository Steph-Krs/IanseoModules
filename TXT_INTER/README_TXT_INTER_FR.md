# TXT international

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion des compétitions de tir à l'arc.

**Prépare le fichier de résultats FFTA (TXT) des archers français d'une compétition internationale**,
à partir des résultats publiés par World Archery. Aucune connaissance d'ianseo n'est nécessaire.

Le fichier n'est pas fabriqué par le module : les résultats sont écrits dans une compétition
d'ianseo aux règles françaises, puis c'est l'export FFTA d'ianseo lui-même
(`Modules/Sets/FR/exports/`) qui produit le fichier, avec toutes ses colonnes.

## Fonctionnalités

- 🌍 **Choisir** : les compétitions de la saison dont World Archery publie les résultats, avec le
  nombre d'archers français ; celles qui n'en ont pas sont masquées, sauf si on coche la case qui les affiche. Ou coller l'adresse de la
  compétition sur le site de World Archery.
- 🪪 **Vérifier** : chaque archer est rapproché de sa licence par le nom, le sexe et la date de naissance.
  Seuls les cas incertains sont demandés, avec les licences ressemblantes ; le choix est retenu
  pour les compétitions suivantes.
- 🟠 **Différences en orange** : nom, prénom, sexe ou date de naissance qui ne sont pas les mêmes chez
  World Archery et dans le fichier des licences, y compris pour les archers déjà reconnus.
- 🌐 **Archers étrangers licenciés en France** : un archer qui représente un autre pays est proposé
  dès qu'un licencié a le même nom, le même sexe et la même date de naissance. Il n'est ajouté au
  fichier que si sa licence est cochée.
- 📄 **Télécharger** : le fichier, son contenu à l'écran, et ce qu'il faut savoir avant de le
  déposer (archers écartés, information absente chez World Archery).
- 🎯 **Disciplines** : tir à l'arc extérieur, en salle, en campagne et 3D. Archers valides et para
  dans deux fichiers séparés.
- 🏹 **Contenu** : score, 10 et 9 au sens du règlement français, score par distance, distance et
  blason, place de qualification, place finale, duels à partir des 32es de finale avec les tirs de
  barrage.
- 🔄 **Fichier des licences** : chargement du fichier de la fédération (`parametres_ianseo.ffta`).
- 🌐 Pages en français, anglais, allemand, espagnol et italien.

## Ce qu'il faut savoir

- Le fichier porte le nom attendu par l'extranet pour une compétition à l'étranger : la discipline puis
  sept zéros (`AS0000000.TXT` en salle, `AT0000000.TXT` en extérieur). Toutes les compétitions d'une
  même discipline ont donc le même nom de fichier.
- Les duels avant les 32es de finale n'ont pas de colonne dans le fichier : ils sont comptés et
  annoncés, pas écrits. La place finale, elle, est toujours juste.
- Les catégories 50+ de World Archery deviennent S2, ou S3 à partir de 60 ans.
- En campagne et en 3D, World Archery ne publie qu'une partie des flèches : le score total est
  écrit, pas le score de chaque parcours.
- En 3D, l'arc à poulies devient TL, l'arc nu CL, le longbow AD et l'arc traditionnel AC.
- Les classements généraux (circuit en salle) et les tournois hors format de World Archery (Vegas)
  ne sont pas proposés.
- Le module [Contrôle du TXT](../CONTROLE_TXT/README_CONTROLE_TXT_FR.md) s'attend à une compétition
  française : sur ces fichiers, il signale à tort les adversaires étrangers.

## Accès

Administrateur seulement (menu **Modules → TXT international**). Le serveur doit avoir accès à
internet. Seuls le numéro de la compétition et celui des archers chez World Archery sont envoyés à
World Archery : aucune licence, aucun nom.

## Base de données

Une table, `TxtInterLinks` : la licence de chaque archer de World Archery. Le module crée aussi une
compétition d'ianseo par compétition internationale, de code `WA` suivi du numéro de World Archery ;
la préparer de nouveau remplace la précédente. Les résultats lus sont gardés dans le dossier
temporaire du serveur.

## Installation, mise à jour, désinstallation

Voir le [README général](../README_FR.md). En bref : copier les dossiers `TXT_INTER/` et `_shared/`
dans `Modules/Custom/` (ou lancer `install.sh` / `install.ps1`) ; la table est créée à la première
ouverture. Mises à jour et désinstallation depuis ianseo : menu **Modules → TXT international →
Mise à jour module**. Les compétitions `WA…` ne sont pas supprimées par la désinstallation.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `Countries` | `lib/build.php:134` | — |
| `INSERT INTO` | `Entries` | `lib/build.php:148` | — |
| `INSERT INTO` | `Qualifications` | `lib/build.php:157` | — |
| `INSERT INTO` | `Tournament` | `lib/build.php:224` | — |
| `INSERT INTO` | `TargetFaces` | `lib/build.php:299` | — |
| `INSERT INTO` | `TournamentDistances` | `lib/build.php:310` | — |
| `INSERT INTO` | `Individuals` | `lib/build.php:326` | — |
| `INSERT INTO` | `Events` | `lib/build.php:336` | — |
| `INSERT INTO` | `EventClass` | `lib/build.php:341` | — |
| `REPLACE INTO` | `DistanceInformation` | `lib/build.php:354` | — |
| `UPDATE` | `Tournament` | `lib/build.php:358` | review scope by hand |
| `REPLACE INTO` | `Finals` | `lib/build.php:417` | — |
| `DELETE FROM` | `LookUpEntries` | `lib/licences.php:48` | review scope by hand |
| `REPLACE INTO` | `LookUpEntries` | `lib/licences.php:50` | — |
| `UPDATE` | `LookUpPaths` | `lib/licences.php:53` | review scope by hand |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `REPLACE INTO` | `TxtInterLinks` | `lib/licences.php:143` | — |

<!-- END DATABASE WRITES -->
