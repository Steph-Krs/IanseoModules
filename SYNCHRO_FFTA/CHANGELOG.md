# SYNCHRO_FFTA — historique des versions

Une entrée par version publiée, la plus récente en haut. Les notes de `version.json` ne gardent que la série en cours.

## 0.12.2 — 2026-12-30

Création d'une compétition 3D : 24 pelotons sont proposés par départ, et 48 avec les pelotons bis. Le tableau donnait 21
et 42, qui sont les valeurs du Tir Nature.

## 0.12.1 — 2026-12-27

Synchronisation des licenciés (page des tables de correspondance d'ianseo) :

- le fichier reçu est **vérifié avant de remplacer la liste** : vide, illisible ou plus court de plus de 10 %, il est refusé
  et la liste en place reste. Jusqu'ici, elle était effacée avant toute vérification. Un bouton permet de charger quand
  même un fichier plus court, au début d'une saison par exemple ;
- le remplacement se fait en une fois : pendant l'import, l'ancienne liste reste utilisable, et une coupure la laisse
  en place ;
- le fichier de travail n'est plus écrit dans un dossier du site ;
- sur un serveur à plusieurs comptes, elle est réservée à l'administrateur, comme la page qui la propose.

Création d'une compétition : un code qui contient autre chose que des lettres sans accent, des chiffres, un point ou un
tiret est refusé avec la bonne raison.

## 0.12.0 — 2026-12-26

Création d'une compétition, saisie par téléphone :

- **ISK Pro** est proposé quand l'administrateur du serveur l'a ouvert (module AUTH 1.31.0, page
  « Modules activés »). ISK Live reste écarté sur un serveur partagé ;
- comme pour ISK Lite, l'adresse du serveur et le code de sécurité, tiré au hasard, sont remplis
  sans être affichés ;
- le **numéro de licence** peut rester vide : la compétition est créée en Pro et le numéro s'indique
  plus tard sur la page de la compétition. Jusqu'ici, elle était créée en Lite sans le dire ;
- « Utilisation d'appareils personnels » est expliqué : ce que changent Oui et Non.

## 0.11.2 — 2026-12-25

Création d'une compétition :

- le **dossard par défaut** est de nouveau appliqué avec un ianseo à jour (rev 127 et suivantes),
  qui a déplacé son import de badges ; les versions antérieures fonctionnent comme avant ;
- une fois la compétition prête, le module laisse les autres modules installés la compléter : un
  fichier `after-create.php` à la racine d'un module est appelé s'il existe. Le module AUTH (1.30.0)
  s'en sert pour donner au dossard la couleur de l'invitation.

## 0.11.1 — 2026-12-10

L'entrée « Mise à jour module » du menu Modules n'apparaît que si cette page peut fonctionner :
elle s'efface quand un catalogue de modules installé tient le module à jour (et revient dès qu'il
ne s'en occupe plus), ou quand la bibliothèque commune de mise à jour est absente ; la page
renvoie alors vers ce catalogue, ou vers l'accueil du module. Sans cette entrée, le module n'a plus
de menu dans Modules (ses entrées du menu Compétition ne changent pas).

## 0.11.0 — 2026-12-04

- La connexion à l’extranet est conservée entre deux créations de compétition. Ouvrir une compétition — ce que fait la fin d’une création — vidait la session ianseo (le cœur ne garde que l’identité du compte) et obligeait à se reconnecter à chaque création. Le cookie de connexion porte désormais le nom de la session, qui ne change pas : il est retrouvé après l’ouverture d’une compétition et republié pour les autres modules.
- Création depuis le calendrier : une « Epreuve 1440 » est proposée en type 1440, et une épreuve de campagne « (12 connues + 12 inconnues) X2 » en campagne 2 × 24 cibles, toutes deux avec les règles internationales de ianseo (les règles françaises n’ont pas ces types). Les compétitions déjà créées ne sont pas modifiées.
- Pages du module traduites en français, anglais, espagnol, allemand et italien, d’après la langue choisie dans ianseo. Le programme de la compétition (ouverture du greffe, inspection du matériel, entraînement) reste écrit en français : c’est le programme fédéral, et d’autres modules en lisent les libellés.
- Changement de rôle sur l’extranet : le bouton du formulaire est lu sur la page de l’extranet au lieu d’être écrit dans le module.

## 0.10.8 — 2026-11-23

Création depuis le calendrier de l’extranet : après un changement de rôle extranet (choisi dans la barre, ou aligné automatiquement sur la vue du module AUTH), la recherche pouvait ne renvoyer aucune épreuve. Le formulaire du calendrier lu sous l’ancien rôle était renvoyé avec le nouveau niveau ; il est désormais relu après chaque changement de rôle.

## 0.10.7 — 2026-11-19

Connexion sans le module AUTH (installation locale) : un compte de l’Espace Dirigeant protégé par la double authentification ne pouvait plus entrer dans l’extranet (message « Session Espace Dirigeant expirée — reconnecte-toi »). Le code à 6 chiffres est désormais envoyé à la page de double authentification de l’Espace Dirigeant ; sans code, ou avec un code refusé, la page le dit au lieu de prétendre la session expirée.

## 0.10.6 — 2026-11-16

Page des crédits ajoutée (auteurs et contact du module). Les images par défaut d’une nouvelle compétition peuvent être fournies par un autre module.

## 0.10.5 — 2026-11-13

L extranet FFTA n a plus de formulaire de connexion (on y entre desormais depuis l Espace Dirigeant ou l Espace Licencie) : la creation par le calendrier et le depot des resultats ne pouvaient plus s y connecter. L extranet s ouvre maintenant depuis l Espace Dirigeant - session ouverte par la connexion a ianseo quand le module AUTH est present, sinon formulaire de connexion du module, code de double authentification compris (ajoute au formulaire du depot) - et se rouvre de lui-meme quand sa session expire, tant que celle de l Espace Dirigeant est valide. Une session extranet expiree est de nouveau reconnue comme telle. Connexion par le formulaire avec le module AUTH : le cookie de l Espace Dirigeant est desormais bien conserve (il etait copie vide).

## 0.10.4 — 2026-10-10

Menu Competition : 'Depot resultats extranet FFTA' n'est plus cache dans le sous-menu Exports ; c'est une entree du menu Competition, placee juste sous Exports (meme droit).

## 0.10.3 — 2026-10-10

Menu Competition : quand l entree Nouveau de ianseo est masquee (par exemple par l option du module AUTH qui reserve la creation a l extranet), Creer une competition depuis l extranet FFTA prend sa place en tete du sous-menu au lieu de finir la liste.

## 0.10.2 — 2026-10-09

Creation d'une competition Beursault : le type Beursault est de nouveau propose et selectionne (seule la sous-regle l'etait). La liste des types lue dans les regles francaises de ianseo perdait le Beursault depuis qu'un type y est mis en commentaire au milieu de la liste. Si un type propose n'existe pas sur le serveur, la page le dit au lieu de laisser le champ vide. Table FftaEvents : FeDuels peut desormais rester vide (NULL) quand l'extranet n'a rien dit des duels, au lieu de valoir 0 et de se lire comme 'sans duel' ; 0 n'est ecrit que sur un 'Duel : Non' du detail de l'epreuve. Migration automatique a l'ouverture de la page de creation.

