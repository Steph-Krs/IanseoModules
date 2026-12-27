<?php
/**
 * German strings of the FFTA import module.
 */

// Menu and update page
$lang['MenuTitle'] = 'FFTA-Import';
$lang['MenuImport'] = 'Wettkämpfe importieren';
$lang['MenuUpdate'] = 'Modul aktualisieren';
$lang['UpdateTitle'] = 'FFTA-Import — Modul aktualisieren';
$lang['BackHome'] = 'Zurück zum Import';

// Page
$lang['PageTitle'] = 'Wettkämpfe in ianseo importieren';
$lang['Intro'] = 'Legt in ianseo bereits geschossene Wettkämpfe an, aus ihrer Ergebnisdatei oder einer Result\'Arc-Sicherung. Vor Ihrer Prüfung wird nichts angelegt, und ein vorhandener Wettkampf wird nie verändert.';
$lang['IntroTxt'] = 'Ergebnisdatei (TXT) der FFTA: Schützen, Vereine, Ergebnisse, Plätze, Matches.';
$lang['IntroZip'] = 'Result\'Arc-Sicherung (ZIP): allein oder zusammen mit der TXT-Datei desselben Wettkampfs. Sie liefert Scheiben, Gegner und den Namen des Wettkampfs.';
$lang['Drop'] = 'Dateien auswählen oder hier ablegen (auch mehrere)';
$lang['NoLicences'] = 'Die französische Lizenzdatei ist in diesem ianseo nicht geladen. Eine TXT-Datei braucht sie nicht, aber die Schützen einer einzelnen Sicherung hätten nur ihre Lizenznummer: Laden Sie sie zuerst (Menü Teilnehmer, Abgleich der Lizenzinhaber).';
$lang['Found'] = 'Gefundene Wettkämpfe';
$lang['CheckAll'] = 'Alle auswählen';
$lang['ColDate'] = 'Datum';
$lang['ColName'] = 'Wettkampf';
$lang['ColCode'] = 'Code';
$lang['ColContent'] = 'Inhalt';
$lang['Create'] = 'In ianseo anlegen ({$a})';
$lang['Limits'] = 'Nicht übernommen, weil in keiner der beiden Dateien enthalten: Pfeile und Mannschaften. Die Plätze sind die der Datei.';

// Progress
$lang['Reading'] = 'Dateien werden gelesen ({$a})…';
$lang['Checking'] = 'Prüfung {$a[n]} von {$a[t]}…';
$lang['Creating'] = 'Anlegen {$a[n]} von {$a[t]}: {$a[name]}…';
$lang['Summary'] = 'Angelegt: {$a[n]} von {$a[t]}.';
$lang['Done'] = 'Angelegt.';
$lang['Open'] = 'Öffnen';
$lang['Remove'] = 'Entfernen';
$lang['Failed'] = 'Der Server hat nicht wie erwartet geantwortet. Versuchen Sie es mit weniger Dateien.';
$lang['NetError'] = 'Der Server ist nicht erreichbar.';

// Content of a competition
$lang['Archers'] = 'Schützen: {$a}';
$lang['Sessions'] = 'Durchgänge: {$a}';
$lang['Extra'] = 'Außer Wertung: {$a}';
$lang['Matches'] = 'Matches: {$a}';
$lang['Calendar'] = 'Verbandskalender';
$lang['Choose'] = 'Wettkampf aus dem Kalender…';
$lang['Twin'] = 'Mit diesem Code bereits in ianseo: {$a[code]} – {$a[name]}. Ändern Sie den Code, um ihn ein zweites Mal anzulegen.';
$lang['TwinSame'] = 'Wahrscheinlich bereits in ianseo: {$a[code]} – {$a[name]} (gleiches Datum, gleicher Veranstalter, gleiche Disziplin).';
$lang['SameEvent'] = 'Eine andere Datei der Liste hat dasselbe Datum, denselben Veranstalter und dieselbe Disziplin, aber andere Ergebnisse. Legen Sie nur eine davon an.';
$lang['Duplicate'] = 'bereits in der Liste.';
$lang['TooBig'] = 'Datei zu groß für diesen Server.';

