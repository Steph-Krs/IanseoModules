<?php
/**
 * Italian strings of the FFTA import module.
 */

// Menu and update page
$lang['MenuTitle'] = 'Importazione FFTA';
$lang['MenuImport'] = 'Importa gare';
$lang['MenuUpdate'] = 'Aggiornamento modulo';
$lang['UpdateTitle'] = 'Importazione FFTA — Aggiornamento modulo';
$lang['BackHome'] = 'Torna all\'importazione';

// Page
$lang['PageTitle'] = 'Importa gare in ianseo';
$lang['Intro'] = 'Crea in ianseo gare già disputate, dal loro file dei risultati o da un backup di Result\'Arc. Nulla viene creato prima della Sua verifica, e una gara esistente non viene mai modificata.';
$lang['IntroTxt'] = 'File dei risultati (TXT) della FFTA: arcieri, società, punteggi, posizioni, scontri.';
$lang['IntroZip'] = 'Backup di Result\'Arc (ZIP): da solo o con il TXT della stessa gara. Aggiunge i bersagli, gli avversari e il nome della gara.';
$lang['Drop'] = 'Scegliere i file o trascinarli qui (anche più di uno)';
$lang['NoLicences'] = 'Il file dei tesserati francesi non è caricato in questo ianseo. Un TXT non ne ha bisogno, ma gli arcieri di un backup da solo avrebbero soltanto il numero di tessera: caricarlo prima (menu Partecipanti, sincronizzazione dei tesserati).';
$lang['Found'] = 'Gare trovate';
$lang['CheckAll'] = 'Seleziona tutto';
$lang['ColDate'] = 'Date';
$lang['ColName'] = 'Gara';
$lang['ColCode'] = 'Codice';
$lang['ColContent'] = 'Contenuto';
$lang['Create'] = 'Crea in ianseo ({$a})';
$lang['Limits'] = 'Non importati, perché assenti da entrambi i file: le frecce e le squadre. Le posizioni sono quelle del file.';

// Progress
$lang['Reading'] = 'Lettura dei file ({$a})…';
$lang['Checking'] = 'Verifica {$a[n]} di {$a[t]}…';
$lang['Creating'] = 'Creazione {$a[n]} di {$a[t]}: {$a[name]}…';
$lang['Summary'] = 'Create: {$a[n]} di {$a[t]}.';
$lang['Done'] = 'Creata.';
$lang['Open'] = 'Apri';
$lang['Remove'] = 'Rimuovi';
$lang['Failed'] = 'Il server non ha risposto come previsto. Riprovare con meno file.';
$lang['NetError'] = 'Il server non è raggiungibile.';

// Content of a competition
$lang['Archers'] = 'Arcieri: {$a}';
$lang['Sessions'] = 'Turni: {$a}';
$lang['Extra'] = 'Fuori classifica: {$a}';
$lang['Matches'] = 'Scontri: {$a}';
$lang['Calendar'] = 'Calendario federale';
$lang['Choose'] = 'Gara del calendario…';
$lang['Twin'] = 'Già in ianseo con questo codice: {$a[code]} – {$a[name]}. Cambiare il codice per crearla una seconda volta.';
$lang['TwinSame'] = 'Probabilmente già in ianseo: {$a[code]} – {$a[name]} (stessa data, stesso organizzatore, stessa disciplina).';
$lang['SameEvent'] = 'Un altro file dell\'elenco ha la stessa data, lo stesso organizzatore e la stessa disciplina, con altri risultati. Crearne una sola.';
$lang['Duplicate'] = 'già nell\'elenco.';
$lang['TooBig'] = 'file troppo grande per questo server.';

// Search in the federation's calendar (SYNCHRO_FFTA module)
$lang['Search'] = 'Cerca nel calendario federale';
$lang['Searching'] = 'Ricerca nel calendario federale…';
$lang['SearchDone'] = 'Trovate nel calendario: {$a[n]} di {$a[t]}.';
$lang['SearchLogin'] = 'Accedere prima alla federazione, nella pagina di creazione di una gara dal calendario, poi ripetere la ricerca.';
$lang['SearchError'] = 'Il calendario non è raggiungibile al momento.';

// Disciplines
$lang['DiscS'] = 'Indoor 18 m';
$lang['DiscT'] = 'Tiro alla targa all\'aperto';
$lang['DiscC'] = 'Tiro di campagna';
$lang['Disc3'] = 'Tiro 3D';
$lang['DiscB'] = 'Beursault';
$lang['Para'] = 'para-archery';

// Warnings
$lang['NoteTeams'] = 'Righe di squadre tralasciate: {$a}. Il file dei risultati contiene solo il nome delle squadre.';
$lang['NoteSessions'] = 'Il file non indica i turni: sono numerati secondo il numero di gara di ciascun arciere.';
$lang['NoteOther'] = 'Il backup non corrisponde a questo file dei risultati: non è stato usato. Importarlo da solo se necessario.';
$lang['NoteRefused'] = 'Risultati di scontri tralasciati perché l\'avversario non è certo: {$a[n]} ({$a[e]}). Le posizioni finali sono mantenute.';
$lang['NoteNames'] = 'Arcieri assenti dal file dei tesserati, importati con il numero di tessera al posto del nome: {$a}.';
$lang['NoteCalendar'] = 'Non trovata nel calendario federale salvato su questo server: non conterà come ufficiale.';
$lang['NoteChoice'] = 'Più gare del calendario federale corrispondono: scegliere quella giusta sotto il codice. Altrimenti non conterà come ufficiale.';

// Errors
$lang['ErrRight'] = 'Non è autorizzato a creare una gara su questo server.';
$lang['ErrUpload'] = 'Il file non è stato ricevuto. Sceglierlo di nuovo.';
$lang['ErrNotFfta'] = 'Non è un file dei risultati FFTA.';
$lang['ErrTeams'] = 'Questo file contiene solo squadre: non c\'è alcun arciere da importare.';
$lang['ErrClass'] = 'Categorie sconosciute al regolamento francese: {$a}.';
$lang['ErrNature'] = 'ianseo non ha regole per la disciplina «Tir Nature»: questa gara non può essere importata.';
$lang['ErrDiscipline'] = 'Disciplina non gestita: {$a}.';
$lang['ErrMixed'] = 'Questo file contiene più discipline.';
$lang['ErrEmpty'] = 'Nessun risultato in questo file.';
$lang['ErrValue'] = 'Riga {$a[n]}: il valore {$a[v]} è impossibile in una gara. Questo file è danneggiato, oppure le sue colonne sono spostate.';
$lang['ErrZip'] = 'Questo file ZIP non è leggibile: potrebbe essere danneggiato.';
$lang['ErrNotBackup'] = 'Questo file ZIP non è un backup di Result\'Arc.';
$lang['ErrBackup'] = 'Questo backup di Result\'Arc è incompleto.';
$lang['ErrBackupVersion'] = 'Questo backup proviene da una versione di Result\'Arc che questo modulo non conosce. Usare invece il file dei risultati (TXT).';
$lang['ErrCode'] = 'Date un codice alla gara: da 1 a 8 lettere o cifre, con punto o trattino se serve.';
$lang['ErrCodeTaken'] = 'Il codice {$a} è già usato in ianseo. Sceglierne un altro.';
$lang['ErrCreate'] = 'ianseo non ha potuto creare la gara.';
