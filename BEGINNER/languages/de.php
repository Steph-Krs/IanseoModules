<?php
/**
 * German strings of the display levels module: keys missing here fall back
 * to English.
 */

// Module and menu
$lang['ModuleName'] = 'Anzeigestufen';
$lang['MenuTitle'] = 'Anzeige: {$a}';
$lang['MenuSteps'] = 'Schritt für Schritt…';
$lang['MenuPage'] = 'Über die Stufen…';
$lang['MenuUpdate'] = 'Modul-Update';
$lang['UpdateTitle'] = 'Anzeigestufen — Update';
$lang['BackToPage'] = 'Zurück zu den Stufen';

// Levels
$lang['Level_Novice'] = 'Einsteiger';
$lang['Level_Intermediate'] = 'Fortgeschritten';
$lang['Level_Expert'] = 'Experte';
$lang['About_Novice'] = 'Nur das, was für den Ablauf eines Turniers unentbehrlich ist, vom Anlegen bis zu den Ergebnissen.';
$lang['About_Intermediate'] = 'Das Unentbehrliche und die gängigsten Zusatzfunktionen: Auslosung, Ausweise, Ehrungen, Sprecher, TV-Bildschirme…';
$lang['About_Expert'] = 'Das gesamte ianseo-Menü, wie ohne dieses Modul.';
$lang['ScopeBrowser'] = 'Diese Stufe speichert dieser Browser: Jeder Arbeitsplatz hat seine eigene, auch wenn mehrere gleichzeitig arbeiten.';
$lang['ScopeBrowserDefault'] = 'Sie haben noch nicht gewählt: Dies ist die Standardstufe. Ihre Wahl speichert dieser Browser; an den anderen Arbeitsplätzen ändert sich nichts.';
$lang['ScopeAccount'] = 'Diese Stufe gehört zu Ihrem Konto: Sie finden sie auf jedem Computer wieder.';
$lang['ScopeDefault'] = 'Sie haben noch nicht gewählt: Dies ist die Standardstufe. Ihre Wahl gehört dann zu Ihrem Konto, auf jedem Computer.';
$lang['ScopeAdmin'] = 'Nur der Administrator dieses ianseo kann sie ändern.';
$lang['ScopeRights'] = 'Nur das Menü ändert sich: Zugriffsrechte und Daten bleiben gleich.';
$lang['DefaultTitle'] = 'Standardstufe';
$lang['DefaultText'] = 'Für alle, die noch keine eigene Stufe gewählt haben.';

// Settings of the levels
$lang['MenuSettings'] = 'Stufen anpassen…';
$lang['SetTitle'] = 'Stufen anpassen';
$lang['SetLead'] = 'Wählen Sie für jede Seite die erste Stufe, die sie im Menü zeigt. Eine Seite auf „Einsteiger“ sehen alle; eine Seite auf „Experte“ erscheint nur im vollständigen Menü.';
$lang['SetNotes'] = 'Gilt für alle Benutzer dieses ianseo. „Experte“ zeigt immer das gesamte ianseo-Menü. Einsteiger sehen Finalrunden erst, wenn das Turnier welche hat, und ein Eintrag, der auf den Veranstalter wartet, wird nie ausgeblendet.';
$lang['SetDefault'] = '(ursprünglich: {$a})';
$lang['SetChanged'] = 'Geändert: {$a}';
$lang['SetNational'] = 'Nationale Regelwerke';
$lang['SetOthers'] = 'Seiten der anderen Module';
$lang['SetOthersText'] = 'Auf jeder Stufe sichtbar, sofern Sie nichts anderes festlegen.';
$lang['SetOthersOpen'] = 'Auf jeder Stufe sichtbar, sofern Sie nichts anderes festlegen. Öffnen Sie ein Turnier, um auch die Seiten zu sehen, die es nur dort gibt.';
$lang['SetAbsent'] = 'Geändert, aber nicht im aktuellen Menü';
$lang['SetSave'] = 'Speichern';
$lang['SetReset'] = 'Ursprüngliche Stufen wiederherstellen';
$lang['SetSaved'] = 'Gespeichert.';

