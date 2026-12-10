# Journal des versions — EXPORT_LISTE

## 1.0.2 — 2026-12-10

L'entrée « Mise à jour module » du menu Modules n'apparaît que si cette page peut fonctionner :
elle s'efface quand un catalogue de modules installé tient le module à jour (et revient dès qu'il
ne s'en occupe plus), ou quand la bibliothèque commune de mise à jour est absente ; la page
renvoie alors vers ce catalogue, ou vers l'accueil du module.

## 1.0.1 — 2026-09-27

Règle ianseo appliquée : Qualifications est en relation 1:1 avec Entries, donc INNER JOIN et non
LEFT JOIN ; Countries reste en LEFT JOIN, un participant pouvant n'avoir aucun club. Les alias de
tables sont retirés : tous les noms de champs de ianseo sont uniques, un alias n'apporte rien. Même
résultat mesuré sur une compétition réelle : 848 lignes avant comme après.

## 1.0.0 — 2026-07-21

Première version : export des participants de la compétition ouverte au format d'import de
ianseo.