## 0.10.1 — 2026-10-09

Creation : le lieu precis de l'epreuve (adresse et coordonnees GPS) est maintenant lu sur l'extranet. Le detail d'une epreuve se charge avec le lien exact du calendrier (parametre Type=NOTURL), comme le fait la page de l'extranet ; sans lui, l'extranet repondait par une erreur serveur et aucun lieu n'etait propose. Une erreur de l'extranet est desormais affichee telle quelle.

## 0.10.0 — 2026-10-09

Creation d'une competition depuis le calendrier de l'extranet, qui respecte la periode demandee (la page d'integration elargit toute recherche au jour meme et n'affiche plus rien quand les epreuves sont trop nombreuses) : filtre par discipline et formule, epreuves avec duels signalees, lieu precis pre-rempli avec son adresse et ses coordonnees GPS (gardees seulement si le lieu propose n'est pas modifie). Nouvelle table FftaEvents : le calendrier lu sur l'extranet, reutilisable par les autres modules (aucune coordonnee de contact enregistree). Pour chaque depart : heure d'ouverture du greffe obligatoire ; inspection du materiel pendant l'entrainement (par defaut) ou a son heure ; entrainement compris dans le depart ou a son heure (entrainement natif ianseo) ; le tout reporte dans le programme ; case 'parcours repique' a partir du 2e depart en Campagne, 3D et Nature ('Parcours identique' / 'Parcours repiquete' dans le commentaire du depart) ; case 'temps de tir international' en TAE. Une epreuve deja creee sur le serveur est signalee des sa selection et n'est plus recreee (fin de l'erreur 'Duplicate entry'). Echanges avec les sites FFTA : un seul client pour la creation, le depot et la synchro des licencies (le depot reprend les sessions communes), requetes espacees, reponses recentes reutilisees, pause affichee avec un compte a rebours quand le site demande de ralentir, message explicite quand il refuse l'acces (page anti-robot, captcha) au lieu de 'identifiants refuses' ou d'une liste vide.

