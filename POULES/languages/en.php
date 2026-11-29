<?php
/**
 * English strings of the commentator view: the reference list of keys. A key
 * missing from another language falls back to this file.
 */

// Menu and update page
$lang['MenuTitle'] = 'Pools — stakes & live standings';
$lang['MenuView'] = 'Commentator view';
$lang['MenuUpdate'] = 'Module update';
$lang['UpdateTitle'] = 'Pools — module update';
$lang['BackToView'] = 'Back to the commentator view';

// Page frame and settings
$lang['PageTitle'] = 'Pools — commentator view';
$lang['Settings'] = 'Settings';
$lang['HomeTitle'] = 'ianseo menu';
$lang['PrefQ'] = 'Qualifying places';
$lang['PrefQLabel'] = 'Name of the next phase';
$lang['PrefR'] = 'Relegation places';
$lang['PrefRefresh'] = 'Refresh every';
$lang['SecondsUnit'] = 's';
$lang['PrefAlt'] = 'Alternate the events (20 s)';
$lang['DefaultQLabel'] = 'semi-finals';
$lang['Standings'] = 'Standings';
$lang['LastResults'] = 'Last results';
$lang['SortTitle'] = 'Change the order of the matches';

// Standings
$lang['ColTeam'] = 'Team';
$lang['ColPlayed'] = 'P';
$lang['ColWon'] = 'W';
$lang['ColLost'] = 'L';
$lang['ColPts'] = 'Pts';
$lang['ColMax'] = 'Max';
$lang['ColCanFinish'] = 'Can finish';
$lang['Tb1Title'] = 'First tie-break';
$lang['Tb2Title'] = 'Second tie-break';
$lang['TbSetsWon'] = 'Sets W';
$lang['TbEndsWon'] = 'Ends W';
$lang['TbSetsPlus'] = 'Sets +';
$lang['TbEndsPlus'] = 'Ends +';
$lang['TbScore'] = 'Score';
$lang['TbDiff'] = 'Diff';
$lang['TbOther'] = 'TB';
$lang['BadgeFirst'] = 'POOL WINNER';
$lang['BadgeQualified'] = 'QUALIFIED';
$lang['BadgeRace'] = 'IN THE RACE';
$lang['BadgeRelegated'] = 'RELEGATED';
$lang['BadgeThreat'] = 'AT RISK';
$lang['BadgeOut'] = 'OUT OF THE RACE';

// Round banner, matches and stakes
$lang['NoPools'] = 'No team round-robin pool in this competition.';
$lang['PoolDone'] = 'Pool finished';
$lang['FinalOnly'] = '— final standings';
$lang['FinalTopN'] = '— final standings · the top {$a[n]} go to the {$a[label]}';
$lang['RoundOf'] = 'Round {$a[r]} / {$a[n]}';
$lang['LiveCount1'] = '1 match in progress';
$lang['LiveCountN'] = '{$a} matches in progress';
$lang['StartAt'] = 'scheduled start {$a}';
$lang['TopNGo'] = 'The top {$a[n]} go to the {$a[label]}';
$lang['BottomNOut'] = 'The bottom {$a} are relegated';
$lang['RoundNext'] = 'Next round';
$lang['RoundLive'] = 'Current round';
$lang['SortedByTarget'] = '— by target';
$lang['SortedByStake'] = '— matches sorted by stake';
$lang['SortByStake'] = 'Sort by stake';
$lang['SortByTarget'] = 'Sort by target';
$lang['NoMatch'] = 'No match.';
$lang['AllDone'] = 'All pool matches are over.';
$lang['NoRoundDone'] = 'No round finished yet.';
$lang['TargetLbl'] = 'Target';
$lang['VsShort'] = 'vs';
$lang['StakeDuelQ'] = 'Head-to-head for the {$a}';
$lang['StakePlaysQ'] = '{$a[team]} plays for its place in the {$a[label]}';
$lang['StakeQIfWin'] = '{$a} through with a win';
$lang['StakeDuelR'] = 'Head-to-head to stay up';
$lang['StakePlaysR'] = '{$a} fights to stay up';
$lang['StakeRIfWin'] = '{$a} safe with a win';
$lang['StakeFirst'] = 'First place in the pool may be decided here';
$lang['StakeNone'] = 'No direct stake in the standings';
$lang['Foot'] = 'Updated {$a[time]} · automatic refresh every {$a[s]} s · "Max" = points still reachable · "Can finish" = mathematically possible range of final ranks';

// Team sheet: panel and tabs
$lang['Close'] = 'Close';
$lang['TabPool'] = 'In this pool';
$lang['TabPotential'] = 'Potential';
$lang['Loading'] = 'Loading…';
$lang['LoadError'] = 'The data could not be loaded.';
$lang['NoData'] = 'No data for this team.';

