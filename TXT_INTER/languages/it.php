<?php
/** Italian strings of the international TXT module. See en.php for the reference list. */

// Menu and update page
$lang['MenuTitle'] = 'TXT internazionale';
$lang['MenuExport'] = 'Esportare una gara internazionale';
$lang['MenuLicences'] = 'File delle licenze FFTA';
$lang['MenuUpdate'] = 'Aggiornamento modulo';
$lang['UpdateTitle'] = 'TXT internazionale — Aggiornamento del modulo';
$lang['BackHome'] = 'Torna alle gare';

// Steps
$lang['PageTitle'] = 'File dei risultati FFTA di una gara internazionale';
$lang['Step1'] = 'Scegliere la gara';
$lang['Step2'] = 'Verificare gli arcieri';
$lang['Step3'] = 'Scaricare il file';

// Step 1
$lang['Season'] = 'Stagione';
$lang['Filter'] = 'Cerca';
$lang['ShowAll'] = 'Mostrare anche le gare senza arcieri francesi';
$lang['ByAddress'] = 'Oppure incollare l’indirizzo (o il numero) della gara sul sito di World Archery:';
$lang['Open'] = 'Apri';
$lang['ColDates'] = 'Date';
$lang['ColCompetition'] = 'Gara';
$lang['ColPlace'] = 'Luogo';
$lang['ColDiscipline'] = 'Disciplina';
$lang['ColFrench'] = 'Arcieri francesi';
$lang['Choose'] = 'Scegli';
$lang['AlreadyDone'] = 'file già preparato';
$lang['Disc1'] = 'Targa all’aperto';
$lang['Disc2'] = 'Indoor';
$lang['Disc3'] = 'Campagna';
$lang['Disc4'] = '3D';
$lang['Counting'] = 'Ricerca degli arcieri francesi… ancora {$a} gare';
$lang['CountFailed'] = 'World Archery non ha risposto per {$a} gare (segnate «?»).';
$lang['NoFrench'] = 'Nessuna gara con arcieri francesi.';

// Download from World Archery
$lang['LoadTitle'] = 'Lettura dei risultati su World Archery';
$lang['LoadStart'] = 'Lettura della gara…';
$lang['LoadArchers'] = 'Arcieri letti: {$a}';
$lang['LoadError'] = 'La lettura si è interrotta. Verificare la connessione a internet e ricominciare.';

// Step 2
$lang['NArchers'] = '{$a} risultati francesi';
$lang['Reload'] = 'rileggere su World Archery';
$lang['AskTitle'] = 'Arcieri da verificare: {$a}';
$lang['AskHelp'] = 'La licenza di questi arcieri non è stata trovata con certezza. Selezionare quella giusta; la scelta è conservata per le prossime gare.';
$lang['AbroadTitle'] = 'Arcieri stranieri con licenza FFTA: {$a}';
$lang['AbroadHelp'] = 'Questi arcieri rappresentano un altro paese, ma un tesserato ha lo stesso nome, lo stesso sesso e la stessa data di nascita. Selezionare la licenza per aggiungere l’arciere al file; la scelta è conservata per le prossime gare.';
$lang['AskSkip'] = 'Un arciere senza scelta non è inserito nel file.';
$lang['BornOn'] = 'nato/a il {$a}';
$lang['WaProfile'] = 'pagina World Archery';
$lang['NoProposal'] = 'Nessuna licenza somiglia a questo arciere.';
$lang['LostLicence'] = 'La licenza {$a}, usata l’ultima volta, non è nel file delle licenze attuale.';
$lang['OtherLicence'] = 'Altro numero di licenza:';
$lang['LeaveOut'] = 'Non inserire nel file (nessuna licenza FFTA)';
$lang['LeaveOutAbroad'] = 'Non inserire nel file';
$lang['AllFound'] = 'Tutti gli arcieri sono stati riconosciuti: niente da verificare.';
$lang['MakeFile'] = 'Preparare il file';
$lang['WillReplace'] = 'Un file è già stato preparato per questa gara: sarà sostituito.';
$lang['OkTitle'] = 'Arcieri riconosciuti: {$a}';
$lang['okHelp'] = 'Per correggere un arciere, cambiare il numero di licenza; svuotarlo per non inserirlo nel file.';
$lang['DiffHelp'] = 'In arancione: ciò che differisce tra World Archery e il file delle licenze.';
$lang['NDiff'] = 'di cui {$a} con una differenza';
$lang['Sex0'] = 'uomo';
$lang['Sex1'] = 'donna';
$lang['OutTitle'] = 'Arcieri esclusi: {$a}';
$lang['outHelp'] = 'Per rimettere un arciere nel file, digitare il suo numero di licenza.';
$lang['ColWa'] = 'Su World Archery';
$lang['ColLicence'] = 'Licenza';
$lang['ColFfta'] = 'Nel file delle licenze';

