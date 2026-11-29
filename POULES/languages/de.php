<?php
/**
 * German strings of the commentator view. Keys missing here fall back to the
 * English file, which holds the reference list. Vocabulary of the ianseo core:
 * Gruppe (pool), Runde, Passe, Scheibe, Satzpunkte, Stechen.
 */

// Menu and update page
$lang['MenuTitle'] = 'Gruppen — Entscheidungen & Live-Tabelle';
$lang['MenuView'] = 'Kommentatoransicht';
$lang['MenuUpdate'] = 'Modul aktualisieren';
$lang['UpdateTitle'] = 'Gruppen — Modul aktualisieren';
$lang['BackToView'] = 'Zurück zur Kommentatoransicht';

// Page frame and settings
$lang['PageTitle'] = 'Gruppen — Kommentatoransicht';
$lang['Settings'] = 'Einstellungen';
$lang['HomeTitle'] = 'ianseo-Menü';
$lang['PrefQ'] = 'Qualifikationsplätze';
$lang['PrefQLabel'] = 'Name der nächsten Phase';
$lang['PrefR'] = 'Abstiegsplätze';
$lang['PrefRefresh'] = 'Aktualisieren alle';
$lang['SecondsUnit'] = 's';
$lang['PrefAlt'] = 'Wettbewerbe abwechselnd zeigen (20 s)';
$lang['DefaultQLabel'] = 'Halbfinale';
$lang['Standings'] = 'Tabelle';
$lang['LastResults'] = 'Letzte Ergebnisse';
$lang['SortTitle'] = 'Reihenfolge der Matches ändern';

// Standings
$lang['ColTeam'] = 'Mannschaft';
$lang['ColPlayed'] = 'Sp';
$lang['ColWon'] = 'S';
$lang['ColLost'] = 'N';
$lang['ColPts'] = 'Pkt';
$lang['ColMax'] = 'Max';
$lang['ColCanFinish'] = 'Mögliche Plätze';
$lang['Tb1Title'] = 'Erstes Entscheidungskriterium';
$lang['Tb2Title'] = 'Zweites Entscheidungskriterium';
$lang['TbSetsWon'] = 'Sätze G';
$lang['TbEndsWon'] = 'Passen G';
$lang['TbSetsPlus'] = 'Sätze +';
$lang['TbEndsPlus'] = 'Passen +';
$lang['TbScore'] = 'Ergebnis';
$lang['TbDiff'] = 'Diff';
$lang['TbOther'] = 'TB';
$lang['BadgeFirst'] = 'GRUPPENERSTER';
$lang['BadgeQualified'] = 'QUALIFIZIERT';
$lang['BadgeRace'] = 'IM RENNEN';
$lang['BadgeRelegated'] = 'ABGESTIEGEN';
$lang['BadgeThreat'] = 'GEFÄHRDET';
$lang['BadgeOut'] = 'AUSSER REICHWEITE';

// Round banner, matches and stakes
$lang['NoPools'] = 'Keine Round-Robin-Gruppe für Mannschaften in diesem Wettkampf.';
$lang['PoolDone'] = 'Gruppe beendet';
$lang['FinalOnly'] = '— Abschlusstabelle';
$lang['FinalTopN'] = '— Abschlusstabelle · die ersten {$a[n]} erreichen das {$a[label]}';
$lang['RoundOf'] = 'Runde {$a[r]} / {$a[n]}';
$lang['LiveCount1'] = '1 Match läuft';
$lang['LiveCountN'] = '{$a} Matches laufen';
$lang['StartAt'] = 'geplanter Beginn {$a}';
$lang['TopNGo'] = 'Die ersten {$a[n]} erreichen das {$a[label]}';
$lang['BottomNOut'] = 'Die letzten {$a} steigen ab';
$lang['RoundNext'] = 'Nächste Runde';
$lang['RoundLive'] = 'Laufende Runde';
$lang['SortedByTarget'] = '— nach Scheiben';
$lang['SortedByStake'] = '— Matches nach Bedeutung';
$lang['SortByStake'] = 'Nach Bedeutung sortieren';
$lang['SortByTarget'] = 'Nach Scheibe sortieren';
$lang['NoMatch'] = 'Kein Match.';
$lang['AllDone'] = 'Alle Gruppenmatches sind beendet.';
$lang['NoRoundDone'] = 'Noch keine Runde beendet.';
$lang['TargetLbl'] = 'Scheibe';
$lang['VsShort'] = 'gg.';
$lang['StakeDuelQ'] = 'Direktes Duell um das {$a}';
$lang['StakePlaysQ'] = '{$a[team]} kämpft um den Platz im {$a[label]}';
$lang['StakeQIfWin'] = '{$a} mit einem Sieg qualifiziert';
$lang['StakeDuelR'] = 'Direktes Duell um den Klassenerhalt';
$lang['StakePlaysR'] = '{$a} kämpft um den Klassenerhalt';
$lang['StakeRIfWin'] = '{$a} mit einem Sieg gerettet';
$lang['StakeFirst'] = 'Hier kann sich der Gruppensieg entscheiden';
$lang['StakeNone'] = 'Ohne direkte Bedeutung für die Tabelle';
$lang['Foot'] = 'Aktualisiert {$a[time]} · automatische Aktualisierung alle {$a[s]} s · „Max“ = noch erreichbare Punkte · „Mögliche Plätze“ = rechnerisch möglicher Bereich der Endplatzierung';

