# Poules — vue commentateur

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion de compétitions de tir à
l'arc.

Affichage **live** des enjeux d'une phase de poules Round Robin par équipes. Pensé pour le
commentateur qui anime la compétition en direct. English version: [README_POULES.md](README_POULES.md).

## Fonctionnalités

- 🏅 Classement en temps réel des poules
- 🔭 Fourchette de classement final **mathématiquement atteignable** par équipe (meilleur / pire
  cas), en tenant compte du calendrier réel des matchs restants, des départages et des matchs en
  cours
- 🎯 Statuts par équipe : qualifiée, en course, hors course, menacée / reléguée, 1re de poule
- ⚔️ Mise en avant des matchs décisifs du round en cours, triés par importance
- 🗂️ **Fiche équipe** : un clic sur une équipe ouvre tout ce que l'on peut en dire
  - *dans cette poule* : ce qui se joue (qualifiée avec combien de victoires, 1re place,
    maintien), forme, tir (moyenne par flèche, 10 et X, volées gagnées, meilleure volée), matchs
    serrés, remontées, barrages, matchs joués et calendrier restant ;
  - *potentiel* : scores des archers, classements nationaux s'ils sont disponibles, potentiel de
    l'équipe et son rang dans la poule, parcours du club, rencontres précédentes
- 📋 **Feuille de marque** de chaque match (round en cours ou derniers résultats), flèche par
  flèche, mise à jour en direct
- 📚 **Compétitions de référence** : l'historique ne vient que des compétitions choisies pour la
  compétition (par exemple la même compétition la saison passée), plus la compétition en cours
  si on le souhaite ; avec un module de comptes, seules les compétitions accessibles au compte
  sont proposées et lues
- ⚙️ Réglages côté client (places qualificatives, relégation, rafraîchissement, alternance des
  épreuves)
- 🌍 Anglais, français, allemand, espagnol et italien

## Base de données

**Aucune table créée.** Le module lit les tables natives de ianseo et n'écrit qu'une ligne : le
choix des compétitions de référence, dans la table de réglages des modules du cœur
(`ModulesParameters`).

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->

## Accès

Réservé aux organisateurs (`AclRobin` / `ReadOnly`, comme une vue commentateur). Changer les
compétitions de référence demande le droit d'écriture sur les poules (`AclRobin` /
`ReadWrite`). La page de mise à jour est réservée à l'administrateur. L'entrée n'apparaît que si
la compétition ouverte contient des poules Round Robin par équipes.

## Installation, mise à jour, désinstallation

Voir le [README général](../README.md). En résumé : copier le dossier `POULES/` et `_shared/` dans
`Modules/Custom/` (ou `install.sh` / `install.ps1`). Mises à jour et désinstallation depuis
ianseo : menu du module → **Mise à jour**.