## 0.9.19 — 2026-09-27

Suppression du BOM UTF-8 en tete de quatre fichiers (ExtranetClient.php, ajax.php, ajax-create.php, licences-sync.php). Ces trois octets partent avant la balise ouvrante : devant une reponse JSON, JSON.parse echoue et l'appelant bascule sur son repli sans rien signaler, si bien que la fonction ne marche jamais alors que rien ne parait casse.

## 0.9.18 — 2026-08-30

Départs : remplacement des 3 champs globaux (nb départs/cibles/rythme partagés) par une table éditable, un départ = une ligne (pelotons autorisés, archers/cible, jour, heure, durée, entraînement inclus, suppression). Bornes et valeurs par défaut pilotées par la famille de discipline (TAE/18m/Campagne/3D/Beursault — Para inclus via son ToType), nouvelle section §5 dans MAPPING_TYPES_COMPETITION.md (3 tableaux, complétables plus tard comme le §3) lue par 4 nouvelles fonctions de mapping.php. Le planning d'un départ (jour, heure, durée) et le commentaire « Entraînement suivi des qualifications » sont écrits sur la PREMIÈRE DISTANCE du départ (DistanceInformation : DiDay/DiStart/DiDuration/DiOptions), via les fonctions natives du planning (Scheduler/LibScheduler.php) — c'est là que le Scheduler, l'affichage terrain et BOOKING les lisent. SesName reste libre pour le nom du départ. Le commentaire reprend la forme réellement saisie par les organisateurs : « Entraînement (3 volées) suivi des qualifications en rythme ABC » — le nombre de volées est demandé par un champ qui n'apparaît que si la case est cochée, et le libellé du rythme vient du §5.D du fichier de correspondance (AB / ABC / AB-CD / AB-CD-E / AB-CD-EF, et A-B-C-D-E propre au Beursault). Correctifs : (1) pelotons autorisés et archers/cible ne sont grisés que lorsque la valeur est réellement imposée (bascule 2 valeurs, ou Beursault fixe) — sinon champ normal, modifiable au clavier comme la durée, en plus des boutons +/- ; (2) mise en page sans aucun défilement horizontal : les 2 colonnes s'empilent d'elles-mêmes quand elles ne tiennent plus côte à côte (min-width en min(), donc jamais de débordement), et sous 760px chaque départ devient une fiche libellé/valeur ; (3) dates de recherche du calendrier extranet par défaut = aujourd'hui → J+21 ; (4) tous les champs d'un départ (cibles, archers/cible, jour, heure, durée) sont obligatoires — required côté formulaire + contrôle serveur AVANT l'INSERT (échouer après créerait une compétition à moitié configurée) ; (5) sur serveur fédéral (USERAUTH), les champs ISK URL/code/QR-code restent préremplis et soumis mais ne sont plus affichés (construction native inchangée). Les titres de colonnes de la table des départs suivent la discipline (« Cibles autorisées » / « Archers / cible » pour TAE et 18m, « Pelotons autorisés » / « Archers / peloton » pour Campagne, Nature, 3D et Beursault), libellés lus dans le §5.B du fichier de correspondance. CORRECTIF DE DÉPLOIEMENT : les images par défaut assets/ToLeft, ToRight et ToBottom sont désormais dans files[] — elles n'étaient jamais synchronisées sur les serveurs malgré leur présence sur le dépôt. Les images par défaut se changent sur le dépôt (elles sont livrées à tous les serveurs), et un serveur qui veut les siennes dépose un fichier suffixé -local (ex. assets/ToRight-local.png) : prioritaire, jamais écrasé par une mise à jour. .jpg, .jpeg et .png acceptés indifféremment. Documenté dans README_SYNCHRO_FFTA.md. Non testé de bout en bout (pas d'accès à un compte extranet réel dans cette session).

## 0.9.16 — 2026-08-30

Départs : remplacement des 3 champs globaux (nb départs/cibles/rythme partagés) par une table éditable, un départ = une ligne (pelotons autorisés, archers/cible, jour, heure, durée, entraînement inclus, suppression). Bornes et valeurs par défaut pilotées par la famille de discipline (TAE/18m/Campagne/3D/Beursault — Para inclus via son ToType), nouvelle section §5 dans MAPPING_TYPES_COMPETITION.md (3 tableaux, complétables plus tard comme le §3) lue par 4 nouvelles fonctions de mapping.php. Le planning d'un départ (jour, heure, durée) et le commentaire « Entraînement suivi des qualifications » sont écrits sur la PREMIÈRE DISTANCE du départ (DistanceInformation : DiDay/DiStart/DiDuration/DiOptions), via les fonctions natives du planning (Scheduler/LibScheduler.php) — c'est là que le Scheduler, l'affichage terrain et BOOKING les lisent. SesName reste libre pour le nom du départ. Le commentaire reprend la forme réellement saisie par les organisateurs : « Entraînement (3 volées) suivi des qualifications en rythme ABC » — le nombre de volées est demandé par un champ qui n'apparaît que si la case est cochée, et le libellé du rythme vient du §5.D du fichier de correspondance (AB / ABC / AB-CD / AB-CD-E / AB-CD-EF, et A-B-C-D-E propre au Beursault). Correctifs : (1) pelotons autorisés et archers/cible ne sont grisés que lorsque la valeur est réellement imposée (bascule 2 valeurs, ou Beursault fixe) — sinon champ normal, modifiable au clavier comme la durée, en plus des boutons +/- ; (2) mise en page sans aucun défilement horizontal : les 2 colonnes s'empilent d'elles-mêmes quand elles ne tiennent plus côte à côte (min-width en min(), donc jamais de débordement), et sous 760px chaque départ devient une fiche libellé/valeur ; (3) dates de recherche du calendrier extranet par défaut = aujourd'hui → J+21 ; (4) tous les champs d'un départ (cibles, archers/cible, jour, heure, durée) sont obligatoires — required côté formulaire + contrôle serveur AVANT l'INSERT (échouer après créerait une compétition à moitié configurée) ; (5) sur serveur fédéral (USERAUTH), les champs ISK URL/code/QR-code restent préremplis et soumis mais ne sont plus affichés (construction native inchangée). Non testé de bout en bout (pas d'accès à un compte extranet réel dans cette session).

