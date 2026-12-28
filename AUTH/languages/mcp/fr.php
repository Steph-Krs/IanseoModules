<?php
/**
 * French texts of the assistants' service (mcp/) — AUTH module, section "mcp". Same format as the
 * core's Common/Languages/<code>/<Module>.php: a $lang array, {$a} (or {$a[name]}) replaced by the
 * argument of mcp_t().
 */

/* Protocol */
$lang['ServerTitle'] = 'Compétitions de tir à l\'arc';
$lang['Tool_find_competitions'] = 'Chercher une compétition';
$lang['Tool_get_competition'] = 'Une compétition en détail';
$lang['Tool_my_registrations'] = 'Mes inscriptions';
$lang['Tool_my_results'] = 'Mes tirs';
$lang['Tool_my_progress'] = 'Mes records, distinctions et objectifs';
$lang['Tool_check_minimum'] = 'Mon score minimum pour une compétition';
$lang['Tool_list_my_competitions'] = 'Les compétitions de ma structure';
$lang['Tool_competition_overview'] = 'Une compétition en chiffres';
$lang['Tool_competition_checks'] = 'Points à vérifier';
$lang['Tool_competition_payments'] = 'Paiements par club';
$lang['Tool_season_statistics'] = 'Statistiques d\'une saison';
$lang['Tool_satisfaction_survey'] = 'Questionnaire de satisfaction';
$lang['Tool_competition_results'] = 'Résultats publiés';

/* Refusals given to the assistant */
$lang['NoSuchCompetition'] = 'Cette compétition n\'existe pas, ou elle ne vous est pas ouverte.';
$lang['NoSuchEvent'] = 'Cette épreuve n\'existe pas dans la compétition.';
$lang['BadArgument'] = 'Valeur non comprise : {$a}.';
$lang['OpenPaymentsOnce'] = 'Ouvrez une fois la page Paiements de cette compétition sur le site, puis redemandez.';
$lang['ResultsClosed'] = 'Les résultats ne sont pas ouverts aux assistants sur ce serveur.';
$lang['ResultsNotPublic'] = 'Les résultats de cette compétition ne sont pas encore ouverts : elle doit être terminée, et publiée sur le site et sur ianseo.net.';
$lang['NotReady'] = 'Le serveur n\'est pas prêt à répondre aux assistants. Son administrateur doit terminer l\'installation.';
$lang['TooManyToday'] = 'Trop de demandes aujourd\'hui avec cette connexion. Elle remarche demain.';
$lang['TooManyAtOnce'] = 'Trop de demandes en même temps. Redemandez dans un instant.';
$lang['SleepAway'] = 'Cette connexion est en veille : la personne ne s\'est pas connectée au site depuis longtemps. Connectez-vous une fois sur {$a}, puis redemandez.';
$lang['SleepTerms'] = 'Les conditions d\'utilisation ont changé : acceptez-les sur {$a}, puis redemandez.';
$lang['SleepView'] = 'Le compte n\'a plus la structure pour laquelle cette connexion a été faite. Reconnectez-vous sur {$a}.';
$lang['SleepPassword'] = 'Le mot de passe du compte doit d\'abord être changé, sur {$a}.';

/* What a connection reads */
$lang['ReadCalendar'] = 'le calendrier des compétitions';
$lang['ReadMyRegs'] = 'vos inscriptions et listes d\'attente';
$lang['ReadMyScores'] = 'vos scores, distinctions et objectifs';
$lang['ReadFigures'] = 'les chiffres des compétitions de {$a} : inscrits, places, points à vérifier, paiements par club, moyennes du questionnaire';
$lang['ReadResults'] = 'les résultats des compétitions terminées et publiées';
$lang['ReadNoNames'] = 'jamais les licences, dates de naissance, coordonnées ni paiements individuels des archers';

