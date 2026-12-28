<?php
/**
 * German texts of the assistants' service (mcp/) — AUTH module, section "mcp". Same format as the
 * core's Common/Languages/<code>/<Module>.php: a $lang array, {$a} (or {$a[name]}) replaced by the
 * argument of mcp_t().
 */

/* Protocol */
$lang['ServerTitle'] = 'Bogensport-Wettkämpfe';
$lang['Tool_find_competitions'] = 'Wettkampf suchen';
$lang['Tool_get_competition'] = 'Ein Wettkampf im Detail';
$lang['Tool_my_registrations'] = 'Meine Anmeldungen';
$lang['Tool_my_results'] = 'Meine Ergebnisse';
$lang['Tool_my_progress'] = 'Meine Bestleistungen, Auszeichnungen und Ziele';
$lang['Tool_check_minimum'] = 'Meine Mindestringzahl für einen Wettkampf';
$lang['Tool_list_my_competitions'] = 'Wettkämpfe meiner Struktur';
$lang['Tool_competition_overview'] = 'Ein Wettkampf in Zahlen';
$lang['Tool_competition_checks'] = 'Zu prüfende Punkte';
$lang['Tool_competition_payments'] = 'Zahlungen je Verein';
$lang['Tool_season_statistics'] = 'Statistik einer Saison';
$lang['Tool_satisfaction_survey'] = 'Zufriedenheitsumfrage';
$lang['Tool_competition_results'] = 'Veröffentlichte Ergebnisse';

/* Refusals given to the assistant */
$lang['NoSuchCompetition'] = 'Diesen Wettkampf gibt es nicht, oder er ist für Sie nicht zugänglich.';
$lang['NoSuchEvent'] = 'Diese Disziplin gibt es in dem Wettkampf nicht.';
$lang['BadArgument'] = 'Wert nicht verstanden: {$a}.';
$lang['OpenPaymentsOnce'] = 'Öffnen Sie einmal die Seite Zahlungen dieses Wettkampfs und fragen Sie dann erneut.';
$lang['ResultsClosed'] = 'Die Ergebnisse sind auf diesem Server nicht für Assistenten freigegeben.';
$lang['ResultsNotPublic'] = 'Die Ergebnisse dieses Wettkampfs sind noch nicht offen: Er muss beendet und auf der Website sowie auf ianseo.net veröffentlicht sein.';
$lang['NotReady'] = 'Der Server ist noch nicht bereit für Assistenten. Der Administrator muss die Einrichtung abschließen.';
$lang['TooManyToday'] = 'Heute zu viele Anfragen über diese Verbindung. Morgen geht es wieder.';
$lang['TooManyAtOnce'] = 'Zu viele Anfragen gleichzeitig. Bitte gleich noch einmal.';
$lang['SleepAway'] = 'Diese Verbindung ruht: Die Person hat sich lange nicht angemeldet. Melden Sie sich einmal auf {$a} an und fragen Sie erneut.';
$lang['SleepTerms'] = 'Die Nutzungsbedingungen haben sich geändert: Akzeptieren Sie sie auf {$a} und fragen Sie erneut.';
$lang['SleepView'] = 'Das Konto hat die Struktur nicht mehr, für die diese Verbindung gilt. Melden Sie sich auf {$a} neu an.';
$lang['SleepPassword'] = 'Zuerst muss das Passwort des Kontos auf {$a} geändert werden.';

/* What a connection reads */
$lang['ReadCalendar'] = 'den Wettkampfkalender';
$lang['ReadMyRegs'] = 'Ihre Anmeldungen und Wartelisten';
$lang['ReadMyScores'] = 'Ihre Ergebnisse, Auszeichnungen und Ziele';
$lang['ReadFigures'] = 'die Zahlen der Wettkämpfe von {$a}: Meldungen, Plätze, zu prüfende Punkte, Zahlungen je Verein, Umfragewerte';
$lang['ReadResults'] = 'die Ergebnisse beendeter und veröffentlichter Wettkämpfe';
$lang['ReadNoNames'] = 'nie Lizenznummern, Geburtsdaten, Kontaktdaten oder einzelne Zahlungen der Schützen';

