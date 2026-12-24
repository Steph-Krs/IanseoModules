# Niveaux d'affichage

Module pour [I@nseo](https://www.ianseo.net/), le logiciel de gestion de compétitions de tir à l'arc.

Le menu de ianseo, limité à ce dont chacun a besoin : **novice**, **intermédiaire** ou **expert**.

## Fonctionnalités

- **Trois niveaux**, choisis en un clic dans **Modules → Affichage : …** :

  | Niveau | Le menu montre |
  |---|---|
  | Novice | uniquement l'indispensable pour le déroulement d'une compétition, de sa création aux résultats |
  | Intermédiaire | l'indispensable et les fonctions les plus courantes : tirage au sort des cibles, badges, récompenses, speaker, écrans TV… |
  | Expert | tout le menu de ianseo, comme sans ce module |

- **Des niveaux personnalisables** (**Modules → Affichage : … → Personnaliser les niveaux…**) :
  l'administrateur choisit, page par page, le premier niveau qui l'a dans son menu, pour toute
  l'installation. Les pages des autres modules sont aussi dans la liste. Les pages modifiées sont
  signalées, et un bouton revient aux niveaux d'origine. Expert n'a aucun réglage : c'est toujours
  tout le menu de ianseo.
- **La compétition étape par étape** (**Étape par étape…**, dans le menu Compétition aux niveaux
  novice et intermédiaire, et dans **Modules → Affichage : …** pour tous) : préparer, inscrire les
  archers, les placer sur les cibles, préparer les duels, marquer, poules et phases finales quand la
  compétition en a, publier. Chaque étape dit ce qui est fait et ce qui reste, d'après la compétition
  elle-même, et mène aux pages de ianseo utiles. Ce que ianseo ne peut pas savoir seul a une case à
  cocher : inscriptions terminées, marque prête, résultats publiés, et « Sans duel », qui replie
  l'étape et retire les phases finales.
- **Rien n'est hors de portée** : la même page liste ce que le niveau retire du menu, avec les liens.
  Une entrée que ianseo signale parce qu'elle attend l'organisateur (barrages à régler, inscriptions
  à vérifier) n'est jamais masquée.
- **Le menu suit la compétition** : un novice ne voit les phases finales, les poules ou la marque au
  téléphone que si la compétition s'en sert.

Après l'installation, rien ne change tant que personne n'a choisi de niveau.

### À qui s'applique le niveau

- **Poste local, sans comptes** : à tous les utilisateurs de cet ianseo, pour toutes les
  compétitions.
- **Serveur avec des comptes** (module AUTH) : chaque utilisateur a son niveau, retrouvé sur
  n'importe quel ordinateur ou navigateur. L'administrateur règle le niveau de ceux qui n'ont pas
  choisi. Les bénévoles gardent le menu que leur organisateur leur a donné.

### Ce que le module ne fait pas

Seul le menu change. Les droits d'accès restent ceux de ianseo, les pages ne sont pas modifiées, et
une page retirée du menu s'ouvre toujours depuis un lien. Les menus ajoutés par d'autres modules sont
laissés tels quels, sauf si l'administrateur change le niveau d'une de leurs pages. Aucun fichier du cœur de ianseo n'est modifié.

## Accès

- Choisir un niveau : chaque utilisateur pour son compte ; sans comptes, toute personne qui a tous
  les droits sur cet ianseo.
- Cocher une étape : toute personne qui peut modifier la compétition ouverte.
- Personnalisation des niveaux, niveau du serveur, mise à jour et désinstallation : administrateur.

## Base de données

Deux tables, créées à l'ouverture d'une page du module : `BeginnerLevels`, le niveau de chaque compte et
celui de toute l'installation, et `BeginnerPages`, les pages dont l'administrateur a changé le niveau.
Les étapes cochées sont gardées avec la compétition, dans les réglages de modules du cœur
(`ModulesParameters`) : elles sont copiées, exportées et supprimées avec elle. Le module ne fait que
lire les autres tables de ianseo.

## Installation, mise à jour, désinstallation

Voir le [README principal](../README_FR.md). En bref : copier les dossiers `BEGINNER/` et
`_shared/` dans `Modules/Custom/` (ou lancer `install.sh` / `install.ps1`). Mise à jour et
désinstallation depuis ianseo : menu **Modules → Affichage : … → Mise à jour module**.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `BeginnerLevels` | `set.php:24` | — |
| `DELETE FROM` | `BeginnerPages` | `settings.php:22` | — |
| `DELETE FROM` | `BeginnerPages` | `settings.php:34` | — |
| `INSERT INTO` | `BeginnerPages` | `settings.php:36` | — |

<!-- END DATABASE WRITES -->
