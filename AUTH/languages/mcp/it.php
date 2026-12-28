<?php
/**
 * Italian texts of the assistants' service (mcp/) — AUTH module, section "mcp". Same format as the
 * core's Common/Languages/<code>/<Module>.php: a $lang array, {$a} (or {$a[name]}) replaced by the
 * argument of mcp_t().
 */

/* Protocol */
$lang['ServerTitle'] = 'Gare di tiro con l\'arco';
$lang['Tool_find_competitions'] = 'Cercare una gara';
$lang['Tool_get_competition'] = 'Una gara in dettaglio';
$lang['Tool_my_registrations'] = 'Le mie iscrizioni';
$lang['Tool_my_results'] = 'I miei tiri';
$lang['Tool_my_progress'] = 'I miei record, distinzioni e obiettivi';
$lang['Tool_check_minimum'] = 'Il mio punteggio minimo per una gara';
$lang['Tool_list_my_competitions'] = 'Le gare della mia struttura';
$lang['Tool_competition_overview'] = 'Una gara in cifre';
$lang['Tool_competition_checks'] = 'Punti da verificare';
$lang['Tool_competition_payments'] = 'Pagamenti per società';
$lang['Tool_season_statistics'] = 'Statistiche di una stagione';
$lang['Tool_satisfaction_survey'] = 'Questionario di soddisfazione';
$lang['Tool_competition_results'] = 'Risultati pubblicati';

/* Refusals given to the assistant */
$lang['NoSuchCompetition'] = 'Questa gara non esiste o non è accessibile.';
$lang['NoSuchEvent'] = 'Questa categoria non esiste nella gara.';
$lang['BadArgument'] = 'Valore non compreso: {$a}.';
$lang['OpenPaymentsOnce'] = 'Aprite una volta la pagina Pagamenti di questa gara sul sito, poi chiedete di nuovo.';
$lang['ResultsClosed'] = 'I risultati non sono aperti agli assistenti su questo server.';
$lang['ResultsNotPublic'] = 'I risultati di questa gara non sono ancora aperti: deve essere terminata e pubblicata sul sito e su ianseo.net.';
$lang['NotReady'] = 'Il server non è pronto a rispondere agli assistenti. L\'amministratore deve completare l\'installazione.';
$lang['TooManyToday'] = 'Troppe richieste oggi con questa connessione. Funzionerà di nuovo domani.';
$lang['TooManyAtOnce'] = 'Troppe richieste insieme. Riprovate tra un attimo.';
$lang['SleepAway'] = 'Questa connessione è in pausa: la persona non accede da molto tempo. Accedete una volta a {$a}, poi chiedete di nuovo.';
$lang['SleepTerms'] = 'Le condizioni d\'uso sono cambiate: accettatele su {$a}, poi chiedete di nuovo.';
$lang['SleepView'] = 'L\'account non ha più la struttura per cui è stata creata la connessione. Accedete di nuovo su {$a}.';
$lang['SleepPassword'] = 'Prima bisogna cambiare la password dell\'account su {$a}.';

/* What a connection reads */
$lang['ReadCalendar'] = 'il calendario delle gare';
$lang['ReadMyRegs'] = 'le vostre iscrizioni e liste d\'attesa';
$lang['ReadMyScores'] = 'i vostri punteggi, distinzioni e obiettivi';
$lang['ReadFigures'] = 'le cifre delle gare di {$a}: iscritti, posti, punti da verificare, pagamenti per società, medie del questionario';
$lang['ReadResults'] = 'i risultati delle gare terminate e pubblicate';
$lang['ReadNoNames'] = 'mai le tessere, le date di nascita, i recapiti né i pagamenti individuali degli arcieri';

