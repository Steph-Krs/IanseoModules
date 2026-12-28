<?php
/**
 * English texts of the assistants' service (mcp/) — AUTH module, section "mcp". Same format as the
 * core's Common/Languages/<code>/<Module>.php: a $lang array, {$a} (or {$a[name]}) replaced by the
 * argument of mcp_t(). English is the fallback of every other language, so this file holds EVERY key.
 */

/* Protocol */
$lang['ServerTitle'] = 'Archery competitions';
$lang['Tool_find_competitions'] = 'Search the competitions';
$lang['Tool_get_competition'] = 'A competition in detail';
$lang['Tool_my_registrations'] = 'My registrations';
$lang['Tool_my_results'] = 'My scores';
$lang['Tool_my_progress'] = 'My records, distinctions and goals';
$lang['Tool_check_minimum'] = 'My minimum score for a competition';
$lang['Tool_list_my_competitions'] = 'My structure\'s competitions';
$lang['Tool_competition_overview'] = 'A competition in figures';
$lang['Tool_competition_checks'] = 'Points to check';
$lang['Tool_competition_payments'] = 'Payments by club';
$lang['Tool_season_statistics'] = 'Statistics of a season';
$lang['Tool_satisfaction_survey'] = 'Satisfaction survey';
$lang['Tool_competition_results'] = 'Published results';

/* Refusals given to the assistant */
$lang['NoSuchCompetition'] = 'No such competition, or it is not open to you.';
$lang['NoSuchEvent'] = 'No such event in this competition.';
$lang['BadArgument'] = 'Value not understood: {$a}.';
$lang['OpenPaymentsOnce'] = 'Open the Payments page of this competition once on the site, then ask again.';
$lang['ResultsClosed'] = 'The results are not open to the assistants on this server.';
$lang['ResultsNotPublic'] = 'The results of this competition are not open yet: it must be over, and published on the site and on ianseo.net.';
$lang['NotReady'] = 'The server is not ready to answer the assistants. Its administrator has to finish the installation.';
$lang['TooManyToday'] = 'Too many requests today with this connection. It works again tomorrow.';
$lang['TooManyAtOnce'] = 'Too many requests at once. Ask again in a moment.';
$lang['SleepAway'] = 'This connection sleeps: its owner has not signed in for a long time. Sign in once on {$a}, then ask again.';
$lang['SleepTerms'] = 'The terms of use have changed: accept them on {$a}, then ask again.';
$lang['SleepView'] = 'The account no longer has the structure this connection was made for. Sign in again on {$a}.';
$lang['SleepPassword'] = 'The password of the account has to be changed first, on {$a}.';

/* What a connection reads */
$lang['ReadCalendar'] = 'the calendar of the competitions';
$lang['ReadMyRegs'] = 'your registrations and waiting lists';
$lang['ReadMyScores'] = 'your scores, distinctions and goals';
$lang['ReadFigures'] = 'the figures of the competitions of {$a}: entries, places, points to check, payments by club, survey averages';
$lang['ReadResults'] = 'the results of the competitions that are over and published';
$lang['ReadNoNames'] = 'never the licence numbers, birth dates, addresses nor individual payments of the archers';

