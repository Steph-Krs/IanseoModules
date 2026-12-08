<?php
/**
 * Spanish strings of the field monitor. Keys missing here fall back to the
 * English file, which holds the reference list.
 */

$lang['MenuTitle'] = 'Lite Monitor';
$lang['MenuUpdate'] = 'Actualización del módulo';
$lang['UpdateTitle'] = 'Lite Monitor — Actualización del módulo';
$lang['BackToDesk'] = 'Volver a Lite Monitor';

$lang['Auto'] = 'Automática (lo que se tira ahora)';
$lang['Distance'] = 'distancia {$a}';
$lang['Settings'] = 'Ajustes';
$lang['Refresh'] = 'Actualizar cada';
$lang['Seconds'] = 's';
$lang['SilentAfter'] = 'Dispositivo sin señal tras';
$lang['Minutes'] = 'min';
$lang['BatteryLow'] = 'Batería baja por debajo de';
$lang['Sound'] = 'Aviso sonoro cuando una diana se retrasa';
$lang['Devices'] = 'Dispositivos de puntuación';
$lang['ReadOnlyNote'] = 'Esta página lee lo que los dispositivos y la mesa de puntuación guardan en ianseo. Una corrección la escribe la propia anotación de ianseo, como en su pantalla de anotación; bloquear una hoja la valida, como el control por código de barras; no se envía nada a los dispositivos. Las horas de llegada se anotan mientras una página de seguimiento está abierta.';
$lang['Updated'] = 'Actualizado a las {$a}';
$lang['LoadError'] = 'El servidor no responde, nuevo intento.';
$lang['NoData'] = 'Nada que seguir: no hay distancia de clasificación ni franja de enfrentamientos definida.';
$lang['NoRows'] = 'Ninguna diana ni enfrentamiento en esta selección.';

$lang['FieldNone'] = 'Ninguna serie completa todavía';
$lang['FieldEnd'] = 'Campo en la serie {$a[e]} de {$a[n]}';
$lang['FieldSince'] = 'alcanzada hace {$a}';
$lang['Ago'] = 'hace {$a}';
$lang['PoolGroupRound'] = 'grupo {$a[g]}, ronda {$a[r]}';


$lang['DevConfOk'] = 'como en el código QR';
$lang['DevConfUnknown'] = 'no enviados o diferentes';
$lang['DevCharging'] = 'cargando';
$lang['DevSilent'] = 'sin señal';
$lang['DevLow'] = 'batería baja';
$lang['DevQ'] = 'clasificación sesión {$a[s]}, diana {$a[t]}';
$lang['DevM'] = 'enfrentamientos {$a[slot]}, diana {$a[t]}';
$lang['DevMNoSlot'] = 'enfrentamientos, diana {$a}';
$lang['DevTarget'] = 'diana {$a}';
$lang['DevUnassigned'] = 'sin diana';
$lang['DevNone'] = 'Ningún dispositivo de puntuación registrado para esta competición.';

$lang['Never'] = '—';
$lang['DurSec'] = '{$a} s';
$lang['DurMin'] = '{$a} min';
$lang['DurHour'] = '{$a[h]} h {$a[m]}';

