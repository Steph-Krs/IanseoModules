<?php
/** German strings of the international TXT module. See en.php for the reference list. */

// Menu and update page
$lang['MenuTitle'] = 'Internationales TXT';
$lang['MenuExport'] = 'Einen internationalen Wettkampf exportieren';
$lang['MenuLicences'] = 'FFTA-Lizenzdatei';
$lang['MenuUpdate'] = 'Modul-Update';
$lang['UpdateTitle'] = 'Internationales TXT — Modul-Update';
$lang['BackHome'] = 'Zurück zu den Wettkämpfen';

// Steps
$lang['PageTitle'] = 'FFTA-Ergebnisdatei eines internationalen Wettkampfs';
$lang['Step1'] = 'Wettkampf wählen';
$lang['Step2'] = 'Schützen prüfen';
$lang['Step3'] = 'Datei herunterladen';

// Step 1
$lang['Season'] = 'Saison';
$lang['Filter'] = 'Suche';
$lang['ShowAll'] = 'Auch Wettkämpfe ohne französische Schützen anzeigen';
$lang['ByAddress'] = 'Oder die Adresse (oder die Nummer) des Wettkampfs auf der Website von World Archery einfügen:';
$lang['Open'] = 'Öffnen';
$lang['ColDates'] = 'Datum';
$lang['ColCompetition'] = 'Wettkampf';
$lang['ColPlace'] = 'Ort';
$lang['ColDiscipline'] = 'Disziplin';
$lang['ColFrench'] = 'Französische Schützen';
$lang['Choose'] = 'Wählen';
$lang['AlreadyDone'] = 'Datei bereits erstellt';
$lang['Disc1'] = 'Im Freien';
$lang['Disc2'] = 'Halle';
$lang['Disc3'] = 'Feldbogen';
$lang['Disc4'] = '3D';
$lang['Counting'] = 'Suche nach den französischen Schützen… noch {$a} Wettkämpfe';
$lang['CountFailed'] = 'World Archery hat für {$a} Wettkämpfe nicht geantwortet (mit „?“ markiert).';
$lang['NoFrench'] = 'Kein Wettkampf mit französischen Schützen.';

// Download from World Archery
$lang['LoadTitle'] = 'Ergebnisse werden von World Archery gelesen';
$lang['LoadStart'] = 'Wettkampf wird gelesen…';
$lang['LoadArchers'] = 'Gelesene Schützen: {$a}';
$lang['LoadError'] = 'Das Lesen wurde unterbrochen. Prüfen Sie die Internetverbindung und beginnen Sie erneut.';

// Step 2
$lang['NArchers'] = '{$a} französische Ergebnisse';
$lang['Reload'] = 'erneut von World Archery lesen';
$lang['AskTitle'] = 'Zu prüfende Schützen: {$a}';
$lang['AskHelp'] = 'Die Lizenz dieser Schützen wurde nicht mit Sicherheit gefunden. Kreuzen Sie die richtige an; Ihre Wahl wird für die nächsten Wettkämpfe gespeichert.';
$lang['AbroadTitle'] = 'Schützen anderer Länder mit FFTA-Lizenz: {$a}';
$lang['AbroadHelp'] = 'Diese Schützen starten für ein anderes Land, aber ein Lizenzinhaber hat denselben Namen, dasselbe Geschlecht und dasselbe Geburtsdatum. Kreuzen Sie die Lizenz an, um den Schützen in die Datei aufzunehmen; Ihre Wahl wird für die nächsten Wettkämpfe gespeichert.';
$lang['AskSkip'] = 'Ein Schütze ohne Auswahl kommt nicht in die Datei.';
$lang['BornOn'] = 'geboren am {$a}';
$lang['WaProfile'] = 'Seite bei World Archery';
$lang['NoProposal'] = 'Keine Lizenz ähnelt diesem Schützen.';
$lang['LostLicence'] = 'Die zuletzt verwendete Lizenz {$a} ist nicht in der aktuellen Lizenzdatei.';
$lang['OtherLicence'] = 'Andere Lizenznummer:';
$lang['LeaveOut'] = 'Nicht in die Datei aufnehmen (keine FFTA-Lizenz)';
$lang['LeaveOutAbroad'] = 'Nicht in die Datei aufnehmen';
$lang['AllFound'] = 'Alle Schützen wurden erkannt: nichts zu prüfen.';
$lang['MakeFile'] = 'Datei erstellen';
$lang['WillReplace'] = 'Für diesen Wettkampf wurde bereits eine Datei erstellt: Sie wird ersetzt.';
$lang['OkTitle'] = 'Erkannte Schützen: {$a}';
$lang['okHelp'] = 'Um einen Schützen zu korrigieren, ändern Sie die Lizenznummer; leeren Sie sie, um ihn nicht in die Datei aufzunehmen.';
$lang['DiffHelp'] = 'In Orange: was sich zwischen World Archery und der Lizenzdatei unterscheidet.';
$lang['NDiff'] = 'davon {$a} mit einem Unterschied';
$lang['Sex0'] = 'Mann';
$lang['Sex1'] = 'Frau';
$lang['OutTitle'] = 'Ausgelassene Schützen: {$a}';
$lang['outHelp'] = 'Um einen Schützen wieder in die Datei aufzunehmen, geben Sie seine Lizenznummer ein.';
$lang['ColWa'] = 'Bei World Archery';
$lang['ColLicence'] = 'Lizenz';
$lang['ColFfta'] = 'In der Lizenzdatei';

