# Lite Monitor — suivi du terrain

Les écrans « Résultats » et « Contrôle du terrain » d'ISK Pro / Live, à l'identique, pour les
compétitions marquées avec ISK Lite. Volée par volée, quelles cibles ont envoyé leurs scores, et dans
quel état sont les appareils de saisie.

## Fonctionnalités

- **Les deux écrans d'ISK Pro / Live, sous les mêmes noms dans le menu** : « Résultats » (la table de
  marque) et « Contrôle du terrain » (pour un appareil ou un écran au bord du terrain), avec la même
  feuille de style que le cœur, les mêmes libellés, couleurs, tailles et la même légende. Ils
  apparaissent dans le menu ISK, au-dessus de « Imprimer les codes d'installation QR », seulement
  quand la compétition utilise ISK Lite : ISK Pro et Live ont déjà les écrans du cœur, et sans ISK le
  cœur n'affiche pas de menu ISK.
- **Contrôleur** : une ligne par départ, tels que le cœur les liste ; on coche ceux à suivre, chacun
  avec sa distance, sa volée et son nombre de scores reçus pour cette volée (vert quand tout est
  arrivé), recalculé dès qu'on change de volée. Quand une autre volée est affichée, un bouton
  « Volée en cours » ramène à la moins avancée qui attend encore un résultat ; la page ne change
  jamais de volée d'elle-même.
- Un bloc par cible ou par duel, avec une lettre par place : bleu toutes les flèches de la volée, cyan
  une partie, blanc rien, noir personne ne tire à cette place. Une cible réglée à 3 archers montre donc
  A, B et C, une place vide en noir ; seules les cibles où tirent des archers sont affichées.
- Fond orange quand une **saisie est en cours sur une volée suivante**, gris quand un duel est fini ;
  bordure verte ou rouge selon que l'appareil de la cible est en contact ou muet. Taille des blocs
  réglable par départ, en 7 paliers réguliers de 50 à 110 % (80 % par défaut).
- Sous chaque bloc, sur une ligne qui ne change pas sa taille, ce que le module ajoute : volées
  suivantes en cours, volées précédentes incomplètes ou **modifiées après leur arrivée**, correction
  remplacée par l'appareil, feuilles verrouillées, saisie verrouillée — en abrégé, la phrase
  complète au survol et dans le détail.
- **Code QR de la cible** (qualifications, ISK Lite) : une icône sur le bloc et un bouton dans le
  détail l'affichent à l'écran, pour le départ et la distance affichés, sans quitter la page ; le
  appareil de saisie le scanne directement. C'est le code que le cœur imprime (« Imprimer les scores
  de cible sur feuille de QR-Code ») : le cœur le produit, le module ne fait que l'afficher.
- Option pour **masquer les cibles complètes** sur la volée affichée (décochée à l'ouverture). Le
  contrôle du terrain les masque toujours, comme celui du cœur.
- **Un clic sur un bloc** ouvre le détail, comme la fenêtre de détail d'ISK Pro : appareils de la
  cible, archers et flèches de la volée affichée, chaque flèche colorée selon son état (reçue,
  corrigée ici, correction remplacée par l'appareil, arrivée pendant que la fenêtre est ouverte —
  en jaune, comme les flèches en attente d'ISK Live, mais déjà enregistrée —, modifiée non
  enregistrée). La fenêtre suit les arrivées : une valeur saisie à la main n'est jamais écrasée, la
  valeur reçue est donnée au survol. Les noms
  n'apparaissent que là. La fenêtre ne dépasse jamais de l'écran (son contenu défile). Un clic à côté
  la ferme ; si des flèches ont été modifiées sans être enregistrées, la fermeture est demandée
  d'abord.
- **Correction d'une volée** (qualifications) dans ce détail, avec les valeurs du blason ; le bouton
  Enregistrer n'apparaît qu'après une modification. L'écriture passe par la saisie flèche par flèche
  d'ianseo : totaux, classements, droits et blocage des qualifications sont ceux du cœur.
- **Verrouiller une feuille** (qualifications), par archer ou pour toute la cible, après confirmation :
  c'est la valider, comme la lecture de son code-barres. L'appareil ne peut plus envoyer de flèches
  pour cette distance et la feuille compte comme vérifiée — c'est le seul verrou du cœur à la maille
  de l'archer. Une correction faite sur une feuille verrouillée la laisse verrouillée. Pas de verrou
  pour les duels : il les validerait sans vérification.
- **Verrouiller la saisie** d'un départ et d'une distance, ou d'une phase de duels (une épreuve, ou
  tout le créneau d'un coup), par la fonction du cœur « Gérer les sessions verrouillées » d'ISK Lite :
  les appareils gardent ce qui est saisi et le renvoient une fois déverrouillé.
- **L'appareil n'est pas prévenu** d'une correction : sans verrou de départ ni de feuille, il renvoie toute la
  distance de l'archer à son prochain envoi, ce qui remplace la correction. Le détail l'annonce dès
  qu'une flèche est modifiée (et seulement alors), et le bloc signale toute correction remplacée
  depuis.
- **La volée où en est le terrain** (médiane des cibles qui ont commencé) et depuis quand.
- **Appareils de saisie** enregistrés pour la compétition : code, appli, version, cible scannée,
  batterie, dernier contact, réglages conformes au QR code ; alertes « muet » et « batterie faible »
  (seuils réglables).
- **Signal sonore** facultatif quand une cible prend du retard.
- Interface en anglais, français, allemand, espagnol et italien.

Le module lit ce que ianseo enregistre déjà ; il ne touche à aucun réglage ISK et n'envoie rien aux
appareils. Les seules modifications sont les corrections et les verrous demandés.

## Base de données

Deux tables, créées à la première ouverture d'une page du module :

- `LmEndLog` — pour chaque volée, l'heure où elle a été complète pour la première fois, celle de sa
  dernière modification et le nombre de corrections. Les heures sont notées tant qu'une page de suivi
  est ouverte.
- `LmEdit` — chaque correction faite depuis le module et ce que la volée contenait juste après, pour
  repérer une correction remplacée ensuite.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `UPDATE` | `Qualifications` | `lib/data.php:986` | review scope by hand |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `LmEndLog` | `lib/data.php:128` | — |
| `REPLACE INTO` | `LmEdit` | `lib/data.php:958` | — |

<!-- END DATABASE WRITES -->

## Accès

- Compétitions en ISK Lite seulement : ailleurs, les pages renvoient à l'accueil, comme les écrans
  « Résultats » et « Contrôle du terrain » du cœur hors ISK Pro / Live.
- Résultats : droit d'utilisateur ISK en écriture ; contrôle du terrain : droit d'utilisateur ISK en
  lecture — les mêmes que les écrans du cœur.
- Correction d'une volée : droit d'écriture sur les qualifications.
- Verrouillage d'une feuille : droit d'écriture sur les qualifications.
- Verrouillage de la saisie : droit de gérer ISK (le même que l'écran du cœur).
- Code QR d'une cible : ISK Lite et droit d'utilisateur ISK en écriture (le même que l'impression des
  codes de cible du cœur).
- Mise à jour et désinstallation : administrateur du serveur.

## Installation, mise à jour, désinstallation

Depuis la page **Mise à jour module** (menu Modules → Lite Monitor), comme les autres modules du dépôt.
La désinstallation propose, en option, de supprimer les tables `LmEndLog` et `LmEdit`.
