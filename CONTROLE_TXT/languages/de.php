<?php
/**
 * German strings of the TXT check. Keys missing here fall back to the English
 * file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'TXT-Prüfung';
$lang['MenuCheck'] = 'FFTA-TXT-Datei prüfen';
$lang['MenuUpdate'] = 'Modul-Update';
$lang['UpdateTitle'] = 'TXT-Prüfung — Modul-Update';
$lang['BackToCheck'] = 'Zurück zur TXT-Prüfung';

// Page
$lang['PageTitle'] = 'Prüfung der FFTA-Ergebnisdatei (TXT)';
$lang['NotFrench'] = 'Die FFTA-Ergebnisdatei gibt es nur für Turniere nach französischem Regelwerk.';
$lang['LevelLabel'] = 'Datei';
$lang['LevelS'] = 'Qualifikationsturnier';
$lang['LevelSP'] = 'Para-Qualifikationsturnier';
$lang['LevelN'] = 'Französische Meisterschaft';
$lang['FileName'] = 'Dateiname';
$lang['ArcherLines'] = 'Schützenzeilen';
$lang['Verdict'] = 'Ergebnis';
$lang['VerdictOk'] = 'Nichts verhindert das Hochladen';
$lang['VerdictErrors'] = '{$a} blockierende(s) Problem(e)';
$lang['VerdictWarnings'] = 'Nichts Blockierendes, {$a} Punkt(e) zu prüfen';
$lang['Counts'] = '{$a[e]} blockierend, {$a[w]} zu prüfen, {$a[i]} Information(en)';
$lang['ReadOnlyNote'] = 'Die Datei wird vom FFTA-Export von ianseo erstellt, genau so, wie sie gesendet würde, und dann gelesen. Diese Seite ändert nichts: Jedes Problem nennt den ianseo-Bildschirm, in dem es behoben wird; danach erneut prüfen. Das Extranet prüft beim Hochladen selbst.';
$lang['Sev_error'] = 'Blockierend';
$lang['Sev_warning'] = 'Zu prüfen';
$lang['Sev_info'] = 'Information';
$lang['HowToFix'] = 'Behebung:';
$lang['OpenScreen'] = '« {$a} » öffnen';
$lang['LineN'] = 'Zeile {$a}';
$lang['SessionTarget'] = 'Durchgang {$a[s]}, Scheibe {$a[t]}';
$lang['HeadLine'] = 'Zeile';
$lang['HeadArcher'] = 'Schütze';
$lang['HeadPlace'] = 'Durchgang';
$lang['HeadDetail'] = 'Detail';
$lang['ColumnN'] = 'Spalte {$a[n]} ({$a[name]})';
$lang['DetailGeneric'] = '{$a[column]}: « {$a[value]} »';

// Columns
$lang['ColDiscipline'] = 'Disziplin';
$lang['ColLevel'] = 'Turnierebene';
$lang['ColType'] = 'Meisterschaftsart';
$lang['ColLicence'] = 'Lizenznummer';
$lang['ColFamilyName'] = 'Nachname';
$lang['ColGivenName'] = 'Vorname';
$lang['ColCategory'] = 'Klasse';
$lang['ColClass'] = 'Höherstufungsklasse';
$lang['ColSex'] = 'Geschlecht';
$lang['ColWeapon'] = 'Bogenart';
$lang['ColRating'] = 'Niveau';
$lang['ColClubName'] = 'Vereinsname';
$lang['ColClubCode'] = 'Vereinsnummer';
$lang['ColScore'] = 'Ergebnis';
$lang['ColGolds'] = 'Gold';
$lang['ColTens'] = 'Zehner';
$lang['ColNines'] = 'Neuner';
$lang['ColDistance'] = 'Entfernung';
$lang['ColFace'] = 'Auflage';
$lang['ColDate'] = 'Turnierdatum';
$lang['ColVenue'] = 'Turnierort';
$lang['ColQualRank'] = 'Platz Qualifikation';
$lang['ColDist1'] = 'Ergebnis 1. Entfernung';
$lang['ColDist2'] = 'Ergebnis 2. Entfernung';
$lang['ColDist3'] = 'Ergebnis 3. Entfernung';
$lang['ColDist4'] = 'Ergebnis 4. Entfernung';
$lang['ColMatchScore'] = 'Ergebnis {$a}';
$lang['ColMatchTie'] = 'Stechpfeil {$a}';
$lang['ColMatchOpponent'] = 'Lizenz Gegner {$a}';
$lang['ColFinalRank'] = 'Endplatz';
$lang['ColOfficial'] = 'offizielle Klasse';
$lang['ColWeaponUsed'] = 'verwendeter Bogen';
$lang['ColShotNumber'] = 'Startnummer';
$lang['ColSession'] = 'Durchgangsnummer';
$lang['Phase32'] = '1/32-Finale';
$lang['Phase16'] = '1/16-Finale';
$lang['Phase8'] = '1/8-Finale';
$lang['Phase4'] = 'Viertelfinale';
$lang['Phase2'] = 'Halbfinale';
$lang['PhaseB'] = 'Bronzefinale';
$lang['PhaseG'] = 'Goldfinale';

// The file itself
$lang['Title_GEN_FAILED'] = 'Der FFTA-Export von ianseo hat die Datei nicht erstellt';
$lang['Fix_GEN_FAILED'] = 'Den FFTA-Export mit derselben Dateiart öffnen: Seine Seite zeigt, was fehlt (oft hat noch kein Schütze ein Ergebnis).';
$lang['Title_GEN_NO_ARCHER'] = 'Die Datei enthält keinen Schützen';
$lang['Fix_GEN_NO_ARCHER'] = 'Ergebnisse eingeben und die gewählte Datei prüfen (Schützen ohne oder mit Behinderung).';
$lang['Title_FILE_NAME'] = 'Dateiname vom Extranet abgelehnt';
$lang['Detail_FILE_NAME'] = 'Datei « {$a[value]} »: « {$a[f_commitee]} » enthält « {$a[commitee]} », keine 7-stellige Vereinsnummer.';
$lang['Fix_FILE_NAME'] = 'In der Turnierinfo unter « {$a[f_commitee]} » die Vereinsnummer des Veranstalters eintragen (7 Ziffern, z. B. 0835123): Der Dateiname wird daraus gebildet.';
$lang['Title_FILE_EOL'] = 'Zeilenenden nicht im Windows-Format';
$lang['Fix_FILE_EOL'] = 'Die Datei wird von ianseo geschrieben: im Turnier nichts zu ändern, dem ianseo-Team melden.';
$lang['Title_COL_COUNT'] = 'Zeile mit falscher Spaltenzahl';
$lang['Detail_COL_COUNT'] = '{$a[value]} Spalten statt 52: Ein Name, ein Vereinsname oder der Ort enthält einen Tabulator.';
$lang['Fix_COL_COUNT'] = 'Namen und Vereinsnamen des Schützen neu eingeben: Ein aus einer Tabelle kopierter Tabulator verschiebt alle folgenden Spalten.';

// Header
$lang['Title_HDR_FORMAT'] = 'Kopfzeile fehlerhaft';
$lang['Detail_HDR_FORMAT'] = 'Zeile {$a[line]}: « {$a[value]} »';
$lang['Fix_HDR_FORMAT'] = 'Der Kopf wird von ianseo geschrieben: dem ianseo-Team melden.';
$lang['Title_HDR_RESP_NONE'] = 'Kein verantwortlicher Kampfrichter in der Datei';
$lang['Fix_HDR_RESP_NONE'] = 'Im Turnierplatzpersonal die Kampfrichter mit ihrer Lizenznummer eintragen und dem Vorsitzenden die Funktion « {$a[f_chair]} » geben.';
$lang['Title_HDR_RESP_IMPLICIT'] = 'Kein Kampfrichter hat die Funktion « verantwortlicher Kampfrichter »: ianseo hat den ersten genommen';
$lang['Detail_HDR_RESP_IMPLICIT'] = '{$a[name]} ({$a[value]}) ist als verantwortlicher Kampfrichter eingetragen.';
$lang['Fix_HDR_RESP_IMPLICIT'] = 'Im Turnierplatzpersonal dem Vorsitzenden die Funktion « {$a[f_chair]} » geben.';
$lang['Title_HDR_JUDGE_LICENCE'] = 'Kampfrichter ohne gültige Lizenznummer';
$lang['Detail_HDR_JUDGE_LICENCE'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_LICENCE'] = 'Im Turnierplatzpersonal die Lizenznummer des Kampfrichters eintragen (7 Ziffern und ein Buchstabe).';
$lang['Title_HDR_JUDGE_UNKNOWN'] = 'Kampfrichterlizenz nicht in der Lizenzdatei';
$lang['Detail_HDR_JUDGE_UNKNOWN'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_UNKNOWN'] = 'Die Nummer im Turnierplatzpersonal prüfen. Ist sie richtig, die Lizenzdatei aktualisieren (Teilnehmer, Synchronisation der Sportler).';

// Competition settings
$lang['Title_DISCIPLINE'] = 'Disziplin fehlt oder unbekannt';
$lang['Detail_DISCIPLINE'] = '{$a[column]}: « {$a[value]} » (Turnierkategorie {$a[category]}).';
$lang['Fix_DISCIPLINE'] = 'Der Export von ianseo kennt die Disziplin dieser Turnierart nicht: Die Datei kann so nicht hochgeladen werden. Die Turnierart (französisches Regelwerk) in der Turnierinfo prüfen.';
$lang['Title_LEVEL'] = 'Turnierebene nicht akzeptiert';
$lang['Fix_LEVEL'] = 'Die Datei Qualifikation, Para-Qualifikation oder Französische Meisterschaft wählen.';
$lang['Title_TYPE'] = 'Meisterschaftsart nicht akzeptiert';
$lang['Fix_TYPE'] = 'Von ianseo geschrieben: dem ianseo-Team melden.';
$lang['Title_DATE'] = 'Turnierdatum ungültig';
$lang['Fix_DATE'] = 'Die Daten in der Turnierinfo prüfen.';
$lang['Title_DATE_FUTURE'] = 'Turnierdatum in der Zukunft';
$lang['Detail_DATE_FUTURE'] = 'Eingetragenes Datum: {$a[value]}.';
$lang['Fix_DATE_FUTURE'] = 'Ergebnisse werden nach dem Turnier hochgeladen: die Daten in der Turnierinfo prüfen.';
$lang['Title_VENUE'] = 'Turnierort leer';
$lang['Fix_VENUE'] = '« {$a[f_venue]} » in der Turnierinfo ausfüllen: Die Datei entnimmt daraus die Stadt.';
$lang['Title_OFFICIAL'] = 'Spalte « offizielle Klasse » ungültig';
$lang['Fix_OFFICIAL'] = 'Von ianseo geschrieben: dem ianseo-Team melden.';

// Archer lines
$lang['Title_LIC_FORMAT'] = 'Lizenznummer ungültig';
$lang['Detail_LIC_FORMAT'] = 'Eingetragene Lizenz: « {$a[value]} ».';
$lang['Fix_LIC_FORMAT'] = 'Mitglied der FFTA: die Lizenznummer (7 Ziffern und ein Buchstabe) in der Teilnehmerliste korrigieren. Ausländischer Schütze: Er muss mit 999999 erscheinen, was ianseo tut, wenn seine Referenztabelle sein eigenes Land und nicht FRA ist (aus der Liste seines Landes hinzufügen oder in der Abweichungsliste des FFTA-Exports korrigieren).';
$lang['Title_NAME_EMPTY'] = 'Nachname oder Vorname leer';
$lang['Fix_NAME_EMPTY'] = 'Nachname und Vorname des Schützen in der Teilnehmerliste ausfüllen.';
$lang['Title_CATEGORY'] = 'Altersklasse nicht akzeptiert';
$lang['Fix_CATEGORY'] = 'Die FFTA kennt U11, U13, U15, U18, U21, S1, S2 und S3: die Altersklasse des Schützen in der Teilnehmerliste korrigieren.';
$lang['Title_CLASS'] = 'Höherstufungsklasse nicht akzeptiert';
$lang['Fix_CLASS'] = 'Die Wettkampfklasse des Schützen in der Teilnehmerliste korrigieren.';
$lang['Title_SEX'] = 'Geschlecht nicht akzeptiert';
$lang['Fix_SEX'] = 'Das Geschlecht des Schützen in der Teilnehmerliste korrigieren.';
$lang['Title_WEAPON'] = 'Bogenart nicht akzeptiert';
$lang['Fix_WEAPON'] = 'Die FFTA kennt CL, CO, AD, AC, TL und BB: die Bogenklassen des Turniers und die des Schützen prüfen.';
$lang['Title_CLUB_NAME'] = 'Vereinsname leer';
$lang['Fix_CLUB_NAME'] = 'Dem Verein in den Vereinen / Ländern des Turniers seinen Namen geben.';
$lang['Title_CLUB_CODE'] = 'Vereinsnummer ungültig';
$lang['Fix_CLUB_CODE'] = 'Der Vereinscode muss die 7-stellige Vereinsnummer sein: in den Vereinen / Ländern des Turniers korrigieren oder den Schützen aus der Lizenzdatei seinem Verein zuordnen.';
$lang['Title_SCORE_FORMAT'] = 'Ergebnis ungültig';
$lang['Fix_SCORE_FORMAT'] = 'Die Ergebnisse des Schützen in der Ergebniseingabe prüfen.';
$lang['Title_SCORE_SUM'] = 'Gesamtergebnis ungleich der Summe der Entfernungen';
$lang['Detail_SCORE_SUM'] = 'Gesamt {$a[value]}, Entfernungen {$a[sum]}.';
$lang['Fix_SCORE_SUM'] = 'Eine Entfernung fehlt oder ein Gesamtergebnis wurde von Hand eingegeben: die Ergebnisse des Schützen Entfernung für Entfernung prüfen.';
$lang['Title_DISTANCE'] = 'Entfernung nicht akzeptiert';
$lang['Fix_DISTANCE'] = 'Die FFTA kennt 10 bis 90 m (10, 15, 18, 20, 25, 30, 40, 50, 60, 70, 90): die Entfernungen der Klasse des Schützen prüfen.';
$lang['Title_PEG'] = 'Pflockfarbe unbekannt';
$lang['Fix_PEG'] = 'Auf einem Parcours entnimmt die Datei die Pflockfarbe dem Namen der Auflage: jede Auflage mit ihrer Pflockfarbe benennen (rot, blau, weiß oder rosa).';
$lang['Title_FACE'] = 'Auflage nicht akzeptiert';
$lang['Fix_FACE'] = 'Die FFTA kennt 40, 60, 80 und 122 cm (nichts auf einem Parcours): die Auflagen des Turniers und die des Schützen prüfen.';
$lang['Title_RANK_ZERO'] = 'Platz fehlt';
$lang['Fix_RANK_ZERO'] = 'Der Platz ist die Platzierung des Schützen in seinem Wettbewerb: prüfen, ob seine Ergebnisse gespeichert sind und kein Gleichstand vor den Finalrunden offen ist.';
$lang['Title_SHOT_NUMBER'] = 'Startnummer ungültig';
$lang['Fix_SHOT_NUMBER'] = 'Der Schütze startet mehr als 9-mal in diesem Turnier: seine Meldungen in der Teilnehmerliste prüfen.';
$lang['Title_SESSION_NUMBER'] = 'Durchgangsnummer mit mehr als einer Ziffer';
$lang['Fix_SESSION_NUMBER'] = 'Die FFTA erwartet eine einzige Ziffer: die Durchgänge des Turniers prüfen.';
$lang['Title_DUP_FIRST_SHOT'] = 'Derselbe Schütze zweimal als erster Start gezählt';
$lang['Detail_DUP_FIRST_SHOT'] = 'Auch erster Start in Zeile {$a[other]}.';
$lang['Fix_DUP_FIRST_SHOT'] = 'Der Schütze ist zweimal mit derselben Bogenart gemeldet: seine Meldungen in der Teilnehmerliste prüfen (eine pro Start, in verschiedenen Durchgängen).';
$lang['Title_OUT_OF_EVENT'] = 'Schütze in keinem Einzelwettbewerb: außerhalb der offiziellen Wertung (kann normal sein)';
$lang['Detail_OUT_OF_EVENT'] = 'Klasse {$a[cat]}: mit Platz 99999 eingetragen, sein Ergebnis wird an die FFTA gesendet, zählt aber nicht in der Wertung.';
$lang['Fix_OUT_OF_EVENT'] = 'Normal, wenn der Schütze nicht in der Wertung erscheinen soll, sein Ergebnis aber an die FFTA gehen muss (ausländischer Schütze, nicht gewerteter Schütze…): nichts zu tun. Sonst ihn in den Einzelwettbewerb seiner Klasse aufnehmen, damit sein Ergebnis zählt.';
$lang['Title_EXTRA_SHOT'] = 'Zweiter Start oder mehr: außerhalb der offiziellen Wertung (normal)';
$lang['Detail_EXTRA_SHOT'] = 'Start Nr. {$a[value]}: mit Platz 99999 eingetragen.';
$lang['Fix_EXTRA_SHOT'] = 'Nichts zu tun: Nur der erste Start eines Schützen zählt für die offizielle Wertung.';

// Matches
$lang['Title_MATCH_FORMAT'] = 'Matchergebnis ungültig';
$lang['Fix_MATCH_FORMAT'] = 'Die Matches des Wettbewerbs prüfen.';
$lang['Title_MATCH_OPPONENT'] = 'Lizenz des Gegners ungültig oder Gegner nicht in der Datei';
$lang['Detail_MATCH_OPPONENT'] = '{$a[column]}: « {$a[value]} ».';
$lang['Fix_MATCH_OPPONENT'] = 'ianseo schreibt die Lizenz des Gegners so, wie sie eingegeben ist: Ein ausländischer Gegner erscheint mit seiner eigenen Nummer, nicht 999999. Die Lizenz des Gegners prüfen; ist er Ausländer, im Turnier nichts zu ändern.';

// Archers missing from the file
$lang['Title_MISS_NO_QUAL'] = 'Schütze fehlt in der Datei: kein Qualifikationseintrag';
$lang['Fix_MISS_NO_QUAL'] = 'Die Teilnehmerliste einmal öffnen: ianseo legt die fehlenden Einträge selbst an.';
$lang['Title_MISS_NO_DIVISION'] = 'Schütze fehlt in der Datei: Bogenklasse in diesem Turnier unbekannt';
$lang['Fix_MISS_NO_DIVISION'] = 'Dem Schützen in der Teilnehmerliste eine Bogenklasse des Turniers geben.';
$lang['Title_MISS_NO_CLUB'] = 'Schütze fehlt in der Datei: kein Verein';
$lang['Fix_MISS_NO_CLUB'] = 'Dem Schützen in der Teilnehmerliste seinen Verein geben.';
$lang['Title_MISS_NO_SESSION'] = 'Schütze fehlt in der Datei: kein Durchgang';
$lang['Fix_MISS_NO_SESSION'] = 'Den Schützen in der Scheibenzuteilung einem Durchgang (und einer Scheibe) zuordnen.';
$lang['Title_MISS_NO_FACE'] = 'Schütze fehlt in der Datei: keine Auflage';
$lang['Fix_MISS_NO_FACE'] = 'Dem Schützen in der Teilnehmerliste eine Auflage geben.';
$lang['Title_MISS_NO_DISTANCE'] = 'Schütze fehlt in der Datei: keine Entfernung für seine Klasse';
$lang['Detail_MISS_NO_DISTANCE'] = 'Klasse {$a[cat]}.';
$lang['Fix_MISS_NO_DISTANCE'] = 'Die Entfernungen dieser Bogen- und Altersklasse in der Entfernungsverwaltung hinzufügen.';
$lang['Title_MISS_DUP_SESSION'] = 'Schütze fehlt in der Datei: dieselbe Lizenz zweimal in einem Durchgang';
$lang['Detail_MISS_DUP_SESSION'] = 'Lizenz « {$a[value]} », Durchgang {$a[session]}: Nur einer der beiden wird geschrieben.';
$lang['Fix_MISS_DUP_SESSION'] = 'Die doppelte Meldung löschen oder jedem Schützen seine eigene Lizenznummer geben (zwei Schützen ohne Lizenz in einem Durchgang zählen ebenfalls als doppelt).';
$lang['Title_MISS_DISCOVERY'] = 'Schützen der Klasse Entdeckung: nicht gesendet (normal)';
$lang['Fix_MISS_DISCOVERY'] = 'Nichts zu tun: Die Entdeckungsklassen haben keine Verbandswertung.';
$lang['Title_MISS_NO_SCORE'] = 'Schützen ohne Ergebnis: nicht gesendet';
$lang['Fix_MISS_NO_SCORE'] = 'Nichts zu tun für einen Schützen, der nicht geschossen hat. Hat er geschossen, seine Ergebnisse eingeben.';
$lang['Title_MISS_OTHER'] = 'Schütze fehlt in der Datei, Ursache nicht gefunden';
$lang['Fix_MISS_OTHER'] = 'Die Meldung des Schützen in der Teilnehmerliste prüfen (Bogenklasse, Altersklasse, Verein, Auflage, Durchgang).';

// Licence file
$lang['Title_LUF_MISSING'] = 'Keine französische Lizenzdatei in ianseo: Lizenzen nicht geprüft';
$lang['Fix_LUF_MISSING'] = 'Die Lizenzdatei laden (Teilnehmer, Synchronisation der Sportler), dann erneut prüfen.';
$lang['Title_LUF_OLD'] = 'Alte Lizenzdatei';
$lang['Detail_LUF_OLD'] = 'Zuletzt geladen: {$a[value]}.';
$lang['Fix_LUF_OLD'] = 'Die Lizenzdatei neu laden (Teilnehmer, Synchronisation der Sportler): Seitdem gelöste Lizenzen gelten als unbekannt.';
$lang['Title_LUE_FOREIGN_AS_FRA'] = 'Ausländischer Schütze mit eigener Lizenznummer geschrieben';
$lang['Detail_LUE_FOREIGN_AS_FRA'] = 'Lizenz « {$a[value]} » in der Liste {$a[ioc]} gefunden, aber die Referenztabelle des Schützen ist FRA.';
$lang['Fix_LUE_FOREIGN_AS_FRA'] = 'Ein ausländischer Schütze muss mit 999999 erscheinen: ihm sein Land als Referenztabelle geben (erneut aus der Liste seines Landes hinzufügen).';
$lang['Title_LUE_UNKNOWN'] = 'Lizenz nicht in der Lizenzdatei';
$lang['Detail_LUE_UNKNOWN'] = 'Lizenz « {$a[value]} ».';
$lang['Fix_LUE_UNKNOWN'] = 'Die Nummer prüfen (Tippfehler?). Hat der Schütze seine Lizenz gerade gelöst, die Lizenzdatei aktualisieren. Ein ausländischer Schütze braucht sein Land als Referenztabelle, um mit 999999 zu erscheinen.';
$lang['Title_LUE_FRENCH_AS_FOREIGN'] = 'FFTA-Mitglied als Ausländer geschrieben (999999): sein Ergebnis geht verloren';
$lang['Detail_LUE_FRENCH_AS_FOREIGN'] = 'Lizenz in der französischen Lizenzdatei gefunden, aber die Referenztabelle des Schützen ist « {$a[ioc]} ».';
$lang['Fix_LUE_FRENCH_AS_FOREIGN'] = 'Dem Schützen die Referenztabelle FRA geben: Die Seite des FFTA-Exports listet diese Schützen und stellt sie um.';
$lang['Title_LUE_FOREIGN'] = 'Ausländische Schützen: mit 999999 geschrieben';
$lang['Detail_LUE_FOREIGN'] = 'Eigene Nummer « {$a[value]} » ({$a[ioc]}).';
$lang['Fix_LUE_FOREIGN'] = 'Nichts zu tun: Die FFTA erwartet 999999 für jeden Schützen, der nicht in Frankreich lizenziert ist.';
$lang['Title_LUE_STATUS'] = 'Lizenz erlaubt keine Wettkämpfe';
$lang['Detail_LUE_STATUS'] = 'Status in der Lizenzdatei: {$a[status]}.';
$lang['Fix_LUE_STATUS'] = 'Die Lizenz des Schützen mit seinem Verein prüfen: Eine Lizenz ohne Wettkampfberechtigung wird abgelehnt.';
$lang['Title_LUE_SEX'] = 'Geschlecht weicht von der Lizenzdatei ab';
$lang['Detail_LUE_SEX'] = 'TXT: {$a[value]}, Lizenzdatei: {$a[file]}.';
$lang['Fix_LUE_SEX'] = 'Das Geschlecht des Schützen (und damit seine Klasse) in der Teilnehmerliste korrigieren.';
$lang['Title_LUE_NO_BIRTH'] = 'Kein Geburtsdatum in der Lizenzdatei: Klasse nicht geprüft';
$lang['Fix_LUE_NO_BIRTH'] = 'Im Turnier nichts zu tun; die Klasse von Hand prüfen.';
$lang['Title_LUE_CLUB'] = 'Verein weicht von der Lizenzdatei ab';
$lang['Detail_LUE_CLUB'] = 'TXT: {$a[value]}, Lizenzdatei: {$a[file]} {$a[club]}.';
$lang['Fix_LUE_CLUB'] = 'Den Verein des Schützen in der Teilnehmerliste prüfen: Vereinswechsel während der Saison oder unter einem anderen Verein gemeldet.';
$lang['Title_LUE_NAME'] = 'Name weicht von der Lizenzdatei ab';
$lang['Detail_LUE_NAME'] = 'TXT: {$a[value]}, Lizenzdatei: {$a[file]}.';
$lang['Fix_LUE_NAME'] = 'Name und Lizenznummer des Schützen in der Teilnehmerliste prüfen.';
$lang['Title_CAT_AGE'] = 'Altersklasse passt nicht zum Geburtsjahr';
$lang['Detail_CAT_AGE'] = 'Gemeldet {$a[cat]}, geboren {$a[year]}: {$a[expected]} erwartet.';
$lang['Fix_CAT_AGE'] = 'Die Altersklasse des Schützen in der Teilnehmerliste korrigieren. Das Extranet lehnt die Zeile ab: « La catégorie d\'âge ne correspond pas à celle de la licence ».';
$lang['Title_CAT_ABOVE_AGE'] = 'Altersklasse über dem Geburtsjahr: nur mit Höherstufung für die Saison richtig';
$lang['Detail_CAT_ABOVE_AGE'] = 'Gemeldet {$a[cat]}, geboren {$a[year]}: {$a[expected]} nach Alter.';
$lang['Fix_CAT_ABOVE_AGE'] = 'Richtig, wenn die FFTA eine Höherstufung des Schützen für die ganze Saison führt (ianseo sieht sie nicht). Sonst ihm seine Altersklasse und die höhere als Wettkampfklasse geben.';
$lang['Title_CAT_SURCLASS'] = 'Einmalige Höherstufung: abgelehnt, wenn der Schütze eine Höherstufung für die Saison hat';
$lang['Detail_CAT_SURCLASS'] = 'Klasse {$a[cat]}, startet in {$a[class]}. Bei Ablehnung zeigt das Extranet: « La catégorie d\'âge ne correspond pas à celle de la licence, Fichier = {$a[cat]} / {$a[class]}, Base = {$a[class]} ».';
$lang['Fix_CAT_SURCLASS'] = 'Beim Schützen oder seinem Verein nachfragen. Höherstufung für die ganze Saison (bei der FFTA eingetragen): die höhere Klasse als Altersklasse eintragen. Höherstufung nur für dieses Turnier: nichts zu tun.';