/* Page of the connections */
$lang['PgTitle'] = 'Verbundene Assistenten';
$lang['PgIntro_arch'] = 'Verbinden Sie einen Assistenten, um ihn nach Wettkämpfen, Ihren Anmeldungen und Ergebnissen zu fragen. Er kann nur lesen: Zum Anmelden, Abmelden oder Bezahlen gibt er Ihnen den Link der Seite. Er liest:';
$lang['PgIntro_org'] = 'Verbinden Sie einen Assistenten, um ihn nach den Zahlen Ihrer Wettkämpfe zu fragen: Auslastung, zu prüfende Punkte, Zahlungen je Verein, Saisonbilanz. Er kann nur lesen. Er liest:';
$lang['PgCompanies'] = 'Was er liest, geht an das Unternehmen, das den Assistenten betreibt, möglicherweise außerhalb Europas, gemäß den Einstellungen Ihres dortigen Kontos.';
$lang['PgAccepted'] = 'Von diesem Server akzeptierte Assistenten: {$a}.';
$lang['PgPrepare'] = 'Verbindung vorbereiten';
$lang['PgReady'] = 'Ihre Adresse, gültig für {$a} min';
$lang['PgAddress'] = 'Im Assistenten einzufügende Adresse';
$lang['PgCopy'] = 'Kopieren';
$lang['PgCopied'] = 'Kopiert';
$lang['PgStep1'] = 'Kopieren Sie diese Adresse. Sie gehört nur Ihnen: Geben Sie sie nicht weiter und verwenden Sie nie eine, die Sie erhalten haben.';
$lang['PgStep2'] = 'Fügen Sie in den Einstellungen des Assistenten einen eigenen Konnektor hinzu und fügen Sie die Adresse ein.';
$lang['PgStep3'] = 'Eine Seite dieser Website öffnet sich: Prüfen Sie sie und erlauben Sie dann.';
$lang['PgAgain'] = 'Erneut anmelden';
$lang['PgList'] = 'Aktive Verbindungen';
$lang['PgSince'] = 'Vom {$a[from]} bis {$a[to]}.';
$lang['PgLast'] = 'Letzter Zugriff {$a[when]}, insgesamt {$a[n]}.';
$lang['PgNever'] = 'Noch nichts gelesen.';
$lang['PgCut'] = 'Trennen';
$lang['PgCutDone'] = 'Getrennt: Der Assistent kann nichts mehr lesen.';
$lang['PgNone'] = 'Keine Verbindung.';
$lang['WhyClosed'] = 'Der Administrator dieses Servers hat die Assistenten nicht freigegeben.';
$lang['WhyMinor'] = 'Nur Volljährige können einen Assistenten verbinden.';
$lang['WhyFresh'] = 'Melden Sie sich zur Sicherheit zuerst neu an: Eine Verbindung lässt sich nur innerhalb einer Viertelstunde nach der Anmeldung vorbereiten.';
$lang['WhyMfa'] = 'Ihre Anmeldung erfolgte ohne zweiten Faktor. Aktivieren Sie die Zwei-Faktor-Authentifizierung und melden Sie sich erneut an.';
$lang['WhyMax'] = 'Sie haben bereits {$a} Verbindungen. Trennen Sie zuerst eine.';
$lang['WhyAdminView'] = 'Wählen Sie oben eine Ihrer Strukturen: Die Administratoransicht wird nie für einen Assistenten geöffnet.';
$lang['WhyObserve'] = 'Hier nicht verfügbar.';
$lang['NoteJoined'] = '{$a[who]} wurde am {$a[when]} mit Ihrem Konto verbunden. Falls Sie das nicht waren, trennen Sie die Verbindung und ändern Sie Ihr Passwort.';
$lang['NoteReuse'] = 'Die Verbindung von {$a[who]} wurde getrennt: Einer ihrer Schlüssel wurde zweimal benutzt. Verbinden Sie neu, falls nötig, und ändern Sie im Zweifel Ihr Passwort.';