/* Page of the connections */
$lang['PgTitle'] = 'Assistenti collegati';
$lang['PgIntro_arch'] = 'Collegate un assistente per fargli domande sulle gare, sulle vostre iscrizioni e sui vostri punteggi. Può solo leggere: per iscriversi, annullare o pagare vi dà il link della pagina. Legge:';
$lang['PgIntro_org'] = 'Collegate un assistente per chiedergli le cifre delle vostre gare: riempimento, punti da verificare, pagamenti per società, bilancio della stagione. Può solo leggere. Legge:';
$lang['PgCompanies'] = 'Ciò che legge va alla società che gestisce l\'assistente, forse fuori dall\'Europa, secondo le impostazioni del vostro account presso di essa.';
$lang['PgAccepted'] = 'Assistenti accettati da questo server: {$a}.';
$lang['PgPrepare'] = 'Preparare una connessione';
$lang['PgReady'] = 'Il vostro indirizzo, valido {$a} min';
$lang['PgAddress'] = 'Indirizzo da incollare nell\'assistente';
$lang['PgCopy'] = 'Copiare';
$lang['PgCopied'] = 'Copiato';
$lang['PgStep1'] = 'Copiate questo indirizzo. È solo vostro: non datelo a nessuno e non usatene mai uno ricevuto.';
$lang['PgStep2'] = 'Nelle impostazioni dell\'assistente, aggiungete un connettore personalizzato e incollate l\'indirizzo.';
$lang['PgStep3'] = 'Si apre una pagina di questo sito: controllatela, poi autorizzate.';
$lang['PgAgain'] = 'Accedere di nuovo';
$lang['PgList'] = 'Connessioni in uso';
$lang['PgSince'] = 'Dal {$a[from]} al {$a[to]}.';
$lang['PgLast'] = 'Ultima lettura {$a[when]}, {$a[n]} in tutto.';
$lang['PgNever'] = 'Ancora nessuna lettura.';
$lang['PgCut'] = 'Scollegare';
$lang['PgCutDone'] = 'Scollegato: l\'assistente non può più leggere nulla.';
$lang['PgNone'] = 'Nessuna connessione.';
$lang['WhyClosed'] = 'L\'amministratore di questo server non ha aperto gli assistenti.';
$lang['WhyMinor'] = 'Solo i maggiorenni possono collegare un assistente.';
$lang['WhyFresh'] = 'Per sicurezza, accedete di nuovo: una connessione si prepara solo entro un quarto d\'ora dall\'accesso.';
$lang['WhyMfa'] = 'Il vostro accesso non ha usato un secondo fattore. Attivate l\'autenticazione a due fattori e accedete di nuovo.';
$lang['WhyMax'] = 'Avete già {$a} connessioni. Scollegatene prima una.';
$lang['WhyAdminView'] = 'Scegliete una delle vostre strutture nella barra in alto: la vista amministratore non è mai aperta a un assistente.';
$lang['WhyObserve'] = 'Non disponibile qui.';
$lang['NoteJoined'] = '{$a[who]} è stato collegato al vostro account il {$a[when]}. Se non siete stati voi, scollegatelo e cambiate la password.';
$lang['NoteReuse'] = 'La connessione di {$a[who]} è stata interrotta: una delle sue chiavi era stata usata due volte. Ricollegatelo se serve e cambiate la password in caso di dubbio.';

