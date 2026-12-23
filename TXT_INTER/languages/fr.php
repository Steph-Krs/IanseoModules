<?php
/** French strings of the international TXT module. See en.php for the reference list. */

// Menu and update page
$lang['MenuTitle'] = 'TXT international';
$lang['MenuExport'] = 'Exporter une compétition internationale';
$lang['MenuLicences'] = 'Fichier des licences FFTA';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'TXT international — Mise à jour du module';
$lang['BackHome'] = 'Retour aux compétitions';

// Steps
$lang['PageTitle'] = 'Fichier de résultats FFTA d’une compétition internationale';
$lang['Step1'] = 'Choisir la compétition';
$lang['Step2'] = 'Vérifier les archers';
$lang['Step3'] = 'Télécharger le fichier';

// Step 1
$lang['Season'] = 'Saison';
$lang['Filter'] = 'Rechercher';
$lang['ShowAll'] = 'Afficher aussi les compétitions sans archer français';
$lang['ByAddress'] = 'Ou coller l’adresse (ou le numéro) de la compétition sur le site de World Archery :';
$lang['Open'] = 'Ouvrir';
$lang['ColDates'] = 'Dates';
$lang['ColCompetition'] = 'Compétition';
$lang['ColPlace'] = 'Lieu';
$lang['ColDiscipline'] = 'Discipline';
$lang['ColFrench'] = 'Archers français';
$lang['Choose'] = 'Choisir';
$lang['AlreadyDone'] = 'fichier déjà préparé';
$lang['Disc1'] = 'Tir à l’arc extérieur';
$lang['Disc2'] = 'Tir en salle';
$lang['Disc3'] = 'Tir en campagne';
$lang['Disc4'] = 'Tir 3D';
$lang['Counting'] = 'Recherche des archers français… encore {$a} compétitions';
$lang['CountFailed'] = 'World Archery n’a pas répondu pour {$a} compétitions (notées « ? »).';
$lang['NoFrench'] = 'Aucune compétition avec des archers français.';

// Download from World Archery
$lang['LoadTitle'] = 'Lecture des résultats sur World Archery';
$lang['LoadStart'] = 'Lecture de la compétition…';
$lang['LoadArchers'] = 'Archers lus : {$a}';
$lang['LoadError'] = 'La lecture s’est arrêtée. Vérifiez la connexion internet et recommencez.';

// Step 2
$lang['NArchers'] = '{$a} résultats français';
$lang['Reload'] = 'relire sur World Archery';
$lang['AskTitle'] = 'Archers à vérifier : {$a}';
$lang['AskHelp'] = 'La licence de ces archers n’a pas été trouvée avec certitude. Cochez la bonne ; votre choix est retenu pour les prochaines compétitions.';
$lang['AbroadTitle'] = 'Archers étrangers ayant une licence FFTA : {$a}';
$lang['AbroadHelp'] = 'Ces archers représentent un autre pays, mais un licencié a le même nom, le même sexe et la même date de naissance. Cochez la licence pour ajouter l’archer au fichier ; votre choix est retenu pour les prochaines compétitions.';
$lang['AskSkip'] = 'Un archer sans choix n’est pas mis dans le fichier.';
$lang['BornOn'] = 'né(e) le {$a}';
$lang['WaProfile'] = 'page World Archery';
$lang['NoProposal'] = 'Aucune licence ne ressemble à cet archer.';
$lang['LostLicence'] = 'La licence {$a}, utilisée la dernière fois, n’est pas dans le fichier des licences actuel.';
$lang['OtherLicence'] = 'Autre numéro de licence :';
$lang['LeaveOut'] = 'Ne pas mettre dans le fichier (pas de licence FFTA)';
$lang['LeaveOutAbroad'] = 'Ne pas mettre dans le fichier';
$lang['AllFound'] = 'Tous les archers ont été reconnus : rien à vérifier.';
$lang['MakeFile'] = 'Préparer le fichier';
$lang['WillReplace'] = 'Un fichier a déjà été préparé pour cette compétition : il sera remplacé.';
$lang['OkTitle'] = 'Archers reconnus : {$a}';
$lang['okHelp'] = 'Pour corriger un archer, changez le numéro de licence ; videz-le pour ne pas mettre l’archer dans le fichier.';
$lang['DiffHelp'] = 'En orange : ce qui diffère entre World Archery et le fichier des licences.';
$lang['NDiff'] = 'dont {$a} avec une différence';
$lang['Sex0'] = 'homme';
$lang['Sex1'] = 'femme';
$lang['OutTitle'] = 'Archers écartés : {$a}';
$lang['outHelp'] = 'Pour remettre un archer dans le fichier, saisissez son numéro de licence.';
$lang['ColWa'] = 'Sur World Archery';
$lang['ColLicence'] = 'Licence';
$lang['ColFfta'] = 'Dans le fichier des licences';

