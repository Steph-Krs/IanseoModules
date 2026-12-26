<?php
/**
 * Italian strings of the display levels module: keys missing here fall back
 * to English.
 */

// Module and menu
$lang['ModuleName'] = 'Livelli di visualizzazione';
$lang['MenuTitle'] = 'Visualizzazione: {$a}';
$lang['MenuSteps'] = 'Passo dopo passo…';
$lang['MenuPage'] = 'Informazioni sui livelli…';
$lang['MenuUpdate'] = 'Aggiornamento modulo';
$lang['UpdateTitle'] = 'Livelli di visualizzazione — Aggiornamento';
$lang['BackToPage'] = 'Torna ai livelli';

// Levels
$lang['Level_Novice'] = 'Principiante';
$lang['Level_Intermediate'] = 'Intermedio';
$lang['Level_Expert'] = 'Esperto';
$lang['About_Novice'] = 'Solo ciò che è indispensabile per lo svolgimento di una gara, dalla creazione ai risultati.';
$lang['About_Intermediate'] = 'L’indispensabile e le funzioni più comuni: sorteggio, pass, premiazioni, speaker, schermi TV…';
$lang['About_Expert'] = 'Tutto il menu di ianseo, come senza questo modulo.';
$lang['ScopeBrowser'] = 'Questo livello è conservato da questo browser: ogni postazione ha il suo, anche quando più persone lavorano contemporaneamente.';
$lang['ScopeBrowserDefault'] = 'Non ha ancora scelto: questo è il livello predefinito. La sua scelta sarà conservata da questo browser, senza cambiare nulla per le altre postazioni.';
$lang['ScopeAccount'] = 'Questo livello è legato al suo account: lo ritrova su qualsiasi computer.';
$lang['ScopeDefault'] = 'Non ha ancora scelto: questo è il livello predefinito. La sua scelta sarà legata al suo account, su qualsiasi computer.';
$lang['ScopeAdmin'] = 'Solo l’amministratore di questo ianseo può cambiarlo.';
$lang['ScopeRights'] = 'Cambia solo il menu: i diritti di accesso e i dati restano gli stessi.';
$lang['DefaultTitle'] = 'Livello predefinito';
$lang['DefaultText'] = 'Per chi non ha scelto il proprio livello.';

// Settings of the levels
$lang['MenuSettings'] = 'Personalizzare i livelli…';
$lang['SetTitle'] = 'Personalizzare i livelli';
$lang['SetLead'] = 'Per ogni pagina, scelga il primo livello che la mostra nel menu. Una pagina impostata su Principiante è visibile a tutti; una impostata su Esperto appare solo nel menu completo.';
$lang['SetNotes'] = 'Vale per tutti gli utenti di questo ianseo. Esperto mostra sempre tutto il menu di ianseo. Per un principiante, le fasi finali appaiono quando la gara ne ha, e una voce in attesa dell’organizzatore non è mai nascosta.';
$lang['SetDefault'] = '(originale: {$a})';
$lang['SetChanged'] = 'Modificate: {$a}';
$lang['SetNational'] = 'Regolamenti nazionali';
$lang['SetOthers'] = 'Pagine degli altri moduli';
$lang['SetOthersText'] = 'Visibili a tutti i livelli, salvo diversa scelta.';
$lang['SetOthersOpen'] = 'Visibili a tutti i livelli, salvo diversa scelta. Apra una gara per vedere anche le pagine che esistono solo in una gara.';
$lang['SetAbsent'] = 'Modificate, ma assenti dal menu attuale';
$lang['SetSave'] = 'Salva';
$lang['SetReset'] = 'Ripristina i livelli originali';
$lang['SetSaved'] = 'Salvato.';

// Steps
$lang['StepsTitle'] = 'La gara, passo dopo passo';
$lang['NoCompetition'] = 'Apra una gara per vederne qui le tappe.';
$lang['State_todo'] = 'Da fare';
$lang['State_doing'] = 'In corso';
$lang['State_done'] = 'Fatto';
$lang['CheckDone'] = 'Fatto';
$lang['CheckNoDuel'] = 'Senza scontri';
$lang['Step_Prepare'] = 'Preparare la gara';
$lang['StepText_Prepare'] = 'Nome, date e luogo, immagini, turni con il loro numero di bersagli, arbitri, programma.';
$lang['Step_Entries'] = 'Iscrivere gli arcieri';
$lang['StepText_Entries'] = 'Aggiornare prima l’elenco dei tesserati, poi aggiungere gli arcieri uno a uno o da un elenco.';
$lang['Step_Targets'] = 'Assegnare i bersagli';
$lang['StepText_Targets'] = 'Dare a ogni arciere un turno e un bersaglio, poi stampare gli elenchi da affiggere.';
$lang['Step_Scorecards'] = 'Preparare la segnatura';
$lang['StepText_Scorecards'] = 'Stampare i segnapunti e, se si usano i telefoni, i codici da leggere.';
$lang['Step_Duels'] = 'Preparare gli scontri (facoltativo)';
$lang['StepText_Duels'] = 'Assegnare agli scontri bersagli e orari. Se non ce ne sono, spuntare la casella.';
$lang['Step_Qualification'] = 'Qualificazioni';
$lang['StepText_Qualification'] = 'Inserire i punteggi, controllarli, stampare i risultati.';
$lang['Step_Eliminations'] = 'Eliminatorie';
$lang['StepText_Eliminations'] = 'Confermare chi passa il turno, assegnare i bersagli, inserire i punteggi.';
$lang['Step_Robin'] = 'Gironi (round robin)';
$lang['StepText_Robin'] = 'Confermare la classifica, formare i gironi, stampare i segnapunti, inserire gli scontri.';
$lang['Step_Finals'] = 'Fasi finali';
$lang['StepText_Finals'] = 'Confermare prima la classifica di qualificazione e i suoi spareggi: è ciò che apre gli scontri. Poi stampare i segnapunti e inserire i risultati.';
$lang['Step_Publish'] = 'Pubblicare e salvare';
$lang['StepText_Publish'] = 'Inviare i risultati a ianseo.net e alla federazione, e conservare una copia della gara.';

// Figures of a step
$lang['FactSessions'] = 'Turni: {$a}';
$lang['FactSessionsEmpty'] = 'Turni senza bersagli: {$a}';
$lang['FactStaff'] = 'Arbitri e ufficiali: {$a}';
$lang['FactArchers'] = 'Arcieri: {$a}';
$lang['FactPlaced'] = 'Arcieri con un bersaglio: {$a}';
$lang['FactDuels'] = 'Gare con bersagli e orari: {$a}';
$lang['FactNoFinals'] = 'Nessuna gara ha fasi finali.';
$lang['FactScored'] = 'Arcieri con un punteggio: {$a}';
$lang['FactMatches'] = 'Scontri conclusi: {$a}';
$lang['FactShootOffs'] = 'Classifiche da confermare: {$a}';
$lang['FactFinals'] = 'Finali concluse: {$a}';

// Entries left out of the menu
$lang['HiddenTitle'] = 'Ciò che questo livello toglie dal menu';
$lang['HiddenText'] = 'Queste pagine funzionano sempre: aprirle da qui, o cambiare livello per ritrovarle nel menu.';
