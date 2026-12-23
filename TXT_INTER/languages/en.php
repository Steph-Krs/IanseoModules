<?php
/**
 * English strings of the international TXT module: the reference list of keys.
 * Other languages fall back to this file for a key they lack.
 */

// Menu and update page
$lang['MenuTitle'] = 'International TXT';
$lang['MenuExport'] = 'Export an international competition';
$lang['MenuLicences'] = 'FFTA licence file';
$lang['MenuUpdate'] = 'Module update';
$lang['UpdateTitle'] = 'International TXT — Module update';
$lang['BackHome'] = 'Back to the competitions';

// Steps
$lang['PageTitle'] = 'FFTA results file of an international competition';
$lang['Step1'] = 'Choose the competition';
$lang['Step2'] = 'Check the archers';
$lang['Step3'] = 'Download the file';

// Step 1
$lang['Season'] = 'Season';
$lang['Filter'] = 'Search';
$lang['ShowAll'] = 'Also show the competitions without French archers';
$lang['ByAddress'] = 'Or paste the address (or the number) of the competition on the World Archery website:';
$lang['Open'] = 'Open';
$lang['ColDates'] = 'Dates';
$lang['ColCompetition'] = 'Competition';
$lang['ColPlace'] = 'Place';
$lang['ColDiscipline'] = 'Discipline';
$lang['ColFrench'] = 'French archers';
$lang['Choose'] = 'Choose';
$lang['AlreadyDone'] = 'file already made';
$lang['Disc1'] = 'Outdoor target';
$lang['Disc2'] = 'Indoor';
$lang['Disc3'] = 'Field';
$lang['Disc4'] = '3D';
$lang['Counting'] = 'Looking for the French archers… {$a} competitions left';
$lang['CountFailed'] = 'World Archery did not answer for {$a} competitions (marked "?").';
$lang['NoFrench'] = 'No competition with French archers.';

// Download from World Archery
$lang['LoadTitle'] = 'Reading the results on World Archery';
$lang['LoadStart'] = 'Reading the competition…';
$lang['LoadArchers'] = 'Archers read: {$a}';
$lang['LoadError'] = 'The download stopped. Check the internet connection and start again.';

// Step 2
$lang['NArchers'] = '{$a} French results';
$lang['Reload'] = 'read again on World Archery';
$lang['AskTitle'] = 'Archers to check: {$a}';
$lang['AskHelp'] = 'The licence of these archers could not be found with certainty. Tick the right one; your choice is remembered for the next competitions.';
$lang['AbroadTitle'] = 'Archers of other countries with an FFTA licence: {$a}';
$lang['AbroadHelp'] = 'These archers represent another country, but a licence holder has the same name, the same sex and the same date of birth. Tick the licence to add the archer to the file; your choice is remembered for the next competitions.';
$lang['AskSkip'] = 'An archer without any choice is left out of the file.';
$lang['BornOn'] = 'born {$a}';
$lang['WaProfile'] = 'World Archery page';
$lang['NoProposal'] = 'No licence looks like this archer.';
$lang['LostLicence'] = 'Licence {$a}, used last time, is not in the current licence file.';
$lang['OtherLicence'] = 'Other licence number:';
$lang['LeaveOut'] = 'Leave out of the file (no FFTA licence)';
$lang['LeaveOutAbroad'] = 'Leave out of the file';
$lang['AllFound'] = 'Every archer was recognised: nothing to check.';
$lang['MakeFile'] = 'Make the file';
$lang['WillReplace'] = 'A file was already made for this competition: it will be replaced.';
$lang['OkTitle'] = 'Archers recognised: {$a}';
$lang['okHelp'] = 'To correct an archer, change the licence number; empty it to leave the archer out of the file.';
$lang['DiffHelp'] = 'In orange: what differs between World Archery and the licence file.';
$lang['NDiff'] = '{$a} of them with a difference';
$lang['Sex0'] = 'man';
$lang['Sex1'] = 'woman';
$lang['OutTitle'] = 'Archers left out: {$a}';
$lang['outHelp'] = 'To put an archer back in the file, type the licence number.';
$lang['ColWa'] = 'On World Archery';
$lang['ColLicence'] = 'Licence';
$lang['ColFfta'] = 'In the licence file';