/* Agreement */
$lang['AzTitle'] = 'Autorizzare {$a} a leggere?';
$lang['AzAccount'] = 'Account: {$a}';
$lang['AzReads'] = 'Questo assistente potrà leggere:';
$lang['AzNever'] = 'Non può modificare nulla: né iscrizione, né annullamento, né pagamento.';
$lang['AzBack'] = 'Tornerete su {$a[host]}. La connessione dura al massimo {$a[days]} giorni; potete interromperla in qualsiasi momento su questo sito.';
$lang['AzPromise'] = 'Non darò a questo assistente dati personali di altre persone (elenchi di arcieri, date di nascita, recapiti).';
$lang['AzPromiseNeeded'] = 'Spuntate la casella per continuare.';
$lang['AzYes'] = 'Autorizzare';
$lang['AzNo'] = 'Rifiutare';
$lang['AzNotPreparedT'] = 'Nulla da autorizzare';
$lang['AzNotPrepared'] = '{$a} chiede di leggere dati di questo sito, ma non avete preparato questa connessione con questo account. Se qualcuno vi ha inviato un link, chiudete questa pagina.';
$lang['AzOtherView'] = 'Avete preparato questa connessione per {$a}, e il sito mostra ora un\'altra struttura. Tornate a quella, o preparate di nuovo la connessione.';
$lang['AzHowTo'] = 'Per collegare un assistente: accedete a questo sito, aprite Assistenti collegati, preparate una connessione, poi incollate il suo indirizzo nell\'assistente entro un quarto d\'ora.';
$lang['AzUnknownT'] = 'Assistente non accettato';
$lang['AzUnknown'] = 'Questo server accetta solo gli assistenti del suo elenco. L\'amministratore può vedere quale è stato rifiutato.';
$lang['AzExpiredT'] = 'Richiesta troppo vecchia';
$lang['AzExpired'] = 'Questa richiesta non è più valida. Ricominciate dall\'assistente.';
$lang['AzClosedT'] = 'Servizio chiuso';
$lang['AzClosed'] = 'Questo server non accetta assistenti, o non a questo indirizzo.';

/* Health bulletin */
$lang['ThemeNight'] = 'Manutenzione notturna';
$lang['ThemeBackups'] = 'Backup';
$lang['ThemeLicences'] = 'File delle tessere';
$lang['ThemeRoom'] = 'Spazio su disco';
$lang['ThemeSite'] = 'Controlli del server';
$lang['Colour_green'] = 'tutto bene';
$lang['Colour_orange'] = 'da controllare';
$lang['Colour_red'] = 'intervenire';

/* Administration */
$lang['AdTitle'] = 'Assistenti';
$lang['AdIntro'] = 'Permette alle persone di questo server di collegare l\'assistente che usano (Claude, ChatGPT…) per leggere alcuni dati. Sola lettura, mai la vista amministratore. Chiuso per impostazione predefinita.';
$lang['AdOn'] = 'Servizio aperto';
$lang['AdOnHelp'] = 'Chiuderlo scollega subito tutti gli assistenti.';
$lang['AdHost'] = 'Indirizzo del sito:';
$lang['AdHostHelp'] = 'Solo il nome, senza https://. Gli assistenti chiamano solo questo, in https, sulla porta abituale.';
$lang['AdHostBad'] = 'L\'indirizzo del sito manca o non è un nome di dominio.';
$lang['AdArchers'] = 'Aperto agli arcieri';
$lang['AdArchersHelp'] = 'Solo i propri dati: iscrizioni, punteggi, obiettivi e il calendario.';
$lang['AdOrganisers'] = 'Aperto agli organizzatori';
$lang['AdOrganisersHelp'] = 'Le cifre delle gare che vede la loro struttura. Né nomi, né tessere, né date di nascita.';
$lang['AdMfa'] = 'Richiedere un secondo fattore agli organizzatori';
$lang['AdMfaHelp'] = 'Devono aver effettuato l\'accesso con un secondo fattore per preparare una connessione. Consigliato.';
$lang['AdResults'] = 'Risultati già pubblici';
$lang['AdResultsHelp'] = 'Per gli organizzatori: classifiche con i nomi, solo per le gare terminate e pubblicate. Iniziali per i minorenni e per gli arcieri di età sconosciuta.';
$lang['AdSaved'] = 'Impostazioni salvate.';
$lang['AdWriteErr'] = 'Impossibile scrivere le impostazioni in {$a}.';
$lang['AdAllCut'] = 'Tutti gli assistenti sono stati scollegati.';
$lang['AdHealth'] = 'Lo stato del server sul vostro telefono';
$lang['AdHealthIntro'] = 'Un colore per tema, per un widget: notti, backup, file delle licenze, spazio su disco e controlli del server. Né numero, né versione, né falla, né percorso: i dettagli restano nella pagina Stato del server. Arcieri e organizzatori possono restare chiusi.';
$lang['AdKeyMake'] = 'Creare la chiave del widget';
$lang['AdKeyRenew'] = 'Creare una nuova chiave (la vecchia non funziona più)';
$lang['AdKeyNew'] = 'Indirizzo per il widget e intestazione che deve inviare. La chiave viene mostrata una sola volta: copiatela ora.';
$lang['AdKeyUrl'] = 'Solo se il widget accetta unicamente un indirizzo: la chiave viene allora scritta nei registri del server.';
$lang['AdKeyOn'] = 'Chiave in uso dal {$a[from]} al {$a[to]}, ultima lettura: {$a[last]}.';
$lang['AdKeyWord'] = 'Widget';
$lang['AdList'] = 'Tutte le connessioni';
$lang['AdWho'] = 'Account';
$lang['AdAssistant'] = 'Assistente';
$lang['AdSince'] = 'Dal';
$lang['AdLast'] = 'Ultima lettura';
$lang['AdReads'] = 'Letture (90 giorni)';
$lang['AdCutAll'] = 'Scollegare tutto';
$lang['AdUnknown'] = 'Ultimo assistente rifiutato, non nell\'elenco del modulo: {$a}';
$lang['AdWaiting'] = 'Non ancora aperti, per mancanza di dati con cui controllarli: {$a}. Si apriranno da soli dopo una notte in cui ce ne saranno.';

