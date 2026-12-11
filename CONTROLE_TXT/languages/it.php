<?php
/**
 * Italian strings of the TXT check. Keys missing here fall back to the English
 * file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'Controllo del TXT';
$lang['MenuCheck'] = 'Verifica il file TXT FFTA';
$lang['MenuUpdate'] = 'Aggiornamento modulo';
$lang['UpdateTitle'] = 'Controllo del TXT — Aggiornamento del modulo';
$lang['BackToCheck'] = 'Torna al controllo del TXT';

// Page
$lang['PageTitle'] = 'Controllo del file dei risultati FFTA (TXT)';
$lang['NotFrench'] = 'Il file dei risultati FFTA esiste solo per le gare con il regolamento francese.';
$lang['LevelLabel'] = 'File';
$lang['LevelS'] = 'Selettiva';
$lang['LevelSP'] = 'Selettiva para';
$lang['LevelN'] = 'Campionato di Francia';
$lang['FileName'] = 'Nome del file';
$lang['ArcherLines'] = 'Righe di arcieri';
$lang['Verdict'] = 'Risultato';
$lang['VerdictOk'] = 'Nulla impedisce l\'invio';
$lang['VerdictErrors'] = '{$a} problema/i bloccante/i';
$lang['VerdictWarnings'] = 'Nulla di bloccante, {$a} punto/i da verificare';
$lang['Counts'] = '{$a[e]} bloccante/i, {$a[w]} da verificare, {$a[i]} informazione/i';
$lang['ReadOnlyNote'] = 'Il file è generato dall\'esportazione FFTA di ianseo, esattamente come verrebbe inviato, poi riletto. Questa pagina non modifica nulla: ogni problema indica la schermata di ianseo in cui correggerlo; poi rilanciare il controllo. L\'extranet fa i propri controlli al momento dell\'invio.';
$lang['Sev_error'] = 'Bloccante';
$lang['Sev_warning'] = 'Da verificare';
$lang['Sev_info'] = 'Informazione';
$lang['HowToFix'] = 'Come correggere:';
$lang['OpenScreen'] = 'Apri « {$a} »';
$lang['LineN'] = 'riga {$a}';
$lang['SessionTarget'] = 'turno {$a[s]}, bersaglio {$a[t]}';
$lang['HeadLine'] = 'Riga';
$lang['HeadArcher'] = 'Arciere';
$lang['HeadPlace'] = 'Turno';
$lang['HeadDetail'] = 'Dettaglio';
$lang['ColumnN'] = 'colonna {$a[n]} ({$a[name]})';
$lang['DetailGeneric'] = '{$a[column]}: « {$a[value]} »';

// Columns
$lang['ColDiscipline'] = 'disciplina';
$lang['ColLevel'] = 'livello della gara';
$lang['ColType'] = 'tipo di campionato';
$lang['ColLicence'] = 'n. tessera';
$lang['ColFamilyName'] = 'cognome';
$lang['ColGivenName'] = 'nome';
$lang['ColCategory'] = 'categoria';
$lang['ColClass'] = 'categoria di passaggio superiore';
$lang['ColSex'] = 'sesso';
$lang['ColWeapon'] = 'arco';
$lang['ColRating'] = 'livello';
$lang['ColClubName'] = 'nome della società';
$lang['ColClubCode'] = 'n. di affiliazione della società';
$lang['ColScore'] = 'punteggio';
$lang['ColGolds'] = 'ori';
$lang['ColTens'] = 'dieci';
$lang['ColNines'] = 'nove';
$lang['ColDistance'] = 'distanza';
$lang['ColFace'] = 'visuale';
$lang['ColDate'] = 'data della gara';
$lang['ColVenue'] = 'luogo della gara';
$lang['ColQualRank'] = 'posizione di qualifica';
$lang['ColDist1'] = 'punteggio 1a distanza';
$lang['ColDist2'] = 'punteggio 2a distanza';
$lang['ColDist3'] = 'punteggio 3a distanza';
$lang['ColDist4'] = 'punteggio 4a distanza';
$lang['ColMatchScore'] = 'punteggio {$a}';
$lang['ColMatchTie'] = 'freccia di spareggio {$a}';
$lang['ColMatchOpponent'] = 'tessera avversario {$a}';
$lang['ColFinalRank'] = 'posizione finale';
$lang['ColOfficial'] = 'categoria ufficiale';
$lang['ColWeaponUsed'] = 'arco usato';
$lang['ColShotNumber'] = 'numero di tiro';
$lang['ColSession'] = 'numero di turno';
$lang['Phase32'] = '1/32 di finale';
$lang['Phase16'] = '1/16 di finale';
$lang['Phase8'] = 'ottavi di finale';
$lang['Phase4'] = 'quarti di finale';
$lang['Phase2'] = 'semifinale';
$lang['PhaseB'] = 'finale per il bronzo';
$lang['PhaseG'] = 'finale per l\'oro';

// The file itself
$lang['Title_GEN_FAILED'] = 'L\'esportazione FFTA di ianseo non ha generato il file';
$lang['Fix_GEN_FAILED'] = 'Aprire l\'esportazione FFTA con lo stesso tipo di file: la sua pagina indica cosa manca (spesso nessun arciere ha ancora un punteggio).';
$lang['Title_GEN_NO_ARCHER'] = 'Il file non contiene alcun arciere';
$lang['Fix_GEN_NO_ARCHER'] = 'Inserire i punteggi e verificare il file scelto (arcieri normodotati o para).';
$lang['Title_FILE_NAME'] = 'Nome del file rifiutato dall\'extranet';
$lang['Detail_FILE_NAME'] = 'File « {$a[value]} »: « {$a[f_commitee]} » contiene « {$a[commitee]} », non un numero di affiliazione di 7 cifre.';
$lang['Fix_FILE_NAME'] = 'Nelle informazioni della gara, scrivere in « {$a[f_commitee]} » il numero di affiliazione della società organizzatrice (7 cifre, ad esempio 0835123): il nome del file ne deriva.';
$lang['Title_FILE_EOL'] = 'Fine riga non in formato Windows';
$lang['Fix_FILE_EOL'] = 'Il file è scritto da ianseo: nulla da cambiare nella gara, segnalarlo al team di ianseo.';
$lang['Title_COL_COUNT'] = 'Riga con un numero di colonne errato';
$lang['Detail_COL_COUNT'] = '{$a[value]} colonne invece di 52: un nome, un nome di società o il luogo contiene una tabulazione.';
$lang['Fix_COL_COUNT'] = 'Riscrivere nome, cognome e società dell\'arciere: una tabulazione copiata da un foglio di calcolo sposta tutte le colonne successive.';

// Header
$lang['Title_HDR_FORMAT'] = 'Riga di intestazione malformata';
$lang['Detail_HDR_FORMAT'] = 'Riga {$a[line]}: « {$a[value]} »';
$lang['Fix_HDR_FORMAT'] = 'L\'intestazione è scritta da ianseo: segnalarlo al team di ianseo.';
$lang['Title_HDR_RESP_NONE'] = 'Nessun giudice responsabile nel file';
$lang['Fix_HDR_RESP_NONE'] = 'Nel personale sul campo, aggiungere i giudici con il loro numero di tessera e dare al presidente di giuria la funzione « {$a[f_chair]} ».';
$lang['Title_HDR_RESP_IMPLICIT'] = 'Nessun giudice ha la funzione « giudice responsabile »: ianseo ha preso il primo';
$lang['Detail_HDR_RESP_IMPLICIT'] = '{$a[name]} ({$a[value]}) è indicato come giudice responsabile.';
$lang['Fix_HDR_RESP_IMPLICIT'] = 'Nel personale sul campo, dare al presidente di giuria la funzione « {$a[f_chair]} ».';
$lang['Title_HDR_JUDGE_LICENCE'] = 'Giudice senza numero di tessera valido';
$lang['Detail_HDR_JUDGE_LICENCE'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_LICENCE'] = 'Nel personale sul campo, inserire il numero di tessera del giudice (7 cifre e una lettera).';
$lang['Title_HDR_JUDGE_UNKNOWN'] = 'Tessera del giudice assente dal file delle tessere';
$lang['Detail_HDR_JUDGE_UNKNOWN'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_UNKNOWN'] = 'Verificare il numero nel personale sul campo. Se è giusto, aggiornare il file delle tessere (Partecipanti, sincronizzazione atleti).';

// Competition settings
$lang['Title_DISCIPLINE'] = 'Disciplina assente o sconosciuta';
$lang['Detail_DISCIPLINE'] = '{$a[column]}: « {$a[value]} » (categoria di gara {$a[category]}).';
$lang['Fix_DISCIPLINE'] = 'L\'esportazione di ianseo non conosce la disciplina di questo tipo di gara: il file non può essere inviato così. Verificare il tipo di gara (regolamento francese) nelle informazioni della gara.';
$lang['Title_LEVEL'] = 'Livello di gara non accettato';
$lang['Fix_LEVEL'] = 'Scegliere il file Selettiva, Selettiva para o Campionato di Francia.';
$lang['Title_TYPE'] = 'Tipo di campionato non accettato';
$lang['Fix_TYPE'] = 'Scritto da ianseo: segnalarlo al team di ianseo.';
$lang['Title_DATE'] = 'Data della gara non valida';
$lang['Fix_DATE'] = 'Verificare le date nelle informazioni della gara.';
$lang['Title_DATE_FUTURE'] = 'Data della gara nel futuro';
$lang['Detail_DATE_FUTURE'] = 'Data scritta: {$a[value]}.';
$lang['Fix_DATE_FUTURE'] = 'I risultati si inviano dopo la gara: verificare le date nelle informazioni della gara.';
$lang['Title_VENUE'] = 'Luogo della gara vuoto';
$lang['Fix_VENUE'] = 'Compilare « {$a[f_venue]} » nelle informazioni della gara: il file ne prende la città.';
$lang['Title_OFFICIAL'] = 'Colonna « categoria ufficiale » non valida';
$lang['Fix_OFFICIAL'] = 'Scritta da ianseo: segnalarlo al team di ianseo.';

// Archer lines
$lang['Title_LIC_FORMAT'] = 'Numero di tessera non valido';
$lang['Detail_LIC_FORMAT'] = 'Tessera scritta: « {$a[value]} ».';
$lang['Fix_LIC_FORMAT'] = 'Tesserato FFTA: correggere il numero di tessera (7 cifre e una lettera) nell\'elenco dei partecipanti. Arciere straniero: deve uscire con 999999, cosa che ianseo fa quando la sua tabella di riferimento è il suo paese e non FRA (aggiungerlo dall\'elenco del suo paese, o correggerlo nell\'elenco delle discrepanze dell\'esportazione FFTA).';
$lang['Title_NAME_EMPTY'] = 'Cognome o nome vuoto';
$lang['Fix_NAME_EMPTY'] = 'Compilare cognome e nome dell\'arciere nell\'elenco dei partecipanti.';
$lang['Title_CATEGORY'] = 'Categoria d\'età non accettata';
$lang['Fix_CATEGORY'] = 'La FFTA conosce U11, U13, U15, U18, U21, S1, S2 e S3: correggere la categoria d\'età dell\'arciere nell\'elenco dei partecipanti.';
$lang['Title_CLASS'] = 'Categoria di passaggio superiore non accettata';
$lang['Fix_CLASS'] = 'Correggere la classe di tiro dell\'arciere nell\'elenco dei partecipanti.';
$lang['Title_SEX'] = 'Sesso non accettato';
$lang['Fix_SEX'] = 'Correggere il sesso dell\'arciere nell\'elenco dei partecipanti.';
$lang['Title_WEAPON'] = 'Arco non accettato';
$lang['Fix_WEAPON'] = 'La FFTA conosce CL, CO, AD, AC, TL e BB: verificare le divisioni della gara e quella dell\'arciere.';
$lang['Title_CLUB_NAME'] = 'Nome della società vuoto';
$lang['Fix_CLUB_NAME'] = 'Dare il nome alla società nelle società / nazioni della gara.';
$lang['Title_CLUB_CODE'] = 'Numero di affiliazione della società non valido';
$lang['Fix_CLUB_CODE'] = 'Il codice della società deve essere il suo numero di affiliazione di 7 cifre: correggerlo nelle società / nazioni della gara, o collegare l\'arciere alla sua società dal file delle tessere.';
$lang['Title_SCORE_FORMAT'] = 'Punteggio non valido';
$lang['Fix_SCORE_FORMAT'] = 'Verificare i punteggi dell\'arciere nell\'inserimento punteggi.';
$lang['Title_SCORE_SUM'] = 'Totale diverso dalla somma delle distanze';
$lang['Detail_SCORE_SUM'] = 'Totale {$a[value]}, distanze {$a[sum]}.';
$lang['Fix_SCORE_SUM'] = 'Manca una distanza o un totale è stato scritto a mano: verificare i punteggi dell\'arciere distanza per distanza.';
$lang['Title_DISTANCE'] = 'Distanza non accettata';
$lang['Fix_DISTANCE'] = 'La FFTA conosce da 10 a 90 m (10, 15, 18, 20, 25, 30, 40, 50, 60, 70, 90): verificare le distanze della categoria dell\'arciere.';
$lang['Title_PEG'] = 'Colore del picchetto sconosciuto';
$lang['Fix_PEG'] = 'Su un percorso, il file prende il colore del picchetto dal nome della visuale: nominare ogni visuale con il colore del suo picchetto (rosso, blu, bianco o rosa).';
$lang['Title_FACE'] = 'Visuale non accettata';
$lang['Fix_FACE'] = 'La FFTA conosce 40, 60, 80 e 122 cm (nulla su un percorso): verificare le visuali della gara e quella dell\'arciere.';
$lang['Title_RANK_ZERO'] = 'Posizione assente';
$lang['Fix_RANK_ZERO'] = 'La posizione è la classifica dell\'arciere nel suo evento: verificare che i suoi punteggi siano salvati e che non resti alcuno spareggio da risolvere prima delle fasi finali.';
$lang['Title_SHOT_NUMBER'] = 'Numero di tiro non valido';
$lang['Fix_SHOT_NUMBER'] = 'L\'arciere tira più di 9 volte in questa gara: verificare le sue iscrizioni nell\'elenco dei partecipanti.';
$lang['Title_SESSION_NUMBER'] = 'Numero di turno di più di una cifra';
$lang['Fix_SESSION_NUMBER'] = 'La FFTA si aspetta una sola cifra: verificare i turni della gara.';
$lang['Title_DUP_FIRST_SHOT'] = 'Stesso arciere contato due volte come primo tiro';
$lang['Detail_DUP_FIRST_SHOT'] = 'Primo tiro anche alla riga {$a[other]}.';
$lang['Fix_DUP_FIRST_SHOT'] = 'L\'arciere è iscritto due volte con lo stesso arco: verificare le sue iscrizioni nell\'elenco dei partecipanti (una per tiro, in turni diversi).';
$lang['Title_OUT_OF_EVENT'] = 'Arciere in nessun evento individuale: fuori dalla classifica ufficiale (può essere normale)';
$lang['Detail_OUT_OF_EVENT'] = 'Categoria {$a[cat]}: scritto con la posizione 99999, il suo punteggio arriva alla FFTA ma non conta in classifica.';
$lang['Fix_OUT_OF_EVENT'] = 'Normale se l\'arciere non deve comparire in classifica ma il suo punteggio deve arrivare alla FFTA (arciere straniero, non classificato…): nulla da fare. Altrimenti, iscriverlo all\'evento individuale della sua categoria perché il suo punteggio conti.';
$lang['Title_EXTRA_SHOT'] = 'Secondo tiro o più: fuori dalla classifica ufficiale (normale)';
$lang['Detail_EXTRA_SHOT'] = 'Tiro n. {$a[value]}: scritto con la posizione 99999.';
$lang['Fix_EXTRA_SHOT'] = 'Nulla da fare: solo il primo tiro di un arciere conta per la classifica ufficiale.';

// Matches
$lang['Title_MATCH_FORMAT'] = 'Risultato di scontro non valido';
$lang['Fix_MATCH_FORMAT'] = 'Verificare gli scontri dell\'evento.';
$lang['Title_MATCH_OPPONENT'] = 'Tessera dell\'avversario non valida o avversario assente dal file';
$lang['Detail_MATCH_OPPONENT'] = '{$a[column]}: « {$a[value]} ».';
$lang['Fix_MATCH_OPPONENT'] = 'ianseo scrive la tessera dell\'avversario così come è inserita: un avversario straniero esce con il suo numero, non 999999. Verificare la tessera dell\'avversario; se è straniero, nulla da cambiare nella gara.';

// Archers missing from the file
$lang['Title_MISS_NO_QUAL'] = 'Arciere assente dal file: nessuna scheda di qualifica';
$lang['Fix_MISS_NO_QUAL'] = 'Aprire una volta l\'elenco dei partecipanti: ianseo crea da sé le schede mancanti.';
$lang['Title_MISS_NO_DIVISION'] = 'Arciere assente dal file: divisione sconosciuta in questa gara';
$lang['Fix_MISS_NO_DIVISION'] = 'Dare all\'arciere una divisione della gara nell\'elenco dei partecipanti.';
$lang['Title_MISS_NO_CLUB'] = 'Arciere assente dal file: nessuna società';
$lang['Fix_MISS_NO_CLUB'] = 'Dare all\'arciere la sua società nell\'elenco dei partecipanti.';
$lang['Title_MISS_NO_SESSION'] = 'Arciere assente dal file: nessun turno';
$lang['Fix_MISS_NO_SESSION'] = 'Assegnare l\'arciere a un turno (e a un bersaglio) nell\'assegnazione dei bersagli.';
$lang['Title_MISS_NO_FACE'] = 'Arciere assente dal file: nessuna visuale';
$lang['Fix_MISS_NO_FACE'] = 'Dare una visuale all\'arciere nell\'elenco dei partecipanti.';
$lang['Title_MISS_NO_DISTANCE'] = 'Arciere assente dal file: nessuna distanza per la sua categoria';
$lang['Detail_MISS_NO_DISTANCE'] = 'Categoria {$a[cat]}.';
$lang['Fix_MISS_NO_DISTANCE'] = 'Aggiungere le distanze di questa divisione e classe nella gestione delle distanze.';
$lang['Title_MISS_DUP_SESSION'] = 'Arciere assente dal file: stessa tessera due volte in un turno';
$lang['Detail_MISS_DUP_SESSION'] = 'Tessera « {$a[value]} », turno {$a[session]}: solo uno dei due viene scritto.';
$lang['Fix_MISS_DUP_SESSION'] = 'Eliminare l\'iscrizione doppia, o dare a ogni arciere il proprio numero di tessera (due arcieri senza tessera nello stesso turno contano anch\'essi come doppione).';
$lang['Title_MISS_DISCOVERY'] = 'Arcieri in categoria scoperta: non inviati (normale)';
$lang['Fix_MISS_DISCOVERY'] = 'Nulla da fare: le categorie scoperta non hanno classifica federale.';
$lang['Title_MISS_NO_SCORE'] = 'Arcieri senza alcun punteggio: non inviati';
$lang['Fix_MISS_NO_SCORE'] = 'Nulla da fare per un arciere che non ha tirato. Se ha tirato, inserire i suoi punteggi.';
$lang['Title_MISS_OTHER'] = 'Arciere assente dal file, causa non trovata';
$lang['Fix_MISS_OTHER'] = 'Verificare l\'iscrizione dell\'arciere nell\'elenco dei partecipanti (divisione, classe, società, visuale, turno).';

// Licence file
$lang['Title_LUF_MISSING'] = 'Nessun file delle tessere francese in ianseo: tessere non verificate';
$lang['Fix_LUF_MISSING'] = 'Caricare il file delle tessere (Partecipanti, sincronizzazione atleti), poi rilanciare il controllo.';
$lang['Title_LUF_OLD'] = 'File delle tessere vecchio';
$lang['Detail_LUF_OLD'] = 'Ultimo caricamento: {$a[value]}.';
$lang['Fix_LUF_OLD'] = 'Ricaricare il file delle tessere (Partecipanti, sincronizzazione atleti): le tessere prese da allora risultano sconosciute.';
$lang['Title_LUE_FOREIGN_AS_FRA'] = 'Arciere straniero scritto con il proprio numero di tessera';
$lang['Detail_LUE_FOREIGN_AS_FRA'] = 'Tessera « {$a[value]} » trovata nell\'elenco {$a[ioc]}, ma la tabella di riferimento dell\'arciere è FRA.';
$lang['Fix_LUE_FOREIGN_AS_FRA'] = 'Un arciere straniero deve uscire con 999999: dargli il suo paese come tabella di riferimento (aggiungerlo di nuovo dall\'elenco del suo paese).';
$lang['Title_LUE_UNKNOWN'] = 'Tessera assente dal file delle tessere';
$lang['Detail_LUE_UNKNOWN'] = 'Tessera « {$a[value]} ».';
$lang['Fix_LUE_UNKNOWN'] = 'Verificare il numero (errore di battitura?). Se l\'arciere ha appena preso la tessera, aggiornare il file delle tessere. Un arciere straniero deve avere il suo paese come tabella di riferimento, per uscire con 999999.';
$lang['Title_LUE_FRENCH_AS_FOREIGN'] = 'Tesserato FFTA scritto come straniero (999999): il suo risultato va perso';
$lang['Detail_LUE_FRENCH_AS_FOREIGN'] = 'Tessera trovata nel file delle tessere francese, ma la tabella di riferimento dell\'arciere è « {$a[ioc]} ».';
$lang['Fix_LUE_FRENCH_AS_FOREIGN'] = 'Dare all\'arciere la tabella di riferimento FRA: la pagina dell\'esportazione FFTA elenca questi arcieri e li cambia.';
$lang['Title_LUE_FOREIGN'] = 'Arcieri stranieri: scritti con 999999';
$lang['Detail_LUE_FOREIGN'] = 'Numero proprio « {$a[value]} » ({$a[ioc]}).';
$lang['Fix_LUE_FOREIGN'] = 'Nulla da fare: la FFTA si aspetta 999999 per ogni arciere non tesserato in Francia.';
$lang['Title_LUE_STATUS'] = 'Tessera che non permette di gareggiare';
$lang['Detail_LUE_STATUS'] = 'Stato nel file delle tessere: {$a[status]}.';
$lang['Fix_LUE_STATUS'] = 'Verificare la tessera dell\'arciere con la sua società: una tessera che non permette di gareggiare viene rifiutata.';
$lang['Title_LUE_SEX'] = 'Sesso diverso dal file delle tessere';
$lang['Detail_LUE_SEX'] = 'TXT: {$a[value]}, file delle tessere: {$a[file]}.';
$lang['Fix_LUE_SEX'] = 'Correggere il sesso dell\'arciere (e quindi la sua categoria) nell\'elenco dei partecipanti.';
$lang['Title_LUE_NO_BIRTH'] = 'Nessuna data di nascita nel file delle tessere: categoria non verificata';
$lang['Fix_LUE_NO_BIRTH'] = 'Nulla da fare nella gara; verificare la categoria a mano.';
$lang['Title_LUE_CLUB'] = 'Società diversa dal file delle tessere';
$lang['Detail_LUE_CLUB'] = 'TXT: {$a[value]}, file delle tessere: {$a[file]} {$a[club]}.';
$lang['Fix_LUE_CLUB'] = 'Verificare la società dell\'arciere nell\'elenco dei partecipanti: cambio di società durante la stagione, o arciere iscritto con un\'altra società.';
$lang['Title_LUE_NAME'] = 'Nome diverso dal file delle tessere';
$lang['Detail_LUE_NAME'] = 'TXT: {$a[value]}, file delle tessere: {$a[file]}.';
$lang['Fix_LUE_NAME'] = 'Verificare nome e numero di tessera dell\'arciere nell\'elenco dei partecipanti.';
$lang['Title_CAT_AGE'] = 'Categoria d\'età non corrispondente all\'anno di nascita';
$lang['Detail_CAT_AGE'] = 'Iscritto {$a[cat]}, nato nel {$a[year]}: {$a[expected]} atteso.';
$lang['Fix_CAT_AGE'] = 'Correggere la categoria d\'età dell\'arciere nell\'elenco dei partecipanti. L\'extranet rifiuta la riga: « La catégorie d\'âge ne correspond pas à celle de la licence ».';
$lang['Title_CAT_ABOVE_AGE'] = 'Categoria d\'età superiore all\'anno di nascita: corretta solo con un passaggio annuale';
$lang['Detail_CAT_ABOVE_AGE'] = 'Iscritto {$a[cat]}, nato nel {$a[year]}: {$a[expected]} per età.';
$lang['Fix_CAT_ABOVE_AGE'] = 'Corretto se la FFTA ha registrato un passaggio dell\'arciere per tutta la stagione (ianseo non può vederlo). Altrimenti, dargli la sua categoria d\'età e quella superiore come classe di tiro.';
$lang['Title_CAT_SURCLASS'] = 'Passaggio occasionale: rifiutato se l\'arciere ha un passaggio annuale';
$lang['Detail_CAT_SURCLASS'] = 'Categoria {$a[cat]}, tira in {$a[class]}. In caso di rifiuto, l\'extranet mostra: « La catégorie d\'âge ne correspond pas à celle de la licence, Fichier = {$a[cat]} / {$a[class]}, Base = {$a[class]} ».';
$lang['Fix_CAT_SURCLASS'] = 'Chiedere all\'arciere o alla sua società. Passaggio per tutta la stagione (registrato presso la FFTA): iscrivere la categoria superiore come categoria d\'età. Passaggio solo per questa gara: nulla da fare.';