// Search in the federation's calendar (SYNCHRO_FFTA module)
$lang['Search'] = 'Im Verbandskalender suchen';
$lang['Searching'] = 'Suche im Verbandskalender…';
$lang['SearchDone'] = 'Im Kalender gefunden: {$a[n]} von {$a[t]}.';
$lang['SearchLogin'] = 'Melden Sie sich zuerst beim Verband an, auf der Seite zum Anlegen eines Wettkampfs aus dem Kalender, und suchen Sie dann erneut.';
$lang['SearchError'] = 'Der Kalender ist zurzeit nicht erreichbar.';

// Disciplines
$lang['DiscS'] = 'Halle 18 m';
$lang['DiscT'] = 'Scheibenschießen im Freien';
$lang['DiscC'] = 'Feldbogenschießen';
$lang['Disc3'] = '3D-Schießen';
$lang['DiscB'] = 'Beursault';
$lang['Para'] = 'Para-Bogensport';

// Warnings
$lang['NoteTeams'] = 'Ausgelassene Mannschaftszeilen: {$a}. Die Ergebnisdatei enthält nur die Namen der Mannschaften.';
$lang['NoteSessions'] = 'Die Datei nennt die Durchgänge nicht: Sie werden nach der Startnummer jedes Schützen nummeriert.';
$lang['NoteOther'] = 'Die Sicherung gehört nicht zu dieser Ergebnisdatei: Sie wurde nicht verwendet. Importieren Sie sie bei Bedarf allein.';
$lang['NoteRefused'] = 'Ausgelassene Match-Ergebnisse, weil der Gegner nicht sicher ist: {$a[n]} ({$a[e]}). Die Endplätze bleiben erhalten.';
$lang['NoteNames'] = 'In der Lizenzdatei fehlende Schützen, übernommen mit ihrer Lizenznummer als Name: {$a}.';
$lang['NoteCalendar'] = 'Im auf diesem Server gespeicherten Verbandskalender nicht gefunden: Er zählt nicht als offiziell.';
$lang['NoteChoice'] = 'Mehrere Wettkämpfe des Verbandskalenders passen: Wählen Sie den richtigen unter dem Code. Sonst zählt er nicht als offiziell.';

// Errors
$lang['ErrRight'] = 'Sie dürfen auf diesem Server keinen Wettkampf anlegen.';
$lang['ErrUpload'] = 'Die Datei ist nicht angekommen. Wählen Sie sie erneut aus.';
$lang['ErrNotFfta'] = 'Dies ist keine FFTA-Ergebnisdatei.';
$lang['ErrTeams'] = 'Diese Datei enthält nur Mannschaften: Es gibt keinen Schützen zu importieren.';
$lang['ErrClass'] = 'Dem französischen Reglement unbekannte Klassen: {$a}.';
$lang['ErrNature'] = 'ianseo hat keine Regeln für die Disziplin „Tir Nature“: Dieser Wettkampf kann nicht importiert werden.';
$lang['ErrDiscipline'] = 'Nicht unterstützte Disziplin: {$a}.';
$lang['ErrMixed'] = 'Diese Datei enthält mehrere Disziplinen.';
$lang['ErrEmpty'] = 'Keine Ergebnisse in dieser Datei.';
$lang['ErrValue'] = 'Zeile {$a[n]}: Der Wert {$a[v]} ist in einem Wettkampf unmöglich. Diese Datei ist beschädigt, oder ihre Spalten sind verschoben.';
$lang['ErrZip'] = 'Diese ZIP-Datei ist nicht lesbar: Sie ist möglicherweise beschädigt.';
$lang['ErrNotBackup'] = 'Diese ZIP-Datei ist keine Result\'Arc-Sicherung.';
$lang['ErrBackup'] = 'Diese Result\'Arc-Sicherung ist unvollständig.';
$lang['ErrBackupVersion'] = 'Diese Sicherung stammt aus einer Result\'Arc-Version, die dieses Modul nicht kennt. Verwenden Sie stattdessen die Ergebnisdatei (TXT).';
$lang['ErrCode'] = 'Geben Sie dem Wettkampf einen Code: 1 bis 8 Buchstaben oder Ziffern, bei Bedarf mit Punkt oder Bindestrich.';
$lang['ErrCodeTaken'] = 'Der Code {$a} wird in ianseo bereits verwendet. Wählen Sie einen anderen.';
$lang['ErrCreate'] = 'ianseo konnte den Wettkampf nicht anlegen.';
