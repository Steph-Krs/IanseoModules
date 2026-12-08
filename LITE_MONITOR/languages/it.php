<?php
/**
 * Italian strings of the field monitor. Keys missing here fall back to the
 * English file, which holds the reference list.
 */

$lang['MenuTitle'] = 'Lite Monitor';
$lang['MenuUpdate'] = 'Aggiornamento modulo';
$lang['UpdateTitle'] = 'Lite Monitor — Aggiornamento del modulo';
$lang['BackToDesk'] = 'Torna a Lite Monitor';

$lang['Auto'] = 'Automatica (ciò che si tira ora)';
$lang['Distance'] = 'distanza {$a}';
$lang['Settings'] = 'Impostazioni';
$lang['Refresh'] = 'Aggiorna ogni';
$lang['Seconds'] = 's';
$lang['SilentAfter'] = 'Dispositivo muto dopo';
$lang['Minutes'] = 'min';
$lang['BatteryLow'] = 'Batteria scarica sotto';
$lang['Sound'] = 'Segnale acustico quando un paglione resta indietro';
$lang['Devices'] = 'Dispositivi di punteggio';
$lang['ReadOnlyNote'] = 'Questa pagina legge ciò che i dispositivi e il tavolo dei punteggi registrano in ianseo. Una correzione è scritta dall\'inserimento punteggi di ianseo stesso, come sulla sua pagina di inserimento; bloccare uno score lo convalida, come il controllo con codice a barre; nulla viene inviato ai dispositivi. Gli orari di arrivo sono registrati finché una pagina di controllo è aperta.';
$lang['Updated'] = 'Aggiornato alle {$a}';
$lang['LoadError'] = 'Nessuna risposta dal server, nuovo tentativo.';
$lang['NoData'] = 'Niente da seguire: nessuna distanza di qualificazione né fascia di scontri definita.';
$lang['NoRows'] = 'Nessun paglione né scontro in questa selezione.';

$lang['FieldNone'] = 'Nessuna volée completa per ora';
$lang['FieldEnd'] = 'Campo alla volée {$a[e]} di {$a[n]}';
$lang['FieldSince'] = 'raggiunta {$a} fa';
$lang['Ago'] = '{$a} fa';
$lang['PoolGroupRound'] = 'girone {$a[g]}, turno {$a[r]}';


$lang['DevConfOk'] = 'come nel codice QR';
$lang['DevConfUnknown'] = 'non inviate o diverse';
$lang['DevCharging'] = 'in carica';
$lang['DevSilent'] = 'muto';
$lang['DevLow'] = 'batteria scarica';
$lang['DevQ'] = 'qualificazione turno {$a[s]}, paglione {$a[t]}';
$lang['DevM'] = 'scontri {$a[slot]}, paglione {$a[t]}';
$lang['DevMNoSlot'] = 'scontri, paglione {$a}';
$lang['DevTarget'] = 'paglione {$a}';
$lang['DevUnassigned'] = 'nessun paglione';
$lang['DevNone'] = 'Nessun dispositivo di punteggio registrato per questa gara.';

$lang['Never'] = '—';
$lang['DurSec'] = '{$a} s';
$lang['DurMin'] = '{$a} min';
$lang['DurHour'] = '{$a[h]} h {$a[m]}';