// Team sheet: panel and tabs
$lang['Close'] = 'Schliessen';
$lang['TabPool'] = 'In dieser Gruppe';
$lang['TabPotential'] = 'Potenzial';
$lang['Loading'] = 'Wird geladen…';
$lang['LoadError'] = 'Die Daten konnten nicht geladen werden.';
$lang['NoData'] = 'Keine Daten für diese Mannschaft.';

// Team sheet: in this pool
$lang['PtsN'] = '{$a} Pkt';
$lang['RecordWL'] = '{$a[w]} S · {$a[l]} N';
$lang['TiesN'] = '{$a} U';
$lang['CanFinish'] = 'Kann noch auf Platz {$a} landen';
$lang['MaxPts'] = 'höchstens {$a} Pkt';
$lang['HStakes'] = 'Worum es geht';
$lang['SayDone'] = 'Gruppe für diese Mannschaft beendet: {$a}.';
$lang['SayQualified'] = 'Für das {$a} qualifiziert.';
$lang['SayQualOut'] = 'Kann das {$a} nicht mehr erreichen.';
$lang['SayQualDepends'] = 'Selbst mit lauter Siegen hängt der Platz im {$a} von anderen Ergebnissen ab.';
$lang['SayQualWins'] = 'Für das {$a[label]} qualifiziert mit {$a[wins]} aus {$a[left]}.';
$lang['SayQualAll'] = 'Für das {$a[label]} qualifiziert mit Siegen in {$a[left]}.';
$lang['SayFirstSecured'] = 'Gruppensieg sicher.';
$lang['SayFirstDepends'] = 'Kann noch Gruppenerster werden, braucht aber Schützenhilfe.';
$lang['SayFirstWins'] = 'Gruppensieg sicher mit {$a[wins]} aus {$a[left]}.';
$lang['SayFirstAll'] = 'Gruppensieg sicher mit Siegen in {$a[left]}.';
$lang['SayRelegated'] = 'Abgestiegen.';
$lang['SaySafeDepends'] = 'Selbst mit lauter Siegen hängt der Klassenerhalt von anderen Ergebnissen ab.';
$lang['SaySafeWins'] = 'Klassenerhalt sicher mit {$a[wins]} aus {$a[left]}.';
$lang['SaySafeAll'] = 'Klassenerhalt sicher mit Siegen in {$a[left]}.';
$lang['Wins1'] = '1 Sieg';
$lang['WinsN'] = '{$a} Siegen';
$lang['Left1'] = 'dem letzten Match';
$lang['LeftN'] = 'den letzten {$a} Matches';
$lang['HForm'] = 'Form';
$lang['FormW'] = 'S';
$lang['FormL'] = 'N';
$lang['FormT'] = 'U';
$lang['RoundN'] = 'Runde {$a}';
$lang['StreakWin1'] = '1 Sieg in Folge';
$lang['StreakWinN'] = '{$a} Siege in Folge';
$lang['StreakLoss1'] = '1 Niederlage in Folge';
$lang['StreakLossN'] = '{$a} Niederlagen in Folge';
$lang['HShooting'] = 'Schiessen in dieser Gruppe';
$lang['KAvgArrow'] = 'Punkte pro Pfeil';
$lang['KAvgEnd'] = 'Punkte pro Passe';
$lang['KTens'] = '10er und X';
$lang['XN'] = '{$a} X';
$lang['KLow'] = 'Pfeile mit 7 oder weniger';
$lang['KBestEnd'] = 'Beste Passe';
$lang['KWorstEnd'] = 'Schwächste Passe';
$lang['KEnds'] = 'Passen';
$lang['EndsWTL'] = '{$a[w]} gewonnen · {$a[t]} unentschieden · {$a[l]} verloren';
$lang['KFirstEnd'] = 'Erste Passe gewonnen';
$lang['KSets'] = 'Satzpunkte (für–gegen)';
$lang['KPoints'] = 'Punkte pro Match (für–gegen)';
$lang['BestAvg'] = 'Bester Schnitt der Gruppe';
$lang['NthAvg'] = '{$a} bester Schnitt der Gruppe';
$lang['SayShootBetter'] = '{$a[shoot]}, aber {$a[rank]} in der Tabelle: hätte mehr verdient.';
$lang['SayShootWorse'] = 'Nur {$a[shoot]}, aber {$a[rank]} in der Tabelle: gewinnt mehr, als das Schiessen erwarten lässt.';
$lang['SayShootSame'] = '{$a[shoot]}, {$a[rank]} in der Tabelle: entspricht dem Schiessen.';
$lang['HCharacter'] = 'Charakter';
$lang['SayClose'] = 'Knappe Matches: {$a[w]} S – {$a[l]} N.';
$lang['SayComeback1'] = '1 Match nach Rückstand gewonnen.';
$lang['SayComebackN'] = '{$a} Matches nach Rückstand gewonnen.';
$lang['SayBlown1'] = '1 Match trotz Führung verloren.';
$lang['SayBlownN'] = '{$a} Matches trotz Führung verloren.';
$lang['SayShootOff'] = 'Stechen: {$a[w]} S – {$a[l]} N.';
$lang['NothingSpecial'] = 'Bisher nichts Besonderes.';
$lang['HPlayed'] = 'Gespielte Matches';
$lang['HRemaining'] = 'Noch zu spielen';
$lang['ColRound'] = 'Runde';
$lang['ColOpponent'] = 'Gegner';
$lang['ColScore'] = 'Ergebnis';
$lang['ColAvg'] = 'Pkt/Pfeil';
$lang['ColTime'] = 'Zeit';
$lang['ColOppRank'] = 'Gegner aktuell';
$lang['SayCalendarHard'] = 'Schweres Restprogramm: durchschnittlicher Platz der restlichen Gegner {$a}.';
$lang['SayCalendarEasy'] = 'Günstiges Restprogramm: durchschnittlicher Platz der restlichen Gegner {$a}.';
$lang['SayCalendarMid'] = 'Ausgeglichenes Restprogramm: durchschnittlicher Platz der restlichen Gegner {$a}.';

