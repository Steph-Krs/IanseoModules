# Habillage vidéo

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion des compétitions de tir à l'arc.

L'habillage à l'écran des **finales filmées**, directement depuis ianseo : une page de régie dans le
navigateur, et des pages de sortie que CasparCG (remplissage et découpe en SDI par une carte
Blackmagic), OBS, vMix ou un navigateur ouvrent comme des pages web. Rien à installer sur
l'ordinateur vidéo à part CasparCG ou OBS, aucune fenêtre de commande, et chaque image se modifie
depuis la page de réglages.

## Trois sorties

| Sortie | Pour | Ce qu'elle montre |
|---|---|---|
| **Incrustation TV** (Broadcast GFX) | l'image télévisée (programme, diffusion en ligne) | toutes les images, en 16:9 et aux formats des réseaux sociaux |
| **Incrustation sur site** (In-Venue GFX) | les écrans du site, par-dessus l'image caméra (remplissage et découpe) | un bandeau sur le tiers bas de l'image, plus grand et moins détaillé ; programme, classement et tableau grandissent avec leur contenu jusqu'à toute la zone de sécurité, et une liste encore trop longue défile en boucle ; le tableau montre le match du moment, le tour précédent de ses deux archers, et la finale avec la petite finale |
| **Affichage plein écran** (Full Screen Display) | un écran sans image caméra derrière | les mêmes images en cartons au milieu de l'écran, plus grandes (présentation, résultats de la volée, statistiques, podium), le score en tableau plein écran (nom sur une ligne, prénom dessous, logo du club côté intérieur à hauteur du total ; un nom ou un club trop long se resserre puis rapetisse pour être lu en entier ; météo à gauche et logos à droite de la ligne du titre), sur une couleur, une image ou une vidéo |

Les trois fonctionnent toujours depuis leur lien. L'incrustation sur site et l'affichage plein
écran **suivent l'incrustation TV** par défaut : un seul opérateur pilote les trois. Chacun peut
être **détaché** pour avoir son propre aperçu et sa propre antenne — sur un grand événement avec une
image TV en différé, un opérateur pour les écrans du site, ou un affichage plein écran qui montre
les résultats des qualifications ailleurs sur le site. La régie sait quelles sorties sont utilisées
et ne propose alors que ce qu'elles savent montrer.

## Fonctionnalités

- 🎛️ **Régie** : un clic met une image en aperçu, **Maj+clic** l'envoie directement à l'antenne,
  un clic sur une image déjà affichée la retire seule. **Entrée** envoie l'aperçu, **INVERSER**
  (ou Maj + la touche `<>`) échange aperçu et antenne. Les images sont rangées par onglet — compétition,
  archers, arbitres, score, cérémonie, textes, coin — et le match en cours est suivi tout seul ;
  les matchs sont listés dans l'ordre du programme, et la liste se met à jour seule (résultats,
  noms du tour suivant). Le match, l'onglet et la sortie
  choisis résistent au rechargement de la page. Avec plusieurs sorties utilisées, un bouton par
  sortie choisit celle qu'on pilote, et l'antenne des autres s'affiche en petit sous les écrans. Une cérémonie, ou une image de l'onglet
  Compétition, occupe l'écran seule : elle retire les images de score, d'archers et
  d'arbitres (les textes et le coin peuvent rester), et les drapeaux ne s'affichent qu'avec le
  titre de la cérémonie. Les images de l'onglet Archers et celles du score ne s'affichent pas
  ensemble (sauf le mini score en haut), ni la météo avec le programme, un classement ou un
  tableau. La météo et les logos restent affichés avec un score, sur les trois sorties.
  Dans l'onglet Archers, chaque archer du match a sa colonne
  et ses boutons (nom, biographie, statistiques) : un seul clic, sans choisir l'archer avant.
  L'onglet Score a trois colonnes — archer de gauche, les deux, archer de droite — et ses options
  dans une section repliable. Ce qui dépend d'un appareil (chrono, capteur de vent, logos du chrono
  et du partenaire) n'est proposé que s'il est réglé sur la page de réglages. La régie reste
  lisible en mode sombre.
