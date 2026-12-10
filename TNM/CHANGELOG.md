# Changelog — TNM

## 1.0.22 — 2026-12-10

L'entrée « Mise à jour module » du menu Modules n'apparaît que si cette page peut fonctionner :
elle s'efface quand un catalogue de modules installé tient le module à jour (et revient dès qu'il
ne s'en occupe plus), ou quand la bibliothèque commune de mise à jour est absente ; la page
renvoie alors vers ce catalogue, ou vers l'accueil du module.

## 1.0.21 — 2026-12-09

Création des tables regroupée dans une fonction de schéma (`tnm-schema.php`), jouée une fois par session par la page de configuration ; aucun changement visible.

## 1.0.20 — 2026-09-07

BcTournament et BvTournament passent de SMALLINT à INT UNSIGNED : au-delà de 32 767, l'identifiant de compétition était tronqué en silence et plusieurs compétitions partageaient la même configuration BSO. Migration automatique à l'ouverture de la page de configuration.
