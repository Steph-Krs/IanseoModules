# Règles de placement sur les cibles

Version anglaise : [REGLES_PLACEMENT.md](REGLES_PLACEMENT.md). Ce fichier est le texte d'origine.

Règles du placement automatique des inscriptions en ligne (page **Attribution des cibles**,
`bk_assign_session()` de `lib/targets.php`, planificateur `lib/placement.php`). Le placement écrit
`QuTarget`, `QuLetter` et `QuTargetNo` comme les écrans du cœur : le résultat se retrouve tel quel
dans les listes par cible, le plan glisser-déposer et les feuilles de marque d'ianseo.

## L'ordre des archers

Les archers d'un départ sont rangés selon des critères, puis répartis **équitablement** sur les
cibles dans cet ordre. Ordre par défaut :

| Critère | Sens par défaut |
|---|---|
| **Distance** | la plus courte d'abord |
| **Blason** | le plus grand d'abord ; à taille égale, l'unique avant le réduit ou le trispot : 122 › 80 › 80 réduit › 60 › trispot 60 › 40 › trispot 40 |
| **Arme** | arc nu, arc classique, arc à poulies, puis les autres divisions de la compétition dans l'ordre d'ianseo |
| **Âge** | les plus jeunes d'abord (une classe sans tranche d'âge, comme Découverte, vient en dernier) |
| **Sexe** | les femmes d'abord |

Dans une même catégorie, les **clubs alternent** (le plus gros club d'abord), ce qui répartit les
clubs sur les cibles.

Page **Contraintes d'affectation du terrain**, section « Ordre de placement » :

- le **sens** se règle départ par départ : depuis la cible 1 (défaut) ou depuis la dernière cible,
  selon la configuration du terrain ;
- les **réglages avancés** (repliés, facultatifs), départ par départ eux aussi : l'ordre des
  critères, le sens de chacun, l'ordre des armes. Toute division de la compétition y figure, quelle
  que soit la discipline (les libellés sont ceux d'ianseo : en 3D et en Nature, le set FR appelle
  « CL » l'arc nu).

Un changement s'applique au prochain placement (nouvelle inscription, validation, ou
« Réattribuer » sur la page Attribution des cibles).

Quand le placement automatique a lieu : à chaque inscription en ligne (par l'archer, un camarade
de club, un gestionnaire), modification ou annulation, validation par l'organisateur, place donnée
depuis la liste d'attente, suspension ou retour d'une licence, changement de club du fichier
fédéral, et sur les boutons « Réattribuer » et « Composition finale ». **Jamais depuis les écrans
d'ianseo** : un archer saisi ou déplacé dans ianseo ne déclenche rien. Seul le départ concerné est replacé.

**Les cibles sont figées une heure avant le départ** (la veille à 23 h 59 pour un départ sans heure), et dès le
premier score saisi : les feuilles sont imprimées, les téléphones connaissent leur cible. Plus personne ne
bouge alors après une inscription ou une annulation : un nouvel inscrit prend une place libre, telle qu'elle
est. Seuls les boutons de l'organisateur déplacent encore.

Qui est replacé — case **« Bloquer »** de la colonne « Placements de l'organisateur », une par
départ dans le tableau des départs de la page Attribution des cibles (décochée par défaut) :

- **décochée** : le placement automatique et les boutons peuvent déplacer **tous les archers** du
  départ, saisies de l'organisateur comprises. Le règlement passe avant les vœux des archers ; seules
  les contraintes du terrain passent avant le règlement ;
- **cochée** : les archers que l'organisateur a **ajoutés ou déplacés à la main** (dans ianseo,
  inscription en ligne comprise) gardent leur cible, boutons compris ; les autres sont placés autour,
  en remplissant d'abord les places libres à côté d'eux. Le tableau indique combien d'archers sont
  ainsi tenus par départ ;
- un archer placé à la main que le module a ensuite déplacé (case décochée à ce moment-là) redevient
  un archer comme les autres : pour que le module ne le déplace plus, il faut le replacer à la main.
  La case se coche et se décoche autant de fois qu'on veut.

Le module reconnaît un placement à la main en notant chaque place qu'il donne : une place différente
de sa note, ou une saisie de l'organisateur qu'il n'a jamais déplacée, est une place à la main.

Après une inscription (ou tout autre événement ci-dessus), deux solutions sont comparées : tout
replacer, ou laisser les archers où ils sont et ne placer que les nouveaux. Chacune est ensuite
**améliorée localement** : un archer seul, une moitié de butte qui porterait deux dessins, une cible
qui mélange des blasons sont corrigés en déplaçant le moins d'archers possible (un archer, deux
archers échangés, ou les archers d'un même blason d'une cible échangés d'un bloc). La retenue est
celle qui, dans l'ordre :