- 📺 **Toutes les images d'une retransmission de finales** : barre de score sous six formes,
  et dans la même barre la dernière volée d'un archer et le récapitulatif du match — on passe de
  l'une à l'autre sans que la barre sorte, seul ce qui change se replie et se déroule, badges
  compris ; chaque forme existe aussi pour un seul archer. Sur la dernière flèche qui peut gagner
  le match, un message « 10 pour gagner » (ou « Marquer pour gagner ») calculé d'après le mode de
  l'épreuve (sets ou cumul, barrage compris) : au-dessus de la barre à droite (TV), au-dessus ou
  au-dessous de l'archer concerné sur le mini score, dans la ligne du titre (sur site), dans le
  panneau de l'archer à la place du badge vainqueur (plein écran). Présentation du
  match (sur site : une ligne par archer ou équipe avec son rang et son score de qualification,
  qui devient la barre de noms puis le score sans sortir), noms, biographies, statistiques (en bas à
  gauche sur la TV, comme les noms ; en carton sur l'affichage plein écran), titre de la compétition,
  programme (toute la journée ou entre deux heures),
  tableaux révélés tour par tour, classements (tous, ou seulement les premiers ; une liste longue
  tourne ses pages en commençant par la première, les lignes réparties pour éviter une dernière page
  à un ou deux noms, chaque page restant d'autant plus longtemps qu'elle a de lignes, une barre
  montrant le temps qui reste ; la taille du texte s'adapte à la place et au nombre de lignes par
  page), vent, météo,
  logos, clip, zone de sécurité et mire. Un clip peut passer sur une seule sortie, les autres
  gardant leurs images.
- 🥇 **Badges sur la ligne de l'archer**, dans toutes les formes du score et sur les trois sorties
  (au-dessus du nom sur le mini score en bas, au-dessous sur le mini score en haut) :
  « Vainqueur (non officiel) » sur le côté que l'opérateur désigne d'un bouton, en attendant la
  confirmation des scores ; « Vainqueur » dès qu'ianseo a le résultat confirmé ; « Score confirmé »
  pendant deux secondes quand le marqueur valide la volée (sauf quand un badge vainqueur est déjà
  là : c'est lui qui perd alors son « non officiel »). Chaque badge entre et sort en se déroulant.
- 📐 **Positions des éléments** : toutes les images principales d'une sortie à la fois, entourées et
  nommées (score, noms, présentation, titres, podium, météo…), pour que le réalisateur
  prépare ses cadrages avant l'événement. Chaque sortie montre les siennes.
- 🏅 **Cérémonie** : le titre en haut à droite pendant toute la cérémonie, les médaillés et les
  remettants en bas à droite, le nom de chaque médaillé en bas de l'image pendant qu'il monte
  (troisième, deuxième, premier), et les drapeaux levés ensemble ou un par un sur des mâts de
  hauteurs différentes. Les remettants se saisissent, ou se reprennent de ceux saisis sur la page
  des remises de prix d'ianseo, épreuve par épreuve. La colonne des médaillés est propre à la
  télévision : sur site et en plein écran, les médaillés sont toujours alignés. Sur site, les
  remettants se répartissent en lignes égales (4 = 2 + 2, 5 = 3 + 2) ; en plein écran, l'un sous
  l'autre.
- 🌦️ **Météo** : 17 symboles de ciel (soleil, pluie, orage, neige, brouillard, vent…) ou texte
  seul pour une salle, température en °C ou °F, et un vent saisi à la main, montré dans l'image de
  la météo quand l'anémomètre ne donne rien. L'image du vent, elle, ne montre que l'anémomètre.
  « Météo du lieu » remplit tout cela depuis le service gratuit Open-Meteo (open-meteo.com), qui
  reçoit la ville de la compétition (ou celle saisie) et ses coordonnées, rien d'autre ; cochée,
  la mise à jour automatique le relit tous les quarts d'heure tant que la régie est ouverte. Sans
  rien de saisi, la météo ne s'affiche pas. Avec des logos à l'écran, elle se place dessous.
- 🖼️ **Logos** : le logo de la compétition et autant de logos de partenaires que voulu, montrés
  l'un après l'autre (le logo de la compétition entre chaque partenaire), chacun avec sa durée.
  Une option les affiche automatiquement en permanence, sauf avec les drapeaux. Avec le programme,
  un classement ou un tableau, ils passent dans la barre du titre (au milieu sur la TV et en plein
  écran, à droite sur site) ; un titre long les pousse au lieu d'être caché.
- 🧑‍⚖️ **Arbitres** : les arbitres déclarés dans ianseo s'annoncent dans une seule image, plusieurs à
  la fois, chacun avec son poste (fonction, juge de ligne, juge de cible, directeur des tirs ou
  poste à vous), à droite de l'image. Les juges
  de ligne et de cible qu'ianseo connaît déjà pour un match sont repris ; une **rotation** se
  prépare à l'avance match par match et arrive avec le match. Un tableau plein écran liste les
  arbitres ou tous les officiels.
- 🎚️ **Stream Deck et boîtiers de boutons** : ce qui est dans l'aperçu s'enregistre comme bouton
  numéroté (barre de score affichée/retirée, noms, arbitres…), chacun avec un lien qu'appelle un
  Stream Deck (action « Site web », requête GET en arrière-plan), Bitfocus Companion ou tout
  appareil ; des liens fixes aussi (ENVOYER, inverser, retirer, drapeaux). Un bouton numéroté peut
  aussi inverser, envoyer ou vider au lieu d'afficher des images. Un bouton est un raccourci vers
  ses images pour le match choisi sur la régie au moment de l'appui, pas pour le match sur lequel
  il a été enregistré. Sur la page de régie, les touches
  1 à 9 et 0 appuient sur les boutons 1 à 10, pour un FreeDeck ou tout pavé qui envoie des touches.
- ✍️ **Texte libre** sur une ou plusieurs lignes ; une ligne écrite `Libellé | Texte` s'affiche en
  deux colonnes.
- 📱 **Formats des réseaux sociaux** : les mêmes images en 16:9 (TV), vertical 9:16, 4:5 et carré
  1:1, chacune mise en page pour son cadre — pas un recadrage de l'image TV. Sur la sortie TV, des
  **repères de recadrage** montrent ce que garde une découpe verticale, et les mises en page
  verticales gardent leurs textes hors des zones que les applications de téléphone couvrent de
  leurs boutons.
- 🎨 **Apparence** : couleurs, police, tailles, marges, animation, logos et vos propres fichiers de
  police, réglés sur la page de réglages avec un exemple en direct, dans chaque format. Quand la
  barre de score change de forme, seul ce qui change s'enroule puis se déroule, la case des sets
  glissant par-dessus ; les noms ne bougent pas.
- 🧰 **Page de configuration du PC vidéo**, pour tout organisateur, d'une finale nationale à une
  compétition de club : un onglet par système (CasparCG, OBS, un navigateur pour l'affichage plein écran,
  vMix, Stream Deck et Companion), les étapes pour Windows, macOS et Linux avec les liens des
  téléchargements officiels, les liens de la compétition prêts à coller, et les droits ianseo
  nécessaires à chaque ordinateur.
- 📡 **Prêt pour CasparCG** : un `casparcg.config` se télécharge depuis la page de configuration — un
  canal par sortie : incrustation TV et incrustation sur site chacune sur des sorties de carte
  DeckLink avec remplissage et découpe, l'affichage plein écran sur un moniteur, ou des fenêtres
  d'essai. CasparCG ouvre alors les images tout seul au démarrage.
- 💨 **Vent et chronométrage** reçus par les notifications du cœur (aucun service en plus), une
  case chacun dans le cadre « Connecteurs » des réglages. Sans chrono branché, le score s'affiche
  sans minuteur. L'administrateur peut les interdire sur tout le serveur (options du module) : les
  récepteurs d'ianseo acceptent une mesure pour n'importe quelle compétition, d'après son seul
  code — à désactiver sur un serveur partagé entre plusieurs organisateurs.
- 🔗 **Partage entre les compétitions** (options du module, administrateur) : biographies et
  statistiques des archers (retrouvés par leur licence) et des équipes (par le code du club et le
  numéro d'équipe), textes enregistrés, fichiers (stockés une seule fois), connecteurs et apparence
  peuvent être saisis une fois pour toutes les compétitions du serveur. Chaque compétition peut
  garder sa propre version (case « Propre à cette compétition »). Désactivé par défaut.
- 📌 **Sorties fixes** (options du module, administrateur) : des liens qui ne changent pas d'une
  compétition à l'autre, pour une seule configuration de CasparCG, d'OBS ou du Stream Deck. Ils
  montrent la compétition que l'opérateur met sur les sorties fixes depuis la régie. Désactivé par
  défaut.

### Enregistrer pour les réseaux sociaux

Une retransmission est en général enregistrée pour la TV puis redécoupée pour les réseaux sociaux.
Deux habitudes épargnent ce travail :

- enregistrer l'**image caméra propre** (sans habillage) à côté du programme : la découpe verticale
  se fait alors dans l'image caméra, et l'habillage vertical se pose dessus, au lieu de couper à
  travers un habillage TV placé pour une image large ;
- pour une retransmission faite directement pour les réseaux, ouvrir la page de sortie verticale
  (`f=9x16`) comme source navigateur sur une scène verticale d'OBS.

### Léger pour le serveur

Les pages de sortie se chargent une fois et ne se rechargent jamais : elles demandent des nouvelles
à ianseo environ une fois par seconde et reçoivent quelques octets quand rien n'a changé (une
empreinte de ce qui est à l'antenne et des données affichées). Quand quelque chose change, seules
les données des images à l'antenne sont envoyées. Le match en cours est trouvé par une seule
requête triée : le même match reste à l'antenne quand plusieurs sont en cours.

## Accès

- Régie, réglages et configuration : le droit de gérer les sorties de la compétition ouverte
  (`AclOutput`, lecture-écriture). Avec les droits par adresse (*Compétition > Protection Ianseo >
  Conditions d'accès au réseau*), la ligne de l'ordinateur de la régie doit avoir la colonne
  **Sorties** en accès complet. Avec des comptes utilisateurs, c'est le compte de l'opérateur qui
  doit avoir ce droit.
- Pages de sortie (CasparCG, OBS, navigateur) : **lien secret, sans compte ianseo**, pour qu'un
  ordinateur vidéo n'ait jamais à se connecter, ni à figurer dans les droits par adresse. Le lien
  se renouvelle sur la page de réglages.
- Liens des boutons (Stream Deck, Companion) : **un autre lien secret**, distinct de celui des
  sorties — un lien de sortie tapé dans CasparCG ou OBS ne peut jamais changer ce qui est à
  l'antenne. Il se renouvelle depuis l'onglet Boutons.
- Options du module (partage entre compétitions, sorties fixes, appareils de mesure), mise à jour
  et désinstallation :
  administrateur. Ces options valent pour toutes les compétitions du serveur : sur un serveur où
  plusieurs organisateurs travaillent chacun sur sa compétition, les laisser désactivées.

## Base de données

Trois tables propres au module, créées à l'ouverture d'une de ses pages :

| Table | Contenu |
|---|---|
| `GfxSetup` | une ligne par compétition : clés secrètes des pages de sortie et des liens de boutons, ce qui est à l'antenne, apparence, textes, boutons et rotation des arbitres enregistrés, derniers vent et chronométrage |
| `GfxSeen` | quand chaque page de sortie a demandé des nouvelles pour la dernière fois, pour montrer à l'opérateur quelles sorties sont branchées |
| `GfxShared` | les options du module et ce que les compétitions partagent (vide tant que rien n'est activé) |

Le module **lit** les tables d'ianseo (compétition, matchs, archers, équipes, officiels, programme,
classements par les classes `Rank` du cœur). Il **n'écrit dans aucune table d'ianseo** : une
rotation d'arbitres préparée dans le module reste dans le module.

Les logos, polices et clips envoyés depuis la page de réglages sont rangés dans le dossier `media/`
du module, un sous-dossier par compétition (`media/shared/` pour les fichiers partagés) ; ils sont
supprimés avec le module.

## Installation, mise à jour, désinstallation

Voir le [README général](../README_FR.md). En bref : copier les dossiers `GFX/` et
`_shared/` dans `Modules/Custom/` (ou lancer `install.sh` / `install.ps1`). Mises à jour et
désinstallation depuis ianseo : menu **Modules → Habillage vidéo → Mise à jour module**.

Le matériel côté vidéo (exemples de configuration CasparCG, guides pas à pas pour l'ordinateur
vidéo) vit dans un kit séparé, [gfx-kit](https://github.com/Steph-Krs/gfx-kit), qui n'est pas un module ianseo.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `UPDATE` | `GfxSetup` | `lib/jack.php:42` | — |
| `DELETE FROM` | `GfxShared` | `lib/shared.php:110` | — |
| `REPLACE INTO` | `GfxShared` | `lib/shared.php:112` | — |
| `UPDATE` | `GfxSetup` | `lib/shared.php:122` | — |
| `INSERT IGNORE INTO` | `GfxSetup` | `lib/store.php:268` | — |
| `UPDATE` | `GfxSetup` | `lib/store.php:327` | — |
| `REPLACE INTO` | `GfxSeen` | `lib/store.php:347` | — |

<!-- END DATABASE WRITES -->
