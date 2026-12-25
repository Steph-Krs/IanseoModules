# Import FFTA — historique des versions

## 0.1.0 — 2026-12-25

- Première version : création de compétitions dans ianseo, aux règles françaises, à partir de fichiers de résultats déjà produits.
- Fichier de résultats FFTA (TXT) écrit par ianseo ou par Result'Arc : tir à 18 m, tir à l'arc extérieur, tir en campagne, tir 3D et Beursault, archers valides et para. Les catégories d'avant 2019 sont reconnues.
- Sauvegarde Result'Arc (ZIP, version 10.03) : seule, ou avec le TXT de la même compétition, auquel elle ajoute les cibles, les adversaires, le nom de la compétition et son dernier jour. Une sauvegarde d'une version inconnue est refusée.
- Plusieurs fichiers à la fois. Les fichiers d'une même compétition sont réunis (valides et para, TXT et sauvegarde).
- Vérification avant création : nom, code et dernier jour modifiables, nombre d'archers, de départs et de duels, et tout ce qui n'a pas pu être repris. Une compétition déjà présente dans ianseo est signalée et n'est jamais modifiée.
- Duels : Result'Arc n'écrit pas les adversaires dans le TXT. Les tableaux sont reconstitués à partir des places et des vainqueurs ; un duel dont l'adversaire n'est pas certain est annoncé, jamais inventé.
- Avec le module SYNCHRO_FFTA, l'épreuve du calendrier fédéral est retrouvée (date, organisateur, discipline) et donne son code et son nom à la compétition ; choix proposé quand plusieurs épreuves conviennent. Sans ce module, aucune connexion à internet.
- Ouvert à toute personne qui peut créer une compétition, organisateurs compris.
- Pages en français, anglais, allemand, espagnol et italien.
