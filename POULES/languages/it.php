<?php
/**
 * Italian strings of the commentator view. Keys missing here fall back to the
 * English file, which holds the reference list. Vocabulary of the ianseo core:
 * girone (pool), turno (round), volée, piazzola, punti set, spareggio.
 */

// Menu and update page
$lang['MenuTitle'] = 'Gironi — posta in gioco e classifica in diretta';
$lang['MenuView'] = 'Vista del commentatore';
$lang['MenuUpdate'] = 'Aggiornamento del modulo';
$lang['UpdateTitle'] = 'Gironi — aggiornamento del modulo';
$lang['BackToView'] = 'Torna alla vista del commentatore';

// Page frame and settings
$lang['PageTitle'] = 'Gironi — vista del commentatore';
$lang['Settings'] = 'Impostazioni';
$lang['HomeTitle'] = 'Menu di ianseo';
$lang['PrefQ'] = 'Posti qualificanti';
$lang['PrefQLabel'] = 'Nome della fase successiva';
$lang['PrefR'] = 'Posti di retrocessione';
$lang['PrefRefresh'] = 'Aggiorna ogni';
$lang['SecondsUnit'] = 's';
$lang['PrefAlt'] = 'Alterna gli eventi (20 s)';
$lang['DefaultQLabel'] = 'semifinali';
$lang['Standings'] = 'Classifica';
$lang['LastResults'] = 'Ultimi risultati';
$lang['SortTitle'] = 'Cambia l\'ordine degli scontri';

// Standings
$lang['ColTeam'] = 'Squadra';
$lang['ColPlayed'] = 'G';
$lang['ColWon'] = 'V';
$lang['ColLost'] = 'P';
$lang['ColPts'] = 'Pti';
$lang['ColMax'] = 'Max';
$lang['ColCanFinish'] = 'Può finire';
$lang['Tb1Title'] = 'Primo criterio di spareggio';
$lang['Tb2Title'] = 'Secondo criterio di spareggio';
$lang['TbSetsWon'] = 'Set V';
$lang['TbEndsWon'] = 'Volée V';
$lang['TbSetsPlus'] = 'Set +';
$lang['TbEndsPlus'] = 'Volée +';
$lang['TbScore'] = 'Punteggio';
$lang['TbDiff'] = 'Diff';
$lang['TbOther'] = 'Spar.';
$lang['BadgeFirst'] = '1ª DEL GIRONE';
$lang['BadgeQualified'] = 'QUALIFICATA';
$lang['BadgeRace'] = 'IN CORSA';
$lang['BadgeRelegated'] = 'RETROCESSA';
$lang['BadgeThreat'] = 'A RISCHIO';
$lang['BadgeOut'] = 'FUORI CORSA';

// Round banner, matches and stakes
$lang['NoPools'] = 'Nessun girone all\'italiana a squadre in questa gara.';
$lang['PoolDone'] = 'Girone concluso';
$lang['FinalOnly'] = '— classifica finale';
$lang['FinalTopN'] = '— classifica finale · le prime {$a[n]} vanno in {$a[label]}';
$lang['RoundOf'] = 'Turno {$a[r]} / {$a[n]}';
$lang['LiveCount1'] = '1 scontro in corso';
$lang['LiveCountN'] = '{$a} scontri in corso';
$lang['StartAt'] = 'inizio previsto alle {$a}';
$lang['TopNGo'] = 'Le prime {$a[n]} vanno in {$a[label]}';
$lang['BottomNOut'] = 'Le ultime {$a} retrocedono';
$lang['RoundNext'] = 'Prossimo turno';
$lang['RoundLive'] = 'Turno in corso';
$lang['SortedByTarget'] = '— per piazzola';
$lang['SortedByStake'] = '— scontri ordinati per importanza';
$lang['SortByStake'] = 'Ordina per importanza';
$lang['SortByTarget'] = 'Ordina per piazzola';
$lang['NoMatch'] = 'Nessuno scontro.';
$lang['AllDone'] = 'Tutti gli scontri del girone sono conclusi.';
$lang['NoRoundDone'] = 'Nessun turno ancora concluso.';
$lang['TargetLbl'] = 'Piazzola';
$lang['VsShort'] = 'vs';
$lang['StakeDuelQ'] = 'Scontro diretto per le {$a}';
$lang['StakePlaysQ'] = '{$a[team]} si gioca il posto in {$a[label]}';
$lang['StakeQIfWin'] = '{$a} qualificata in caso di vittoria';
$lang['StakeDuelR'] = 'Scontro diretto per la salvezza';
$lang['StakePlaysR'] = '{$a} si gioca la salvezza';
$lang['StakeRIfWin'] = '{$a} salva in caso di vittoria';
$lang['StakeFirst'] = 'Il primo posto del girone può decidersi qui';
$lang['StakeNone'] = 'Nessuna conseguenza diretta sulla classifica';
$lang['Foot'] = 'Aggiornato {$a[time]} · aggiornamento automatico ogni {$a[s]} s · «Max» = punti ancora raggiungibili · «Può finire» = intervallo di posizioni finali matematicamente possibile';