/* Page of the connections */
$lang['PgTitle'] = 'Connected assistants';
$lang['PgIntro_arch'] = 'Connect an assistant to ask it about the competitions, your registrations and your scores. It can only read: to register, cancel or pay, it gives you the link of the page. It reads:';
$lang['PgIntro_org'] = 'Connect an assistant to ask it for the figures of your competitions: filling, points to check, payments by club, a summary of the season. It can only read. It reads:';
$lang['PgCompanies'] = 'What it reads goes to the company that runs the assistant, possibly outside Europe, under the settings of your account there.';
$lang['PgAccepted'] = 'Assistants accepted by this server: {$a}.';
$lang['PgPrepare'] = 'Prepare a connection';
$lang['PgReady'] = 'Your address, good for {$a} min';
$lang['PgAddress'] = 'Address to paste in the assistant';
$lang['PgCopy'] = 'Copy';
$lang['PgCopied'] = 'Copied';
$lang['PgStep1'] = 'Copy this address. It is yours alone: do not give it to anybody, and never use one you received.';
$lang['PgStep2'] = 'In the assistant\'s settings, add a custom connector and paste the address.';
$lang['PgStep3'] = 'A page of this site opens: check it, then allow.';
$lang['PgAgain'] = 'Sign in again';
$lang['PgList'] = 'Connections in use';
$lang['PgSince'] = 'From {$a[from]} to {$a[to]}.';
$lang['PgLast'] = 'Last read {$a[when]}, {$a[n]} in all.';
$lang['PgNever'] = 'Nothing read yet.';
$lang['PgCut'] = 'Disconnect';
$lang['PgCutDone'] = 'Disconnected: the assistant can no longer read anything.';
$lang['PgNone'] = 'No connection.';
$lang['WhyClosed'] = 'The administrator of this server has not opened the assistants.';
$lang['WhyMinor'] = 'Assistants can only be connected by adults.';
$lang['WhyFresh'] = 'For your safety, sign in again first: a connection is only prepared within a quarter of an hour of signing in.';
$lang['WhyMfa'] = 'Your sign-in used no second factor. Turn on two-factor authentication for your account, then sign in again.';
$lang['WhyMax'] = 'You already have {$a} connections. Disconnect one first.';
$lang['WhyAdminView'] = 'Choose one of your structures in the top bar: the administrator\'s view is never opened to an assistant.';
$lang['WhyObserve'] = 'Not available here.';
$lang['NoteJoined'] = '{$a[who]} was connected to your account on {$a[when]}. If it was not you, disconnect it and change your password.';
$lang['NoteReuse'] = 'The connection of {$a[who]} was cut: one of its keys had been used twice. Connect it again if you still need it, and change your password if you have a doubt.';

/* Agreement */
$lang['AzTitle'] = 'Allow {$a} to read?';
$lang['AzAccount'] = 'Account: {$a}';
$lang['AzReads'] = 'This assistant will be able to read:';
$lang['AzNever'] = 'It can change nothing: no registration, no cancellation, no payment.';
$lang['AzBack'] = 'You will go back to {$a[host]}. The connection lasts {$a[days]} days at most; you can cut it at any time on this site.';
$lang['AzPromise'] = 'I will not give this assistant personal data of other people (lists of archers, birth dates, contact details).';
$lang['AzPromiseNeeded'] = 'Tick the box to go on.';
$lang['AzYes'] = 'Allow';
$lang['AzNo'] = 'Refuse';
$lang['AzNotPreparedT'] = 'Nothing to allow';
$lang['AzNotPrepared'] = '{$a} asks to read data of this site, but you have not prepared this connection with this account. If somebody sent you a link, close this page.';
$lang['AzOtherView'] = 'You prepared this connection for {$a}, and the site now shows another structure. Go back to that one, or prepare the connection again.';
$lang['AzHowTo'] = 'To connect an assistant: sign in to this site, open Connected assistants, prepare a connection, then paste its address in the assistant within a quarter of an hour.';
$lang['AzUnknownT'] = 'Assistant not accepted';
$lang['AzUnknown'] = 'This server only accepts the assistants of its own list. The administrator can see which one was refused.';
$lang['AzExpiredT'] = 'Request too old';
$lang['AzExpired'] = 'This request is no longer valid. Start again from the assistant.';
$lang['AzClosedT'] = 'Service closed';
$lang['AzClosed'] = 'This server does not accept any assistant, or not at this address.';

/* Health bulletin */
$lang['ThemeNight'] = 'Nightly maintenance';
$lang['ThemeBackups'] = 'Backups';
$lang['ThemeLicences'] = 'Licence file';
$lang['ThemeRoom'] = 'Disk space';
$lang['ThemeSite'] = 'Checks of the server';
$lang['Colour_green'] = 'fine';
$lang['Colour_orange'] = 'to look at';
$lang['Colour_red'] = 'act now';