// Step 3
$lang['Download'] = 'Download {$a}';
$lang['SameName'] = 'The file name only depends on the discipline: hand it in before downloading that of another competition, and do not rename it.';
$lang['File_std'] = 'Able-bodied archers';
$lang['File_para'] = 'Para archers';
$lang['NLines'] = '{$a} archer lines';
$lang['LinesMissing'] = '{$a} archers entered are not in the file';
$lang['NotesTitle'] = 'To know before depositing the file';
$lang['NotesNone'] = 'Nothing to report: the file is complete.';
$lang['Note_left'] = 'Archers left out, without an FFTA licence ({$a}):';
$lang['Note_foreign'] = 'Archers of other countries with an FFTA licence, left unanswered in step 2 and therefore not in the file ({$a}):';
$lang['Note_category'] = 'Archers left out, category unknown to the French rules ({$a}):';
$lang['Note_golds'] = 'Number of 10s and 9s not available, written 0 ({$a}):';
$lang['Note_nodist'] = 'Score of each distance not available, columns left empty ({$a}):';
$lang['Note_format'] = 'Distance and target face not given by World Archery, taken from the French rules; categories ({$a}):';
$lang['Note_early'] = 'Duels before the 1/32 finals, for which the file has no column: {$a}.';
$lang['BackCheck'] = 'Correct the archers';
$lang['Preview'] = 'Content of {$a}';
$lang['PvLicence'] = 'Licence';
$lang['PvName'] = 'Name';
$lang['PvClub'] = 'Club';
$lang['PvAge'] = 'Age category';
$lang['PvClass'] = 'Class shot';
$lang['PvBow'] = 'Bow';
$lang['PvScore'] = 'Score';
$lang['PvGolds'] = '10 / 9';
$lang['PvDistance'] = 'Distance or peg';
$lang['PvQual'] = 'Qualification place';
$lang['PvFinal'] = 'Final place';
$lang['PvDuels'] = 'Duels';

// Licence file
$lang['NoLicences'] = 'No licence file in ianseo: load it first.';
$lang['LicState'] = '{$a[n]} FFTA licences in ianseo, file loaded on {$a[d]}.';
$lang['LicStateNoDate'] = '{$a[n]} FFTA licences in ianseo, loading date unknown.';
$lang['LicReplace'] = 'Load a newer file';
$lang['LicHelp'] = 'Choose the file "parametres_ianseo.ffta" downloaded from the FFTA officials\' area. It replaces the licences already in ianseo. Load a recent one before each export: an archer licensed since then would not be found.';
$lang['LicLoad'] = 'Load';
$lang['LicWait'] = 'Loading, less than a minute…';
$lang['LicLoaded'] = '{$a} licences loaded.';
$lang['LicNoFile'] = 'No file received.';
$lang['LicTooBig'] = 'The file is larger than this server accepts.';
$lang['LicBadFile'] = 'This is not the FFTA licence file: nothing was changed.';

// Errors
$lang['ErrApi'] = 'World Archery does not answer. Check the internet connection and try again.';
$lang['ErrNoComp'] = 'World Archery has no competition with this number.';
$lang['ErrDiscipline'] = 'This discipline is not handled (only target, indoor, field and 3D).';
$lang['ErrNoFrench'] = 'No usable result of an archer French or licensed in France in this competition.';
$lang['ErrAddress'] = 'No competition number in this address.';
$lang['ErrExpired'] = 'The results must be read again on World Archery.';
$lang['ErrNobody'] = 'No archer to put in the file.';
$lang['ErrCodeTaken'] = 'Another ianseo competition already uses the code of this one.';
$lang['ErrCreate'] = 'ianseo could not create the competition.';
$lang['ErrLicence'] = 'Licence not in the licence file: {$a}. Your other choices were saved.';
$lang['ErrExport'] = 'ianseo\'s export did not give the file.';
