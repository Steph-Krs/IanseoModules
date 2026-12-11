# Contrôle du TXT — historique des versions

## 0.3.2 — 2026-12-11

- Chaque problème se plie et se déplie sous son titre ; les problèmes bloquants sont dépliés à l'ouverture, les autres repliés avec leur nombre d'occurrences.
- Le message de refus de l'extranet est cité tel qu'il s'affiche (en français) dans toutes les langues.
- Archer dans aucune épreuve individuelle : le texte précise que c'est normal pour un archer qui ne doit pas figurer au classement mais dont le score doit remonter à la FFTA (archer étranger, non classé…).
- Pages traduites en français, anglais, allemand, espagnol et italien.

## 0.3.1

- Distances de 10 et 15 m acceptées : le jeu de règles français d'ianseo les donne aux U11.
- Archer absent du fichier : l'absence de départ est signalée avant l'absence de blason (c'est la cause première).
- Le fichier para n'est plus proposé pour une compétition sans archer para.

## 0.3.0

- Surclassements : un surclassement ponctuel (catégorie de tir différente de la catégorie d'âge) est signalé à vérifier, car l'extranet refuse la ligne si l'archer a un surclassement annuel, qu'ianseo ne voit pas ; la page cite le message de refus et dit quoi inscrire dans chaque cas.
- Catégorie d'âge supérieure à l'année de naissance : à vérifier si le jeu de règles la permet (juste avec un surclassement annuel), bloquante sinon.
- Accès JSON (`api.php`) et codes de problème stables, pour qu'un autre module (GUIDE) puisse expliquer chaque correction.

## 0.2.0

- Comparaison avec le fichier des licences chargé dans ianseo : licence inconnue, licence qui ne permet pas la compétition, sexe, nom, club et catégorie d'âge différents.
- Archers étrangers : vérifiés en 999999 ; licencié FFTA écrit comme étranger (résultat perdu) et étranger écrit avec son propre numéro signalés.
- Fichier des licences absent ou ancien signalé.

## 0.1.0

- Contrôle du fichier de résultats produit par l'export FFTA d'ianseo, relu tel qu'il serait envoyé : nom du fichier, en-tête (version, arbitres responsables, arbitres), 52 colonnes, valeurs attendues par la fédération, cohérence des totaux, des places et des adversaires.
- Archers de la compétition absents du fichier, avec la raison (pas de départ, pas de blason, pas de distance, doublon, Découverte, aucun score…).
- Pour chaque problème : la ligne, l'archer, ce qui ne va pas, comment le corriger et l'écran d'ianseo où le faire. Rien n'est modifié.
