<?php
/**
 * French strings of the FFTA import module.
 */

// Menu and update page
$lang['MenuTitle'] = 'Import FFTA';
$lang['MenuImport'] = 'Importer des compétitions';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'Import FFTA — Mise à jour';
$lang['BackHome'] = 'Retour à l\'import';

// Page
$lang['PageTitle'] = 'Importer des compétitions dans ianseo';
$lang['Intro'] = 'Crée dans ianseo des compétitions déjà tirées, à partir de leur fichier de résultats ou d\'une sauvegarde Result\'Arc. Rien n\'est créé avant votre vérification, et une compétition existante n\'est jamais modifiée.';
$lang['IntroTxt'] = 'Fichier de résultats FFTA (TXT) : archers, clubs, scores, places, duels.';
$lang['IntroZip'] = 'Sauvegarde Result\'Arc (ZIP) : seule, ou avec le TXT de la même compétition. Elle apporte les cibles, les adversaires et le nom de la compétition.';
$lang['Drop'] = 'Choisissez les fichiers, ou déposez-les ici (plusieurs à la fois)';
$lang['NoLicences'] = 'Le fichier des licences françaises n\'est pas chargé dans cet ianseo. Un TXT s\'en passe, mais les archers d\'une sauvegarde seule n\'auraient que leur numéro de licence : chargez-le d\'abord (menu Participants, synchronisation des licenciés).';
$lang['Found'] = 'Compétitions trouvées';
$lang['CheckAll'] = 'Tout cocher';
$lang['ColDate'] = 'Dates';
$lang['ColName'] = 'Compétition';
$lang['ColCode'] = 'Code';
$lang['ColContent'] = 'Contenu';
$lang['Create'] = 'Créer dans ianseo ({$a})';
$lang['Limits'] = 'Non repris, car absents des deux fichiers : les flèches et les équipes. Les places sont celles du fichier.';

// Progress
$lang['Reading'] = 'Lecture des fichiers ({$a})…';
$lang['Checking'] = 'Vérification {$a[n]} sur {$a[t]}…';
$lang['Creating'] = 'Création {$a[n]} sur {$a[t]} : {$a[name]}…';
$lang['Summary'] = 'Créées : {$a[n]} sur {$a[t]}.';
$lang['Done'] = 'Créée.';
$lang['Open'] = 'Ouvrir';
$lang['Remove'] = 'Retirer';
$lang['Failed'] = 'Le serveur n\'a pas répondu comme prévu. Réessayez avec moins de fichiers.';
$lang['NetError'] = 'Le serveur est injoignable.';

// Content of a competition
$lang['Archers'] = 'Archers : {$a}';
$lang['Sessions'] = 'Départs : {$a}';
$lang['Extra'] = 'Hors classement : {$a}';
$lang['Matches'] = 'Duels : {$a}';
$lang['Calendar'] = 'Calendrier fédéral';
$lang['Choose'] = 'Épreuve du calendrier…';
$lang['Twin'] = 'Déjà dans ianseo avec ce code : {$a[code]} – {$a[name]}. Changez le code pour la créer une deuxième fois.';
$lang['TwinSame'] = 'Sans doute déjà dans ianseo : {$a[code]} – {$a[name]} (même date, même organisateur, même discipline).';
$lang['SameEvent'] = 'Un autre fichier de la liste a la même date, le même organisateur et la même discipline, avec d\'autres résultats. N\'en créez qu\'une.';
$lang['Duplicate'] = 'déjà dans la liste.';
$lang['TooBig'] = 'fichier trop gros pour ce serveur.';

// Search in the federation's calendar (SYNCHRO_FFTA module)
$lang['Search'] = 'Chercher au calendrier fédéral';
$lang['Searching'] = 'Recherche au calendrier fédéral…';
$lang['SearchDone'] = 'Trouvées au calendrier : {$a[n]} sur {$a[t]}.';
$lang['SearchLogin'] = 'Connectez-vous d\'abord à la FFTA, sur la page de création d\'une compétition depuis le calendrier, puis relancez la recherche.';
$lang['SearchError'] = 'Le calendrier est injoignable pour le moment.';

// Disciplines
$lang['DiscS'] = 'Tir à 18 m';
$lang['DiscT'] = 'Tir à l\'arc extérieur';
$lang['DiscC'] = 'Tir en campagne';
$lang['Disc3'] = 'Tir 3D';
$lang['DiscB'] = 'Tir Beursault';
$lang['Para'] = 'para-tir à l\'arc';

// Warnings
$lang['NoteTeams'] = 'Lignes d\'équipes laissées de côté : {$a}. Le fichier de résultats ne contient que le nom des équipes.';
$lang['NoteSessions'] = 'Le fichier n\'indique pas les départs : ils sont numérotés d\'après le numéro de tir de chaque archer.';
$lang['NoteOther'] = 'La sauvegarde ne correspond pas à ce fichier de résultats : elle n\'a pas été utilisée. Importez-la seule si besoin.';
$lang['NoteRefused'] = 'Résultats de duels laissés de côté, faute d\'adversaire certain : {$a[n]} ({$a[e]}). Les places finales sont conservées.';
$lang['NoteNames'] = 'Archers absents du fichier des licences, repris avec leur numéro de licence à la place du nom : {$a}.';
$lang['NoteCalendar'] = 'Introuvable dans le calendrier fédéral enregistré sur ce serveur : elle ne comptera pas comme officielle.';
$lang['NoteChoice'] = 'Plusieurs épreuves du calendrier fédéral correspondent : choisissez la bonne sous le code. Sinon, elle ne comptera pas comme officielle.';

// Errors
$lang['ErrRight'] = 'Vous n\'avez pas le droit de créer une compétition sur ce serveur.';
$lang['ErrUpload'] = 'Le fichier n\'a pas été reçu. Choisissez-le de nouveau.';
$lang['ErrNotFfta'] = 'Ce n\'est pas un fichier de résultats FFTA.';
$lang['ErrTeams'] = 'Ce fichier ne contient que des équipes : il n\'y a aucun archer à importer.';
$lang['ErrClass'] = 'Catégories inconnues du règlement français : {$a}.';
$lang['ErrNature'] = 'ianseo n\'a pas de règles pour le tir nature : cette compétition ne peut pas être importée.';
$lang['ErrDiscipline'] = 'Discipline non prise en charge : {$a}.';
$lang['ErrMixed'] = 'Ce fichier mélange plusieurs disciplines.';
$lang['ErrEmpty'] = 'Aucun résultat dans ce fichier.';
$lang['ErrValue'] = 'Ligne {$a[n]} : la valeur {$a[v]} est impossible dans une compétition. Ce fichier est abîmé, ou ses colonnes sont décalées.';
$lang['ErrZip'] = 'Ce fichier ZIP est illisible : il est peut-être abîmé.';
$lang['ErrNotBackup'] = 'Ce fichier ZIP n\'est pas une sauvegarde Result\'Arc.';
$lang['ErrBackup'] = 'Cette sauvegarde Result\'Arc est incomplète.';
$lang['ErrBackupVersion'] = 'Cette sauvegarde vient d\'une version de Result\'Arc que ce module ne connaît pas. Utilisez plutôt le fichier de résultats (TXT).';
$lang['ErrCode'] = 'Donnez un code à la compétition : 1 à 8 lettres ou chiffres, avec point ou tiret si besoin.';
$lang['ErrCodeTaken'] = 'Le code {$a} est déjà utilisé dans ianseo. Choisissez-en un autre.';
$lang['ErrCreate'] = 'ianseo n\'a pas pu créer la compétition.';