// Team sheet: panel and tabs
$lang['Close'] = 'Chiudi';
$lang['TabPool'] = 'In questo girone';
$lang['TabPotential'] = 'Potenziale';
$lang['Loading'] = 'Caricamento…';
$lang['LoadError'] = 'Non è stato possibile caricare i dati.';
$lang['NoData'] = 'Nessun dato per questa squadra.';

// Team sheet: in this pool
$lang['PtsN'] = '{$a} pti';
$lang['RecordWL'] = '{$a[w]} V · {$a[l]} P';
$lang['TiesN'] = '{$a} N';
$lang['CanFinish'] = 'Può ancora finire {$a}';
$lang['MaxPts'] = '{$a} pti al massimo';
$lang['HStakes'] = 'Che cosa è in gioco';
$lang['SayDone'] = 'Girone concluso per questa squadra: {$a}.';
$lang['SayQualified'] = 'Qualificata per le {$a}.';
$lang['SayQualOut'] = 'Non può più arrivare alle {$a}.';
$lang['SayQualDepends'] = 'Anche vincendo tutto, il suo posto in {$a} dipende da altri risultati.';
$lang['SayQualWins'] = 'Qualificata per le {$a[label]} con {$a[wins]} su {$a[left]}.';
$lang['SayQualAll'] = 'Qualificata per le {$a[label]} vincendo {$a[left]}.';
$lang['SayFirstSecured'] = 'Sicura del primo posto del girone.';
$lang['SayFirstDepends'] = 'Può ancora finire prima nel girone, ma dipende da altri risultati.';
$lang['SayFirstWins'] = 'Primo posto del girone sicuro con {$a[wins]} su {$a[left]}.';
$lang['SayFirstAll'] = 'Primo posto del girone sicuro vincendo {$a[left]}.';
$lang['SayRelegated'] = 'Retrocessa.';
$lang['SaySafeDepends'] = 'Anche vincendo tutto, la sua salvezza dipende da altri risultati.';
$lang['SaySafeWins'] = 'Salvezza sicura con {$a[wins]} su {$a[left]}.';
$lang['SaySafeAll'] = 'Salvezza sicura vincendo {$a[left]}.';
$lang['Wins1'] = '1 vittoria';
$lang['WinsN'] = '{$a} vittorie';
$lang['Left1'] = 'il suo ultimo scontro';
$lang['LeftN'] = 'i suoi ultimi {$a} scontri';
$lang['HForm'] = 'Forma';
$lang['FormW'] = 'V';
$lang['FormL'] = 'P';
$lang['FormT'] = 'N';
$lang['RoundN'] = 'Turno {$a}';
$lang['StreakWin1'] = '1 vittoria di fila';
$lang['StreakWinN'] = '{$a} vittorie di fila';
$lang['StreakLoss1'] = '1 sconfitta di fila';
$lang['StreakLossN'] = '{$a} sconfitte di fila';
$lang['HShooting'] = 'Tiro in questo girone';
$lang['KAvgArrow'] = 'Punti per freccia';
$lang['KAvgEnd'] = 'Punti per volée';
$lang['KTens'] = '10 e X';
$lang['XN'] = '{$a} X';
$lang['KLow'] = 'Frecce da 7 o meno';
$lang['KBestEnd'] = 'Volée migliore';
$lang['KWorstEnd'] = 'Volée più debole';
$lang['KEnds'] = 'Volée';
$lang['EndsWTL'] = '{$a[w]} vinte · {$a[t]} pari · {$a[l]} perse';
$lang['KFirstEnd'] = 'Prima volée vinta';
$lang['KSets'] = 'Punti set (fatti–subiti)';
$lang['KPoints'] = 'Punti per scontro (fatti–subiti)';
$lang['BestAvg'] = 'Migliore media del girone';
$lang['NthAvg'] = '{$a} nella media del girone';
$lang['SayShootBetter'] = '{$a[shoot]}, ma {$a[rank]} in classifica: meriterebbe di più.';
$lang['SayShootWorse'] = 'Solo {$a[shoot]}, ma {$a[rank]} in classifica: vince più di quanto il suo tiro lasci pensare.';
$lang['SayShootSame'] = '{$a[shoot]}, {$a[rank]} in classifica: in linea con il suo tiro.';
$lang['HCharacter'] = 'Carattere';
$lang['SayClose'] = 'Scontri combattuti: {$a[w]} V – {$a[l]} P.';
$lang['SayComeback1'] = 'Ha vinto 1 scontro dopo essere stata in svantaggio.';
$lang['SayComebackN'] = 'Ha vinto {$a} scontri dopo essere stata in svantaggio.';
$lang['SayBlown1'] = 'Ha perso 1 scontro che stava conducendo.';
$lang['SayBlownN'] = 'Ha perso {$a} scontri che stava conducendo.';
$lang['SayShootOff'] = 'Spareggi: {$a[w]} V – {$a[l]} P.';
$lang['NothingSpecial'] = 'Niente di particolare per ora.';
$lang['HPlayed'] = 'Scontri disputati';
$lang['HRemaining'] = 'Da disputare';
$lang['ColRound'] = 'Turno';
$lang['ColOpponent'] = 'Avversaria';
$lang['ColScore'] = 'Risultato';
$lang['ColAvg'] = 'Pti/freccia';
$lang['ColTime'] = 'Ora';
$lang['ColOppRank'] = 'Avversaria ora';
$lang['SayCalendarHard'] = 'Calendario difficile: posizione media delle avversarie rimanenti {$a}.';
$lang['SayCalendarEasy'] = 'Calendario favorevole: posizione media delle avversarie rimanenti {$a}.';
$lang['SayCalendarMid'] = 'Calendario equilibrato: posizione media delle avversarie rimanenti {$a}.';