/* Page of the connections */
$lang['PgTitle'] = 'Assistants connectés';
$lang['PgIntro_arch'] = 'Reliez un assistant pour lui poser des questions sur les compétitions, vos inscriptions et vos scores. Il peut seulement lire : pour s\'inscrire, annuler ou payer, il vous donne le lien de la page. Il lit :';
$lang['PgIntro_org'] = 'Reliez un assistant pour lui demander les chiffres de vos compétitions : remplissage, points à vérifier, paiements par club, bilan de la saison. Il peut seulement lire. Il lit :';
$lang['PgCompanies'] = 'Ce qu\'il lit part chez la société qui fait fonctionner l\'assistant, peut-être hors d\'Europe, selon les réglages de votre compte chez elle.';
$lang['PgAccepted'] = 'Assistants acceptés par ce serveur : {$a}.';
$lang['PgPrepare'] = 'Préparer une connexion';
$lang['PgReady'] = 'Votre adresse, valable {$a} min';
$lang['PgAddress'] = 'Adresse à coller dans l\'assistant';
$lang['PgCopy'] = 'Copier';
$lang['PgCopied'] = 'Copié';
$lang['PgStep1'] = 'Copiez cette adresse. Elle n\'est qu\'à vous : ne la donnez à personne, et n\'utilisez jamais une adresse reçue.';
$lang['PgStep2'] = 'Dans les réglages de l\'assistant, ajoutez un connecteur personnalisé et collez l\'adresse.';
$lang['PgStep3'] = 'Une page de ce site s\'ouvre : vérifiez-la, puis autorisez.';
$lang['PgAgain'] = 'Se reconnecter';
$lang['PgList'] = 'Connexions en service';
$lang['PgSince'] = 'Du {$a[from]} au {$a[to]}.';
$lang['PgLast'] = 'Dernière lecture {$a[when]}, {$a[n]} en tout.';
$lang['PgNever'] = 'Rien lu pour l\'instant.';
$lang['PgCut'] = 'Déconnecter';
$lang['PgCutDone'] = 'Déconnecté : l\'assistant ne peut plus rien lire.';
$lang['PgNone'] = 'Aucune connexion.';
$lang['WhyClosed'] = 'L\'administrateur de ce serveur n\'a pas ouvert les assistants.';
$lang['WhyMinor'] = 'Seules les personnes majeures peuvent relier un assistant.';
$lang['WhyFresh'] = 'Par sécurité, reconnectez-vous d\'abord : une connexion se prépare dans le quart d\'heure qui suit votre connexion au site.';
$lang['WhyMfa'] = 'Votre connexion n\'a pas utilisé de second facteur. Activez la double authentification de votre compte, puis reconnectez-vous.';
$lang['WhyMax'] = 'Vous avez déjà {$a} connexions. Déconnectez-en une d\'abord.';
$lang['WhyAdminView'] = 'Choisissez une de vos structures dans la barre du haut : la vue Administrateur n\'est jamais ouverte à un assistant.';
$lang['WhyObserve'] = 'Indisponible ici.';
$lang['NoteJoined'] = '{$a[who]} a été relié à votre compte le {$a[when]}. Si ce n\'est pas vous, déconnectez-le et changez votre mot de passe.';
$lang['NoteReuse'] = 'La connexion de {$a[who]} a été coupée : une de ses clés avait servi deux fois. Reliez-le de nouveau si besoin, et changez votre mot de passe en cas de doute.';