// Team sheet: in this pool
$lang['PtsN'] = '{$a} pts';
$lang['RecordWL'] = '{$a[w]} W · {$a[l]} L';
$lang['TiesN'] = '{$a} T';
$lang['CanFinish'] = 'Can still finish {$a}';
$lang['MaxPts'] = '{$a} pts at most';
$lang['HStakes'] = 'What is at stake';
$lang['SayDone'] = 'Pool over for this team: {$a}.';
$lang['SayQualified'] = 'Through to the {$a}.';
$lang['SayQualOut'] = 'Can no longer reach the {$a}.';
$lang['SayQualDepends'] = 'Even by winning everything, its place in the {$a} depends on other results.';
$lang['SayQualWins'] = 'Through to the {$a[label]} with {$a[wins]} in {$a[left]}.';
$lang['SayQualAll'] = 'Through to the {$a[label]} by winning {$a[left]}.';
$lang['SayFirstSecured'] = 'Sure to top the pool.';
$lang['SayFirstDepends'] = 'Can still top the pool, but needs other results to go its way.';
$lang['SayFirstWins'] = 'Sure to top the pool with {$a[wins]} in {$a[left]}.';
$lang['SayFirstAll'] = 'Sure to top the pool by winning {$a[left]}.';
$lang['SayRelegated'] = 'Relegated.';
$lang['SaySafeDepends'] = 'Even by winning everything, staying up depends on other results.';
$lang['SaySafeWins'] = 'Safe from relegation with {$a[wins]} in {$a[left]}.';
$lang['SaySafeAll'] = 'Safe from relegation by winning {$a[left]}.';
$lang['Wins1'] = '1 win';
$lang['WinsN'] = '{$a} wins';
$lang['Left1'] = 'its last match';
$lang['LeftN'] = 'its last {$a} matches';
$lang['HForm'] = 'Form';
$lang['FormW'] = 'W';
$lang['FormL'] = 'L';
$lang['FormT'] = 'T';
$lang['RoundN'] = 'Round {$a}';
$lang['StreakWin1'] = '1 win in a row';
$lang['StreakWinN'] = '{$a} wins in a row';
$lang['StreakLoss1'] = '1 defeat in a row';
$lang['StreakLossN'] = '{$a} defeats in a row';
$lang['HShooting'] = 'Shooting in this pool';
$lang['KAvgArrow'] = 'Points per arrow';
$lang['KAvgEnd'] = 'Points per end';
$lang['KTens'] = '10s and Xs';
$lang['XN'] = '{$a} X';
$lang['KLow'] = 'Arrows at 7 or less';
$lang['KBestEnd'] = 'Best end';
$lang['KWorstEnd'] = 'Weakest end';
$lang['KEnds'] = 'Ends';
$lang['EndsWTL'] = '{$a[w]} won · {$a[t]} tied · {$a[l]} lost';
$lang['KFirstEnd'] = 'First end won';
$lang['KSets'] = 'Set points (for–against)';
$lang['KPoints'] = 'Points per match (for–against)';
$lang['BestAvg'] = 'Best average of the pool';
$lang['NthAvg'] = '{$a} best average of the pool';
$lang['SayShootBetter'] = '{$a[shoot]} but {$a[rank]} in the standings: deserves better.';
$lang['SayShootWorse'] = 'Only the {$a[shoot]}, yet {$a[rank]} in the standings: wins more than its shooting suggests.';
$lang['SayShootSame'] = '{$a[shoot]}, {$a[rank]} in the standings: in line with its shooting.';
$lang['HCharacter'] = 'Character';
$lang['SayClose'] = 'Close matches: {$a[w]} W – {$a[l]} L.';
$lang['SayComeback1'] = 'Won 1 match after trailing.';
$lang['SayComebackN'] = 'Won {$a} matches after trailing.';
$lang['SayBlown1'] = 'Lost 1 match it was leading.';
$lang['SayBlownN'] = 'Lost {$a} matches it was leading.';
$lang['SayShootOff'] = 'Shoot-offs: {$a[w]} W – {$a[l]} L.';
$lang['NothingSpecial'] = 'Nothing particular so far.';
$lang['HPlayed'] = 'Matches played';
$lang['HRemaining'] = 'Still to play';
$lang['ColRound'] = 'Round';
$lang['ColOpponent'] = 'Opponent';
$lang['ColScore'] = 'Score';
$lang['ColAvg'] = 'Pts/arrow';
$lang['ColTime'] = 'Time';
$lang['ColOppRank'] = 'Opponent now';
$lang['SayCalendarHard'] = 'Tough schedule: average place of its remaining opponents {$a}.';
$lang['SayCalendarEasy'] = 'Favourable schedule: average place of its remaining opponents {$a}.';
$lang['SayCalendarMid'] = 'Balanced schedule: average place of its remaining opponents {$a}.';