// Team sheet: potential
$lang['ThisCompetition'] = 'Questa gara';
$lang['BasedOn'] = 'In base a: {$a}';
$lang['NoRefs'] = 'Nessuna gara di riferimento scelta.';
$lang['ChooseRefs'] = 'Gare di riferimento…';
$lang['RefsSuggested'] = 'Proposta: la stessa gara della stagione scorsa. Apra l\'elenco per confermarla o cambiarla.';
$lang['HPotential'] = 'Potenziale';
$lang['PerArrow'] = 'punti per freccia attesi';
$lang['PotFull'] = 'Media delle medie dei suoi {$a[n]} migliori arcieri.';
$lang['PotPartial'] = 'Solo {$a[n]} dei {$a[of]} arcieri di una squadra hanno punteggi: stima parziale.';
$lang['PotRank'] = '{$a[rank]} per potenziale nel girone (su {$a[of]}).';
$lang['PotUnknown'] = 'Nessuno dei suoi arcieri ha un punteggio nelle gare di riferimento.';
$lang['SayAbovePot'] = 'Tira a {$a[avg]} per freccia in questo girone: sopra il suo potenziale ({$a[diff]}).';
$lang['SayBelowPot'] = 'Tira a {$a[avg]} per freccia in questo girone: sotto il suo potenziale ({$a[diff]}).';
$lang['SayAtPot'] = 'Tira a {$a[avg]} per freccia in questo girone: in linea con il suo potenziale ({$a[diff]}).';
$lang['HArchers'] = 'Arcieri';
$lang['NoArchers'] = 'Nessun arciere trovato per questa squadra.';
$lang['Declared'] = 'Nella squadra dichiarata';
$lang['ArcherAvg'] = 'media {$a[mean]} · migliore {$a[best]} per freccia';
$lang['NoRounds'] = 'nessun punteggio nelle gare di riferimento';
$lang['NatOutdoor'] = 'Ranking nazionale all\'aperto: {$a[rank]} / {$a[of]} (media {$a[avg]})';
$lang['NatIndoor'] = 'Ranking nazionale indoor: {$a[rank]} / {$a[of]} (media {$a[avg]})';
$lang['HHistory'] = 'Percorso della società';
$lang['NoHistory'] = 'Nessun risultato della società nelle gare di riferimento.';
$lang['ColCompetition'] = 'Gara';
$lang['ColRank'] = 'Posizione finale';
$lang['ColRecord'] = 'Scontri';
$lang['HMeetings'] = 'Precedenti con le squadre di questo girone';
$lang['NoMeetings'] = 'Nessun precedente nelle gare di riferimento.';
$lang['MeetSummary'] = '{$a[w]} V – {$a[l]} P';
$lang['SO'] = 'spareggio';
$lang['H2HLine'] = 'Già affrontate: {$a[a]} {$a[wa]} – {$a[wb]} {$a[b]} (ultima volta: {$a[comp]}, vittoria di {$a[winner]} {$a[score]})';

