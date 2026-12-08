<?php
/**
 * German strings of the field monitor. Keys missing here fall back to the
 * English file, which holds the reference list.
 */

$lang['MenuTitle'] = 'Lite Monitor';
$lang['MenuUpdate'] = 'Modul-Update';
$lang['UpdateTitle'] = 'Lite Monitor — Modul-Update';
$lang['BackToDesk'] = 'Zurück zu Lite Monitor';

$lang['Auto'] = 'Automatisch (was gerade geschossen wird)';
$lang['Distance'] = 'Distanz {$a}';
$lang['Settings'] = 'Einstellungen';
$lang['Refresh'] = 'Aktualisieren alle';
$lang['Seconds'] = 's';
$lang['SilentAfter'] = 'Gerät stumm nach';
$lang['Minutes'] = 'min';
$lang['BatteryLow'] = 'Akku schwach unter';
$lang['Sound'] = 'Ton, wenn eine Scheibe in Rückstand gerät';
$lang['Devices'] = 'Erfassungsgeräte';
$lang['ReadOnlyNote'] = 'Diese Seite liest, was die Geräte und die Wertungsstelle in ianseo speichern. Eine Korrektur wird von der Pfeilerfassung von ianseo selbst geschrieben, wie auf deren Erfassungsseite; das Sperren einer Trefferliste bestätigt sie, wie die Barcode-Kontrolle; nichts wird an die Geräte gesendet. Ankunftszeiten werden erfasst, solange eine Überwachungsseite offen ist.';
$lang['Updated'] = 'Aktualisiert um {$a}';
$lang['LoadError'] = 'Keine Antwort vom Server, neuer Versuch.';
$lang['NoData'] = 'Nichts zu überwachen: keine Qualifikationsdistanz und kein Match-Zeitfenster definiert.';
$lang['NoRows'] = 'Keine Scheibe und kein Match in dieser Auswahl.';

$lang['FieldNone'] = 'Noch keine vollständige Passe';
$lang['FieldEnd'] = 'Feld bei Passe {$a[e]} von {$a[n]}';
$lang['FieldSince'] = 'erreicht vor {$a}';
$lang['Ago'] = 'vor {$a}';
$lang['PoolGroupRound'] = 'Gruppe {$a[g]}, Runde {$a[r]}';


$lang['DevConfOk'] = 'wie im QR-Code';
$lang['DevConfUnknown'] = 'nicht gemeldet oder abweichend';
$lang['DevCharging'] = 'lädt';
$lang['DevSilent'] = 'stumm';
$lang['DevLow'] = 'Akku schwach';
$lang['DevQ'] = 'Qualifikation Durchgang {$a[s]}, Scheibe {$a[t]}';
$lang['DevM'] = 'Matches {$a[slot]}, Scheibe {$a[t]}';
$lang['DevMNoSlot'] = 'Matches, Scheibe {$a}';
$lang['DevTarget'] = 'Scheibe {$a}';
$lang['DevUnassigned'] = 'keine Scheibe';
$lang['DevNone'] = 'Für diesen Wettkampf ist kein Erfassungsgerät registriert.';

$lang['Never'] = '—';
$lang['DurSec'] = '{$a} s';
$lang['DurMin'] = '{$a} min';
$lang['DurHour'] = '{$a[h]} h {$a[m]}';