// Team sheet: potential
$lang['ThisCompetition'] = 'Dieser Wettkampf';
$lang['BasedOn'] = 'Grundlage: {$a}';
$lang['NoRefs'] = 'Kein Referenzwettkampf ausgewählt.';
$lang['ChooseRefs'] = 'Referenzwettkämpfe…';
$lang['RefsSuggested'] = 'Vorschlag: derselbe Wettkampf der Vorsaison. Öffnen Sie die Liste, um ihn zu bestätigen oder zu ändern.';
$lang['HPotential'] = 'Potenzial';
$lang['PerArrow'] = 'erwartete Punkte pro Pfeil';
$lang['PotFull'] = 'Mittel der Schnitte der {$a[n]} besten Schützen.';
$lang['PotPartial'] = 'Nur {$a[n]} der {$a[of]} Schützen einer Mannschaft haben Ergebnisse: Teilschätzung.';
$lang['PotRank'] = '{$a[rank]} Potenzial der Gruppe (von {$a[of]}).';
$lang['PotUnknown'] = 'Keiner der Schützen hat ein Ergebnis in den Referenzwettkämpfen.';
$lang['SayAbovePot'] = 'Schiesst in dieser Gruppe {$a[avg]} pro Pfeil: über dem Potenzial ({$a[diff]}).';
$lang['SayBelowPot'] = 'Schiesst in dieser Gruppe {$a[avg]} pro Pfeil: unter dem Potenzial ({$a[diff]}).';
$lang['SayAtPot'] = 'Schiesst in dieser Gruppe {$a[avg]} pro Pfeil: genau im Potenzial ({$a[diff]}).';
$lang['HArchers'] = 'Schützen';
$lang['NoArchers'] = 'Keine Schützen für diese Mannschaft gefunden.';
$lang['Declared'] = 'In der gemeldeten Mannschaft';
$lang['ArcherAvg'] = 'Schnitt {$a[mean]} · bester {$a[best]} pro Pfeil';
$lang['NoRounds'] = 'kein Ergebnis in den Referenzwettkämpfen';
$lang['NatOutdoor'] = 'Nationale Rangliste im Freien: {$a[rank]} / {$a[of]} (Schnitt {$a[avg]})';
$lang['NatIndoor'] = 'Nationale Rangliste Halle: {$a[rank]} / {$a[of]} (Schnitt {$a[avg]})';
$lang['HHistory'] = 'Bisherige Ergebnisse des Vereins';
$lang['NoHistory'] = 'Kein Ergebnis des Vereins in den Referenzwettkämpfen.';
$lang['ColCompetition'] = 'Wettkampf';
$lang['ColRank'] = 'Endplatz';
$lang['ColRecord'] = 'Matches';
$lang['HMeetings'] = 'Frühere Begegnungen mit den Mannschaften dieser Gruppe';
$lang['NoMeetings'] = 'Keine frühere Begegnung in den Referenzwettkämpfen.';
$lang['MeetSummary'] = '{$a[w]} S – {$a[l]} N';
$lang['SO'] = 'Stechen';
$lang['H2HLine'] = 'Schon gegeneinander: {$a[a]} {$a[wa]} – {$a[wb]} {$a[b]} (zuletzt: {$a[comp]}, Sieg {$a[winner]} {$a[score]})';