## 0.9.10 — 2026-08-29

Préremplissage à la création : les images par défaut (ToLeft/ToRight/ToBottom, assets/) sont maintenant cherchées par nom quelle que soit leur extension, et EXCLUES de la synchronisation (comme module.json) pour qu'un administrateur puisse les remplacer sur son serveur sans qu'une mise à jour du module ne les écrase. Si l'appel au logo du club (extranet) échoue, repli sur assets/ToRight.*. Ajout du footer ToImgB (assets/ToBottom.*), prérempli comme ToImgL. Testé fonctionnel (retour utilisateur).

## 0.9.2 — 2026-07-22

Champ Lieu précis (ToWhere) rendu obligatoire à la création — évite qu'une compétition se retrouve sans lieu (inaccessible aux utilisateurs). Le repli serveur qui reprenait la Ville si vide reste en place en filet de sécurité. Si le module BOOKING (inscriptions en ligne) est présent et actif, la création redirige vers sa page de mise en ligne au lieu de la saisie des participants, et le bouton de création s'adapte en conséquence (« Créer et mettre en ligne »).

## 0.9.0 — 2026-07-22

Ville de la compétition placée dans « Ville » (ToVenue) et non « Lieu » (ToWhere) : c'est ToVenue que l'export FFTA lit pour « lieu du concours » du TXT (sinon lieu vide). Affichage/rapprochement du dépôt utilisent ToVenue puis ToWhere en repli. Dépôt TXT basculé sur l'extranet de PRODUCTION (fonctionnement validé). Dépôt TXT : le nom de fichier envoyé à l'extranet est celui produit par l'export (A+Discipline+Agrément.txt, lu dans Content-Disposition) — l'extranet vérifie ce format. Valides = export 'S', para = 'SP' ; « Championnat de France » (N) jamais utilisé (retiré du module). Gestion Valide+Para (2 dépôts selon où sont les archers), message si épreuve para non déclarée au calendrier. Rapport KO : détail des erreurs déplié directement (bouton JS « Détail » de l'extranet retiré), KO mis en évidence en rouge avec avertissement (risque de pénaliser des archers). Comptage des archers limité aux divisions DivAthlete='1'. Création de compétition basculée sur l'extranet de PRODUCTION (lecture seule du calendrier) ; le dépôt TXT reste sur la préproduction. Absence de connexion Internet détectée et annoncée explicitement (DNS/connexion/timeout/TLS) sur toutes les étapes réseau — message distinct d'un problème d'identifiants ou d'un calendrier vide ; le cookie de session n'est plus détruit lors d'une coupure réseau. Correction JSON tronqué : toute sortie parasite (warning/notice) avant le JSON faussait le Content-Length posé par JsonOut et le navigateur coupait la réponse — les endpoints AJAX bufférisent dès la première ligne et vident avant d'émettre. UX : écran « Vérification de la session… » pendant le contrôle du cookie, au lieu d'afficher le formulaire de connexion par défaut. Indicateur de chargement animé (3 points qui rebondissent, repli en fondu si « animation réduite ») sur tous les messages d'attente (vérification, recherche, chargement d'épreuve, dépôt, synchro licenciés).

## 0.8.3 — 2026-07-22

Dépôt TXT : le nom de fichier envoyé à l'extranet est celui produit par l'export (A+Discipline+Agrément.txt, lu dans Content-Disposition) — l'extranet vérifie ce format. Valides = export 'S', para = 'SP' ; « Championnat de France » (N) jamais utilisé (retiré du module). Gestion Valide+Para (2 dépôts selon où sont les archers), message si épreuve para non déclarée au calendrier. Rapport KO : détail des erreurs déplié directement (bouton JS « Détail » de l'extranet retiré), KO mis en évidence en rouge avec avertissement (risque de pénaliser des archers). Comptage des archers limité aux divisions DivAthlete='1'. Création de compétition basculée sur l'extranet de PRODUCTION (lecture seule du calendrier) ; le dépôt TXT reste sur la préproduction. Absence de connexion Internet détectée et annoncée explicitement (DNS/connexion/timeout/TLS) sur toutes les étapes réseau — message distinct d'un problème d'identifiants ou d'un calendrier vide ; le cookie de session n'est plus détruit lors d'une coupure réseau. Correction JSON tronqué : toute sortie parasite (warning/notice) avant le JSON faussait le Content-Length posé par JsonOut et le navigateur coupait la réponse — les endpoints AJAX bufférisent dès la première ligne et vident avant d'émettre. UX : écran « Vérification de la session… » pendant le contrôle du cookie, au lieu d'afficher le formulaire de connexion par défaut. Indicateur de chargement animé (3 points qui rebondissent, repli en fondu si « animation réduite ») sur tous les messages d'attente (vérification, recherche, chargement d'épreuve, dépôt, synchro licenciés).

## 0.6.3 — 2026-07-21

README au format commun ajouté au manifeste.

## 0.6.2 — 2026-07-21

Page de mise à jour mutualisée (rendu commun _shared/update-ui.php) : comportement et présentation identiques à tous les modules. La mise à jour synchronise aussi la bibliothèque commune _shared. Nouveau bloc replié « Autres modules du dépôt » pour lister et installer les autres modules depuis ianseo. Le module ne crée aucune table : la désinstallation ne perd aucune donnée.

## 0.6.1 — 2026-07-18

Entrée « Synchro FFTA › Mise à jour module » ajoutée au menu Modules : la page de mise à jour existait mais n'était atteignable que par URL directe, faute d'entrée de menu. Désinstallation depuis cette page : zone repliée « Désinstaller le module » menant au désinstallateur commun (_shared/uninstall.php), qui archive le module en ZIP avant de supprimer ses fichiers. Le module ne crée aucune table : aucune donnée n'est perdue. Sécurité : la page de mise à jour exigeait seulement AclRoot, insuffisant avec un module de comptes (tout organisateur connecté y accédait) — elle exige désormais aussi la vue Administrateur serveur.
