<?php
/**
 * English strings of the field monitor: the reference list of keys. Other
 * languages fall back to this file for any key they miss.
 */

// Menu and update page
$lang['MenuTitle'] = 'Lite Monitor';
$lang['MenuUpdate'] = 'Module update';
$lang['UpdateTitle'] = 'Lite Monitor — Module update';
$lang['BackToDesk'] = 'Back to Lite Monitor';

// Desk page
$lang['Auto'] = 'Automatic (what is shooting now)';
$lang['Distance'] = 'distance {$a}';
$lang['Settings'] = 'Settings';
$lang['Refresh'] = 'Refresh every';
$lang['Seconds'] = 's';
$lang['SilentAfter'] = 'Device silent after';
$lang['Minutes'] = 'min';
$lang['BatteryLow'] = 'Low battery below';
$lang['Sound'] = 'Sound when a target falls behind';
$lang['Devices'] = 'Scoring devices';
$lang['ReadOnlyNote'] = 'This page reads what the devices and the scoring desk store in ianseo. A correction is written by ianseo\'s own scoring, as on its scoring screen; locking a scorecard validates it, as the barcode check does; nothing is sent to the devices. Arrival times are recorded while a monitor page is open.';
$lang['Updated'] = 'Updated at {$a}';
$lang['LoadError'] = 'No answer from the server, retrying.';
$lang['NoData'] = 'Nothing to follow: no qualification distance and no match slot is defined.';
$lang['NoRows'] = 'No target or match in this selection.';

// Field
$lang['FieldNone'] = 'No end complete yet';
$lang['FieldEnd'] = 'Field at end {$a[e]} of {$a[n]}';
$lang['FieldSince'] = 'reached {$a} ago';
$lang['Ago'] = '{$a} ago';
$lang['Never'] = '—';
$lang['DurSec'] = '{$a} s';
$lang['DurMin'] = '{$a} min';
$lang['DurHour'] = '{$a[h]} h {$a[m]}';
$lang['PoolGroupRound'] = 'group {$a[g]}, round {$a[r]}';

// Grid columns

// Devices
$lang['DevConfOk'] = 'as in the QR code';
$lang['DevConfUnknown'] = 'not reported or different';
$lang['DevCharging'] = 'charging';
$lang['DevSilent'] = 'silent';
$lang['DevLow'] = 'low battery';
$lang['DevQ'] = 'qualification session {$a[s]}, target {$a[t]}';
$lang['DevM'] = 'matches {$a[slot]}, target {$a[t]}';
$lang['DevMNoSlot'] = 'matches, target {$a}';
$lang['DevTarget'] = 'target {$a}';
$lang['DevUnassigned'] = 'no target';
$lang['DevNone'] = 'No scoring device registered for this competition.';

// Board

// Correction window
$lang['ClickHint'] = 'Click a target to see its archers and the arrows of the end shown; in the qualification round, correct them and lock the scorecards.';
$lang['EditSave'] = 'Save';
$lang['EditSaving'] = 'Saving…';
$lang['EditFailed'] = 'ianseo refused at least one arrow (qualification locked, or no right to change scores).';
$lang['EditNoRight'] = 'Read only: you may not change scores, or the qualification round is locked.';
$lang['EditedAt'] = 'corrected here at {$a}';
$lang['EditReplaced'] = 'replaced since';
$lang['WarnPhone'] = 'Device {$a[code]} will send its own value again with its next sending and replace this correction: correct the device as well, or lock the scorecard.';
$lang['InfoLocked'] = 'This session is locked for the devices: they cannot replace a correction.';
$lang['Overwritten'] = 'Correction replaced';
$lang['OwTitle'] = 'Changed again after a correction made from this page, most often by the device sending its own value.';
$lang['HideDone'] = 'Hide targets complete for the end shown';
$lang['GoCurrent'] = 'Current end';
$lang['AllHidden'] = 'Every target is complete for this end.';
$lang['LaterEnds'] = 'Scoring under way';
$lang['MissingPrev'] = 'No result';
$lang['ModifiedPrev'] = 'Modified after arrival';
$lang['ModifiedTitle'] = 'An end already received has changed since';
$lang['LockOn'] = 'Scoring locked';
$lang['LockOff'] = 'Scoring open';
$lang['Lock'] = 'Lock';
$lang['Unlock'] = 'Unlock';
$lang['LockConfirm'] = 'Devices will no longer be able to send arrows for this scoring. They keep what is entered and send it again once unlocked.';
$lang['LockFailed'] = 'The lock could not be changed. The display has been refreshed.';
$lang['LockNoRight'] = '(locking requires the right to manage ISK)';
$lang['DetailTitle'] = 'Archers and arrows of the end';
$lang['QrButton'] = 'QR code';
$lang['QrTitle'] = 'QR code of the target for this session and distance, to scan with the scoring phone';
$lang['ValidatedLetters'] = 'Scorecards locked';
$lang['SoEnd'] = 'Shoot-off {$a}';
$lang['MatchReadOnly'] = 'Matches are shown here without correction or lock: locking a match would validate it without checking.';
$lang['InfoValidated'] = 'A locked scorecard is validated: the device can no longer send arrows for this distance. Unlock it to let the device send again.';
$lang['DevCode'] = 'Code';
$lang['DevApp'] = 'App';
$lang['DevVersion'] = 'Version';
$lang['DevWhere'] = 'Scoring';
$lang['DevBattery'] = 'Battery';
$lang['DevSeen'] = 'Last contact';
$lang['DevConf'] = 'Settings';
$lang['ColState'] = 'State';
$lang['ColLock'] = 'Lock';
$lang['LockSlot'] = 'Locks every phase of this slot';
$lang['LockTitle'] = 'Lock the scoring?';
$lang['LockTarget'] = 'Lock the target';
$lang['UnlockTarget'] = 'Unlock the target';
$lang['TheTarget'] = 'every archer of target {$a}';
$lang['LockSheetTitle'] = 'Lock this scorecard?';
$lang['LockTargetTitle'] = 'Lock the scorecards of the target?';
$lang['UnlockSheetTitle'] = 'Unlock this scorecard?';
$lang['UnlockTargetTitle'] = 'Unlock the scorecards of the target?';
$lang['LockSheetText'] = 'Locking validates the scorecard of {$a[who]} for distance {$a[d]}, exactly as reading its barcode in "{$a[menu]}" does. The device can no longer send arrows for this distance, and the scorecard no longer appears among the scorecards still to be checked: ianseo counts it as checked. Only lock a scorecard you have checked against the paper one. A correction made from this window keeps it locked.';
$lang['UnlockSheetText'] = 'Unlocking removes the validation of the scorecard of {$a[who]} for distance {$a[d]}: it is again to be checked in "{$a[menu]}", and the device may send arrows again. Its next sending brings the whole distance it holds, which replaces a correction made at the desk if its values differ.';
$lang['UnsavedTitle'] = 'Unsaved changes';
$lang['UnsavedText'] = 'The arrows changed in this window have not been saved. Close without saving?';
$lang['ArrowReceived'] = 'Arrow received';
$lang['ArrowCorrected'] = 'Corrected here';
$lang['ArrowReplaced'] = 'Correction replaced by the device';
$lang['ArrowArrived'] = 'Arrived while open (already recorded)';
$lang['ArrowArrivedOver'] = 'Received from the device while open: {$a} (already recorded). Your value replaces it if you save.';
$lang['ArrowPending'] = 'Changed, not saved';