// Reference competitions dialog
$lang['RefsTitle'] = 'Referenzwettkämpfe';
$lang['RefsLead'] = 'Das Potenzial der Mannschaften, die bisherigen Ergebnisse der Vereine und die früheren Begegnungen werden nur aus den hier angekreuzten Wettkämpfen gelesen. Die Auswahl gehört zu diesem Wettkampf: Alle, die diese Ansicht öffnen, sehen dieselbe Liste.';
$lang['RefsReadOnly'] = 'Nur ein Organisator mit Schreibrecht für die Gruppen kann diese Liste ändern.';
$lang['RefsCurrent'] = 'Auch diesen Wettkampf berücksichtigen (seine Qualifikation)';
$lang['RefsNone'] = 'Kein Wettkampf des Servers hat einen Verein mit dieser Gruppe gemeinsam. Suchen Sie unten nach Name oder Code.';
$lang['RefsSearch'] = 'Wettkampf nach Name oder Code suchen';
$lang['RefsNoMatch'] = 'Kein passender Wettkampf.';
$lang['SharedClubs1'] = '1 gemeinsamer Verein';
$lang['SharedClubsN'] = '{$a} gemeinsame Vereine';
$lang['Cancel'] = 'Abbrechen';
$lang['Save'] = 'Speichern';
$lang['SaveError'] = 'Die Liste konnte nicht gespeichert werden.';

// Match scorecard
$lang['SheetTitle'] = 'Schiesszettel — {$a}';
$lang['TargetN'] = 'Scheibe {$a}';
$lang['MatchLive'] = 'Läuft';
$lang['MatchDone'] = 'Beendet';
$lang['MatchTodo'] = 'Noch nicht begonnen';
$lang['Versus'] = 'gegen';
$lang['ColEnd'] = 'Passe';
$lang['ColArrows'] = 'Pfeile';
$lang['ColTotal'] = 'Gesamt';
$lang['ColSetPts'] = 'Satzpkt';
$lang['ColCumul'] = 'Summe';
$lang['SheetStat'] = '{$a[avg]} Pkt/Pfeil · {$a[tens]} × 10 (davon {$a[x]} X)';
