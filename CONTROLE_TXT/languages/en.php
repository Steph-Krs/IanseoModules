<?php
/**
 * English strings of the TXT check: the reference list of keys. Other languages
 * fall back to this file for a key they lack.
 *
 * For each problem code of lib/catalogue.php: Title_<CODE> (what is wrong),
 * Fix_<CODE> (how to fix it, without any value of a given archer) and, when the
 * occurrence has something to show, Detail_<CODE>.
 * Values available: {$a[value]}, {$a[line]}, {$a[column]}, the parameters of the
 * problem, and the core's field names {$a[f_commitee]}, {$a[f_venue]}, {$a[f_chair]}.
 */

// Menu and update page
$lang['MenuTitle'] = 'TXT check';
$lang['MenuCheck'] = 'Check the FFTA TXT file';
$lang['MenuUpdate'] = 'Module update';
$lang['UpdateTitle'] = 'TXT check — Module update';
$lang['BackToCheck'] = 'Back to the TXT check';

// Page
$lang['PageTitle'] = 'Check of the FFTA results file (TXT)';
$lang['NotFrench'] = 'The FFTA results file only exists for competitions using the French rules.';
$lang['LevelLabel'] = 'File';
$lang['LevelS'] = 'Selective';
$lang['LevelSP'] = 'Para selective';
$lang['LevelN'] = 'French championship';
$lang['FileName'] = 'File name';
$lang['ArcherLines'] = 'Archer lines';
$lang['Verdict'] = 'Result';
$lang['VerdictOk'] = 'Nothing blocks the deposit';
$lang['VerdictErrors'] = '{$a} blocking problem(s)';
$lang['VerdictWarnings'] = 'Nothing blocking, {$a} point(s) to check';
$lang['Counts'] = '{$a[e]} blocking, {$a[w]} to check, {$a[i]} information';
$lang['ReadOnlyNote'] = 'The file is made by ianseo\'s FFTA export, exactly as it would be sent, then read back. This page changes nothing: each problem names the ianseo screen where you fix it; check again afterwards. The extranet makes its own checks when the file is deposited.';
$lang['Sev_error'] = 'Blocking';
$lang['Sev_warning'] = 'To check';
$lang['Sev_info'] = 'Information';
$lang['HowToFix'] = 'How to fix:';
$lang['OpenScreen'] = 'Open « {$a} »';
$lang['LineN'] = 'line {$a}';
$lang['SessionTarget'] = 'session {$a[s]}, target {$a[t]}';
$lang['HeadLine'] = 'Line';
$lang['HeadArcher'] = 'Archer';
$lang['HeadPlace'] = 'Session';
$lang['HeadDetail'] = 'Detail';
$lang['ColumnN'] = 'column {$a[n]} ({$a[name]})';
$lang['DetailGeneric'] = '{$a[column]}: « {$a[value]} »';

// Columns, as the federation's description names them
$lang['ColDiscipline'] = 'discipline';
$lang['ColLevel'] = 'competition level';
$lang['ColType'] = 'championship type';
$lang['ColLicence'] = 'licence number';
$lang['ColFamilyName'] = 'family name';
$lang['ColGivenName'] = 'given name';
$lang['ColCategory'] = 'category';
$lang['ColClass'] = 'promotion category';
$lang['ColSex'] = 'sex';
$lang['ColWeapon'] = 'bow style';
$lang['ColRating'] = 'level';
$lang['ColClubName'] = 'club name';
$lang['ColClubCode'] = 'club affiliation number';
$lang['ColScore'] = 'score';
$lang['ColGolds'] = 'golds';
$lang['ColTens'] = 'tens';
$lang['ColNines'] = 'nines';
$lang['ColDistance'] = 'distance';
$lang['ColFace'] = 'target face';
$lang['ColDate'] = 'competition date';
$lang['ColVenue'] = 'competition venue';
$lang['ColQualRank'] = 'qualification place';
$lang['ColDist1'] = 'score 1st distance';
$lang['ColDist2'] = 'score 2nd distance';
$lang['ColDist3'] = 'score 3rd distance';
$lang['ColDist4'] = 'score 4th distance';
$lang['ColMatchScore'] = 'score {$a}';
$lang['ColMatchTie'] = 'tie-break arrow {$a}';
$lang['ColMatchOpponent'] = 'opponent licence {$a}';
$lang['ColFinalRank'] = 'final place';
$lang['ColOfficial'] = 'official category';
$lang['ColWeaponUsed'] = 'bow used';
$lang['ColShotNumber'] = 'shot number';
$lang['ColSession'] = 'session number';
$lang['Phase32'] = '1/32 final';
$lang['Phase16'] = '1/16 final';
$lang['Phase8'] = '1/8 final';
$lang['Phase4'] = 'quarter final';
$lang['Phase2'] = 'semi final';
$lang['PhaseB'] = 'bronze final';
$lang['PhaseG'] = 'gold final';