/* Administration */
$lang['AdTitle'] = 'Assistants';
$lang['AdIntro'] = 'Lets the people of this server connect the assistant they use (Claude, ChatGPT…) to read some of its data. Read only, never the administrator\'s view. Closed by default.';
$lang['AdOn'] = 'Service open';
$lang['AdOnHelp'] = 'Closing it disconnects every assistant at once.';
$lang['AdHost'] = 'Address of the site:';
$lang['AdHostHelp'] = 'The name alone, without https://. The assistants call this one only, over https, on the usual port.';
$lang['AdHostBad'] = 'The address of the site is missing or is not a host name.';
$lang['AdArchers'] = 'Open to the archers';
$lang['AdArchersHelp'] = 'Their own data only: registrations, scores, goals, and the calendar.';
$lang['AdOrganisers'] = 'Open to the organisers';
$lang['AdOrganisersHelp'] = 'Figures of the competitions their structure sees. No names, licences nor birth dates.';
$lang['AdMfa'] = 'Ask the organisers for a second factor';
$lang['AdMfaHelp'] = 'They must have signed in with a second factor to prepare a connection. Recommended.';
$lang['AdResults'] = 'Results already public';
$lang['AdResultsHelp'] = 'For the organisers: rankings with names, only for the competitions that are over and published. Initials for the archers under 18, or whose age is not known.';
$lang['AdSaved'] = 'Settings saved.';
$lang['AdWriteErr'] = 'The settings could not be written in {$a}.';
$lang['AdAllCut'] = 'Every assistant was disconnected.';
$lang['AdHealth'] = 'Health of the server on your phone';
$lang['AdHealthIntro'] = 'One colour by theme, for a widget: nights, backups, licence file, disk space and the checks of the server. No number, version, flaw nor path: the details stay on the Server state page. The archers and the organisers may stay closed.';
$lang['AdKeyMake'] = 'Make the key of the widget';
$lang['AdKeyRenew'] = 'Make a new key (the old one stops working)';
$lang['AdKeyNew'] = 'Address for the widget, and the header it must send. The key is shown once: copy it now.';
$lang['AdKeyUrl'] = 'Only if the widget takes nothing but an address: the key is then written in the server\'s logs.';
$lang['AdKeyOn'] = 'Key in use from {$a[from]} to {$a[to]}, last read: {$a[last]}.';
$lang['AdKeyWord'] = 'Widget';
$lang['AdList'] = 'Every connection';
$lang['AdWho'] = 'Account';
$lang['AdAssistant'] = 'Assistant';
$lang['AdSince'] = 'Since';
$lang['AdLast'] = 'Last read';
$lang['AdReads'] = 'Reads (90 days)';
$lang['AdCutAll'] = 'Disconnect them all';
$lang['AdUnknown'] = 'Last assistant refused, not in the list of the module: {$a}';
$lang['AdWaiting'] = 'Not open yet, for want of data to check them with: {$a}. They open by themselves after a night with some.';

/* State of the service */
$lang['StTitle'] = 'Assistants';
$lang['StOk'] = 'Open and in order.';
$lang['StNotMaria'] = 'The database is MySQL: the assistants of the archers and organisers need MariaDB. They stay closed.';
$lang['StAccounts'] = 'The read-only database accounts are missing. Until then the assistants of the archers and organisers answer nothing. On the server:';
$lang['StRights'] = 'A database account of the assistants can read or write more than it should. On the server:';
$lang['StNeverChecked'] = 'The answers of the tools have not been compared with this version of the module yet: they stay closed. On the server:';
$lang['StClosed'] = 'Closed by the nightly check, because the answer would be incomplete: {$a}. On the server:';
$lang['StAddresses'] = 'The addresses of the assistants do not answer on {$a}. In the https site of Apache, after the maintenance block:';
$lang['StNoToken'] = 'The web server does not pass the assistants\' key on to PHP. In the site of Apache:';
$lang['StUnreachable'] = 'The server could not call itself on {$a}: the addresses of the assistants were not checked.';

/* Privacy page */
$lang['PvTitle'] = 'Connected assistants';
$lang['PvText'] = 'You may let an assistant you use (run by another company, possibly outside Europe) read some of your data on this site. Nothing is sent without your agreement, given on this site for one assistant, for 180 days at most. An archer\'s assistant reads the calendar and that archer\'s own registrations, scores, distinctions and goals. An organiser\'s assistant reads figures without names, and results already public. What the assistant does with it depends on that company and on your settings there.' . "\n" . 'This site keeps for 90 days when each connection was used, which kind of question and about which competition; never the question nor the answer. You see and cut your connections at any time on the Connected assistants page.';