// Correction window
$lang['ClickHint'] = 'Auf eine Scheibe klicken, um ihre Schützen und die Pfeile der angezeigten Passe zu sehen; in der Qualifikation, sie zu korrigieren und die Trefferlisten zu sperren.';
$lang['EditSave'] = 'Speichern';
$lang['EditSaving'] = 'Speichern…';
$lang['EditFailed'] = 'ianseo hat mindestens einen Pfeil abgelehnt (Qualifikation gesperrt oder keine Berechtigung).';
$lang['EditNoRight'] = 'Nur lesen: keine Berechtigung, Ergebnisse zu ändern, oder Qualifikation gesperrt.';
$lang['EditedAt'] = 'hier korrigiert um {$a}';
$lang['EditReplaced'] = 'seitdem ersetzt';
$lang['WarnPhone'] = 'Gerät {$a[code]} sendet bei der nächsten Übertragung seinen eigenen Wert und ersetzt diese Korrektur: auch auf dem Gerät korrigieren oder die Schießkarte sperren.';
$lang['InfoLocked'] = 'Dieser Durchgang ist für die Geräte gesperrt: sie können keine Korrektur ersetzen.';
$lang['Overwritten'] = 'Korrektur ersetzt';
$lang['OwTitle'] = 'Nach einer Korrektur auf dieser Seite erneut geändert, meist durch das Gerät, das seinen eigenen Wert sendet.';
$lang['HideDone'] = 'Für die angezeigte Passe vollständige Scheiben ausblenden';
$lang['GoCurrent'] = 'Laufende Passe';
$lang['AllHidden'] = 'Alle Scheiben sind für diese Passe vollständig.';
$lang['LaterEnds'] = 'Erfassung läuft';
$lang['MissingPrev'] = 'Kein Ergebnis';
$lang['ModifiedPrev'] = 'Nach Eingang geändert';
$lang['ModifiedTitle'] = 'Eine bereits empfangene Passe hat sich seitdem geändert';
$lang['LockOn'] = 'Erfassung gesperrt';
$lang['LockOff'] = 'Erfassung offen';
$lang['Lock'] = 'Sperren';
$lang['Unlock'] = 'Entsperren';
$lang['LockConfirm'] = 'Die Geräte können für diese Erfassung keine Pfeile mehr senden. Sie behalten das Erfasste und senden es nach dem Entsperren erneut.';
$lang['LockFailed'] = 'Die Sperre konnte nicht geändert werden. Die Anzeige wurde aktualisiert.';
$lang['LockNoRight'] = '(Sperren erfordert das Recht, ISK zu verwalten)';
$lang['DetailTitle'] = 'Schützen und Pfeile der Passe';
$lang['QrButton'] = 'QR-Code';
$lang['QrTitle'] = 'QR-Code der Scheibe für diesen Durchgang und diese Distanz, mit dem Erfassungsgerät zu scannen';
$lang['ValidatedLetters'] = 'Gesperrte Trefferlisten';
$lang['SoEnd'] = 'Stechen {$a}';
$lang['MatchReadOnly'] = 'Matches werden hier ohne Korrektur und ohne Sperre angezeigt: ein Match zu sperren würde es ohne Prüfung bestätigen.';
$lang['InfoValidated'] = 'Eine gesperrte Trefferliste ist bestätigt: das Gerät kann für diese Distanz keine Pfeile mehr senden. Entsperren, damit es wieder senden kann.';
$lang['DevCode'] = 'Code';
$lang['DevApp'] = 'App';
$lang['DevVersion'] = 'Version';
$lang['DevWhere'] = 'Erfasst';
$lang['DevBattery'] = 'Akku';
$lang['DevSeen'] = 'Letzter Kontakt';
$lang['DevConf'] = 'Einstellungen';
$lang['ColState'] = 'Status';
$lang['ColLock'] = 'Sperre';
$lang['LockSlot'] = 'Sperrt alle Phasen dieses Zeitfensters';
$lang['LockTitle'] = 'Erfassung sperren?';
$lang['LockTarget'] = 'Scheibe sperren';
$lang['UnlockTarget'] = 'Scheibe entsperren';
$lang['TheTarget'] = 'allen Schützen der Scheibe {$a}';
$lang['LockSheetTitle'] = 'Diese Trefferliste sperren?';
$lang['LockTargetTitle'] = 'Die Trefferlisten der Scheibe sperren?';
$lang['UnlockSheetTitle'] = 'Diese Trefferliste entsperren?';
$lang['UnlockTargetTitle'] = 'Die Trefferlisten der Scheibe entsperren?';
$lang['LockSheetText'] = 'Sperren bestätigt die Trefferliste von {$a[who]} für Distanz {$a[d]}, genau wie das Lesen ihres Barcodes in „{$a[menu]}“. Das Gerät kann für diese Distanz keine Pfeile mehr senden, und die Trefferliste erscheint nicht mehr unter den noch zu prüfenden: ianseo zählt sie als geprüft. Nur eine mit der Papier-Trefferliste verglichene Trefferliste sperren. Eine Korrektur aus diesem Fenster lässt sie gesperrt.';
$lang['UnlockSheetText'] = 'Entsperren hebt die Bestätigung der Trefferliste von {$a[who]} für Distanz {$a[d]} auf: sie ist in „{$a[menu]}“ wieder zu prüfen, und das Gerät kann wieder Pfeile senden. Seine nächste Sendung bringt die ganze Distanz, die es hält, und ersetzt eine an der Wertungsstelle gemachte Korrektur, wenn seine Werte abweichen.';
$lang['UnsavedTitle'] = 'Nicht gespeicherte Änderungen';
$lang['UnsavedText'] = 'Die in diesem Fenster geänderten Pfeile wurden nicht gespeichert. Ohne Speichern schließen?';
$lang['ArrowReceived'] = 'Pfeil empfangen';
$lang['ArrowCorrected'] = 'Hier korrigiert';
$lang['ArrowReplaced'] = 'Korrektur vom Gerät ersetzt';
$lang['ArrowArrived'] = 'Während des Öffnens eingegangen (bereits gespeichert)';
$lang['ArrowArrivedOver'] = 'Während des Öffnens vom Gerät empfangen: {$a} (bereits gespeichert). Ihr Wert ersetzt ihn, wenn Sie speichern.';
$lang['ArrowPending'] = 'Geändert, nicht gespeichert';
