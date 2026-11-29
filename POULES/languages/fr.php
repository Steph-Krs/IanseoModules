<?php
/**
 * French strings of the commentator view. Keys missing here fall back to the
 * English file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'Poules — Enjeux & classement live';
$lang['MenuView'] = 'Vue commentateur';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'Poules — Mise à jour du module';
$lang['BackToView'] = 'Retour à la vue commentateur';

// Page frame and settings
$lang['PageTitle'] = 'Poules — vue commentateur';
$lang['Settings'] = 'Réglages';
$lang['HomeTitle'] = 'Menu ianseo';
$lang['PrefQ'] = 'Places qualificatives';
$lang['PrefQLabel'] = 'Nom de la phase suivante';
$lang['PrefR'] = 'Places de relégation';
$lang['PrefRefresh'] = 'Rafraîchir toutes les';
$lang['SecondsUnit'] = 's';
$lang['PrefAlt'] = 'Alterner les épreuves (20 s)';
$lang['DefaultQLabel'] = 'demi-finales';
$lang['Standings'] = 'Classement';
$lang['LastResults'] = 'Derniers résultats';
$lang['SortTitle'] = 'Changer l\'ordre d\'affichage des matchs';

// Standings
$lang['ColTeam'] = 'Équipe';
$lang['ColPlayed'] = 'J';
$lang['ColWon'] = 'V';
$lang['ColLost'] = 'D';
$lang['ColPts'] = 'Pts';
$lang['ColMax'] = 'Max';
$lang['ColCanFinish'] = 'Peut finir';
$lang['Tb1Title'] = '1er critère de départage';
$lang['Tb2Title'] = '2e critère de départage';
$lang['TbSetsWon'] = 'Sets G';
$lang['TbEndsWon'] = 'Volées G';
$lang['TbSetsPlus'] = 'Sets +';
$lang['TbEndsPlus'] = 'Volées +';
$lang['TbScore'] = 'Score';
$lang['TbDiff'] = 'Diff';
$lang['TbOther'] = 'TB';
$lang['BadgeFirst'] = '1RE DE POULE';
$lang['BadgeQualified'] = 'QUALIFIÉE';
$lang['BadgeRace'] = 'EN COURSE';
$lang['BadgeRelegated'] = 'RELÉGUÉE';
$lang['BadgeThreat'] = 'MENACÉE';
$lang['BadgeOut'] = 'HORS COURSE';

// Round banner, matches and stakes
$lang['NoPools'] = 'Aucune poule Round Robin par équipes dans cette compétition.';
$lang['PoolDone'] = 'Poule terminée';
$lang['FinalOnly'] = '— classement final';
$lang['FinalTopN'] = '— classement final · les {$a[n]} premières en {$a[label]}';
$lang['RoundOf'] = 'Round {$a[r]} / {$a[n]}';
$lang['LiveCount1'] = '1 match en cours';
$lang['LiveCountN'] = '{$a} matchs en cours';
$lang['StartAt'] = 'départ prévu à {$a}';
$lang['TopNGo'] = 'Les {$a[n]} premières iront en {$a[label]}';
$lang['BottomNOut'] = 'Les {$a} dernières sont reléguées';
$lang['RoundNext'] = 'Prochain round';
$lang['RoundLive'] = 'Round en cours';
$lang['SortedByTarget'] = '— par ordre de cibles';
$lang['SortedByStake'] = '— matchs classés par enjeu';
$lang['SortByStake'] = 'Trier par enjeu';
$lang['SortByTarget'] = 'Trier par cible';
$lang['NoMatch'] = 'Aucun match.';
$lang['AllDone'] = 'Tous les matchs de poule sont terminés.';
$lang['NoRoundDone'] = 'Aucun round terminé.';
$lang['TargetLbl'] = 'Cible';
$lang['VsShort'] = 'vs';
$lang['StakeDuelQ'] = 'Duel direct pour les {$a}';
$lang['StakePlaysQ'] = '{$a[team]} joue sa place en {$a[label]}';
$lang['StakeQIfWin'] = '{$a} qualifiée en cas de victoire';
$lang['StakeDuelR'] = 'Duel direct pour le maintien';
$lang['StakePlaysR'] = '{$a} joue son maintien';
$lang['StakeRIfWin'] = '{$a} sauvée en cas de victoire';
$lang['StakeFirst'] = 'La 1re place de poule peut se jouer ici';
$lang['StakeNone'] = 'Sans enjeu direct au classement';
$lang['Foot'] = 'Mise à jour {$a[time]} · rafraîchissement automatique toutes les {$a[s]} s · « Max » = points encore atteignables · « Peut finir » = fourchette de classement final mathématiquement possible';

// Team sheet: panel and tabs
$lang['Close'] = 'Fermer';
$lang['TabPool'] = 'Dans cette poule';
$lang['TabPotential'] = 'Potentiel';
$lang['Loading'] = 'Chargement…';
$lang['LoadError'] = 'Les données n\'ont pas pu être chargées.';
$lang['NoData'] = 'Aucune donnée pour cette équipe.';

// Team sheet: in this pool
$lang['PtsN'] = '{$a} pts';
$lang['RecordWL'] = '{$a[w]} V · {$a[l]} D';
$lang['TiesN'] = '{$a} N';
$lang['CanFinish'] = 'Peut encore finir {$a}';
$lang['MaxPts'] = '{$a} pts au maximum';
$lang['HStakes'] = 'Ce qui se joue';
$lang['SayDone'] = 'Poule terminée pour elle : {$a}.';
$lang['SayQualified'] = 'Qualifiée en {$a}.';
$lang['SayQualOut'] = 'Ne peut plus aller en {$a}.';
$lang['SayQualDepends'] = 'Même en gagnant tout, sa place en {$a} dépend d\'autres résultats.';
$lang['SayQualWins'] = 'Qualifiée en {$a[label]} avec {$a[wins]} sur {$a[left]}.';
$lang['SayQualAll'] = 'Qualifiée en {$a[label]} en gagnant {$a[left]}.';
$lang['SayFirstSecured'] = 'Assurée de finir 1re de poule.';
$lang['SayFirstDepends'] = 'Peut encore finir 1re de poule, mais dépend d\'autres résultats.';
$lang['SayFirstWins'] = '1re de poule assurée avec {$a[wins]} sur {$a[left]}.';
$lang['SayFirstAll'] = '1re de poule assurée en gagnant {$a[left]}.';
$lang['SayRelegated'] = 'Reléguée.';
$lang['SaySafeDepends'] = 'Même en gagnant tout, son maintien dépend d\'autres résultats.';
$lang['SaySafeWins'] = 'Maintien assuré avec {$a[wins]} sur {$a[left]}.';
$lang['SaySafeAll'] = 'Maintien assuré en gagnant {$a[left]}.';
$lang['Wins1'] = '1 victoire';
$lang['WinsN'] = '{$a} victoires';
$lang['Left1'] = 'son dernier match';
$lang['LeftN'] = 'ses {$a} derniers matchs';
$lang['HForm'] = 'Forme';
$lang['FormW'] = 'V';
$lang['FormL'] = 'D';
$lang['FormT'] = 'N';
$lang['RoundN'] = 'Round {$a}';
$lang['StreakWin1'] = '1 victoire d\'affilée';
$lang['StreakWinN'] = '{$a} victoires d\'affilée';
$lang['StreakLoss1'] = '1 défaite d\'affilée';
$lang['StreakLossN'] = '{$a} défaites d\'affilée';
$lang['HShooting'] = 'Tir dans cette poule';
$lang['KAvgArrow'] = 'Points par flèche';
$lang['KAvgEnd'] = 'Points par volée';
$lang['KTens'] = '10 et X';
$lang['XN'] = '{$a} X';
$lang['KLow'] = 'Flèches à 7 ou moins';
$lang['KBestEnd'] = 'Meilleure volée';
$lang['KWorstEnd'] = 'Volée la plus faible';
$lang['KEnds'] = 'Volées';
$lang['EndsWTL'] = '{$a[w]} gagnées · {$a[t]} nulles · {$a[l]} perdues';
$lang['KFirstEnd'] = '1re volée gagnée';
$lang['KSets'] = 'Points de sets (pour–contre)';
$lang['KPoints'] = 'Points par match (pour–contre)';
$lang['BestAvg'] = 'Meilleure moyenne de la poule';
$lang['NthAvg'] = '{$a} meilleure moyenne de la poule';
$lang['SayShootBetter'] = '{$a[shoot]} mais {$a[rank]} au classement : mérite mieux.';
$lang['SayShootWorse'] = 'Seulement {$a[shoot]}, mais {$a[rank]} au classement : plus efficace que précise.';
$lang['SayShootSame'] = '{$a[shoot]}, {$a[rank]} au classement : conforme à son tir.';
$lang['HCharacter'] = 'Caractère';
$lang['SayClose'] = 'Matchs serrés : bilan {$a[w]} V – {$a[l]} D.';
$lang['SayComeback1'] = 'A gagné 1 match après avoir été menée.';
$lang['SayComebackN'] = 'A gagné {$a} matchs après avoir été menée.';
$lang['SayBlown1'] = 'A perdu 1 match qu\'elle menait.';
$lang['SayBlownN'] = 'A perdu {$a} matchs qu\'elle menait.';
$lang['SayShootOff'] = 'Barrages : bilan {$a[w]} V – {$a[l]} D.';
$lang['NothingSpecial'] = 'Rien de particulier pour l\'instant.';
$lang['HPlayed'] = 'Matchs joués';
$lang['HRemaining'] = 'Reste à jouer';
$lang['ColRound'] = 'Round';
$lang['ColOpponent'] = 'Adversaire';
$lang['ColScore'] = 'Score';
$lang['ColAvg'] = 'Pts/flèche';
$lang['ColTime'] = 'Heure';
$lang['ColOppRank'] = 'Adversaire actuellement';
$lang['SayCalendarHard'] = 'Calendrier difficile : place moyenne de ses adversaires restants {$a}.';
$lang['SayCalendarEasy'] = 'Calendrier favorable : place moyenne de ses adversaires restants {$a}.';
$lang['SayCalendarMid'] = 'Calendrier équilibré : place moyenne de ses adversaires restants {$a}.';

// Team sheet: potential
$lang['ThisCompetition'] = 'Compétition en cours';
$lang['BasedOn'] = 'D\'après : {$a}';
$lang['NoRefs'] = 'Aucune compétition de référence choisie.';
$lang['ChooseRefs'] = 'Compétitions de référence…';
$lang['RefsSuggested'] = 'Proposée : la même compétition la saison passée. Ouvrez la liste pour confirmer ou changer.';
$lang['HPotential'] = 'Potentiel';
$lang['PerArrow'] = 'points par flèche attendus';
$lang['PotFull'] = 'Moyenne des {$a[n]} meilleurs archers de l\'équipe.';
$lang['PotPartial'] = 'Seuls {$a[n]} des {$a[of]} archers d\'une équipe ont des scores : estimation partielle.';
$lang['PotRank'] = '{$a[rank]} potentiel de la poule (sur {$a[of]}).';
$lang['PotUnknown'] = 'Aucun de ses archers n\'a de score dans les compétitions de référence.';
$lang['SayAbovePot'] = 'Tire à {$a[avg]} par flèche dans cette poule : au-dessus de son potentiel ({$a[diff]}).';
$lang['SayBelowPot'] = 'Tire à {$a[avg]} par flèche dans cette poule : en dessous de son potentiel ({$a[diff]}).';
$lang['SayAtPot'] = 'Tire à {$a[avg]} par flèche dans cette poule : à son niveau ({$a[diff]}).';
$lang['HArchers'] = 'Archers';
$lang['NoArchers'] = 'Aucun archer trouvé pour cette équipe.';
$lang['Declared'] = 'Dans l\'équipe déclarée';
$lang['ArcherAvg'] = 'moyenne {$a[mean]} · meilleure {$a[best]} par flèche';
$lang['NoRounds'] = 'aucun score dans les compétitions de référence';
$lang['NatOutdoor'] = 'Classement national TAE : {$a[rank]} / {$a[of]} (moy. {$a[avg]})';
$lang['NatIndoor'] = 'Classement national salle : {$a[rank]} / {$a[of]} (moy. {$a[avg]})';
$lang['HHistory'] = 'Parcours du club';
$lang['NoHistory'] = 'Aucun résultat du club dans les compétitions de référence.';
$lang['ColCompetition'] = 'Compétition';
$lang['ColRank'] = 'Classement';
$lang['ColRecord'] = 'Matchs';
$lang['HMeetings'] = 'Rencontres précédentes avec les équipes de la poule';
$lang['NoMeetings'] = 'Aucune rencontre précédente dans les compétitions de référence.';
$lang['MeetSummary'] = 'bilan {$a[w]} V – {$a[l]} D';
$lang['SO'] = 'barrage';
$lang['H2HLine'] = 'Déjà opposées : {$a[a]} {$a[wa]} – {$a[wb]} {$a[b]} (dernière fois : {$a[comp]}, victoire de {$a[winner]} {$a[score]})';

// Reference competitions dialog
$lang['RefsTitle'] = 'Compétitions de référence';
$lang['RefsLead'] = 'Le potentiel des équipes, le parcours des clubs et les rencontres précédentes sont lus uniquement dans les compétitions cochées ici. Le choix appartient à la compétition : tous ceux qui ouvrent cette vue voient la même liste.';
$lang['RefsReadOnly'] = 'Seul un organisateur autorisé à modifier les poules peut changer cette liste.';
$lang['RefsCurrent'] = 'Prendre aussi en compte la compétition en cours (ses qualifications)';
$lang['RefsNone'] = 'Aucune compétition du serveur n\'a de club en commun avec cette poule. Cherchez par nom ou par code ci-dessous.';
$lang['RefsSearch'] = 'Chercher une compétition par nom ou par code';
$lang['RefsNoMatch'] = 'Aucune compétition ne correspond.';
$lang['SharedClubs1'] = '1 club en commun';
$lang['SharedClubsN'] = '{$a} clubs en commun';
$lang['Cancel'] = 'Annuler';
$lang['Save'] = 'Enregistrer';
$lang['SaveError'] = 'La liste n\'a pas pu être enregistrée.';

// Match scorecard
$lang['SheetTitle'] = 'Feuille de marque — {$a}';
$lang['TargetN'] = 'Cible {$a}';
$lang['MatchLive'] = 'En cours';
$lang['MatchDone'] = 'Terminé';
$lang['MatchTodo'] = 'Pas encore commencé';
$lang['Versus'] = 'contre';
$lang['ColEnd'] = 'Volée';
$lang['ColArrows'] = 'Flèches';
$lang['ColTotal'] = 'Total';
$lang['ColSetPts'] = 'Pts sets';
$lang['ColCumul'] = 'Cumul';
$lang['SheetStat'] = '{$a[avg]} pts/flèche · {$a[tens]} × 10 (dont {$a[x]} X)';
