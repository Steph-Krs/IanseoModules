<?php
/**
 * French strings of the TXT check. Keys missing here fall back to the English
 * file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'Contrôle du TXT';
$lang['MenuCheck'] = 'Vérifier le fichier TXT FFTA';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'Contrôle du TXT — Mise à jour du module';
$lang['BackToCheck'] = 'Retour au contrôle du TXT';

// Page
$lang['PageTitle'] = 'Contrôle du fichier de résultats FFTA (TXT)';
$lang['NotFrench'] = 'Le fichier de résultats FFTA n\'existe que pour les compétitions aux règles françaises.';
$lang['LevelLabel'] = 'Fichier';
$lang['LevelS'] = 'Sélectif';
$lang['LevelSP'] = 'Sélectif Para';
$lang['LevelN'] = 'Championnat de France';
$lang['FileName'] = 'Nom du fichier';
$lang['ArcherLines'] = 'Lignes d\'archers';
$lang['Verdict'] = 'Résultat';
$lang['VerdictOk'] = 'Rien ne bloque le dépôt';
$lang['VerdictErrors'] = '{$a} problème(s) bloquant(s)';
$lang['VerdictWarnings'] = 'Rien de bloquant, {$a} point(s) à vérifier';
$lang['Counts'] = '{$a[e]} bloquant(s), {$a[w]} à vérifier, {$a[i]} information(s)';
$lang['ReadOnlyNote'] = 'Le fichier est produit par l\'export FFTA d\'ianseo, exactement tel qu\'il serait envoyé, puis relu. Cette page ne modifie rien : chaque problème indique l\'écran d\'ianseo où le corriger ; relancez le contrôle ensuite. L\'extranet fait ses propres contrôles au moment du dépôt.';
$lang['Sev_error'] = 'Bloquant';
$lang['Sev_warning'] = 'À vérifier';
$lang['Sev_info'] = 'Information';
$lang['HowToFix'] = 'Comment corriger :';
$lang['OpenScreen'] = 'Ouvrir « {$a} »';
$lang['LineN'] = 'ligne {$a}';
$lang['SessionTarget'] = 'départ {$a[s]}, cible {$a[t]}';
$lang['HeadLine'] = 'Ligne';
$lang['HeadArcher'] = 'Archer';
$lang['HeadPlace'] = 'Départ';
$lang['HeadDetail'] = 'Détail';
$lang['ColumnN'] = 'colonne {$a[n]} ({$a[name]})';
$lang['DetailGeneric'] = '{$a[column]} : « {$a[value]} »';

// Columns, as the federation's description names them
$lang['ColDiscipline'] = 'discipline';
$lang['ColLevel'] = 'niveau compétition';
$lang['ColType'] = 'type chpt';
$lang['ColLicence'] = 'n° licence';
$lang['ColFamilyName'] = 'nom';
$lang['ColGivenName'] = 'prénom';
$lang['ColCategory'] = 'catégorie';
$lang['ColClass'] = 'cat surclassement';
$lang['ColSex'] = 'sexe';
$lang['ColWeapon'] = 'arme';
$lang['ColRating'] = 'niveau';
$lang['ColClubName'] = 'nom club tireur';
$lang['ColClubCode'] = 'n° affiliation club tireur';
$lang['ColScore'] = 'score';
$lang['ColGolds'] = 'paille';
$lang['ColTens'] = 'dix';
$lang['ColNines'] = 'neuf';
$lang['ColDistance'] = 'distance';
$lang['ColFace'] = 'blason';
$lang['ColDate'] = 'date concours';
$lang['ColVenue'] = 'lieu du concours';
$lang['ColQualRank'] = 'place qualif.';
$lang['ColDist1'] = 'score 1re dist.';
$lang['ColDist2'] = 'score 2e dist.';
$lang['ColDist3'] = 'score 3e dist.';
$lang['ColDist4'] = 'score 4e dist.';
$lang['ColMatchScore'] = 'score {$a}';
$lang['ColMatchTie'] = 'flèche de départage {$a}';
$lang['ColMatchOpponent'] = 'n° lic adversaire {$a}';
$lang['ColFinalRank'] = 'place définitive';
$lang['ColOfficial'] = 'catégorie officielle';
$lang['ColWeaponUsed'] = 'arme utilisée';
$lang['ColShotNumber'] = 'numéro de tir';
$lang['ColSession'] = 'n° de départ';
$lang['Phase32'] = '1/32e';
$lang['Phase16'] = '1/16e';
$lang['Phase8'] = '1/8e';
$lang['Phase4'] = '1/4';
$lang['Phase2'] = '1/2';
$lang['PhaseB'] = 'petite finale';
$lang['PhaseG'] = 'finale';

// The file itself
$lang['Title_GEN_FAILED'] = 'L\'export FFTA d\'ianseo n\'a pas produit le fichier';
$lang['Fix_GEN_FAILED'] = 'Ouvrez l\'export FFTA avec le même type de fichier : sa page indique ce qui manque (souvent, aucun archer n\'a encore de score).';
$lang['Title_GEN_NO_ARCHER'] = 'Le fichier ne contient aucun archer';
$lang['Fix_GEN_NO_ARCHER'] = 'Saisissez les scores, et vérifiez le type de fichier choisi (valides ou para).';
$lang['Title_FILE_NAME'] = 'Nom de fichier refusé par l\'extranet';
$lang['Detail_FILE_NAME'] = 'Fichier « {$a[value]} » : « {$a[f_commitee]} » contient « {$a[commitee]} », pas un numéro d\'affiliation à 7 chiffres.';
$lang['Fix_FILE_NAME'] = 'Dans les informations de la compétition, inscrivez dans « {$a[f_commitee]} » le numéro d\'affiliation du club organisateur (7 chiffres, par exemple 0835123) : le nom du fichier en est tiré.';
$lang['Title_FILE_EOL'] = 'Fins de ligne qui ne sont pas au format Windows';
$lang['Fix_FILE_EOL'] = 'Le fichier est écrit par ianseo : rien à changer dans la compétition, à signaler à l\'équipe ianseo.';
$lang['Title_COL_COUNT'] = 'Ligne qui n\'a pas le bon nombre de colonnes';
$lang['Detail_COL_COUNT'] = '{$a[value]} colonnes au lieu de 52 : un nom, un nom de club ou le lieu contient une tabulation.';
$lang['Fix_COL_COUNT'] = 'Ressaisissez le nom, le prénom et le nom du club de l\'archer : une tabulation copiée depuis un tableur décale toutes les colonnes suivantes.';

// Header
$lang['Title_HDR_FORMAT'] = 'Ligne d\'en-tête mal formée';
$lang['Detail_HDR_FORMAT'] = 'Ligne {$a[line]} : « {$a[value]} »';
$lang['Fix_HDR_FORMAT'] = 'L\'en-tête est écrit par ianseo : à signaler à l\'équipe ianseo.';
$lang['Title_HDR_RESP_NONE'] = 'Aucun arbitre responsable dans le fichier';
$lang['Fix_HDR_RESP_NONE'] = 'Dans l\'équipe de terrain, ajoutez les arbitres avec leur numéro de licence, et donnez au président du jury la fonction « {$a[f_chair]} ».';
$lang['Title_HDR_RESP_IMPLICIT'] = 'Aucun arbitre n\'a la fonction « arbitre responsable » : ianseo a pris le premier arbitre';
$lang['Detail_HDR_RESP_IMPLICIT'] = '{$a[name]} ({$a[value]}) est inscrit comme arbitre responsable.';
$lang['Fix_HDR_RESP_IMPLICIT'] = 'Dans l\'équipe de terrain, donnez au président du jury la fonction « {$a[f_chair]} ».';
$lang['Title_HDR_JUDGE_LICENCE'] = 'Arbitre sans numéro de licence valable';
$lang['Detail_HDR_JUDGE_LICENCE'] = '{$a[name]} : « {$a[value]} »';
$lang['Fix_HDR_JUDGE_LICENCE'] = 'Dans l\'équipe de terrain, saisissez le numéro de licence de l\'arbitre (7 chiffres et une lettre).';
$lang['Title_HDR_JUDGE_UNKNOWN'] = 'Licence d\'arbitre absente du fichier des licences';
$lang['Detail_HDR_JUDGE_UNKNOWN'] = '{$a[name]} : « {$a[value]} »';
$lang['Fix_HDR_JUDGE_UNKNOWN'] = 'Vérifiez le numéro dans l\'équipe de terrain. S\'il est juste, mettez à jour le fichier des licences (Participants, synchronisation des compétiteurs).';

// Competition settings
$lang['Title_DISCIPLINE'] = 'Discipline absente ou inconnue';
$lang['Detail_DISCIPLINE'] = '{$a[column]} : « {$a[value]} » (catégorie de compétition {$a[category]}).';
$lang['Fix_DISCIPLINE'] = 'L\'export d\'ianseo ne connaît pas la discipline de ce type de compétition : le fichier ne peut pas être déposé en l\'état. Vérifiez le type de compétition (règles françaises) dans les informations de la compétition.';
$lang['Title_LEVEL'] = 'Niveau de compétition non accepté';
$lang['Fix_LEVEL'] = 'Choisissez le fichier Sélectif, Sélectif Para ou Championnat de France.';
$lang['Title_TYPE'] = 'Type de championnat non accepté';
$lang['Fix_TYPE'] = 'Écrit par ianseo : à signaler à l\'équipe ianseo.';
$lang['Title_DATE'] = 'Date de la compétition non valable';
$lang['Fix_DATE'] = 'Vérifiez les dates dans les informations de la compétition.';
$lang['Title_DATE_FUTURE'] = 'Date de la compétition dans le futur';
$lang['Detail_DATE_FUTURE'] = 'Date inscrite : {$a[value]}.';
$lang['Fix_DATE_FUTURE'] = 'Les résultats se déposent après la compétition : vérifiez les dates dans les informations de la compétition.';
$lang['Title_VENUE'] = 'Lieu de la compétition vide';
$lang['Fix_VENUE'] = 'Remplissez « {$a[f_venue]} » dans les informations de la compétition : le fichier y prend la ville.';
$lang['Title_OFFICIAL'] = 'Colonne « catégorie officielle » non valable';
$lang['Fix_OFFICIAL'] = 'Écrite par ianseo : à signaler à l\'équipe ianseo.';

// Archer lines
$lang['Title_LIC_FORMAT'] = 'Numéro de licence non valable';
$lang['Detail_LIC_FORMAT'] = 'Licence inscrite : « {$a[value]} ».';
$lang['Fix_LIC_FORMAT'] = 'Licencié FFTA : corrigez le numéro de licence (7 chiffres et une lettre) dans la liste des participants. Archer étranger : il doit sortir en 999999, ce que fait ianseo quand sa table de référence est son propre pays et non FRA (ajoutez-le depuis la liste de son pays, ou corrigez-le dans la liste des écarts de l\'export FFTA).';
$lang['Title_NAME_EMPTY'] = 'Nom ou prénom vide';
$lang['Fix_NAME_EMPTY'] = 'Remplissez le nom et le prénom de l\'archer dans la liste des participants.';
$lang['Title_CATEGORY'] = 'Catégorie d\'âge non acceptée';
$lang['Fix_CATEGORY'] = 'La FFTA connaît U11, U13, U15, U18, U21, S1, S2 et S3 : corrigez la catégorie d\'âge de l\'archer dans la liste des participants.';
$lang['Title_CLASS'] = 'Catégorie de surclassement non acceptée';
$lang['Fix_CLASS'] = 'Corrigez la classe de tir de l\'archer dans la liste des participants.';
$lang['Title_SEX'] = 'Sexe non accepté';
$lang['Fix_SEX'] = 'Corrigez le sexe de l\'archer dans la liste des participants.';
$lang['Title_WEAPON'] = 'Arme non acceptée';
$lang['Fix_WEAPON'] = 'La FFTA connaît CL, CO, AD, AC, TL et BB : vérifiez les divisions de la compétition et celle de l\'archer.';
$lang['Title_CLUB_NAME'] = 'Nom du club vide';
$lang['Fix_CLUB_NAME'] = 'Donnez son nom au club dans les clubs / pays de la compétition.';
$lang['Title_CLUB_CODE'] = 'Numéro d\'affiliation du club non valable';
$lang['Fix_CLUB_CODE'] = 'Le code du club doit être son numéro d\'affiliation à 7 chiffres : corrigez-le dans les clubs / pays de la compétition, ou rattachez l\'archer à son club depuis le fichier des licences.';
$lang['Title_SCORE_FORMAT'] = 'Score non valable';
$lang['Fix_SCORE_FORMAT'] = 'Vérifiez les scores de l\'archer dans la saisie des scores.';
$lang['Title_SCORE_SUM'] = 'Total différent de la somme des distances';
$lang['Detail_SCORE_SUM'] = 'Total {$a[value]}, distances {$a[sum]}.';
$lang['Fix_SCORE_SUM'] = 'Une distance manque ou un total a été saisi à la main : vérifiez les scores de l\'archer distance par distance dans la saisie des scores.';
$lang['Title_DISTANCE'] = 'Distance non acceptée';
$lang['Fix_DISTANCE'] = 'La FFTA connaît 10 à 90 m (10, 15, 18, 20, 25, 30, 40, 50, 60, 70, 90) : vérifiez les distances de la catégorie de l\'archer.';
$lang['Title_PEG'] = 'Couleur de piquet inconnue';
$lang['Fix_PEG'] = 'Sur un parcours, le fichier tire la couleur du piquet du nom du blason : nommez chaque blason avec la couleur de son piquet (rouge, bleu, blanc ou rose).';
$lang['Title_FACE'] = 'Blason non accepté';
$lang['Fix_FACE'] = 'La FFTA connaît 40, 60, 80 et 122 cm (rien sur un parcours) : vérifiez les blasons de la compétition et celui de l\'archer.';
$lang['Title_RANK_ZERO'] = 'Place absente';
$lang['Fix_RANK_ZERO'] = 'La place est le classement de l\'archer dans son épreuve : vérifiez que ses scores sont enregistrés, puis qu\'il ne reste aucun ex-aequo à départager avant les phases finales.';
$lang['Title_SHOT_NUMBER'] = 'Numéro de tir non valable';
$lang['Fix_SHOT_NUMBER'] = 'L\'archer tire plus de 9 fois dans cette compétition : vérifiez ses inscriptions dans la liste des participants.';
$lang['Title_SESSION_NUMBER'] = 'Numéro de départ sur plus d\'un chiffre';
$lang['Fix_SESSION_NUMBER'] = 'La FFTA attend un seul chiffre : vérifiez les départs de la compétition.';
$lang['Title_DUP_FIRST_SHOT'] = 'Même archer compté deux fois comme premier tir';
$lang['Detail_DUP_FIRST_SHOT'] = 'Aussi premier tir ligne {$a[other]}.';
$lang['Fix_DUP_FIRST_SHOT'] = 'L\'archer est inscrit deux fois avec la même arme : vérifiez ses inscriptions dans la liste des participants (une par tir, sur des départs différents).';
$lang['Title_OUT_OF_EVENT'] = 'Archer dans aucune épreuve individuelle : hors classement officiel (peut être normal)';
$lang['Detail_OUT_OF_EVENT'] = 'Catégorie {$a[cat]} : inscrit avec la place 99999, son score remonte à la FFTA mais ne compte pas au classement.';
$lang['Fix_OUT_OF_EVENT'] = 'Normal si l\'archer ne doit pas apparaître au classement mais que son score doit remonter à la FFTA (archer étranger, non classé…) : rien à faire. Sinon, inscrivez-le dans l\'épreuve individuelle de sa catégorie pour que son score compte.';
$lang['Title_EXTRA_SHOT'] = 'Deuxième tir ou plus : hors classement officiel (normal)';
$lang['Detail_EXTRA_SHOT'] = 'Tir n° {$a[value]} : inscrit avec la place 99999.';
$lang['Fix_EXTRA_SHOT'] = 'Rien à faire : seul le premier tir d\'un archer compte pour le classement officiel.';

// Matches
$lang['Title_MATCH_FORMAT'] = 'Résultat de duel non valable';
$lang['Fix_MATCH_FORMAT'] = 'Vérifiez les duels de l\'épreuve.';
$lang['Title_MATCH_OPPONENT'] = 'Licence d\'adversaire non valable ou adversaire absent du fichier';
$lang['Detail_MATCH_OPPONENT'] = '{$a[column]} : « {$a[value]} ».';
$lang['Fix_MATCH_OPPONENT'] = 'ianseo écrit la licence de l\'adversaire telle qu\'elle est saisie : un adversaire étranger sort avec son propre numéro, pas 999999. Vérifiez la licence de l\'adversaire ; s\'il est étranger, rien à changer dans la compétition.';

// Archers missing from the file
$lang['Title_MISS_NO_QUAL'] = 'Archer absent du fichier : pas de fiche de qualification';
$lang['Fix_MISS_NO_QUAL'] = 'Ouvrez une fois la liste des participants : ianseo crée lui-même les fiches manquantes.';
$lang['Title_MISS_NO_DIVISION'] = 'Archer absent du fichier : division inconnue dans cette compétition';
$lang['Fix_MISS_NO_DIVISION'] = 'Donnez à l\'archer une division de la compétition dans la liste des participants.';
$lang['Title_MISS_NO_CLUB'] = 'Archer absent du fichier : pas de club';
$lang['Fix_MISS_NO_CLUB'] = 'Donnez son club à l\'archer dans la liste des participants.';
$lang['Title_MISS_NO_SESSION'] = 'Archer absent du fichier : pas de départ';
$lang['Fix_MISS_NO_SESSION'] = 'Placez l\'archer dans un départ (et sur une cible) dans l\'affectation des cibles.';
$lang['Title_MISS_NO_FACE'] = 'Archer absent du fichier : pas de blason';
$lang['Fix_MISS_NO_FACE'] = 'Donnez un blason à l\'archer dans la liste des participants.';
$lang['Title_MISS_NO_DISTANCE'] = 'Archer absent du fichier : pas de distance pour sa catégorie';
$lang['Detail_MISS_NO_DISTANCE'] = 'Catégorie {$a[cat]}.';
$lang['Fix_MISS_NO_DISTANCE'] = 'Ajoutez les distances de cette division et de cette classe dans la gestion des distances.';
$lang['Title_MISS_DUP_SESSION'] = 'Archer absent du fichier : même licence deux fois dans un départ';
$lang['Detail_MISS_DUP_SESSION'] = 'Licence « {$a[value]} », départ {$a[session]} : un seul des deux est écrit.';
$lang['Fix_MISS_DUP_SESSION'] = 'Supprimez l\'inscription en double, ou donnez à chaque archer son propre numéro de licence (deux archers sans licence dans un même départ comptent aussi comme un doublon).';
$lang['Title_MISS_DISCOVERY'] = 'Archers en Découverte : non envoyés (normal)';
$lang['Fix_MISS_DISCOVERY'] = 'Rien à faire : les catégories Découverte n\'ont pas de classement fédéral.';
$lang['Title_MISS_NO_SCORE'] = 'Archers sans aucun score : non envoyés';
$lang['Fix_MISS_NO_SCORE'] = 'Rien à faire pour un archer qui n\'a pas tiré. S\'il a tiré, saisissez ses scores.';
$lang['Title_MISS_OTHER'] = 'Archer absent du fichier, cause non trouvée';
$lang['Fix_MISS_OTHER'] = 'Vérifiez l\'inscription de l\'archer dans la liste des participants (division, classe, club, blason, départ).';

// Licence file
$lang['Title_LUF_MISSING'] = 'Aucun fichier des licences français dans ianseo : licences non vérifiées';
$lang['Fix_LUF_MISSING'] = 'Chargez le fichier des licences (Participants, synchronisation des compétiteurs), puis relancez le contrôle.';
$lang['Title_LUF_OLD'] = 'Fichier des licences ancien';
$lang['Detail_LUF_OLD'] = 'Dernier chargement : {$a[value]}.';
$lang['Fix_LUF_OLD'] = 'Rechargez le fichier des licences (Participants, synchronisation des compétiteurs) : les licences prises depuis sont vues comme inconnues.';
$lang['Title_LUE_FOREIGN_AS_FRA'] = 'Archer étranger écrit avec son propre numéro de licence';
$lang['Detail_LUE_FOREIGN_AS_FRA'] = 'Licence « {$a[value]} » trouvée dans la liste {$a[ioc]}, mais la table de référence de l\'archer est FRA.';
$lang['Fix_LUE_FOREIGN_AS_FRA'] = 'Un archer étranger doit sortir en 999999 : donnez-lui son pays comme table de référence (ajoutez-le de nouveau depuis la liste de son pays).';
$lang['Title_LUE_UNKNOWN'] = 'Licence absente du fichier des licences';
$lang['Detail_LUE_UNKNOWN'] = 'Licence « {$a[value]} ».';
$lang['Fix_LUE_UNKNOWN'] = 'Vérifiez le numéro (faute de frappe ?). Si l\'archer vient de prendre sa licence, mettez à jour le fichier des licences. Un archer étranger doit avoir son pays comme table de référence, pour sortir en 999999.';
$lang['Title_LUE_FRENCH_AS_FOREIGN'] = 'Licencié FFTA écrit comme étranger (999999) : son résultat est perdu';
$lang['Detail_LUE_FRENCH_AS_FOREIGN'] = 'Licence trouvée dans le fichier des licences français, mais la table de référence de l\'archer est « {$a[ioc]} ».';
$lang['Fix_LUE_FRENCH_AS_FOREIGN'] = 'Donnez à l\'archer la table de référence FRA : la page de l\'export FFTA liste ces archers et les bascule.';
$lang['Title_LUE_FOREIGN'] = 'Archers étrangers : écrits en 999999';
$lang['Detail_LUE_FOREIGN'] = 'Numéro propre « {$a[value]} » ({$a[ioc]}).';
$lang['Fix_LUE_FOREIGN'] = 'Rien à faire : la FFTA attend 999999 pour tout archer qui n\'est pas licencié en France.';
$lang['Title_LUE_STATUS'] = 'Licence qui ne permet pas la compétition';
$lang['Detail_LUE_STATUS'] = 'Statut dans le fichier des licences : {$a[status]}.';
$lang['Fix_LUE_STATUS'] = 'Vérifiez la licence de l\'archer avec son club : une licence qui ne permet pas la compétition est refusée.';
$lang['Title_LUE_SEX'] = 'Sexe différent du fichier des licences';
$lang['Detail_LUE_SEX'] = 'TXT : {$a[value]}, fichier des licences : {$a[file]}.';
$lang['Fix_LUE_SEX'] = 'Corrigez le sexe de l\'archer (et donc sa catégorie) dans la liste des participants.';
$lang['Title_LUE_NO_BIRTH'] = 'Pas de date de naissance dans le fichier des licences : catégorie non vérifiée';
$lang['Fix_LUE_NO_BIRTH'] = 'Rien à faire dans la compétition ; vérifiez la catégorie à la main.';
$lang['Title_LUE_CLUB'] = 'Club différent du fichier des licences';
$lang['Detail_LUE_CLUB'] = 'TXT : {$a[value]}, fichier des licences : {$a[file]} {$a[club]}.';
$lang['Fix_LUE_CLUB'] = 'Vérifiez le club de l\'archer dans la liste des participants : changement de club en cours de saison, ou archer inscrit sous un autre club.';
$lang['Title_LUE_NAME'] = 'Nom différent du fichier des licences';
$lang['Detail_LUE_NAME'] = 'TXT : {$a[value]}, fichier des licences : {$a[file]}.';
$lang['Fix_LUE_NAME'] = 'Vérifiez le nom et le numéro de licence de l\'archer dans la liste des participants.';
$lang['Title_CAT_AGE'] = 'Catégorie d\'âge qui ne correspond pas à l\'année de naissance';
$lang['Detail_CAT_AGE'] = 'Inscrit {$a[cat]}, né en {$a[year]} : {$a[expected]} attendu.';
$lang['Fix_CAT_AGE'] = 'Corrigez la catégorie d\'âge de l\'archer dans la liste des participants. L\'extranet refuse la ligne : « La catégorie d\'âge ne correspond pas à celle de la licence ».';
$lang['Title_CAT_ABOVE_AGE'] = 'Catégorie d\'âge supérieure à l\'année de naissance : juste seulement avec un surclassement annuel';
$lang['Detail_CAT_ABOVE_AGE'] = 'Inscrit {$a[cat]}, né en {$a[year]} : {$a[expected]} par l\'âge.';
$lang['Fix_CAT_ABOVE_AGE'] = 'Juste si la FFTA a enregistré un surclassement de l\'archer pour toute la saison (ianseo ne peut pas le voir). Sinon, donnez-lui sa catégorie d\'âge, et la catégorie supérieure comme classe de tir.';
$lang['Title_CAT_SURCLASS'] = 'Surclassement ponctuel : refusé si l\'archer a un surclassement annuel';
$lang['Detail_CAT_SURCLASS'] = 'Catégorie {$a[cat]}, tire en {$a[class]}. En cas de refus, l\'extranet affiche : « La catégorie d\'âge ne correspond pas à celle de la licence, Fichier = {$a[cat]} / {$a[class]}, Base = {$a[class]} ».';
$lang['Fix_CAT_SURCLASS'] = 'Renseignez-vous auprès de l\'archer ou de son club. Surclassement annuel (enregistré à la FFTA pour la saison) : inscrivez la catégorie supérieure comme catégorie d\'âge. Surclassement pour cette compétition seulement : rien à faire.';