/* Agreement */
$lang['AzTitle'] = 'Autoriser {$a} à lire ?';
$lang['AzAccount'] = 'Compte : {$a}';
$lang['AzReads'] = 'Cet assistant pourra lire :';
$lang['AzNever'] = 'Il ne peut rien modifier : ni inscription, ni annulation, ni paiement.';
$lang['AzBack'] = 'Vous reviendrez sur {$a[host]}. La connexion dure {$a[days]} jours au plus ; vous pouvez la couper à tout moment sur ce site.';
$lang['AzPromise'] = 'Je ne donnerai pas à cet assistant de données personnelles d\'autres personnes (listes d\'archers, dates de naissance, coordonnées).';
$lang['AzPromiseNeeded'] = 'Cochez la case pour continuer.';
$lang['AzYes'] = 'Autoriser';
$lang['AzNo'] = 'Refuser';
$lang['AzNotPreparedT'] = 'Rien à autoriser';
$lang['AzNotPrepared'] = '{$a} demande à lire des données de ce site, mais vous n\'avez pas préparé cette connexion avec ce compte. Si quelqu\'un vous a envoyé un lien, fermez cette page.';
$lang['AzOtherView'] = 'Vous avez préparé cette connexion pour {$a}, et le site affiche maintenant une autre structure. Revenez à celle-ci, ou préparez de nouveau la connexion.';
$lang['AzHowTo'] = 'Pour relier un assistant : connectez-vous à ce site, ouvrez Assistants connectés, préparez une connexion, puis collez son adresse dans l\'assistant dans le quart d\'heure.';
$lang['AzUnknownT'] = 'Assistant non accepté';
$lang['AzUnknown'] = 'Ce serveur n\'accepte que les assistants de sa liste. L\'administrateur peut voir lequel a été refusé.';
$lang['AzExpiredT'] = 'Demande trop ancienne';
$lang['AzExpired'] = 'Cette demande n\'est plus valable. Recommencez depuis l\'assistant.';
$lang['AzClosedT'] = 'Service fermé';
$lang['AzClosed'] = 'Ce serveur n\'accepte aucun assistant, ou pas à cette adresse.';

/* Health bulletin */
$lang['ThemeNight'] = 'Maintenance de nuit';
$lang['ThemeBackups'] = 'Sauvegardes';
$lang['ThemeLicences'] = 'Fichier des licences';
$lang['ThemeRoom'] = 'Espace disque';
$lang['ThemeSite'] = 'Contrôles du serveur';
$lang['Colour_green'] = 'tout va bien';
$lang['Colour_orange'] = 'à regarder';
$lang['Colour_red'] = 'à traiter';

/* Administration */
$lang['AdTitle'] = 'Assistants';
$lang['AdIntro'] = 'Permet aux personnes de ce serveur de relier l\'assistant qu\'elles utilisent (Claude, ChatGPT…) pour lire certaines données. Lecture seule, jamais la vue Administrateur. Fermé par défaut.';
$lang['AdOn'] = 'Service ouvert';
$lang['AdOnHelp'] = 'Le fermer déconnecte aussitôt tous les assistants.';
$lang['AdHost'] = 'Adresse du site :';
$lang['AdHostHelp'] = 'Le nom seul, sans https://. Les assistants n\'appellent que celui-ci, en https, sur le port habituel.';
$lang['AdHostBad'] = 'L\'adresse du site manque ou n\'est pas un nom de domaine.';
$lang['AdArchers'] = 'Ouvert aux archers';
$lang['AdArchersHelp'] = 'Leurs propres données seulement : inscriptions, scores, objectifs, et le calendrier.';
$lang['AdOrganisers'] = 'Ouvert aux organisateurs';
$lang['AdOrganisersHelp'] = 'Les chiffres des compétitions que voit leur structure. Ni nom, ni licence, ni date de naissance.';
$lang['AdMfa'] = 'Exiger un second facteur des organisateurs';
$lang['AdMfaHelp'] = 'Ils doivent s\'être connectés avec un second facteur pour préparer une connexion. Recommandé.';
$lang['AdResults'] = 'Résultats déjà publics';
$lang['AdResultsHelp'] = 'Pour les organisateurs : classements avec les noms, seulement pour les compétitions terminées et publiées. Initiales pour les mineurs et les archers dont l\'âge n\'est pas connu.';
$lang['AdSaved'] = 'Réglages enregistrés.';
$lang['AdWriteErr'] = 'Les réglages n\'ont pas pu être écrits dans {$a}.';
$lang['AdAllCut'] = 'Tous les assistants ont été déconnectés.';
$lang['AdHealth'] = 'La santé du serveur sur votre téléphone';
$lang['AdHealthIntro'] = 'Une couleur par thème, pour un widget : nuits, sauvegardes, fichier des licences, espace disque et contrôles du serveur. Ni nombre, ni version, ni faille, ni chemin : le détail reste sur la page État du serveur. Les archers et les organisateurs peuvent rester fermés.';
$lang['AdKeyMake'] = 'Créer la clé du widget';
$lang['AdKeyRenew'] = 'Créer une nouvelle clé (l\'ancienne ne marche plus)';
$lang['AdKeyNew'] = 'Adresse pour le widget, et l\'en-tête qu\'il doit envoyer. La clé n\'est montrée qu\'une fois : copiez-la maintenant.';
$lang['AdKeyUrl'] = 'Seulement si le widget n\'accepte qu\'une adresse : la clé s\'écrit alors dans les journaux du serveur.';
$lang['AdKeyOn'] = 'Clé en service du {$a[from]} au {$a[to]}, dernière lecture : {$a[last]}.';
$lang['AdKeyWord'] = 'Widget';
$lang['AdList'] = 'Toutes les connexions';
$lang['AdWho'] = 'Compte';
$lang['AdAssistant'] = 'Assistant';
$lang['AdSince'] = 'Depuis';
$lang['AdLast'] = 'Dernière lecture';
$lang['AdReads'] = 'Lectures (90 jours)';
$lang['AdCutAll'] = 'Tout déconnecter';
$lang['AdUnknown'] = 'Dernier assistant refusé, absent de la liste du module : {$a}';
$lang['AdWaiting'] = 'Pas encore ouverts, faute de données pour les contrôler : {$a}. Ils s\'ouvriront d\'eux-mêmes après une nuit où il y en aura.';