// Reference competitions dialog
$lang['RefsTitle'] = 'Gare di riferimento';
$lang['RefsLead'] = 'Il potenziale delle squadre, il percorso delle società e i precedenti sono letti solo nelle gare spuntate qui. La scelta appartiene a questa gara: tutti quelli che aprono questa vista vedono lo stesso elenco.';
$lang['RefsReadOnly'] = 'Solo un organizzatore con il diritto di modifica dei gironi può cambiare questo elenco.';
$lang['RefsCurrent'] = 'Tieni conto anche di questa gara (la sua qualificazione)';
$lang['RefsNone'] = 'Nessuna gara del server ha una società in comune con questo girone. Cerchi per nome o codice qui sotto.';
$lang['RefsSearch'] = 'Cerca una gara per nome o codice';
$lang['RefsNoMatch'] = 'Nessuna gara corrisponde.';
$lang['SharedClubs1'] = '1 società in comune';
$lang['SharedClubsN'] = '{$a} società in comune';
$lang['Cancel'] = 'Annulla';
$lang['Save'] = 'Salva';
$lang['SaveError'] = 'Non è stato possibile salvare l\'elenco.';

// Match scorecard
$lang['SheetTitle'] = 'Scheda di punteggio — {$a}';
$lang['TargetN'] = 'Piazzola {$a}';
$lang['MatchLive'] = 'In corso';
$lang['MatchDone'] = 'Concluso';
$lang['MatchTodo'] = 'Non ancora iniziato';
$lang['Versus'] = 'contro';
$lang['ColEnd'] = 'Volée';
$lang['ColArrows'] = 'Frecce';
$lang['ColTotal'] = 'Totale';
$lang['ColSetPts'] = 'Punti set';
$lang['ColCumul'] = 'Progressivo';
$lang['SheetStat'] = '{$a[avg]} pti/freccia · {$a[tens]} × 10 (di cui {$a[x]} X)';
