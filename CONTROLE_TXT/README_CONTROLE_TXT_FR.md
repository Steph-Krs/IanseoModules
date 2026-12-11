# Contrôle du TXT

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion des compétitions de tir à l'arc.

**Vérifie le fichier de résultats FFTA (TXT) avant son dépôt** sur l'extranet de la fédération,
et indique pour chaque problème ce qui ne va pas, où, et comment le corriger dans ianseo.

Le module ne reconstruit pas le fichier : il est produit par l'export FFTA d'ianseo lui-même
(`Modules/Sets/FR/exports/`), exactement le fichier qui serait envoyé, puis relu. Le module
**ne modifie rien** : l'organisateur fait chaque correction dans l'écran d'ianseo que la page
nomme et relie.

## Fonctionnalités

- 📄 **Le fichier lui-même** : nom du fichier (tiré du numéro d'affiliation de l'organisateur),
  lignes d'en-tête (version, arbitres responsables, arbitres), 52 colonnes sur chaque ligne
  d'archer, chaque valeur comparée à la description du fichier par la fédération (discipline,
  catégories, armes, distances, blasons, dates, places, duels…).
- 🧮 **Cohérence** : total et scores des distances, places manquantes, même archer compté deux fois
  comme premier tir, adversaires absents du fichier, archers dans aucune épreuve individuelle
  (écrits hors classement officiel).
- 👻 **Archers écartés sans prévenir** : les archers de la compétition que l'export n'écrit pas,
  avec la raison — pas de départ, pas de blason, pas de distance pour la catégorie, même licence
  deux fois dans un départ, catégorie Découverte, aucun score.
- 🪪 **Fichier des licences** : chaque archer comparé au fichier des licences chargé dans ianseo —
  licence inconnue, licence qui ne permet pas la compétition, sexe, nom, club ou catégorie d'âge
  différents ; archers étrangers vérifiés en 999999, licenciés FFTA écrits à tort comme étrangers
  (leur résultat serait perdu).
- ⬆️ **Surclassements** : un surclassement ponctuel est signalé, car l'extranet refuse la ligne
  quand l'archer a un surclassement pour toute la saison, qu'ianseo ne voit pas ; la page cite le
  message de l'extranet et dit quoi inscrire dans chaque cas.
- 🗂️ **Rapport lisible** : problèmes regroupés par nature, les bloquants d'abord, chaque bloc pliable
  sous son titre ; pour chacun, comment le corriger et un lien vers l'écran d'ianseo.
- 🧩 **Pour les autres modules** : chaque problème a un code stable ; `api.php` rend le rapport en
  JSON (`?lev=S|SP|N`) et la liste des codes avec leurs textes (`?what=codes`).
- 🌍 Pages en français, anglais, allemand, espagnol et italien.

## Accès

- Le contrôle : quiconque peut lancer l'export FFTA d'ianseo, avec une compétition ouverte aux
  règles françaises (menu **Modules → Contrôle du TXT**).
- Mise à jour et désinstallation : administrateur.

## Base de données

Le module **ne crée aucune table** et **n'écrit rien** en base. Il lit la compétition ouverte et
le fichier des licences chargé dans ianseo.

## Installation, mise à jour, désinstallation

Voir le [README général](../README_FR.md). En bref : copier les dossiers `CONTROLE_TXT/` et
`_shared/` dans `Modules/Custom/` (ou lancer `install.sh` / `install.ps1`). Mises à jour et
désinstallation depuis ianseo : menu **Modules → Contrôle du TXT → Mise à jour module**.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->