/* State of the service */
$lang['StTitle'] = 'Assistants';
$lang['StOk'] = 'Ouverts et en ordre.';
$lang['StNotMaria'] = 'La base est MySQL : les assistants des archers et des organisateurs ont besoin de MariaDB. Ils restent fermés.';
$lang['StAccounts'] = 'Les comptes de base de données en lecture seule manquent. En attendant, les assistants des archers et des organisateurs ne répondent rien. Sur le serveur :';
$lang['StRights'] = 'Un compte de base de données des assistants peut lire ou écrire plus que prévu. Sur le serveur :';
$lang['StNeverChecked'] = 'Les réponses des outils n\'ont pas encore été contrôlées avec cette version du module : ils restent fermés. Sur le serveur :';
$lang['StClosed'] = 'Fermés par le contrôle de nuit, car la réponse serait incomplète : {$a}. Sur le serveur :';
$lang['StAddresses'] = 'Les adresses des assistants ne répondent pas sur {$a}. Dans le site https d\'Apache, après le bloc de maintenance :';
$lang['StNoToken'] = 'Le serveur web ne transmet pas la clé des assistants à PHP. Dans le site d\'Apache :';
$lang['StUnreachable'] = 'Le serveur n\'a pas pu s\'appeler lui-même sur {$a} : les adresses des assistants n\'ont pas été contrôlées.';

/* Privacy page */
$lang['PvTitle'] = 'Assistants connectés';
$lang['PvText'] = 'Vous pouvez laisser un assistant que vous utilisez (tenu par une autre société, peut-être hors d\'Europe) lire certaines de vos données sur ce site. Rien n\'est transmis sans votre accord, donné sur ce site pour un assistant, pour 180 jours au plus. L\'assistant d\'un archer lit le calendrier et ses propres inscriptions, scores, distinctions et objectifs. Celui d\'un organisateur lit des chiffres sans nom et des résultats déjà publics. Ce que l\'assistant en fait dépend de cette société et de vos réglages chez elle.' . "\n" . 'Ce site garde 90 jours la date de chaque lecture, le type de question et la compétition concernée ; jamais la question ni la réponse. Vous voyez et coupez vos connexions à tout moment sur la page Assistants connectés.';