// Correction window
$lang['ClickHint'] = 'Cliccare su un paglione per vedere i suoi arcieri e le frecce della volée mostrata; in qualificazione, correggerle e bloccare gli score.';
$lang['EditSave'] = 'Salva';
$lang['EditSaving'] = 'Salvataggio…';
$lang['EditFailed'] = 'ianseo ha rifiutato almeno una freccia (qualificazione bloccata o nessun diritto di modificare i punteggi).';
$lang['EditNoRight'] = 'Sola lettura: nessun diritto di modificare i punteggi, o qualificazione bloccata.';
$lang['EditedAt'] = 'corretto qui alle {$a}';
$lang['EditReplaced'] = 'sostituito da allora';
$lang['WarnPhone'] = 'Il dispositivo {$a[code]} reinvierà il proprio valore al prossimo invio e sostituirà questa correzione: correggete anche sul dispositivo o bloccate lo score.';
$lang['InfoLocked'] = 'Questo turno è bloccato per i dispositivi: non possono sostituire una correzione.';
$lang['Overwritten'] = 'Correzione sostituita';
$lang['OwTitle'] = 'Modificata di nuovo dopo una correzione fatta da questa pagina, quasi sempre dal dispositivo che reinvia il proprio valore.';
$lang['HideDone'] = 'Nascondi i paglioni completi per la volée mostrata';
$lang['GoCurrent'] = 'Volée in corso';
$lang['AllHidden'] = 'Tutti i paglioni sono completi per questa volée.';
$lang['LaterEnds'] = 'Inserimento in corso';
$lang['MissingPrev'] = 'Nessun risultato';
$lang['ModifiedPrev'] = 'Modificata dopo l’arrivo';
$lang['ModifiedTitle'] = 'Una volée già ricevuta è cambiata da allora';
$lang['LockOn'] = 'Inserimento bloccato';
$lang['LockOff'] = 'Inserimento aperto';
$lang['Lock'] = 'Blocca';
$lang['Unlock'] = 'Sblocca';
$lang['LockConfirm'] = 'I dispositivi non potranno più inviare frecce per questo inserimento. Conservano quanto inserito e lo rinviano una volta sbloccato.';
$lang['LockFailed'] = 'Non è stato possibile cambiare il blocco. La vista è stata aggiornata.';
$lang['LockNoRight'] = '(bloccare richiede il diritto di gestire ISK)';
$lang['DetailTitle'] = 'Arcieri e frecce della volée';
$lang['QrButton'] = 'Codice QR';
$lang['QrTitle'] = 'Codice QR del bersaglio per questo turno e questa distanza, da scansionare con il telefono di punteggio';
$lang['ValidatedLetters'] = 'Score bloccati';
$lang['SoEnd'] = 'Spareggio {$a}';
$lang['MatchReadOnly'] = 'Gli scontri sono mostrati qui senza correzione né blocco: bloccare uno scontro lo convaliderebbe senza verifica.';
$lang['InfoValidated'] = 'Uno score bloccato è convalidato: il dispositivo non può più inviare frecce per questa distanza. Sbloccarlo perché possa inviare di nuovo.';
$lang['DevCode'] = 'Codice';
$lang['DevApp'] = 'App';
$lang['DevVersion'] = 'Versione';
$lang['DevWhere'] = 'Segna';
$lang['DevBattery'] = 'Batteria';
$lang['DevSeen'] = 'Ultimo contatto';
$lang['DevConf'] = 'Impostazioni';
$lang['ColState'] = 'Stato';
$lang['ColLock'] = 'Blocco';
$lang['LockSlot'] = 'Blocca tutte le fasi di questa fascia oraria';
$lang['LockTitle'] = 'Bloccare l\'inserimento?';
$lang['LockTarget'] = 'Blocca il paglione';
$lang['UnlockTarget'] = 'Sblocca il paglione';
$lang['TheTarget'] = 'tutti gli arcieri del paglione {$a}';
$lang['LockSheetTitle'] = 'Bloccare questo score?';
$lang['LockTargetTitle'] = 'Bloccare gli score del paglione?';
$lang['UnlockSheetTitle'] = 'Sbloccare questo score?';
$lang['UnlockTargetTitle'] = 'Sbloccare gli score del paglione?';
$lang['LockSheetText'] = 'Bloccare convalida lo score di {$a[who]} per la distanza {$a[d]}, esattamente come la lettura del suo codice a barre in «{$a[menu]}». Il dispositivo non può più inviare frecce per questa distanza e lo score non compare più tra quelli ancora da verificare: ianseo lo conta come verificato. Bloccate solo uno score che avete controllato con quello cartaceo. Una correzione fatta da questa finestra lo lascia bloccato.';
$lang['UnlockSheetText'] = 'Sbloccare annulla la convalida dello score di {$a[who]} per la distanza {$a[d]}: torna da verificare in «{$a[menu]}» e il dispositivo può di nuovo inviare frecce. Il suo prossimo invio porta tutta la distanza che contiene, il che sostituisce una correzione fatta al tavolo se i suoi valori sono diversi.';
$lang['UnsavedTitle'] = 'Modifiche non salvate';
$lang['UnsavedText'] = 'Le frecce modificate in questa finestra non sono state salvate. Chiudere senza salvare?';
$lang['ArrowReceived'] = 'Freccia ricevuta';
$lang['ArrowCorrected'] = 'Corretta qui';
$lang['ArrowReplaced'] = 'Correzione sostituita dal dispositivo';
$lang['ArrowArrived'] = 'Arrivata a finestra aperta (già registrata)';
$lang['ArrowArrivedOver'] = 'Ricevuta dal dispositivo a finestra aperta: {$a} (già registrata). Il vostro valore la sostituirà se salvate.';
$lang['ArrowPending'] = 'Modificata, non salvata';