// The file itself
$lang['Title_GEN_FAILED'] = 'ianseo\'s FFTA export did not make the file';
$lang['Fix_GEN_FAILED'] = 'Open the FFTA export with the same file type: its page shows what is missing (often no archer with a score yet).';
$lang['Title_GEN_NO_ARCHER'] = 'The file holds no archer';
$lang['Fix_GEN_NO_ARCHER'] = 'Enter the scores, and check that you chose the right file (able-bodied or para archers).';
$lang['Title_FILE_NAME'] = 'File name refused by the extranet';
$lang['Detail_FILE_NAME'] = 'File « {$a[value]} »: « {$a[f_commitee]} » holds « {$a[commitee]} », not a 7-digit affiliation number.';
$lang['Fix_FILE_NAME'] = 'In the competition information, write in « {$a[f_commitee]} » the affiliation number of the organising club (7 digits, such as 0835123): the file name is made from it.';
$lang['Title_FILE_EOL'] = 'Line ends are not Windows ones';
$lang['Fix_FILE_EOL'] = 'The file is written by ianseo: nothing to change in the competition, report it to the ianseo team.';
$lang['Title_COL_COUNT'] = 'Line with a wrong number of columns';
$lang['Detail_COL_COUNT'] = '{$a[value]} columns instead of 52: a name, a club name or the venue holds a tab character.';
$lang['Fix_COL_COUNT'] = 'Retype the archer\'s names and the club name: a tab character copied from a spreadsheet shifts every following column.';