// Step 3
$lang['Download'] = 'Scaricare {$a}';
$lang['SameName'] = 'Il nome del file dipende solo dalla disciplina: consegnarlo prima di scaricare quello di un’altra gara e non rinominarlo.';
$lang['File_std'] = 'Arcieri normodotati';
$lang['File_para'] = 'Arcieri para';
$lang['NLines'] = '{$a} righe di arcieri';
$lang['LinesMissing'] = '{$a} arcieri iscritti non sono nel file';
$lang['NotesTitle'] = 'Da sapere prima di depositare il file';
$lang['NotesNone'] = 'Niente da segnalare: il file è completo.';
$lang['Note_left'] = 'Arcieri esclusi, senza licenza FFTA ({$a}):';
$lang['Note_foreign'] = 'Arcieri stranieri con licenza FFTA, senza risposta al passaggio 2 e quindi assenti dal file ({$a}):';
$lang['Note_category'] = 'Arcieri esclusi, categoria sconosciuta al regolamento francese ({$a}):';
$lang['Note_golds'] = 'Numero di 10 e di 9 non disponibile, scritto 0 ({$a}):';
$lang['Note_nodist'] = 'Punteggio di ogni distanza non disponibile, colonne lasciate vuote ({$a}):';
$lang['Note_format'] = 'Distanza e bersaglio non indicati da World Archery, ripresi dal regolamento francese; categorie ({$a}):';
$lang['Note_early'] = 'Scontri prima dei 1/32 di finale, per i quali il file non ha colonne: {$a}.';
$lang['BackCheck'] = 'Correggere gli arcieri';
$lang['Preview'] = 'Contenuto di {$a}';
$lang['PvLicence'] = 'Licenza';
$lang['PvName'] = 'Nome';
$lang['PvClub'] = 'Società';
$lang['PvAge'] = 'Categoria di età';
$lang['PvClass'] = 'Categoria di tiro';
$lang['PvBow'] = 'Arco';
$lang['PvScore'] = 'Punteggio';
$lang['PvGolds'] = '10 / 9';
$lang['PvDistance'] = 'Distanza o picchetto';
$lang['PvQual'] = 'Posto in qualifica';
$lang['PvFinal'] = 'Posto finale';
$lang['PvDuels'] = 'Scontri';

// Licence file
$lang['NoLicences'] = 'Nessun file delle licenze in ianseo: caricarlo prima.';
$lang['LicState'] = '{$a[n]} licenze FFTA in ianseo, file caricato il {$a[d]}.';
$lang['LicStateNoDate'] = '{$a[n]} licenze FFTA in ianseo, data di caricamento sconosciuta.';
$lang['LicReplace'] = 'Caricare un file più recente';
$lang['LicHelp'] = 'Scegliere il file «parametres_ianseo.ffta» scaricato dall’area dirigenti della FFTA. Sostituisce le licenze già presenti in ianseo. Caricarne uno recente prima di ogni esportazione: un arciere tesserato dopo non sarebbe trovato.';
$lang['LicLoad'] = 'Caricare';
$lang['LicWait'] = 'Caricamento, meno di un minuto…';
$lang['LicLoaded'] = '{$a} licenze caricate.';
$lang['LicNoFile'] = 'Nessun file ricevuto.';
$lang['LicTooBig'] = 'Il file supera la dimensione accettata da questo server.';
$lang['LicBadFile'] = 'Non è il file delle licenze della FFTA: nulla è stato modificato.';

// Errors
$lang['ErrApi'] = 'World Archery non risponde. Verificare la connessione a internet e riprovare.';
$lang['ErrNoComp'] = 'World Archery non ha gare con questo numero.';
$lang['ErrDiscipline'] = 'Questa disciplina non è gestita (solo targa, indoor, campagna e 3D).';
$lang['ErrNoFrench'] = 'Nessun risultato utilizzabile di un arciere francese o tesserato in Francia in questa gara.';
$lang['ErrAddress'] = 'Nessun numero di gara in questo indirizzo.';
$lang['ErrExpired'] = 'I risultati devono essere riletti su World Archery.';
$lang['ErrNobody'] = 'Nessun arciere da inserire nel file.';
$lang['ErrCodeTaken'] = 'Un’altra gara di ianseo usa già il codice di questa.';
$lang['ErrCreate'] = 'ianseo non ha potuto creare la gara.';
$lang['ErrLicence'] = 'Licenza assente dal file delle licenze: {$a}. Le altre scelte sono state salvate.';
$lang['ErrExport'] = 'L’esportazione di ianseo non ha dato il file.';