1. laisse le moins d'archers sans cible ;
2. n'a aucune cible impossible (dispositions, contraintes du terrain, place voisine d'un fauteuil
   occupée) ;
3. enfreint le moins de règles du règlement (quota de club, archer seul, 2 archers d'un même club
   seuls) ;
4. occupe le moins de cibles ;
5. a le moins de cibles qui mélangent des blasons **hors de l'ordre des blasons** (voir « Une cible
   partagée entre deux blasons »), puis le moins de 40 avec un trispot, puis de cibles qui mélangent des
   blasons ;
6. tient le plus de vœux ;
7. déplace le moins d'archers — à égalité complète, **personne ne bouge**. Une composition finale
   n'est donc pas défaite par les inscriptions qui suivent.

« **Réattribuer** » (un départ, ou tous) refait le placement de tout le départ, dans la limite de la
case « Bloquer », puis l'améliore de la même façon.

## La butte en salle

Une butte a deux **moitiés** : **gauche = A et C**, **droite = B et D** (au rythme 3 : gauche A et
C, droite B). Une moitié porte **une seule famille** de blasons :

| Famille | Blasons | Sur la butte |
|---|---|---|
| **80** | blason de 80 | toute la butte, partagé par les archers ; seul sur sa cible |
| **60** | blason unique de 60 | une moitié, partagé par les 2 archers de la moitié |
| **trispot 60** | trispot de 60 | comme un 60, jamais dans la même moitié qu'un blason unique de 60 |
| **40** | blason unique de 40 | deux par moitié, un par archer |
| **trispot** | trispot de 40, classique ou poulies | deux par moitié, un par archer |
| inconnu | blason non reconnu | seul sur sa cible (repli sûr) |

Dans une moitié, **un seul dessin** de blason : un trispot classique et un trispot poulies, de même
famille, vont sur deux moitiés différentes (A-C d'un côté, B-D de l'autre), jamais côte à côte. Sur le
terrain, l'équipe qui pose les blasons ne peut ainsi pas se tromper. Quand une solution sans aucun
mélange existe sans cible de plus, elle est prise.

**Dernier recours** : quand un archer resterait sinon sans cible, un trispot classique et un trispot
poulies de 40 peuvent partager une moitié — le règlement l'autorise. Exemple : 57 classiques et
16 poulies ; les classiques laissent une place sur une moitié, et il ne reste qu'un poulies pour la
prendre. Le placement mélange alors le moins de moitiés possible, et revient à une disposition sans
mélange dès qu'il y en a une. La cible est signalée à l'organisateur, pour l'équipe qui pose les
blasons. Jamais avec des trispots de 60 : les deux archers de la moitié tirent sur le même.