// Correction window
$lang['ClickHint'] = 'Hacer clic en una diana para ver sus arqueros y las flechas de la serie mostrada; en la clasificación, corregirlas y bloquear las hojas.';
$lang['EditSave'] = 'Guardar';
$lang['EditSaving'] = 'Guardando…';
$lang['EditFailed'] = 'ianseo rechazó al menos una flecha (clasificación bloqueada o sin derecho a modificar puntuaciones).';
$lang['EditNoRight'] = 'Solo lectura: sin derecho a modificar puntuaciones, o clasificación bloqueada.';
$lang['EditedAt'] = 'corregido aquí a las {$a}';
$lang['EditReplaced'] = 'sustituido desde entonces';
$lang['WarnPhone'] = 'El dispositivo {$a[code]} reenviará su propio valor en su próximo envío y sustituirá esta corrección: corrija también en el dispositivo o bloquee la hoja.';
$lang['InfoLocked'] = 'Esta sesión está bloqueada para los dispositivos: no pueden sustituir una corrección.';
$lang['Overwritten'] = 'Corrección sustituida';
$lang['OwTitle'] = 'Modificada de nuevo tras una corrección hecha desde esta página, casi siempre por el dispositivo que reenvía su propio valor.';
$lang['HideDone'] = 'Ocultar las dianas completas en la serie mostrada';
$lang['GoCurrent'] = 'Serie en curso';
$lang['AllHidden'] = 'Todas las dianas están completas en esta serie.';
$lang['LaterEnds'] = 'Anotación en curso';
$lang['MissingPrev'] = 'Sin resultado';
$lang['ModifiedPrev'] = 'Modificada tras su llegada';
$lang['ModifiedTitle'] = 'Una serie ya recibida ha cambiado desde entonces';
$lang['LockOn'] = 'Anotación bloqueada';
$lang['LockOff'] = 'Anotación abierta';
$lang['Lock'] = 'Bloquear';
$lang['Unlock'] = 'Desbloquear';
$lang['LockConfirm'] = 'Los dispositivos ya no podrán enviar flechas para esta anotación. Conservan lo anotado y lo vuelven a enviar una vez desbloqueada.';
$lang['LockFailed'] = 'No se ha podido cambiar el bloqueo. La vista se ha actualizado.';
$lang['LockNoRight'] = '(bloquear requiere el derecho de gestionar ISK)';
$lang['DetailTitle'] = 'Arqueros y flechas de la serie';
$lang['QrButton'] = 'Código QR';
$lang['QrTitle'] = 'Código QR de la diana para esta sesión y esta distancia, para escanear con el teléfono de puntuación';
$lang['ValidatedLetters'] = 'Hojas bloqueadas';
$lang['SoEnd'] = 'Desempate {$a}';
$lang['MatchReadOnly'] = 'Los enfrentamientos se muestran aquí sin corrección ni bloqueo: bloquear un enfrentamiento lo validaría sin comprobación.';
$lang['InfoValidated'] = 'Una hoja bloqueada está validada: el dispositivo ya no puede enviar flechas para esta distancia. Desbloquearla para que pueda volver a enviar.';
$lang['DevCode'] = 'Código';
$lang['DevApp'] = 'App';
$lang['DevVersion'] = 'Versión';
$lang['DevWhere'] = 'Puntúa';
$lang['DevBattery'] = 'Batería';
$lang['DevSeen'] = 'Último contacto';
$lang['DevConf'] = 'Ajustes';
$lang['ColState'] = 'Estado';
$lang['ColLock'] = 'Bloqueo';
$lang['LockSlot'] = 'Bloquea todas las fases de este horario';
$lang['LockTitle'] = '¿Bloquear la anotación?';
$lang['LockTarget'] = 'Bloquear la diana';
$lang['UnlockTarget'] = 'Desbloquear la diana';
$lang['TheTarget'] = 'todos los arqueros de la diana {$a}';
$lang['LockSheetTitle'] = '¿Bloquear esta hoja de puntuación?';
$lang['LockTargetTitle'] = '¿Bloquear las hojas de puntuación de la diana?';
$lang['UnlockSheetTitle'] = '¿Desbloquear esta hoja de puntuación?';
$lang['UnlockTargetTitle'] = '¿Desbloquear las hojas de puntuación de la diana?';
$lang['LockSheetText'] = 'Bloquear valida la hoja de puntuación de {$a[who]} para la distancia {$a[d]}, exactamente como la lectura de su código de barras en «{$a[menu]}». El dispositivo ya no puede enviar flechas para esta distancia y la hoja deja de figurar entre las hojas pendientes de comprobar: ianseo la cuenta como comprobada. Bloquee solo una hoja que haya comprobado con la hoja de papel. Una corrección hecha desde esta ventana la deja bloqueada.';
$lang['UnlockSheetText'] = 'Desbloquear anula la validación de la hoja de puntuación de {$a[who]} para la distancia {$a[d]}: vuelve a estar pendiente de comprobar en «{$a[menu]}» y el dispositivo puede volver a enviar flechas. Su próximo envío trae toda la distancia que tiene, lo que sustituye una corrección hecha en la mesa si sus valores difieren.';
$lang['UnsavedTitle'] = 'Cambios sin guardar';
$lang['UnsavedText'] = 'Las flechas cambiadas en esta ventana no se han guardado. ¿Cerrar sin guardar?';
$lang['ArrowReceived'] = 'Flecha recibida';
$lang['ArrowCorrected'] = 'Corregida aquí';
$lang['ArrowReplaced'] = 'Corrección sustituida por el dispositivo';
$lang['ArrowArrived'] = 'Llegada con la ventana abierta (ya guardada)';
$lang['ArrowArrivedOver'] = 'Recibida del dispositivo con la ventana abierta: {$a} (ya guardada). Su valor la sustituirá si guarda.';
$lang['ArrowPending'] = 'Cambiada, sin guardar';