// Steps
$lang['StepsTitle'] = 'Das Turnier, Schritt für Schritt';
$lang['NoCompetition'] = 'Öffnen Sie ein Turnier, um hier seine Schritte zu sehen.';
$lang['State_todo'] = 'Offen';
$lang['State_doing'] = 'Läuft';
$lang['State_done'] = 'Erledigt';
$lang['CheckDone'] = 'Erledigt';
$lang['CheckNoDuel'] = 'Keine Matches';
$lang['Step_Prepare'] = 'Turnier vorbereiten';
$lang['StepText_Prepare'] = 'Name, Datum und Ort, Bilder, Durchgänge mit ihrer Scheibenzahl, Kampfrichter, Zeitplan.';
$lang['Step_Entries'] = 'Schützen eintragen';
$lang['StepText_Entries'] = 'Zuerst die Liste der Lizenzinhaber aktualisieren, dann die Schützen einzeln oder aus einer Liste hinzufügen.';
$lang['Step_Targets'] = 'Scheiben zuteilen';
$lang['StepText_Targets'] = 'Jedem Schützen einen Durchgang und eine Scheibe geben, dann die Aushanglisten drucken.';
$lang['Step_Scorecards'] = 'Trefferaufnahme vorbereiten';
$lang['StepText_Scorecards'] = 'Schießzettel drucken und, wenn mit dem Handy erfasst wird, die zu scannenden Codes.';
$lang['Step_Duels'] = 'Matches vorbereiten (optional)';
$lang['StepText_Duels'] = 'Den Matches Scheiben und Zeiten geben. Wenn es keine gibt, das Kästchen ankreuzen.';
$lang['Step_Qualification'] = 'Qualifikation';
$lang['StepText_Qualification'] = 'Ergebnisse eingeben, prüfen und drucken.';
$lang['Step_Eliminations'] = 'Ausscheidungen';
$lang['StepText_Eliminations'] = 'Bestätigen, wer weiterkommt, Scheiben zuteilen, Ergebnisse eingeben.';
$lang['Step_Robin'] = 'Gruppenphase (Round Robin)';
$lang['StepText_Robin'] = 'Rangliste bestätigen, Gruppen bilden, Schießzettel drucken, Matches eingeben.';
$lang['Step_Finals'] = 'Finalrunden';
$lang['StepText_Finals'] = 'Zuerst die Qualifikationsrangliste und ihre Stechen bestätigen: Erst das öffnet die Matches. Dann Schießzettel drucken und Ergebnisse eingeben.';
$lang['Step_Publish'] = 'Veröffentlichen und sichern';
$lang['StepText_Publish'] = 'Ergebnisse an ianseo.net und an den Verband senden und eine Kopie des Turniers aufbewahren.';

// Figures of a step
$lang['FactSessions'] = 'Durchgänge: {$a}';
$lang['FactSessionsEmpty'] = 'Durchgänge ohne Scheiben: {$a}';
$lang['FactStaff'] = 'Kampfrichter und Offizielle: {$a}';
$lang['FactArchers'] = 'Schützen: {$a}';
$lang['FactPlaced'] = 'Schützen mit Scheibe: {$a}';
$lang['FactDuels'] = 'Wettbewerbe mit Scheiben und Zeiten: {$a}';
$lang['FactNoFinals'] = 'Kein Wettbewerb hat Finalrunden.';
$lang['FactScored'] = 'Schützen mit Ergebnis: {$a}';
$lang['FactMatches'] = 'Entschiedene Matches: {$a}';
$lang['FactShootOffs'] = 'Zu bestätigende Ranglisten: {$a}';
$lang['FactFinals'] = 'Entschiedene Finals: {$a}';

// Entries left out of the menu
$lang['HiddenTitle'] = 'Was diese Stufe im Menü ausblendet';
$lang['HiddenText'] = 'Diese Seiten funktionieren weiterhin: von hier aus öffnen oder die Stufe wechseln, um sie wieder im Menü zu haben.';