// Step 3
$lang['Download'] = '{$a} herunterladen';
$lang['SameName'] = 'Der Dateiname hängt nur von der Disziplin ab: Reichen Sie die Datei ein, bevor Sie die eines anderen Wettkampfs herunterladen, und benennen Sie sie nicht um.';
$lang['File_std'] = 'Schützen ohne Behinderung';
$lang['File_para'] = 'Para-Schützen';
$lang['NLines'] = '{$a} Schützenzeilen';
$lang['LinesMissing'] = '{$a} eingetragene Schützen fehlen in der Datei';
$lang['NotesTitle'] = 'Vor dem Einreichen der Datei zu wissen';
$lang['NotesNone'] = 'Nichts zu melden: Die Datei ist vollständig.';
$lang['Note_left'] = 'Ausgelassene Schützen ohne FFTA-Lizenz ({$a}):';
$lang['Note_foreign'] = 'Schützen anderer Länder mit FFTA-Lizenz, in Schritt 2 unbeantwortet und daher nicht in der Datei ({$a}):';
$lang['Note_category'] = 'Ausgelassene Schützen, Klasse im französischen Regelwerk unbekannt ({$a}):';
$lang['Note_golds'] = 'Anzahl der 10er und 9er nicht verfügbar, als 0 geschrieben ({$a}):';
$lang['Note_nodist'] = 'Ergebnis je Entfernung nicht verfügbar, Spalten leer gelassen ({$a}):';
$lang['Note_format'] = 'Entfernung und Auflage von World Archery nicht angegeben, aus dem französischen Regelwerk übernommen; Klassen ({$a}):';
$lang['Note_early'] = 'Matches vor dem 1/32-Finale, für die die Datei keine Spalte hat: {$a}.';
$lang['BackCheck'] = 'Schützen korrigieren';
$lang['Preview'] = 'Inhalt von {$a}';
$lang['PvLicence'] = 'Lizenz';
$lang['PvName'] = 'Name';
$lang['PvClub'] = 'Verein';
$lang['PvAge'] = 'Altersklasse';
$lang['PvClass'] = 'Geschossene Klasse';
$lang['PvBow'] = 'Bogen';
$lang['PvScore'] = 'Ergebnis';
$lang['PvGolds'] = '10 / 9';
$lang['PvDistance'] = 'Entfernung oder Pflock';
$lang['PvQual'] = 'Platz in der Qualifikation';
$lang['PvFinal'] = 'Endplatz';
$lang['PvDuels'] = 'Matches';

// Licence file
$lang['NoLicences'] = 'Keine Lizenzdatei in ianseo: Laden Sie sie zuerst.';
$lang['LicState'] = '{$a[n]} FFTA-Lizenzen in ianseo, Datei geladen am {$a[d]}.';
$lang['LicStateNoDate'] = '{$a[n]} FFTA-Lizenzen in ianseo, Ladedatum unbekannt.';
$lang['LicReplace'] = 'Neuere Datei laden';
$lang['LicHelp'] = 'Wählen Sie die Datei „parametres_ianseo.ffta“, heruntergeladen aus dem Funktionärsbereich der FFTA. Sie ersetzt die Lizenzen in ianseo. Laden Sie vor jedem Export eine aktuelle: Ein seitdem lizenzierter Schütze würde nicht gefunden.';
$lang['LicLoad'] = 'Laden';
$lang['LicWait'] = 'Wird geladen, weniger als eine Minute…';
$lang['LicLoaded'] = '{$a} Lizenzen geladen.';
$lang['LicNoFile'] = 'Keine Datei erhalten.';
$lang['LicTooBig'] = 'Die Datei ist größer, als dieser Server annimmt.';
$lang['LicBadFile'] = 'Das ist nicht die Lizenzdatei der FFTA: Es wurde nichts geändert.';

// Errors
$lang['ErrApi'] = 'World Archery antwortet nicht. Prüfen Sie die Internetverbindung und versuchen Sie es erneut.';
$lang['ErrNoComp'] = 'World Archery hat keinen Wettkampf mit dieser Nummer.';
$lang['ErrDiscipline'] = 'Diese Disziplin wird nicht unterstützt (nur im Freien, Halle, Feldbogen und 3D).';
$lang['ErrNoFrench'] = 'Kein verwertbares Ergebnis eines französischen oder in Frankreich lizenzierten Schützen in diesem Wettkampf.';
$lang['ErrAddress'] = 'Keine Wettkampfnummer in dieser Adresse.';
$lang['ErrExpired'] = 'Die Ergebnisse müssen erneut von World Archery gelesen werden.';
$lang['ErrNobody'] = 'Kein Schütze für die Datei.';
$lang['ErrCodeTaken'] = 'Ein anderer Wettkampf in ianseo verwendet bereits den Code dieses Wettkampfs.';
$lang['ErrCreate'] = 'ianseo konnte den Wettkampf nicht anlegen.';
$lang['ErrLicence'] = 'Lizenz nicht in der Lizenzdatei: {$a}. Ihre übrigen Angaben wurden gespeichert.';
$lang['ErrExport'] = 'Der Export von ianseo hat die Datei nicht geliefert.';