/* Agreement */
$lang['AzTitle'] = '{$a} das Lesen erlauben?';
$lang['AzAccount'] = 'Konto: {$a}';
$lang['AzReads'] = 'Dieser Assistent kann lesen:';
$lang['AzNever'] = 'Er kann nichts ändern: keine Anmeldung, keine Abmeldung, keine Zahlung.';
$lang['AzBack'] = 'Sie kehren zu {$a[host]} zurück. Die Verbindung gilt höchstens {$a[days]} Tage; Sie können sie jederzeit auf dieser Website trennen.';
$lang['AzPromise'] = 'Ich gebe diesem Assistenten keine personenbezogenen Daten anderer (Schützenlisten, Geburtsdaten, Kontaktdaten).';
$lang['AzPromiseNeeded'] = 'Bitte das Kästchen ankreuzen.';
$lang['AzYes'] = 'Erlauben';
$lang['AzNo'] = 'Ablehnen';
$lang['AzNotPreparedT'] = 'Nichts zu erlauben';
$lang['AzNotPrepared'] = '{$a} möchte Daten dieser Website lesen, aber Sie haben diese Verbindung mit diesem Konto nicht vorbereitet. Falls Ihnen jemand einen Link geschickt hat, schließen Sie diese Seite.';
$lang['AzOtherView'] = 'Sie haben diese Verbindung für {$a} vorbereitet, die Website zeigt jetzt aber eine andere Struktur. Kehren Sie zu dieser zurück oder bereiten Sie die Verbindung neu vor.';
$lang['AzHowTo'] = 'So verbinden Sie einen Assistenten: Melden Sie sich an, öffnen Sie Verbundene Assistenten, bereiten Sie eine Verbindung vor und fügen Sie deren Adresse binnen einer Viertelstunde im Assistenten ein.';
$lang['AzUnknownT'] = 'Assistent nicht akzeptiert';
$lang['AzUnknown'] = 'Dieser Server akzeptiert nur Assistenten seiner Liste. Der Administrator kann sehen, welcher abgelehnt wurde.';
$lang['AzExpiredT'] = 'Anfrage zu alt';
$lang['AzExpired'] = 'Diese Anfrage ist nicht mehr gültig. Beginnen Sie im Assistenten von vorn.';
$lang['AzClosedT'] = 'Dienst geschlossen';
$lang['AzClosed'] = 'Dieser Server akzeptiert keinen Assistenten oder nicht unter dieser Adresse.';

/* Health bulletin */
$lang['ThemeNight'] = 'Nächtliche Wartung';
$lang['ThemeBackups'] = 'Sicherungen';
$lang['ThemeLicences'] = 'Lizenzdatei';
$lang['ThemeRoom'] = 'Speicherplatz';
$lang['ThemeSite'] = 'Serverprüfungen';
$lang['Colour_green'] = 'in Ordnung';
$lang['Colour_orange'] = 'ansehen';
$lang['Colour_red'] = 'handeln';

/* Administration */
$lang['AdTitle'] = 'Assistenten';
$lang['AdIntro'] = 'Erlaubt den Personen dieses Servers, ihren Assistenten (Claude, ChatGPT…) zum Lesen einiger Daten zu verbinden. Nur Lesen, nie die Administratoransicht. Standardmäßig geschlossen.';
$lang['AdOn'] = 'Dienst geöffnet';
$lang['AdOnHelp'] = 'Beim Schließen werden alle Assistenten sofort getrennt.';
$lang['AdHost'] = 'Adresse der Website:';
$lang['AdHostHelp'] = 'Nur der Name, ohne https://. Assistenten rufen nur diesen auf, über https und den üblichen Port.';
$lang['AdHostBad'] = 'Die Adresse der Website fehlt oder ist kein Hostname.';
$lang['AdArchers'] = 'Für Schützen geöffnet';
$lang['AdArchersHelp'] = 'Nur die eigenen Daten: Anmeldungen, Ergebnisse, Ziele und der Kalender.';
$lang['AdOrganisers'] = 'Für Veranstalter geöffnet';
$lang['AdOrganisersHelp'] = 'Zahlen der Wettkämpfe, die ihre Struktur sieht. Keine Namen, Lizenzen oder Geburtsdaten.';
$lang['AdMfa'] = 'Von Veranstaltern einen zweiten Faktor verlangen';
$lang['AdMfaHelp'] = 'Sie müssen sich mit einem zweiten Faktor angemeldet haben, um eine Verbindung vorzubereiten. Empfohlen.';
$lang['AdResults'] = 'Bereits öffentliche Ergebnisse';
$lang['AdResultsHelp'] = 'Für Veranstalter: Ranglisten mit Namen, nur für beendete und veröffentlichte Wettkämpfe. Initialen bei Minderjährigen und bei Schützen unbekannten Alters.';
$lang['AdSaved'] = 'Einstellungen gespeichert.';
$lang['AdWriteErr'] = 'Die Einstellungen konnten nicht in {$a} geschrieben werden.';
$lang['AdAllCut'] = 'Alle Assistenten wurden getrennt.';
$lang['AdHealth'] = 'Serverzustand auf Ihrem Telefon';
$lang['AdHealthIntro'] = 'Eine Farbe je Thema, für ein Widget: Nächte, Sicherungen, Lizenzdatei, Speicherplatz und Serverprüfungen. Keine Zahl, Version, Lücke und kein Pfad: Die Details bleiben auf der Seite Serverzustand. Schützen und Veranstalter können geschlossen bleiben.';
$lang['AdKeyMake'] = 'Schlüssel für das Widget erstellen';
$lang['AdKeyRenew'] = 'Neuen Schlüssel erstellen (der alte gilt nicht mehr)';
$lang['AdKeyNew'] = 'Adresse für das Widget und der Header, den es senden muss. Der Schlüssel wird nur einmal angezeigt: Jetzt kopieren.';
$lang['AdKeyUrl'] = 'Nur falls das Widget ausschließlich eine Adresse annimmt: Der Schlüssel steht dann in den Serverprotokollen.';
$lang['AdKeyOn'] = 'Schlüssel gültig vom {$a[from]} bis {$a[to]}, letzter Zugriff: {$a[last]}.';
$lang['AdKeyWord'] = 'Widget';
$lang['AdList'] = 'Alle Verbindungen';
$lang['AdWho'] = 'Konto';
$lang['AdAssistant'] = 'Assistent';
$lang['AdSince'] = 'Seit';
$lang['AdLast'] = 'Letzter Zugriff';
$lang['AdReads'] = 'Zugriffe (90 Tage)';
$lang['AdCutAll'] = 'Alle trennen';
$lang['AdUnknown'] = 'Zuletzt abgelehnter Assistent, nicht in der Liste des Moduls: {$a}';
$lang['AdWaiting'] = 'Noch nicht offen, weil Daten zum Prüfen fehlen: {$a}. Sie öffnen sich von selbst nach einer Nacht, in der es welche gibt.';

