# TXT international — historique des versions

## 0.1.0 — 2026-12-23

- Première version : fichier de résultats FFTA (TXT) des archers français d'une compétition internationale dont World Archery publie les résultats, produit par l'export d'ianseo lui-même.
- Trois étapes : choisir la compétition (liste de la saison avec le nombre d'archers français, ou adresse de la page), vérifier les archers dont la licence n'est pas certaine, télécharger le fichier.
- Licences retrouvées par le nom, le sexe et la date de naissance ; chaque choix fait à la main est retenu pour les compétitions suivantes.
- Tir à l'arc extérieur, en salle, en campagne et 3D ; archers valides et para dans deux fichiers séparés.
- Archers d'un autre pays ayant une licence en France (même nom, même sexe, même date de naissance) : proposés à la vérification, ajoutés au fichier seulement si leur licence est cochée.
- Ce qui diffère entre World Archery et la licence (nom, prénom, sexe, date de naissance) est affiché en orange.
- Une case affiche aussi les compétitions sans archer français.
- Fichier nommé comme l'extranet l'attend pour une compétition à l'étranger : `AS0000000.TXT` en salle, `AT0000000.TXT` en extérieur.
- Chargement du fichier des licences de la fédération depuis le module.
- Ce qui manque chez World Archery (distance, blason, score par distance) et ce qui n'a pas de colonne dans le fichier (duels avant les 32es de finale) est annoncé avant le dépôt.
- Pages en français, anglais, allemand, espagnol et italien.