/* State of the service */
$lang['StTitle'] = 'Assistenti';
$lang['StOk'] = 'Aperti e in ordine.';
$lang['StNotMaria'] = 'Il database è MySQL: gli assistenti di arcieri e organizzatori richiedono MariaDB. Restano chiusi.';
$lang['StAccounts'] = 'Mancano gli account di database in sola lettura. Nel frattempo gli assistenti di arcieri e organizzatori non rispondono nulla. Sul server:';
$lang['StRights'] = 'Un account di database degli assistenti può leggere o scrivere più del previsto. Sul server:';
$lang['StNeverChecked'] = 'Le risposte degli strumenti non sono ancora state controllate con questa versione del modulo: restano chiusi. Sul server:';
$lang['StClosed'] = 'Chiusi dal controllo notturno, perché la risposta sarebbe incompleta: {$a}. Sul server:';
$lang['StAddresses'] = 'Gli indirizzi degli assistenti non rispondono su {$a}. Nel sito https di Apache, dopo il blocco di manutenzione:';
$lang['StNoToken'] = 'Il server web non trasmette la chiave degli assistenti a PHP. Nel sito di Apache:';
$lang['StUnreachable'] = 'Il server non è riuscito a chiamare sé stesso su {$a}: gli indirizzi degli assistenti non sono stati controllati.';

/* Privacy page */
$lang['PvTitle'] = 'Assistenti collegati';
$lang['PvText'] = 'Potete lasciare che un assistente che usate (gestito da un\'altra società, forse fuori dall\'Europa) legga alcuni dei vostri dati su questo sito. Nulla viene trasmesso senza il vostro accordo, dato su questo sito per un assistente, per 180 giorni al massimo. L\'assistente di un arciere legge il calendario e le sue iscrizioni, punteggi, distinzioni e obiettivi. Quello di un organizzatore legge cifre senza nomi e risultati già pubblici. Ciò che l\'assistente ne fa dipende da quella società e dalle vostre impostazioni presso di essa.' . "\n" . 'Questo sito conserva per 90 giorni la data di ogni lettura, il tipo di domanda e la gara; mai la domanda né la risposta. Potete vedere e interrompere le connessioni in ogni momento nella pagina Assistenti collegati.';
