# Import FFTA

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion des compétitions de tir à l'arc.

**Crée dans ianseo des compétitions déjà tirées**, à partir du fichier de résultats FFTA (TXT) ou d'une
sauvegarde Result'Arc (ZIP) : l'inverse de l'export FFTA d'ianseo. Utile pour récupérer d'anciens
concours sur une nouvelle installation, ou pour alimenter l'historique des archers sur un serveur.

## Fonctionnalités

- 📄 **Fichier de résultats FFTA (TXT)**, écrit par ianseo ou par Result'Arc : tir à 18 m, tir à l'arc
  extérieur, tir en campagne, tir 3D et Beursault, archers valides et para.
- 🗄️ **Sauvegarde Result'Arc (ZIP)** : seule, ou avec le TXT de la même compétition. Elle apporte les
  cibles, les adversaires, le nom et le dernier jour de la compétition.
- 📚 **Plusieurs fichiers à la fois** : ceux d'une même compétition sont réunis tout seuls (valides et
  para, TXT et sauvegarde).
- 👀 **Vérification avant toute création** : nom, code et dernier jour modifiables ; archers, départs,
  duels et tout ce qui n'a pas pu être repris sont affichés.
- 🛡️ **Fichiers contrôlés avant toute écriture** : taille, contenu réel, valeurs possibles, archive complète. Un
  fichier refusé l'est avec sa raison, les autres continuent.
- 🔒 **Une compétition existante n'est jamais modifiée** : elle est signalée, et le code doit être libre.
- 🏹 **Repris** : archers, clubs, licences, scores par distance, 10 et 9, distance et blason, départs,
  places de qualification, places finales, duels, arbitres.
- 🌳 **Tableaux reconstitués** : Result'Arc n'écrit pas les adversaires dans le TXT. Le module les
  retrouve à partir des places et des vainqueurs. Un duel dont l'adversaire n'est pas certain est
  annoncé et laissé de côté, jamais inventé.
- 📅 **Calendrier fédéral**, avec le module
  [SYNCHRO_FFTA](../SYNCHRO_FFTA/README_SYNCHRO_FFTA.md) seulement : l'épreuve est retrouvée par la
  date, l'organisateur et la discipline, et donne son code et son nom à la compétition. Si plusieurs
  épreuves conviennent, elles sont proposées. Le calendrier peut être interrogé de nouveau depuis la page.
- 🌐 Pages en français, anglais, allemand, espagnol et italien.

## Ce qu'il faut savoir

- **Le module fonctionne seul**, sans accès à internet. Le calendrier n'apparaît que si SYNCHRO_FFTA
  est installé.
- **Noms d'une sauvegarde** : une sauvegarde Result'Arc ne contient que les numéros de licence. Les noms
  viennent du fichier des licences chargé dans ianseo ; sans lui, utilisez le TXT, seul ou avec la
  sauvegarde.
- **Gardez le nom du TXT** (`AS0000001.TXT`) : il contient le numéro du club organisateur.
- **Absents des fichiers, donc non repris** : les flèches et les équipes (le TXT ne donne que leur nom).
- **Refusés** : le tir nature (ianseo n'a pas encore ses règles), les catégories internationales, et les
  sauvegardes d'une autre version de Result'Arc que la 10.03. Le TXT de toutes les versions est lu.
- Les places sont celles du fichier, elles ne sont pas recalculées.
- Avec le module [AUTH](../AUTH/README_AUTH_FR.md), une compétition du calendrier compte comme
  officielle, et appartient à l'organisateur qui l'a importée. Dans les statistiques des archers, le
  palmarès importé par l'archer passe avant les compétitions importées.

## Accès

Menu **Modules → Import FFTA** : toute personne qui peut créer une compétition dans ianseo,
organisateurs compris. Les fichiers sont lus par le serveur et ne sont pas conservés.

Avec le module [AUTH](../AUTH/README_AUTH_FR.md) (1.32.0 ou plus récent), ce menu mène à sa page
« Importer une compétition », commune à tous les imports : fichier ianseo, TXT et Result'Arc.

## Base de données

Aucune table propre. Chaque import crée une compétition ianseo ordinaire, dans les tables du cœur.

## Installation, mise à jour, désinstallation

Voir le [README général](../README_FR.md). En bref : copier les dossiers `IMPORT_FFTA/` et `_shared/`
dans `Modules/Custom/` (ou lancer `install.sh` / `install.ps1`). Mises à jour et désinstallation depuis
ianseo : menu **Modules → Import FFTA → Mise à jour module** (administrateur). Les compétitions
importées ne sont pas supprimées par la désinstallation.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `DELETE FROM` | `TournamentDistances` | `lib/build.php:281` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `lib/build.php:324` | review scope by hand |
| `INSERT IGNORE INTO` | `DistanceInformation` | `lib/build.php:326` | — |
| `UPDATE` | `TournamentDistances` | `lib/build.php:327` | review scope by hand |
| `UPDATE` | `Tournament` | `lib/build.php:329` | review scope by hand |
| `INSERT IGNORE INTO` | `DistanceInformation` | `lib/build.php:336` | — |
| `UPDATE` | `DistanceInformation` | `lib/build.php:339` | review scope by hand |
| `UPDATE` | `Tournament` | `lib/build.php:340` | review scope by hand |
| `DELETE FROM` | `EventClass` | `lib/build.php:449` | — |
| `DELETE FROM` | `Events` | `lib/build.php:466` | — |
| `DELETE FROM` | `Finals` | `lib/build.php:467` | review scope by hand |
| `UPDATE` | `Events` | `lib/build.php:505` | review scope by hand |
| `DELETE FROM` | `Finals` | `lib/build.php:508` | review scope by hand |
| `UPDATE` | `Finals` | `lib/build.php:527` | review scope by hand |
| `UPDATE` | `Individuals` | `lib/build.php:540` | review scope by hand |

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->