Exemple : un 60 en A peut côtoyer un 40 en B ou en D, **jamais en C**. Un 40 à côté d'un trispot
est possible mais évité (une cible de plus si le terrain l'a), et signalé.

**Une cible partagée entre deux blasons** se trouve toujours **à la frontière** entre ces deux blasons :
après la dernière cible du premier, avant la première cible du second. Le blason qui vient en premier
dans l'ordre est sur la moitié gauche (A-C), l'autre sur la droite (B-D). Exemple : 17 arcs nus sur
blason unique puis des classiques sur trispot ; cibles 1 à 4 en blasons uniques, cible 5 avec un blason
unique en A et deux trispots en B et D, puis les trispots. Aucun vœu ne change cet ordre, ni « sur la
même cible que », ni une lettre : jamais un blason unique au milieu des trispots.

La famille vient du **type de blason d'ianseo** (`TargetFaces.TfT<n>`, `TfW<n>` = diamètre), pas de
son nom. En **salle 25 + 18**, elle est prise à chaque distance (« 60cm/40cm » = 60 à 25 m puis 40
à 18 m) et une cible doit être possible à chaque distance.

**Extérieur** : un blason complet (122, 80) est partagé par les archers de la cible ; le 80 réduit
(5-X, type d'ianseo « poulies extérieur ») se pose **un par archer**, autant que le rythme (4 en
ABCD, 3 en ABC) ; jamais de réduit avec un autre blason
([REGLES_COHABITATION_FR.md](REGLES_COHABITATION_FR.md)). **Parcours et autres disciplines** : pas
de règle de blason.

**Lettres** : une cible qui a moins d'archers que de lettres les place sur les lettres
**extrêmes**, pour laisser de la place entre eux sur le pas de tir (2 archers en ABC : A et C, pas
B ; 2 en ABCD : A et D) — même règle que REPARTITION_EPREUVES. En salle, quand deux familles de
blasons partagent la cible, ce sont les moitiés de butte qui décident. Un vœu de lettre passe
avant les lettres extrêmes, jamais avant l'ordre des deux moitiés.

**Archer en fauteuil ou avec une potance** (case de l'inscription, champ « fauteuil roulant »
d'ianseo) : il occupe **deux places**, la sienne et la place voisine, qui reste vide — **A et B** en
rythme ABC, **A et C** ou **B et D** en rythme ABCD. En rythme AB, rien ne change (l'organisateur est
seulement prévenu). Au-delà de 4, ancienne règle : jamais 4 archers sur sa cible.

## Strict (jamais enfreint)

- une seule distance par cible, série par série ;
- les **contraintes du terrain** : plage de distances et **blasons précis** acceptés par chaque
  cible. Une cible réservée aux trispots poulies ne reçoit pas les trispots classiques ; pour
  accepter les deux, on coche les deux. Une cible réservée qui accepte un groupe d'archers lui est
  donnée en priorité ;
- la capacité de la butte et le rythme ;
- la place voisine d'un archer en fauteuil ou avec potance reste vide ;
- sur un départ dont la case « Bloquer » est cochée, un archer ajouté ou déplacé à
  la main par l'organisateur ne bouge pas, boutons compris ;
- une inscription en attente de validation n'est pas placée.

## Souple, par ordre d'importance

1. **Tout le monde a une cible.** Si le placement laisse quelqu'un sans cible, une seconde découpe
   qui ne mélange jamais deux blasons sur une cible est essayée, et gardée si elle place plus
   d'archers : sur un départ plein, un archer peut alors rester seul sur sa cible (cible réservée
   à son blason) plutôt qu'un autre reste sans cible. S'il reste encore quelqu'un, un trispot classique
   et un trispot poulies de 40 peuvent partager une moitié (voir « La butte en salle »).
2. **Au moins 6 cibles occupées** (2 archers ou plus) par départ, règle du règlement avec les
   3 clubs : tant que les 6 cibles ne sont pas atteintes, on étale ; au-delà, on complète les
   cibles normalement. Jamais une cible d'un seul archer pour atteindre le minimum. Réglage de la
   compétition (6 par défaut, modifiable seulement en DROM-TOM, comme le quota de clubs).
3. **Quota de clubs** par cible.
4. **Règlement B.1.2** : pas 2 archers d'un même club seuls sur une cible (ils se marqueraient) ;
   pas d'archer seul.
5. **Pas de 40 avec un trispot** sur une même cible.
6. **L'ordre** ci-dessus, en panachant le moins possible : quand une règle oblige à déplacer un
   archer, il est échangé avec le plus proche dans l'ordre, celui qui ne change que le critère le
   moins important (dans une même catégorie d'abord).
7. **Équilibrage** : 6 archers sur 2 cibles font 3 + 3, pas 4 + 2.
8. Vœu « **sur la même cible que** », puis vœu de **lettre**, **la plus ancienne inscription
   d'abord** : deux archers qui demandent la même lettre, c'est le premier inscrit qui l'obtient.
   Les vœux des inscriptions manuelles, choisis par l'organisateur, passent avant tous les autres.
   Pour satisfaire un vœu, le placement peut échanger deux archers d'une même cible, ou un archer
   avec un autre **du même profil** (même distance, blason, arme, âge, sexe) sur une autre cible —
   jamais en enfreignant une règle ci-dessus ni en défaisant un vœu plus ancien. Deux archers de
   blasons différents (un arc nu qui demande un classique) se retrouvent sur la cible partagée entre
   leurs deux blasons, s'il y en a une ; sinon le vœu n'est pas tenu et chacun garde sa place dans
   l'ordre. Un vœu qui ne peut
   être tenu qu'au prix d'une règle, ou d'une place, n'est pas pris en compte. L'organisateur
   peut aussi choisir, départ par départ, de ne pas tenir compte des lettres, ou des vœux « sur la
   même cible que » (page « Contraintes du terrain »).

## Contrôle du règlement

La page Attribution des cibles (et l'onglet « État des inscriptions ») vérifie les cibles **telles
qu'elles sont**, déplacements faits par l'organisateur dans ianseo compris : quota de club, nombre
de clubs, cibles occupées, archer seul, 2 archers d'un même club seuls, place voisine d'un archer en
fauteuil occupée, blasons qui ne peuvent pas partager leur cible, doublons, archers non placés.

## Jauge d'inscription

Les places restantes d'un profil (arme, catégorie, blason) sont le nombre d'archers de ce profil que
le **prochain placement automatique placerait encore**, sans laisser personne sans cible : il est
rejoué avec 1, 2, 3… archers de plus (recherche par dichotomie, chaque essai un vrai placement).
Les inscriptions en ligne y sont donc mobiles : un archer d'une autre catégorie posé sur une cible
partagée ne bloque pas une catégorie qui a encore de la place ailleurs. Le nombre affiché est
toujours un nombre que le placement atteint.

Le calcul est gardé tant que le départ ne change pas (inscrits, places, contraintes du terrain) :
un affichage suivant ne coûte que la lecture du départ. Au-delà de 1 500 archers sur un départ,
la jauge se compte cible par cible autour du placement prévu, sans le rejouer.

## Composition finale

Bouton de la page Attribution des cibles, **un départ à la fois** : il refait le départ à partir des
archers inscrits à cet instant, inscrits en ligne ou saisis dans ianseo. Deux modes :

- **Terrain modulable** (terrain monté pour la compétition) : le placement est fait sans tenir compte
  des contraintes du terrain, sur juste assez de cibles à partir de la **première cible choisie**
  (la première du départ par défaut), sans trou — y compris pour un départ placé depuis sa dernière
  cible. Le **plan du terrain du départ est ensuite réécrit** : chaque cible occupée reçoit
  exactement les distances et les blasons de ses archers, les cibles suivantes n'ont plus de
  contrainte.
- **Terrain fixe** (cibles permanentes) : le plan du terrain ne change pas, toutes les places sont
  refaites dans ses limites.

Les règles ci-dessus s'appliquent dans les deux cas. Un aperçu cible par cible (plan du terrain et
archers, avant / après) précède toute écriture ; si le départ a changé entre l'aperçu et
« Appliquer », rien n'est écrit et le nouvel aperçu s'affiche. La dernière composition d'un départ
s'annule : plan du terrain et places d'avant rétablis, un archer inscrit depuis est placé autour.
Une inscription en attente de validation qui a déjà une cible la garde.

Après une composition, une nouvelle inscription est placée par le placement automatique habituel
dans le nouveau plan du terrain, sur les cibles laissées sans contrainte si celles de son profil
sont pleines. La composition finale se fait donc de préférence une fois les inscriptions closes.

## Méthode

1. Les archers sont triés selon les critères ; les vœux « sur la même cible que » rapprochent les
   demandeurs de la personne demandée. De blasons différents, tous viennent à la frontière entre les
   deux blasons, le vœu le plus ancien au plus près ; s'ils ne finissent pas sur la même cible, le
   placement est refait sans les déplacer.
2. Pour chaque distance, le nombre de cibles est calculé (rythme, fauteuils, quota de club, puis
   6 cibles occupées), puis la suite d'archers est **découpée** en cibles au meilleur coût
   (programmation dynamique) : écart à la taille moyenne, archer seul, deux familles de blasons sur
   une cible, changement de catégorie, quota de club, vœux.
3. Les cibles sont posées sur le terrain dans le sens du départ, en respectant les contraintes.
4. Échanges d'un archer, puis de deux, pour le quota et les paires d'un même club.
5. Les archers restants vont là où ils peuvent ; derniers déplacements pour les règles B.1.2.
6. Vœux de lettre encore non tenus, dans le même ordre : échanges qui n'aggravent aucune
   règle.
7. S'il reste des archers sans cible : la même chose avec une découpe par blason (voir « Tout le
   monde a une cible »), gardée si elle en laisse moins ; puis tout le plan avec le dernier recours (un
   trispot classique et un trispot poulies de 40 sur une moitié), à la même condition. S'il en reste
   encore, ou si une moitié est mélangée, le tout une fois de plus sans rapprocher les archers des vœux
   « sur la même cible que » : une place passe avant un vœu. En tout dernier, s'il reste toujours quelqu'un,
   le demandeur est mis à côté de l'archer demandé, même d'un autre blason : une place passe aussi avant
   l'ordre des blasons.
8. Si des archers qui ne bougent pas tiennent une partie d'une cible : second plan où leurs places
   libres sont d'abord données à des archers du même profil, gardé s'il est meilleur.
9. Amélioration locale (voir « Qui est replacé »).

## Tests

Chaque règle a son cas dans le banc **`booking/tests/placement.php`** (sans base de données, en
ligne de commande) :

```
php Modules/Custom/AUTH/booking/tests/placement.php        # résumé, et le détail des échecs
php Modules/Custom/AUTH/booking/tests/placement.php -v     # chaque cas, sa règle et son résultat
```

Chaque plan est en plus vérifié contre les invariants qui doivent tenir quelles que soient les
données : archer placé une fois, aucune place prise deux fois, archers déjà placés jamais déplacés,
une distance par cible, une famille par moitié de butte à chaque distance, contraintes du terrain
respectées.