/* State of the service */
$lang['StTitle'] = 'Assistenten';
$lang['StOk'] = 'Geöffnet und in Ordnung.';
$lang['StNotMaria'] = 'Die Datenbank ist MySQL: Die Assistenten der Schützen und Veranstalter brauchen MariaDB. Sie bleiben geschlossen.';
$lang['StAccounts'] = 'Die Nur-Lese-Konten der Datenbank fehlen. Bis dahin antworten die Assistenten der Schützen und Veranstalter nichts. Auf dem Server:';
$lang['StRights'] = 'Ein Datenbankkonto der Assistenten darf mehr lesen oder schreiben als vorgesehen. Auf dem Server:';
$lang['StNeverChecked'] = 'Die Antworten der Werkzeuge wurden mit dieser Version des Moduls noch nicht geprüft: Sie bleiben geschlossen. Auf dem Server:';
$lang['StClosed'] = 'Von der nächtlichen Prüfung geschlossen, weil die Antwort unvollständig wäre: {$a}. Auf dem Server:';
$lang['StAddresses'] = 'Die Adressen der Assistenten antworten auf {$a} nicht. In der https-Site von Apache, nach dem Wartungsblock:';
$lang['StNoToken'] = 'Der Webserver gibt den Schlüssel der Assistenten nicht an PHP weiter. In der Apache-Site:';
$lang['StUnreachable'] = 'Der Server konnte sich auf {$a} nicht selbst aufrufen: Die Adressen der Assistenten wurden nicht geprüft.';

/* Privacy page */
$lang['PvTitle'] = 'Verbundene Assistenten';
$lang['PvText'] = 'Sie können einen Assistenten, den Sie nutzen (betrieben von einem anderen Unternehmen, möglicherweise außerhalb Europas), einige Ihrer Daten auf dieser Website lesen lassen. Nichts wird ohne Ihre Zustimmung übermittelt; sie gilt für einen Assistenten und höchstens 180 Tage. Der Assistent eines Schützen liest den Kalender und dessen eigene Anmeldungen, Ergebnisse, Auszeichnungen und Ziele. Der eines Veranstalters liest Zahlen ohne Namen und bereits öffentliche Ergebnisse. Was der Assistent damit macht, hängt von diesem Unternehmen und Ihren dortigen Einstellungen ab.' . "\n" . 'Diese Website speichert 90 Tage lang, wann eine Verbindung genutzt wurde, die Art der Frage und den Wettkampf; nie die Frage oder die Antwort. Sie sehen und trennen Ihre Verbindungen jederzeit auf der Seite Verbundene Assistenten.';