// Step 3
$lang['Download'] = 'Télécharger {$a}';
$lang['SameName'] = 'Le nom du fichier dépend seulement de la discipline : déposez-le avant de télécharger celui d’une autre compétition, et ne le renommez pas.';
$lang['File_std'] = 'Archers valides';
$lang['File_para'] = 'Archers para';
$lang['NLines'] = '{$a} lignes d’archers';
$lang['LinesMissing'] = '{$a} archers inscrits ne sont pas dans le fichier';
$lang['NotesTitle'] = 'À savoir avant de déposer le fichier';
$lang['NotesNone'] = 'Rien à signaler : le fichier est complet.';
$lang['Note_left'] = 'Archers écartés, sans licence FFTA ({$a}) :';
$lang['Note_foreign'] = 'Archers étrangers ayant une licence FFTA, laissés sans réponse à l’étape 2 et donc absents du fichier ({$a}) :';
$lang['Note_category'] = 'Archers écartés, catégorie inconnue du règlement français ({$a}) :';
$lang['Note_golds'] = 'Nombre de 10 et de 9 non disponible, écrit 0 ({$a}) :';
$lang['Note_nodist'] = 'Score de chaque distance non disponible, colonnes laissées vides ({$a}) :';
$lang['Note_format'] = 'Distance et blason non donnés par World Archery, repris du règlement français ; catégories ({$a}) :';
$lang['Note_early'] = 'Duels avant les 32es de finale, pour lesquels le fichier n’a pas de colonne : {$a}.';
$lang['BackCheck'] = 'Corriger les archers';
$lang['Preview'] = 'Contenu de {$a}';
$lang['PvLicence'] = 'Licence';
$lang['PvName'] = 'Nom';
$lang['PvClub'] = 'Club';
$lang['PvAge'] = 'Catégorie d’âge';
$lang['PvClass'] = 'Catégorie tirée';
$lang['PvBow'] = 'Arme';
$lang['PvScore'] = 'Score';
$lang['PvGolds'] = '10 / 9';
$lang['PvDistance'] = 'Distance ou piquet';
$lang['PvQual'] = 'Place en qualification';
$lang['PvFinal'] = 'Place finale';
$lang['PvDuels'] = 'Duels';

// Licence file
$lang['NoLicences'] = 'Aucun fichier des licences dans ianseo : commencez par le charger.';
$lang['LicState'] = '{$a[n]} licences FFTA dans ianseo, fichier chargé le {$a[d]}.';
$lang['LicStateNoDate'] = '{$a[n]} licences FFTA dans ianseo, date de chargement inconnue.';
$lang['LicReplace'] = 'Charger un fichier plus récent';
$lang['LicHelp'] = 'Choisissez le fichier « parametres_ianseo.ffta » téléchargé depuis l’espace dirigeant de la FFTA. Il remplace les licences déjà présentes dans ianseo. Chargez-en un récent avant chaque export : un archer licencié depuis ne serait pas trouvé.';
$lang['LicLoad'] = 'Charger';
$lang['LicWait'] = 'Chargement, moins d’une minute…';
$lang['LicLoaded'] = '{$a} licences chargées.';
$lang['LicNoFile'] = 'Aucun fichier reçu.';
$lang['LicTooBig'] = 'Le fichier dépasse la taille acceptée par ce serveur.';
$lang['LicBadFile'] = 'Ce n’est pas le fichier des licences de la FFTA : rien n’a été modifié.';

// Errors
$lang['ErrApi'] = 'World Archery ne répond pas. Vérifiez la connexion internet et réessayez.';
$lang['ErrNoComp'] = 'World Archery n’a pas de compétition avec ce numéro.';
$lang['ErrDiscipline'] = 'Cette discipline n’est pas prise en charge (seulement extérieur, salle, campagne et 3D).';
$lang['ErrNoFrench'] = 'Aucun résultat exploitable d’un archer français ou licencié en France dans cette compétition.';
$lang['ErrAddress'] = 'Aucun numéro de compétition dans cette adresse.';
$lang['ErrExpired'] = 'Les résultats doivent être relus sur World Archery.';
$lang['ErrNobody'] = 'Aucun archer à mettre dans le fichier.';
$lang['ErrCodeTaken'] = 'Une autre compétition d’ianseo utilise déjà le code de celle-ci.';
$lang['ErrCreate'] = 'ianseo n’a pas pu créer la compétition.';
$lang['ErrLicence'] = 'Licence absente du fichier des licences : {$a}. Vos autres choix ont été enregistrés.';
$lang['ErrExport'] = 'L’export d’ianseo n’a pas donné le fichier.';
