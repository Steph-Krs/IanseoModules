# Journal des versions — POULES

## 1.1.1 — 2026-12-10

L'entrée « Mise à jour module » du menu Modules n'apparaît que si cette page peut fonctionner :
elle s'efface quand un catalogue de modules installé tient le module à jour (et revient dès qu'il
ne s'en occupe plus), ou quand la bibliothèque commune de mise à jour est absente ; la page
renvoie alors vers ce catalogue, ou vers l'accueil du module.

## 1.1.0 — 2026-11-29

Fiche équipe pour le commentateur : un clic sur une équipe (classement, cartes de match) ouvre
un panneau à deux onglets.

- **Dans cette poule** : ce qui se joue (qualifiée avec combien de victoires, 1re place,
  maintien — jamais de fausse garantie), forme et série en cours, tir (moyenne par flèche et par
  volée, 10 et X, flèches faibles, meilleure et plus faible volée, volées gagnées, 1re volée),
  rang au tir comparé au rang au classement, matchs serrés, remontées, barrages, matchs joués et
  calendrier restant.
- **Potentiel** : scores des archers (moyenne par flèche, même arme), classements nationaux si
  le module REPARTITION_EPREUVES les a téléchargés, potentiel de l'équipe et son rang dans la
  poule, parcours du club et rencontres précédentes avec les équipes de la poule.

Les données historiques ne viennent que des **compétitions de référence** choisies pour la
compétition (réglage partagé, enregistré dans `ModulesParameters`, modifiable avec le droit
d'écriture sur les poules, limité aux compétitions accessibles au compte quand un module de
comptes est actif). Sans choix, la même compétition la saison passée est proposée. La
compétition en cours compte aussi (case décochable).

Un clic sur un match (round en cours ou derniers résultats) ouvre sa feuille de marque :
flèches, totaux de volée, points de sets ou cumul, barrage — mise à jour en direct.

Le module n'est plus entièrement en lecture seule : il écrit une ligne de réglage dans la table
du cœur `ModulesParameters`. Aucune table créée.

Interface entièrement traduite en anglais, français, allemand, espagnol et italien (menu, page
de mise à jour, vue commentateur, fiche, feuille de marque), ordinaux écrits selon la langue.
Code et commentaires en anglais, README anglais avec sa version française.

## 1.0.9 — 2026-11-16

Page des crédits ajoutée (auteurs et contact du module).

## 1.0.8 — 2026-07-21

README au format commun ajouté au manifeste. Module lecture seule, sans table.
