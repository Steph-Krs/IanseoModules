<?php
/**
 * English strings of the FFTA import module: the reference list of keys.
 * Other languages fall back to this file for a key they lack.
 */

// Menu and update page
$lang['MenuTitle'] = 'FFTA import';
$lang['MenuImport'] = 'Import competitions';
$lang['MenuUpdate'] = 'Module update';
$lang['UpdateTitle'] = 'FFTA import — Module update';
$lang['BackHome'] = 'Back to the import';

// Page
$lang['PageTitle'] = 'Import competitions into ianseo';
$lang['Intro'] = 'Creates in ianseo competitions already shot, from their results file or a Result\'Arc backup. Nothing is created before you have checked, and an existing competition is never changed.';
$lang['IntroTxt'] = 'Results file (TXT) of the FFTA: archers, clubs, scores, ranks, matches.';
$lang['IntroZip'] = 'Result\'Arc backup (ZIP): alone, or together with the TXT of the same competition. It adds the targets, the opponents and the name of the competition.';
$lang['Drop'] = 'Choose the files, or drop them here (several at once)';
$lang['NoLicences'] = 'The French licence file is not loaded in this ianseo. A TXT needs nothing more, but the archers of a backup alone would only have their licence number: load it first (Participants menu, synchronise the licence holders).';
$lang['Found'] = 'Competitions found';
$lang['CheckAll'] = 'Check all';
$lang['ColDate'] = 'Dates';
$lang['ColName'] = 'Competition';
$lang['ColCode'] = 'Code';
$lang['ColContent'] = 'Content';
$lang['Create'] = 'Create in ianseo ({$a})';
$lang['Limits'] = 'Not imported, because neither file has them: arrows, teams. The ranks are those of the file.';

// Progress
$lang['Reading'] = 'Reading the files ({$a})…';
$lang['Checking'] = 'Checking {$a[n]} of {$a[t]}…';
$lang['Creating'] = 'Creating {$a[n]} of {$a[t]}: {$a[name]}…';
$lang['Summary'] = 'Created: {$a[n]} of {$a[t]}.';
$lang['Done'] = 'Created.';
$lang['Open'] = 'Open';
$lang['Remove'] = 'Remove';
$lang['Failed'] = 'The server did not answer as expected. Try again with fewer files.';
$lang['NetError'] = 'The server cannot be reached.';

// Content of a competition
$lang['Archers'] = 'Archers: {$a}';
$lang['Sessions'] = 'Sessions: {$a}';
$lang['Extra'] = 'Not ranked: {$a}';
$lang['Matches'] = 'Matches: {$a}';
$lang['Calendar'] = 'Federation calendar';
$lang['Choose'] = 'Event of the calendar…';
$lang['Twin'] = 'Already in ianseo under this code: {$a[code]} – {$a[name]}. Change the code to create it a second time.';
$lang['TwinSame'] = 'Probably already in ianseo: {$a[code]} – {$a[name]} (same date, same organiser, same discipline).';
$lang['SameEvent'] = 'Another file of the list has the same date, organiser and discipline, with other results. Create only one of them.';
$lang['Duplicate'] = 'already in the list.';
$lang['TooBig'] = 'file too large for this server.';

// Search in the federation's calendar (SYNCHRO_FFTA module)
$lang['Search'] = 'Search in the federation\'s calendar';
$lang['Searching'] = 'Searching in the federation\'s calendar…';
$lang['SearchDone'] = 'Found in the calendar: {$a[n]} of {$a[t]}.';
$lang['SearchLogin'] = 'Sign in to the federation first, on the page which creates a competition from the calendar, then search again.';
$lang['SearchError'] = 'The calendar cannot be reached for now.';

// Disciplines
$lang['DiscS'] = 'Indoor 18 m';
$lang['DiscT'] = 'Outdoor target archery';
$lang['DiscC'] = 'Field archery';
$lang['Disc3'] = '3D archery';
$lang['DiscB'] = 'Beursault';
$lang['Para'] = 'para archery';

// Warnings
$lang['NoteTeams'] = 'Team lines left out: {$a}. The results file only has the names of the teams.';
$lang['NoteSessions'] = 'The file does not tell the sessions: they are numbered after the number of times each archer shot.';
$lang['NoteOther'] = 'The backup is not the one of this results file: it was not used. Import it alone if needed.';
$lang['NoteRefused'] = 'Match results left out because the opponent is not certain: {$a[n]} ({$a[e]}). The final ranks are kept.';
$lang['NoteNames'] = 'Archers missing from the licence file, imported with their licence number as name: {$a}.';
$lang['NoteCalendar'] = 'Not found in the federation\'s calendar kept on this server: it will not count as official.';
$lang['NoteChoice'] = 'Several events of the federation\'s calendar fit: choose the right one under the code. Otherwise it will not count as official.';

// Errors
$lang['ErrRight'] = 'You may not create a competition on this server.';
$lang['ErrUpload'] = 'The file was not received. Choose it again.';
$lang['ErrNotFfta'] = 'This is not an FFTA results file.';
$lang['ErrTeams'] = 'This file only has teams: there is no archer to import.';
$lang['ErrClass'] = 'Categories unknown to the French rules: {$a}.';
$lang['ErrNature'] = 'ianseo has no rules for the « Tir Nature » discipline: this competition cannot be imported.';
$lang['ErrDiscipline'] = 'Discipline not handled: {$a}.';
$lang['ErrMixed'] = 'This file has several disciplines.';
$lang['ErrEmpty'] = 'No result in this file.';
$lang['ErrValue'] = 'Line {$a[n]}: the value {$a[v]} is impossible in a competition. This file is damaged, or its columns are shifted.';
$lang['ErrZip'] = 'This ZIP file cannot be read: it may be damaged.';
$lang['ErrNotBackup'] = 'This ZIP file is not a Result\'Arc backup.';
$lang['ErrBackup'] = 'This Result\'Arc backup is not complete.';
$lang['ErrBackupVersion'] = 'This Result\'Arc backup comes from a version this module does not know. Use the results file (TXT) instead.';
$lang['ErrCode'] = 'Give the competition a code: 1 to 8 letters or digits, with a dot or a hyphen if needed.';
$lang['ErrCodeTaken'] = 'The code {$a} is already used in ianseo. Choose another one.';
$lang['ErrCreate'] = 'ianseo could not create the competition.';
