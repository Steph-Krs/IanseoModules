<?php
/**
 * French strings of the field monitor. Keys missing here fall back to the
 * English file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'Lite Monitor';
$lang['MenuUpdate'] = 'Mise à jour module';
$lang['UpdateTitle'] = 'Lite Monitor — Mise à jour du module';
$lang['BackToDesk'] = 'Retour à Lite Monitor';

// Desk page
$lang['Auto'] = 'Automatique (ce qui tire maintenant)';
$lang['Distance'] = 'distance {$a}';
$lang['Settings'] = 'Réglages';
$lang['Refresh'] = 'Rafraîchir toutes les';
$lang['Seconds'] = 's';
$lang['SilentAfter'] = 'Appareil muet après';
$lang['Minutes'] = 'min';
$lang['BatteryLow'] = 'Batterie faible sous';
$lang['Sound'] = 'Signal sonore quand une cible prend du retard';
$lang['Devices'] = 'Appareils de saisie';
$lang['ReadOnlyNote'] = 'Cette page lit ce que les appareils et la table de marque enregistrent dans ianseo. Une correction est écrite par la saisie des scores d\'ianseo elle-même, comme sur son écran de saisie ; verrouiller une feuille la valide, comme le contrôle par code-barres ; rien n\'est envoyé aux appareils. Les heures d\'arrivée sont notées tant qu\'une page de suivi est ouverte.';
$lang['Updated'] = 'Mis à jour à {$a}';
$lang['LoadError'] = 'Pas de réponse du serveur, nouvel essai.';
$lang['NoData'] = 'Rien à suivre : aucune distance de qualification ni aucun créneau de duels n\'est défini.';
$lang['NoRows'] = 'Aucune cible ni aucun duel dans cette sélection.';

// Field
$lang['FieldNone'] = 'Aucune volée complète pour l\'instant';
$lang['FieldEnd'] = 'Terrain à la volée {$a[e]} sur {$a[n]}';
$lang['FieldSince'] = 'atteinte il y a {$a}';
$lang['Ago'] = 'il y a {$a}';
$lang['DurSec'] = '{$a} s';
$lang['DurMin'] = '{$a} min';
$lang['DurHour'] = '{$a[h]} h {$a[m]}';
$lang['PoolGroupRound'] = 'groupe {$a[g]}, tour {$a[r]}';

// Grid columns

// Devices
$lang['DevConfOk'] = 'conformes au QR code';
$lang['DevConfUnknown'] = 'non transmis ou différents';
$lang['DevCharging'] = 'en charge';
$lang['DevSilent'] = 'muet';
$lang['DevLow'] = 'batterie faible';
$lang['DevQ'] = 'qualifications départ {$a[s]}, cible {$a[t]}';
$lang['DevM'] = 'duels {$a[slot]}, cible {$a[t]}';
$lang['DevMNoSlot'] = 'duels, cible {$a}';
$lang['DevTarget'] = 'cible {$a}';
$lang['DevUnassigned'] = 'aucune cible';
$lang['DevNone'] = 'Aucun appareil de saisie enregistré pour cette compétition.';

// Board
$lang['Never'] = '—';

// Correction window
$lang['ClickHint'] = 'Cliquer sur une cible pour voir ses archers et les flèches de la volée affichée ; en qualifications, les corriger et verrouiller les feuilles.';
$lang['EditSave'] = 'Enregistrer';
$lang['EditSaving'] = 'Enregistrement…';
$lang['EditFailed'] = 'ianseo a refusé au moins une flèche (qualifications bloquées ou pas le droit de modifier les scores).';
$lang['EditNoRight'] = 'Lecture seule : pas le droit de modifier les scores, ou qualifications bloquées.';
$lang['EditedAt'] = 'corrigé ici à {$a}';
$lang['EditReplaced'] = 'remplacé depuis';
$lang['WarnPhone'] = 'L\'appareil {$a[code]} renverra sa propre valeur à son prochain envoi et remplacera cette correction : corrigez aussi sur l\'appareil, ou verrouillez la feuille.';
$lang['InfoLocked'] = 'Ce départ est verrouillé pour les appareils : ils ne peuvent pas remplacer une correction.';
$lang['Overwritten'] = 'Correction remplacée';
$lang['OwTitle'] = 'Modifiée de nouveau après une correction faite depuis cette page, le plus souvent par l\'appareil qui renvoie sa propre valeur.';
$lang['HideDone'] = 'Masquer les cibles complètes pour la volée affichée';
$lang['GoCurrent'] = 'Volée en cours';
$lang['AllHidden'] = 'Toutes les cibles sont complètes pour cette volée.';
$lang['LaterEnds'] = 'Saisie en cours';
$lang['MissingPrev'] = 'Pas de résultat';
$lang['ModifiedPrev'] = 'Modifiée après réception';
$lang['ModifiedTitle'] = 'Une volée déjà reçue a changé depuis';
$lang['LockOn'] = 'Saisie verrouillée';
$lang['LockOff'] = 'Saisie ouverte';
$lang['Lock'] = 'Verrouiller';
$lang['Unlock'] = 'Déverrouiller';
$lang['LockConfirm'] = 'Les appareils ne pourront plus envoyer de flèches pour cette saisie. Ils gardent ce qui est saisi et le renvoient une fois la saisie déverrouillée.';
$lang['LockFailed'] = 'Le verrou n\'a pas pu être changé. L\'affichage a été actualisé.';
$lang['LockNoRight'] = '(verrouiller demande le droit de gérer ISK)';
$lang['DetailTitle'] = 'Archers et flèches de la volée';
$lang['QrButton'] = 'Code QR';
$lang['QrTitle'] = 'Code QR de la cible pour ce départ et cette distance, à scanner avec l\'appareil de saisie';
$lang['ValidatedLetters'] = 'Feuilles verrouillées';
$lang['SoEnd'] = 'Barrage {$a}';
$lang['MatchReadOnly'] = 'Les duels sont affichés ici sans correction ni verrouillage : verrouiller un duel le validerait sans vérification.';
$lang['InfoValidated'] = 'Une feuille verrouillée est validée : l\'appareil ne peut plus envoyer de flèches pour cette distance. La déverrouiller pour qu\'il puisse envoyer de nouveau.';
$lang['DevCode'] = 'Code';
$lang['DevApp'] = 'Appli';
$lang['DevVersion'] = 'Version';
$lang['DevWhere'] = 'Marque';
$lang['DevBattery'] = 'Batterie';
$lang['DevSeen'] = 'Dernier contact';
$lang['DevConf'] = 'Réglages';
$lang['ColState'] = 'État';
$lang['ColLock'] = 'Verrouillage';
$lang['LockSlot'] = 'Verrouille toutes les phases de ce créneau';
$lang['LockTitle'] = 'Verrouiller la saisie ?';
$lang['LockTarget'] = 'Verrouiller la cible';
$lang['UnlockTarget'] = 'Déverrouiller la cible';
$lang['TheTarget'] = 'tous les archers de la cible {$a}';
$lang['LockSheetTitle'] = 'Verrouiller cette feuille de marque ?';
$lang['LockTargetTitle'] = 'Verrouiller les feuilles de marque de la cible ?';
$lang['UnlockSheetTitle'] = 'Déverrouiller cette feuille de marque ?';
$lang['UnlockTargetTitle'] = 'Déverrouiller les feuilles de marque de la cible ?';
$lang['LockSheetText'] = 'Verrouiller valide la feuille de marque de {$a[who]} pour la distance {$a[d]}, exactement comme la lecture de son code-barres dans « {$a[menu]} ». L\'appareil ne peut plus envoyer de flèches pour cette distance, et la feuille ne figure plus parmi les feuilles restant à vérifier : ianseo la compte comme vérifiée. Ne verrouillez qu\'une feuille que vous avez contrôlée avec la feuille papier. Une correction faite depuis cette fenêtre la laisse verrouillée.';
$lang['UnlockSheetText'] = 'Déverrouiller retire la validation de la feuille de marque de {$a[who]} pour la distance {$a[d]} : elle redevient à vérifier dans « {$a[menu]} », et l\'appareil peut de nouveau envoyer des flèches. Son prochain envoi apporte toute la distance qu\'il détient, ce qui remplace une correction faite à la table si ses valeurs diffèrent.';
$lang['UnsavedTitle'] = 'Modifications non enregistrées';
$lang['UnsavedText'] = 'Les flèches modifiées dans cette fenêtre n\'ont pas été enregistrées. Fermer sans enregistrer ?';
$lang['ArrowReceived'] = 'Flèche reçue';
$lang['ArrowCorrected'] = 'Corrigée ici';
$lang['ArrowReplaced'] = 'Correction remplacée par l\'appareil';
$lang['ArrowArrived'] = 'Arrivée fenêtre ouverte (déjà enregistrée)';
$lang['ArrowArrivedOver'] = 'Reçue de l\'appareil fenêtre ouverte : {$a} (déjà enregistrée). Votre valeur la remplacera si vous enregistrez.';
$lang['ArrowPending'] = 'Modifiée, non enregistrée';