// Header
$lang['Title_HDR_FORMAT'] = 'Header line malformed';
$lang['Detail_HDR_FORMAT'] = 'Line {$a[line]}: « {$a[value]} »';
$lang['Fix_HDR_FORMAT'] = 'The header is written by ianseo: report it to the ianseo team.';
$lang['Title_HDR_RESP_NONE'] = 'No responsible judge in the file';
$lang['Fix_HDR_RESP_NONE'] = 'In the competition officials, add the judges with their licence number, and give the president of the jury the function « {$a[f_chair]} ».';
$lang['Title_HDR_RESP_IMPLICIT'] = 'No judge has the function « responsible judge »: ianseo took the first judge';
$lang['Detail_HDR_RESP_IMPLICIT'] = '{$a[name]} ({$a[value]}) is written as responsible judge.';
$lang['Fix_HDR_RESP_IMPLICIT'] = 'In the competition officials, give the president of the jury the function « {$a[f_chair]} ».';
$lang['Title_HDR_JUDGE_LICENCE'] = 'Judge without a valid licence number';
$lang['Detail_HDR_JUDGE_LICENCE'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_LICENCE'] = 'In the competition officials, enter the judge\'s licence number (7 digits and a letter).';
$lang['Title_HDR_JUDGE_UNKNOWN'] = 'Judge licence missing from the licence file';
$lang['Detail_HDR_JUDGE_UNKNOWN'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_UNKNOWN'] = 'Check the number in the competition officials. If it is right, update the licence file (Participants, athletes synchronisation).';

// Competition settings
$lang['Title_DISCIPLINE'] = 'Discipline missing or unknown';
$lang['Detail_DISCIPLINE'] = '{$a[column]}: « {$a[value]} » (competition category {$a[category]}).';
$lang['Fix_DISCIPLINE'] = 'ianseo\'s export does not know the discipline of this competition type: the file cannot be deposited as it is. Check the competition type (French rules) in the competition information.';
$lang['Title_LEVEL'] = 'Competition level not accepted';
$lang['Fix_LEVEL'] = 'Choose the selective, para selective or French championship file.';
$lang['Title_TYPE'] = 'Championship type not accepted';
$lang['Fix_TYPE'] = 'Written by ianseo: report it to the ianseo team.';
$lang['Title_DATE'] = 'Competition date not valid';
$lang['Fix_DATE'] = 'Check the dates in the competition information.';
$lang['Title_DATE_FUTURE'] = 'Competition date in the future';
$lang['Detail_DATE_FUTURE'] = 'Date written: {$a[value]}.';
$lang['Fix_DATE_FUTURE'] = 'Results are deposited after the competition: check the dates in the competition information.';
$lang['Title_VENUE'] = 'Competition venue empty';
$lang['Fix_VENUE'] = 'Fill in « {$a[f_venue]} » in the competition information: the file takes the town from it.';
$lang['Title_OFFICIAL'] = 'Official category column not valid';
$lang['Fix_OFFICIAL'] = 'Written by ianseo: report it to the ianseo team.';

// Archer lines
$lang['Title_LIC_FORMAT'] = 'Licence number not valid';
$lang['Detail_LIC_FORMAT'] = 'Licence written: « {$a[value]} ».';
$lang['Fix_LIC_FORMAT'] = 'French member: correct the licence number (7 digits and a letter) in the participant list. Foreign archer: he must go out with 999999, which ianseo does when his lookup table is his own country, not FRA (add him from his country\'s list, or fix it in the FFTA export\'s list of discrepancies).';
$lang['Title_NAME_EMPTY'] = 'Family name or given name empty';
$lang['Fix_NAME_EMPTY'] = 'Fill in the archer\'s family name and given name in the participant list.';
$lang['Title_CATEGORY'] = 'Age category not accepted';
$lang['Fix_CATEGORY'] = 'The federation knows U11, U13, U15, U18, U21, S1, S2 and S3: correct the archer\'s age class in the participant list.';
$lang['Title_CLASS'] = 'Promotion category not accepted';
$lang['Fix_CLASS'] = 'Correct the archer\'s shooting class in the participant list.';
$lang['Title_SEX'] = 'Sex not accepted';
$lang['Fix_SEX'] = 'Correct the archer\'s sex in the participant list.';
$lang['Title_WEAPON'] = 'Bow style not accepted';
$lang['Fix_WEAPON'] = 'The federation knows CL, CO, AD, AC, TL and BB: check the divisions of the competition and the archer\'s division.';
$lang['Title_CLUB_NAME'] = 'Club name empty';
$lang['Fix_CLUB_NAME'] = 'Give the club its name in the clubs / countries of the competition.';
$lang['Title_CLUB_CODE'] = 'Club affiliation number not valid';
$lang['Fix_CLUB_CODE'] = 'The club code must be its 7-digit affiliation number: correct it in the clubs / countries of the competition, or attach the archer to his club from the licence file.';
$lang['Title_SCORE_FORMAT'] = 'Score not valid';
$lang['Fix_SCORE_FORMAT'] = 'Check the archer\'s scores in the score entry.';
$lang['Title_SCORE_SUM'] = 'Total different from the sum of the distances';
$lang['Detail_SCORE_SUM'] = 'Total {$a[value]}, distances {$a[sum]}.';
$lang['Fix_SCORE_SUM'] = 'A distance is missing or a total was typed by hand: check the archer\'s scores distance by distance in the score entry.';
$lang['Title_DISTANCE'] = 'Distance not accepted';
$lang['Fix_DISTANCE'] = 'The federation knows 10 to 90 m (10, 15, 18, 20, 25, 30, 40, 50, 60, 70, 90): check the distances of the archer\'s category.';
$lang['Title_PEG'] = 'Peg colour unknown';
$lang['Fix_PEG'] = 'On a course, the file gives the peg colour from the target face name: name each target face with its peg colour (red, blue, white or pink).';
$lang['Title_FACE'] = 'Target face not accepted';
$lang['Fix_FACE'] = 'The federation knows 40, 60, 80 and 122 cm (nothing on a course): check the target faces of the competition and the archer\'s target face.';
$lang['Title_RANK_ZERO'] = 'Place missing';
$lang['Fix_RANK_ZERO'] = 'The place is the archer\'s ranking in his event: check that his scores are saved, then that no tie is left to settle before the final phases.';
$lang['Title_SHOT_NUMBER'] = 'Shot number not valid';
$lang['Fix_SHOT_NUMBER'] = 'The archer shoots more than 9 times in this competition: check his entries in the participant list.';
$lang['Title_SESSION_NUMBER'] = 'Session number on more than one digit';
$lang['Fix_SESSION_NUMBER'] = 'The federation expects a single digit: check the sessions of the competition.';
$lang['Title_DUP_FIRST_SHOT'] = 'Same archer counted twice as first shot';
$lang['Detail_DUP_FIRST_SHOT'] = 'Also first shot on line {$a[other]}.';
$lang['Fix_DUP_FIRST_SHOT'] = 'The archer is entered twice with the same bow style: check his entries in the participant list (one per shot, in different sessions).';
$lang['Title_OUT_OF_EVENT'] = 'Archer in no individual event: out of the official ranking (can be normal)';
$lang['Detail_OUT_OF_EVENT'] = 'Category {$a[cat]}: written with the place 99999, his score is sent but does not count in the ranking.';
$lang['Fix_OUT_OF_EVENT'] = 'Normal when the archer must not appear in the ranking but his score must still reach the FFTA (foreign archer, archer not ranked…): nothing to do. Otherwise, put him in the individual event of his category so that his score counts.';
$lang['Title_EXTRA_SHOT'] = 'Second shot or more: out of the official ranking (normal)';
$lang['Detail_EXTRA_SHOT'] = 'Shot number {$a[value]}: written with the place 99999.';
$lang['Fix_EXTRA_SHOT'] = 'Nothing to do: only the first shot of an archer counts for the official ranking.';

// Matches
$lang['Title_MATCH_FORMAT'] = 'Match result not valid';
$lang['Fix_MATCH_FORMAT'] = 'Check the matches of the event.';
$lang['Title_MATCH_OPPONENT'] = 'Opponent licence not valid or opponent missing from the file';
$lang['Detail_MATCH_OPPONENT'] = '{$a[column]}: « {$a[value]} ».';
$lang['Fix_MATCH_OPPONENT'] = 'ianseo writes the opponent\'s licence as it is entered: a foreign opponent goes out with his own number, not 999999. Check the opponent\'s licence; if he is foreign, nothing to change in the competition.';

// Archers missing from the file
$lang['Title_MISS_NO_QUAL'] = 'Archer missing from the file: no qualification record';
$lang['Fix_MISS_NO_QUAL'] = 'Open the participant list once: ianseo creates the missing records itself.';
$lang['Title_MISS_NO_DIVISION'] = 'Archer missing from the file: division unknown in this competition';
$lang['Fix_MISS_NO_DIVISION'] = 'Give the archer a division of the competition in the participant list.';
$lang['Title_MISS_NO_CLUB'] = 'Archer missing from the file: no club';
$lang['Fix_MISS_NO_CLUB'] = 'Give the archer his club in the participant list.';
$lang['Title_MISS_NO_SESSION'] = 'Archer missing from the file: no session';
$lang['Fix_MISS_NO_SESSION'] = 'Put the archer in a session (and on a target) in the target assignment.';
$lang['Title_MISS_NO_FACE'] = 'Archer missing from the file: no target face';
$lang['Fix_MISS_NO_FACE'] = 'Give the archer a target face in the participant list.';
$lang['Title_MISS_NO_DISTANCE'] = 'Archer missing from the file: no distance for his category';
$lang['Detail_MISS_NO_DISTANCE'] = 'Category {$a[cat]}.';
$lang['Fix_MISS_NO_DISTANCE'] = 'Add the distances of this division and class in the distance management.';
$lang['Title_MISS_DUP_SESSION'] = 'Archer missing from the file: same licence twice in one session';
$lang['Detail_MISS_DUP_SESSION'] = 'Licence « {$a[value]} », session {$a[session]}: only one of them is written.';
$lang['Fix_MISS_DUP_SESSION'] = 'Delete the double entry, or give each archer his own licence number (two archers without a licence in one session also count as a double).';
$lang['Title_MISS_DISCOVERY'] = 'Discovery archers: not sent (normal)';
$lang['Fix_MISS_DISCOVERY'] = 'Nothing to do: discovery categories have no federal ranking.';
$lang['Title_MISS_NO_SCORE'] = 'Archers without any score: not sent';
$lang['Fix_MISS_NO_SCORE'] = 'Nothing to do for an archer who did not shoot. If he did, enter his scores.';
$lang['Title_MISS_OTHER'] = 'Archer missing from the file, cause not found';
$lang['Fix_MISS_OTHER'] = 'Check the archer\'s entry in the participant list (division, class, club, target face, session).';

// Licence file
$lang['Title_LUF_MISSING'] = 'No French licence file in ianseo: licences not checked';
$lang['Fix_LUF_MISSING'] = 'Load the licence file (Participants, athletes synchronisation), then check again.';
$lang['Title_LUF_OLD'] = 'Old licence file';
$lang['Detail_LUF_OLD'] = 'Last load: {$a[value]}.';
$lang['Fix_LUF_OLD'] = 'Load the licence file again (Participants, athletes synchronisation): licences taken out since then are seen as unknown.';
$lang['Title_LUE_FOREIGN_AS_FRA'] = 'Foreign archer written with his own licence number';
$lang['Detail_LUE_FOREIGN_AS_FRA'] = 'Licence « {$a[value]} » found in the list of {$a[ioc]}, but the archer\'s lookup table is FRA.';
$lang['Fix_LUE_FOREIGN_AS_FRA'] = 'A foreign archer must go out with 999999: give him his own country as lookup table (add him again from his country\'s list).';
$lang['Title_LUE_UNKNOWN'] = 'Licence missing from the licence file';
$lang['Detail_LUE_UNKNOWN'] = 'Licence « {$a[value]} ».';
$lang['Fix_LUE_UNKNOWN'] = 'Check the number (typing error?). If the archer has just taken out his licence, update the licence file. A foreign archer must have his own country as lookup table, to go out with 999999.';
$lang['Title_LUE_FRENCH_AS_FOREIGN'] = 'French member written as a foreigner (999999): his result is lost';
$lang['Detail_LUE_FRENCH_AS_FOREIGN'] = 'Licence found in the French licence file, but the archer\'s lookup table is « {$a[ioc]} ».';
$lang['Fix_LUE_FRENCH_AS_FOREIGN'] = 'Give the archer the lookup table FRA: the FFTA export page lists these archers and switches them.';
$lang['Title_LUE_FOREIGN'] = 'Foreign archers: written with 999999';
$lang['Detail_LUE_FOREIGN'] = 'Own number « {$a[value]} » ({$a[ioc]}).';
$lang['Fix_LUE_FOREIGN'] = 'Nothing to do: the federation expects 999999 for every archer who is not a French member.';
$lang['Title_LUE_STATUS'] = 'Licence that does not allow competing';
$lang['Detail_LUE_STATUS'] = 'Status in the licence file: {$a[status]}.';
$lang['Fix_LUE_STATUS'] = 'Check the archer\'s licence with his club: a licence that does not allow competing is refused.';
$lang['Title_LUE_SEX'] = 'Sex different from the licence file';
$lang['Detail_LUE_SEX'] = 'TXT: {$a[value]}, licence file: {$a[file]}.';
$lang['Fix_LUE_SEX'] = 'Correct the archer\'s sex (and so his category) in the participant list.';
$lang['Title_LUE_NO_BIRTH'] = 'No date of birth in the licence file: category not checked';
$lang['Fix_LUE_NO_BIRTH'] = 'Nothing to do in the competition; check the category by hand.';
$lang['Title_LUE_CLUB'] = 'Club different from the licence file';
$lang['Detail_LUE_CLUB'] = 'TXT: {$a[value]}, licence file: {$a[file]} {$a[club]}.';
$lang['Fix_LUE_CLUB'] = 'Check the archer\'s club in the participant list: a change of club during the season, or an archer entered under the wrong club.';
$lang['Title_LUE_NAME'] = 'Name different from the licence file';
$lang['Detail_LUE_NAME'] = 'TXT: {$a[value]}, licence file: {$a[file]}.';
$lang['Fix_LUE_NAME'] = 'Check the archer\'s name and licence number in the participant list.';
$lang['Title_CAT_AGE'] = 'Age category not matching the year of birth';
$lang['Detail_CAT_AGE'] = 'Written {$a[cat]}, born in {$a[year]}: {$a[expected]} expected.';
$lang['Fix_CAT_AGE'] = 'Correct the archer\'s age class in the participant list. The extranet refuses the line: « La catégorie d\'âge ne correspond pas à celle de la licence ».';
$lang['Title_CAT_ABOVE_AGE'] = 'Age category above the year of birth: right only with a promotion for the season';
$lang['Detail_CAT_ABOVE_AGE'] = 'Written {$a[cat]}, born in {$a[year]}: {$a[expected]} by age.';
$lang['Fix_CAT_ABOVE_AGE'] = 'Right if the federation holds a promotion of the archer for the whole season (ianseo cannot see it). Otherwise, give him his age category, and the higher one as shooting class.';
$lang['Title_CAT_SURCLASS'] = 'Occasional promotion: refused if the archer holds a promotion for the season';
$lang['Detail_CAT_SURCLASS'] = 'Category {$a[cat]}, shooting in {$a[class]}. If refused, the extranet says: « La catégorie d\'âge ne correspond pas à celle de la licence, Fichier = {$a[cat]} / {$a[class]}, Base = {$a[class]} ».';
$lang['Fix_CAT_SURCLASS'] = 'Ask the archer or his club. Promotion for the whole season (registered with the federation): enter the higher category as age category. Promotion for this competition only: nothing to do.';