// Team sheet: potential
$lang['ThisCompetition'] = 'This competition';
$lang['BasedOn'] = 'Based on: {$a}';
$lang['NoRefs'] = 'No reference competition chosen.';
$lang['ChooseRefs'] = 'Reference competitions…';
$lang['RefsSuggested'] = 'Suggested: the same competition last season. Open the list to confirm or change it.';
$lang['HPotential'] = 'Potential';
$lang['PerArrow'] = 'points per arrow expected';
$lang['PotFull'] = 'Mean of the averages of its {$a[n]} best archers.';
$lang['PotPartial'] = 'Only {$a[n]} of the {$a[of]} archers of a team have scores: partial estimate.';
$lang['PotRank'] = '{$a[rank]} potential of the pool (out of {$a[of]}).';
$lang['PotUnknown'] = 'None of its archers has a score in the reference competitions.';
$lang['SayAbovePot'] = 'Shooting {$a[avg]} per arrow in this pool: above its potential ({$a[diff]}).';
$lang['SayBelowPot'] = 'Shooting {$a[avg]} per arrow in this pool: below its potential ({$a[diff]}).';
$lang['SayAtPot'] = 'Shooting {$a[avg]} per arrow in this pool: right at its potential ({$a[diff]}).';
$lang['HArchers'] = 'Archers';
$lang['NoArchers'] = 'No archer found for this team.';
$lang['Declared'] = 'In the declared team';
$lang['ArcherAvg'] = 'average {$a[mean]} · best {$a[best]} per arrow';
$lang['NoRounds'] = 'no score in the reference competitions';
$lang['NatOutdoor'] = 'National outdoor ranking: {$a[rank]} / {$a[of]} (avg {$a[avg]})';
$lang['NatIndoor'] = 'National indoor ranking: {$a[rank]} / {$a[of]} (avg {$a[avg]})';
$lang['HHistory'] = 'Club\'s past results';
$lang['NoHistory'] = 'No result of the club in the reference competitions.';
$lang['ColCompetition'] = 'Competition';
$lang['ColRank'] = 'Final rank';
$lang['ColRecord'] = 'Matches';
$lang['HMeetings'] = 'Earlier meetings with the teams of this pool';
$lang['NoMeetings'] = 'No earlier meeting in the reference competitions.';
$lang['MeetSummary'] = '{$a[w]} W – {$a[l]} L';
$lang['SO'] = 'SO';
$lang['H2HLine'] = 'Already met: {$a[a]} {$a[wa]} – {$a[wb]} {$a[b]} (last time: {$a[comp]}, won by {$a[winner]} {$a[score]})';

// Reference competitions dialog
$lang['RefsTitle'] = 'Reference competitions';
$lang['RefsLead'] = 'The potential of the teams, the past results of the clubs and the earlier meetings are read only from the competitions ticked here. The choice belongs to this competition: everyone who opens this view sees the same list.';
$lang['RefsReadOnly'] = 'Only an organiser allowed to edit the round robin can change this list.';
$lang['RefsCurrent'] = 'Also count this competition (its qualification round)';
$lang['RefsNone'] = 'No competition of the server shares a club with this pool. Search by name or code below.';
$lang['RefsSearch'] = 'Search a competition by name or code';
$lang['RefsNoMatch'] = 'No competition matches.';
$lang['SharedClubs1'] = '1 club in common';
$lang['SharedClubsN'] = '{$a} clubs in common';
$lang['Cancel'] = 'Cancel';
$lang['Save'] = 'Save';
$lang['SaveError'] = 'The list could not be saved.';

// Match scorecard
$lang['SheetTitle'] = 'Scorecard — {$a}';
$lang['TargetN'] = 'Target {$a}';
$lang['MatchLive'] = 'In progress';
$lang['MatchDone'] = 'Finished';
$lang['MatchTodo'] = 'Not started yet';
$lang['Versus'] = 'vs';
$lang['ColEnd'] = 'End';
$lang['ColArrows'] = 'Arrows';
$lang['ColTotal'] = 'Total';
$lang['ColSetPts'] = 'Set pts';
$lang['ColCumul'] = 'Running';
$lang['SheetStat'] = '{$a[avg]} pts/arrow · {$a[tens]} × 10 (incl. {$a[x]} X)';
