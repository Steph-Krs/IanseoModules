<?php
/**
 * HTTP client of the FFTA extranet (calendar and TXT results deposit).
 *
 * Since November 2026 the extranet has no sign-in form: its session is opened from an Espace
 * Dirigeant session (openFrom()), whose /v3/acces page leads through a one-time gateway URL. The
 * client never sees credentials; only the session cookies survive, in a 0600 temporary file whose
 * path is kept in the ianseo session.
 *
 * Every request goes through FftaHttp (pacing, pauses, anti-bot detection). To send as few
 * requests as possible, what the extranet pages tell us about the session (roles, search level,
 * disciplines) and the latest answers are kept for a few minutes in the ianseo session.
 */
require_once(__DIR__ . '/FftaHttp.php');

class ExtranetClient
{
    const BASE_PPROD = 'https://pprod-extranet.ffta.fr';
    const BASE_PROD  = 'https://extranet.ffta.fr';

    // Page context (roles, level, disciplines): lets a search skip re-reading the page first.
    const CTX_TTL = 600;

    // Answers (event list, event page, deposit frame): repeated clicks cost no request.
    const CACHE_TTL  = 120;
    const CACHE_KEEP = 6;

    const LIST_PAGE = '/gsportive/resultats-integrationtxt.html';
    const CAL_PAGE  = '/calendrier/epreuve-lstepv.html';
    const CAL_BOX   = '/actions/outils/ajaxEprv.php';

    private $base;
    private $cookieFile;
    private $http;

    public function __construct(string $cookieFile, string $base = self::BASE_PPROD)
    {
        $this->cookieFile = $cookieFile;
        $this->base       = rtrim($base, '/');
        $this->http       = new FftaHttp($cookieFile);
    }

    public function base(): string
    {
        return $this->base;
    }

    /**
     * @param array|null $post     POST fields (null = GET)
     * @param string[]   $headers  extra request headers
     * @return array see FftaHttp::request()
     */
    private function request(string $path, ?array $post = null, array $headers = []): array
    {
        $url = (strpos($path, 'http') === 0) ? $path : $this->base . $path;

        return $this->http->request($url, $post,
            ['httpHeaders' => array_merge(['Accept-Language: fr-FR,fr;q=0.9'], $headers)]);
    }

    /** Failure array when the request brought nothing usable (delay, network, block), else null. */
    private function fail(array $r): ?array
    {
        return FftaHttp::failure($r, $this->base);
    }

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        // The closing mark is split so that no tool reading this file as a template takes it
        // for the end of the PHP block.
        $doc->loadHTML('<?xml encoding="utf-8" ?' . '>' . $html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    private static function txt(?DOMNode $n): string
    {
        if ($n === null) {
            return '';
        }
        $s = preg_replace('/\s+/u', ' ', $n->textContent);

        return trim(str_replace("\xC2\xA0", ' ', $s));
    }

    /** Preselected value of the select list named $name, or null when the list is absent. */
    private function selectedOption(string $html, string $name): ?string
    {
        $xp   = $this->dom($html);
        $opts = $xp->query('//select[@name="' . $name . '"]/option');
        if (!$opts->length) {
            return null;
        }
        foreach ($opts as $o) {
            if ($o->hasAttribute('selected')) {
                return $o->getAttribute('value');
            }
        }

        return $opts->item(0)->getAttribute('value');
    }

    /**
     * Is the rendered page the one served without a session? Since November 2026 it is a page
     * pointing to the officers' and licensee spaces (no form); before, a sign-in form.
     */
    private static function isLoginPage(string $html): bool
    {
        return strpos($html, 'class="l2-espaces"') !== false
            || strpos($html, 'name="login[identifiant]"') !== false;
    }

    /** Message for an unexpected login page: an embedded captcha explains it, if there is one. */
    private function expiredMessage(array $r): array
    {
        if ($r['captcha']) {
            return ['ok' => false, 'blocked' => true, 'msg' => FftaHttp::blockMessage('captcha', $this->base)];
        }

        return ['ok' => false, 'msg' => sfa_text('ErrExtExpired'), 'relogin' => true];
    }

    // ── Session cache ────────────────────────────────────────────────────────

    private function ctxKey(): string
    {
        return 'SFA_EXT_' . md5($this->base . '|' . $this->cookieFile);
    }

    /** Fresh page context, or [] when absent or too old. */
    private function ctx(): array
    {
        $c = $_SESSION[$this->ctxKey()]['ctx'] ?? [];

        return (time() - ($c['t'] ?? 0) < self::CTX_TTL) ? $c : [];
    }

    /**
     * Keeps what an extranet page tells about the session. Every page carries the role selector;
     * only the results integration page carries the level and the disciplines.
     */
    private function remember(string $html): void
    {
        $roles = $this->parseRoles($html);
        if (!$roles) {
            return;
        }
        $ctx = $this->ctx();
        $ctx['t']     = time();
        $ctx['roles'] = $roles;
        // Never the previous value: after a role switch it belongs to another role.
        $ctx['pers']  = self::persForRole($roles) ?? $this->selectedOption($html, 'search[Pers]');
        $disc = $this->parseDisciplines($html);
        if ($disc) {
            $ctx['disciplines'] = $disc;
        }
        $cal = $this->parseCalendarForm($html);
        if ($cal) {
            $ctx['calForm']        = $cal['form'];
            $ctx['calDisciplines'] = $cal['disciplines'];
        }
        $_SESSION[$this->ctxKey()]['ctx'] = $ctx;
    }

    private function cacheGet(string $key)
    {
        $c = $_SESSION[$this->ctxKey()]['cache'][$key] ?? null;

        return ($c && time() - $c['t'] < self::CACHE_TTL) ? $c['v'] : null;
    }

    private function cacheSet(string $key, $value): void
    {
        $cache = $_SESSION[$this->ctxKey()]['cache'] ?? [];
        $cache[$key] = ['t' => time(), 'v' => $value];
        uasort($cache, function ($a, $b) {
            return $b['t'] - $a['t'];
        });
        $_SESSION[$this->ctxKey()]['cache'] = array_slice($cache, 0, self::CACHE_KEEP, true);
    }

    /** Forgets the cached answers (after a deposit or a role change, they are out of date). */
    public function forgetAnswers(): void
    {
        unset($_SESSION[$this->ctxKey()]['cache']);
    }

    /** Extranet disciplines last read on the integration page: [['value','label'], …]. */
    public function disciplines(): array
    {
        return $this->ctx()['disciplines'] ?? [];
    }

    /** Calendar disciplines (discipline and formula, e.g. S|2X18M) last read: [['value','label'], …]. */
    public function calendarDisciplines(): array
    {
        return $this->ctx()['calDisciplines'] ?? [];
    }

    // ── Step 1: session opened from the Espace Dirigeant ───────────────────────

    /**
     * Opens the extranet session through the gateway of a signed-in space ($spaceCookie: its
     * cookie jar, $spaceBase: its address): GET /v3/acces redirects to a one-time extranet URL
     * that sets the session, then to the extranet home page — the page the former sign-in
     * returned. The space's cookies are copied into this client's jar (curl sends each cookie to
     * its own site only); the space's own file is never written.
     */
    public function openFrom(string $spaceCookie, string $spaceBase): array
    {
        if (!is_file($spaceCookie) || !@copy($spaceCookie, $this->cookieFile)) {
            return ['ok' => false, 'msg' => 'Session Espace Dirigeant introuvable — reconnecte-toi.', 'relogin' => true];
        }
        @chmod($this->cookieFile, 0600);

        $r = $this->request(rtrim($spaceBase, '/') . '/v3/acces');
        if ($f = $this->fail($r)) {
            return $f;
        }
        // bytes: host names are ASCII
        if (strtolower((string) parse_url($r['url'], PHP_URL_HOST)) !== strtolower((string) parse_url($this->base, PHP_URL_HOST))) {
            // Still on the space: its sign-in page, its session is over.
            if (strpos($r['url'], 'two-factor') !== false) {
                return ['ok' => false, 'msg' => sfa_text('ErrDirMfaWait'), 'relogin' => true];
            }
            return ['ok' => false, 'msg' => sfa_text('ErrDirExpired'), 'relogin' => true];
        }
        $roles = $this->parseRoles($r['body']);
        if (self::isLoginPage($r['body']) || !$roles) {
            return $this->expiredMessage($r);
        }

        $this->forgetAnswers();
        $this->remember($r['body']);

        return ['ok' => true, 'roles' => $roles];
    }

    /** Role selector (form modDrx): available roles. */
    private function parseRoles(string $html): array
    {
        $xp    = $this->dom($html);
        $roles = [];
        foreach ($xp->query('//select[@name="chxMxDrx"]/option') as $opt) {
            $roles[] = [
                'value'    => $opt->getAttribute('value'),
                'label'    => self::txt($opt),
                'selected' => $opt->hasAttribute('selected'),
            ];
        }
        // The role form is posted with its button, whose label is the extranet's own word:
        // kept as the page gives it.
        $submit = $xp->query('//input[@name="modMxDrx"]')->item(0);
        if ($submit && $submit->getAttribute('value') !== '') {
            $_SESSION[$this->ctxKey()]['roleSubmit'] = $submit->getAttribute('value');
        }

        return $roles;
    }

    /** Discipline filter of the integration page (search[Discipline]), « all » excluded. */
    private function parseDisciplines(string $html): array
    {
        $xp  = $this->dom($html);
        $out = [];
        foreach ($xp->query('//select[@name="search[Discipline]"]/option') as $opt) {
            $v = $opt->getAttribute('value');
            if ($v !== '' && $v !== 'all') {
                $out[] = ['value' => $v, 'label' => self::txt($opt)];
            }
        }

        return $out;
    }

    /**
     * Search level (search[Pers]) matching the label of the active chxMxDrx role, or null when it
     * cannot be told (e.g. the personal information role).
     *
     * Needed because the preselected search[Pers] of the list page STICKS to the account's last
     * search, NOT to the active role: switching role (chxMxDrx) does not update it — checked:
     * after switching from the department role to the federation one, the page still showed the
     * department level, and a search at that wrong level returned nothing. The level is therefore taken from the active role
     * itself, which is reliably known, rather than from that preselection.
     */
    private static function persForRole(array $roles): ?string
    {
        foreach ($roles as $r) {
            if (empty($r['selected'])) {
                continue;
            }
            if (stripos($r['label'], 'informations personnelles') !== false) {
                return null;
            }
            if (preg_match('/F[ée]d[ée]ration/iu', $r['label'])) {
                return 'FED';
            }
            if (preg_match('/R[ée]gional|Ligue/iu', $r['label'])) {
                return 'LIG';
            }
            if (preg_match('/D[ée]partement(al)?/iu', $r['label'])) {
                return 'DEP';
            }
            if (preg_match('/Club/iu', $r['label'])) {
                return 'CLU';
            }

            return null;
        }

        return null;
    }

    /**
     * Is the session carried by the cookie still open? One request: when the extranet answers with
     * its login page, the session is dead. $page: the page the caller will use next (its context
     * is kept, so that page is not read twice) — the integration page or the calendar.
     */
    public function session(string $page = self::LIST_PAGE): array
    {
        $r = $this->request($page);

        // Offline, delayed or blocked is NOT an expired session — it must be said distinctly,
        // otherwise the user believes in a credentials problem.
        if ($f = $this->fail($r)) {
            return $f + ['roles' => []];
        }
        if (self::isLoginPage($r['body']) || $r['code'] !== 200) {
            return ['ok' => false, 'offline' => false];
        }

        $this->remember($r['body']);

        return ['ok' => true, 'roles' => $this->parseRoles($r['body'])];
    }

    // ── Step 2: role switch ──────────────────────────────────────────────────

    public function switchRole(string $value): array
    {
        // The button of the role form, read with the roles; the page is read again when this
        // session has not seen it yet.
        if (empty($_SESSION[$this->ctxKey()]['roleSubmit'])) {
            $r = $this->request('/');
            if ($f = $this->fail($r)) {
                return $f;
            }
            if (self::isLoginPage($r['body'])) {
                return $this->expiredMessage($r);
            }
            $this->parseRoles($r['body']);
        }
        $submit = $_SESSION[$this->ctxKey()]['roleSubmit'] ?? '';
        if ($submit === '') {
            return ['ok' => false, 'msg' => sfa_text('ErrRoleForm')];
        }
        $r = $this->request('/', [
            'chxMxDrx' => $value,
            'modMxDrx' => $submit,
        ]);

        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body'])) {
            return $this->expiredMessage($r);
        }

        $this->forgetAnswers();   // the events visible depend on the role
        // The calendar form carries the structure filters of the role it was read under: posted
        // again after a switch, they restrict the new level to the old structure (empty list).
        unset($_SESSION[$this->ctxKey()]['ctx']['calForm']);
        $this->remember($r['body']);

        return ['ok' => true, 'roles' => $this->parseRoles($r['body'])];
    }

    // ── Step 3: event list ───────────────────────────────────────────────────

    /**
     * @param string $dateFrom    dd/mm/yyyy
     * @param string $dateTo      dd/mm/yyyy
     * @param string $discipline  extranet code (T, S, C, 3, B…) or 'all'
     *
     * The level (search[Pers]) comes from the active chxMxDrx role (see persForRole()) — NOT from
     * the page's preselection, which sticks to the account's last search.
     */
    public function listEvents(string $dateFrom, string $dateTo, string $discipline = 'all'): array
    {
        // Without a fresh context, the page is read once: it checks the session and gives the level.
        $ctx = $this->ctx();
        if (empty($ctx['pers'])) {
            $page = $this->request(self::LIST_PAGE);
            if ($f = $this->fail($page)) {
                return $f;
            }
            if (self::isLoginPage($page['body'])) {
                return $this->expiredMessage($page);
            }
            $this->remember($page['body']);
            $ctx = $this->ctx();
        }
        $pers = $ctx['pers'] ?? null;

        $cacheKey = 'list|' . $dateFrom . '|' . $dateTo . '|' . $discipline . '|' . $pers;
        if (($cached = $this->cacheGet($cacheKey)) !== null) {
            return $cached + ['disciplines' => $this->disciplines()];
        }

        $fields = [
            'operation'               => 'search',
            'search[Discipline]'      => $discipline,
            'search[typeChamp]'       => 'all',
            'search[Etat]'            => 'all',
            'search[EprvEtranger]'    => 'N',
            'search[EprvDistinction]' => 'TOUS',
            'search[Date_dbt]'        => $dateFrom,
            'search[Date_fin]'        => $dateTo,
            'StartGen'                => 'Filtrer',
        ];
        if ($pers !== null) {
            $fields['search[Pers]']    = $pers;
            $fields['search[oldPers]'] = '';
        }

        $r = $this->request(self::LIST_PAGE, $fields);

        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body'])) {
            return $this->expiredMessage($r);
        }
        $this->remember($r['body']);

        $xp = $this->dom($r['body']);

        // Diagnostic: the count announced by the extranet (« Résultats : N ») is a witness
        // independent of the row parsing — N > 0 with no row recognised means the table layout
        // differs at this level, not a level/role problem.
        $rawTotal = null;
        foreach ($xp->query('//h5[contains(@class,"mxgt")]') as $h5) {
            if (preg_match('/R[ée]sultats\s*:\s*(\d+)/u', self::txt($h5), $m)) {
                $rawTotal = (int) $m[1];
                break;
            }
        }

        $events      = [];
        $skippedCols = 0;
        foreach ($xp->query('//tr[@data-href]') as $tr) {
            if (!preg_match('#epreuve-(\d+)\.html#', $tr->getAttribute('data-href'), $m)) {
                continue;
            }
            $tds = $xp->query('./td', $tr);
            if ($tds->length < 6) {
                $skippedCols++;
                continue;
            }

            $etat  = self::txt($tds->item(0));
            $pills = [];
            foreach ($xp->query('.//span[contains(@class,"pill")]', $tds->item(0)) as $p) {
                $cls = $p->getAttribute('class');
                $pills[self::txt($p)] = strpos($cls, 'green') !== false ? 'ok'
                    : (strpos($cls, 'red') !== false ? 'ko' : 'vide');
            }

            $events[] = [
                'id'           => $m[1],
                'etat'         => $etat,
                'pills'        => $pills,
                'depot'        => !empty($pills),   // row where a deposit is possible
                'dates'        => self::txt($tds->item(1)),
                'nom'          => self::txt($tds->item(2)),
                'lieu'         => self::txt($tds->item(3)),
                'organisateur' => self::txt($tds->item(4)),
                'carac'        => self::txt($tds->item(5)),
            ];
        }

        $res = [
            'ok'     => true,
            'events' => $events,
            'diag'   => [
                'pers'      => $pers,            // level (search[Pers]) actually used
                'raw_total' => $rawTotal,        // « Résultats : N » announced by the extranet
                'parsed'    => count($events),   // rows WE could read
                'skipped'   => $skippedCols,     // rows seen with an unexpected number of columns
            ],
        ];
        $this->cacheSet($cacheKey, $res);

        return $res + ['disciplines' => $this->disciplines()];
    }

    /**
     * Merges the two rows of one « Valide + Para » competition: the extranet exposes one event for
     * the able-bodied results and another for the para ones. The able-bodied row is kept as the
     * main one with the para row's id attached (para_id), so that one competition is offered.
     *
     * The para row is told by its discipline (« Para-… ») at the head of the characteristics;
     * beware, the able-bodied row also contains « Para » through the « Valide + Para » tag.
     */
    public static function groupPara(array $events): array
    {
        $byKey = [];
        foreach ($events as $ev) {
            $key = $ev['nom'] . '|' . $ev['lieu'] . '|' . $ev['organisateur'] . '|' . $ev['dates'];
            $byKey[$key][] = $ev;
        }

        $isPara = function (array $ev): bool {
            return stripos(ltrim($ev['carac']), 'para') === 0;   // discipline first = Para-…
        };

        $out = [];
        foreach ($byKey as $group) {
            if (count($group) < 2) {
                $out[] = $group[0];
                continue;
            }

            $main = $para = null;
            $rest = [];
            foreach ($group as $ev) {
                if ($isPara($ev) && $para === null) {
                    $para = $ev;
                } elseif (!$isPara($ev) && $main === null) {
                    $main = $ev;
                } else {
                    $rest[] = $ev;
                }
            }

            if ($main && $para) {
                $main['para']    = true;
                $main['para_id'] = $para['id'];
                $out[] = $main;
                foreach ($rest as $r) {
                    $out[] = $r;
                }
            } else {
                foreach ($group as $ev) {
                    $out[] = $ev;   // para alone (dedicated championship) or atypical case: unchanged
                }
            }
        }

        return $out;
    }

    // ── Calendar (competition creation) ──────────────────────────────────────
    //
    // The integration page widens any search to the current day, so a search for next weekend
    // brings every event from today on and the extranet then shows nothing when they are too many.
    // The calendar honours both dates, and gives more per event (formula, duels, season, venue).

    /**
     * Search form of the calendar as the page renders it (form#LstEpr): every field with its
     * current value, and the discipline list. Null when the page is not the calendar.
     * Posting the whole form, not only the fields we know, keeps the structure filters the page
     * selects by itself for the account (their names depend on the level).
     */
    private function parseCalendarForm(string $html): ?array
    {
        if (strpos($html, 'id="LstEpr"') === false) {
            return null;
        }
        $xp   = $this->dom($html);
        $form = $xp->query('//form[@id="LstEpr"]')->item(0);
        if (!$form) {
            return null;
        }

        $fields = [];
        foreach ($xp->query('.//input[@name]', $form) as $in) {
            // bytes: an input type is an ASCII keyword
            $type = strtolower($in->getAttribute('type'));
            if (in_array($type, ['submit', 'button', 'image', 'reset'], true)) {
                continue;
            }
            if (in_array($type, ['checkbox', 'radio'], true) && !$in->hasAttribute('checked')) {
                continue;
            }
            $fields[$in->getAttribute('name')] = $in->getAttribute('value');
        }
        $disciplines = [];
        foreach ($xp->query('.//select[@name]', $form) as $sel) {
            $name  = $sel->getAttribute('name');
            $value = null;
            foreach ($xp->query('.//option', $sel) as $o) {
                if ($value === null || $o->hasAttribute('selected')) {
                    $value = $o->getAttribute('value');
                }
                if ($name === 'filtres[DisciplineCode]' && $o->getAttribute('value') !== 'all') {
                    $disciplines[] = ['value' => $o->getAttribute('value'), 'label' => self::txt($o)];
                }
            }
            $fields[$name] = (string) $value;
        }

        return ['form' => $fields, 'disciplines' => $disciplines];
    }

    /**
     * Calendar events between two dates (dd/mm/yyyy), optionally one discipline: an extranet value
     * of filtres[DisciplineCode] such as « S|all » or « S|2X18M ».
     */
    public function calendar(string $dateFrom, string $dateTo, string $discipline = 'all'): array
    {
        $ctx = $this->ctx();
        if (empty($ctx['calForm'])) {
            // First read: the page gives its form as it stands and checks the session.
            $page = $this->request(self::CAL_PAGE);
            if ($f = $this->fail($page)) {
                return $f;
            }
            if (self::isLoginPage($page['body'])) {
                return $this->expiredMessage($page);
            }
            $this->remember($page['body']);
            $ctx = $this->ctx();
            if (empty($ctx['calForm'])) {
                return ['ok' => false, 'msg' => 'Le formulaire de recherche du calendrier est introuvable sur l\'extranet.'];
            }
        }
        // Level from the active role, as for the integration page (the page's own choice sticks to
        // the account's last search).
        $pers = self::persForRole($ctx['roles'] ?? []) ?? ($ctx['calForm']['filtres[Pers]'] ?? null);

        $cacheKey = 'cal|' . $dateFrom . '|' . $dateTo . '|' . $discipline . '|' . $pers;
        if (($cached = $this->cacheGet($cacheKey)) !== null) {
            return $cached + ['disciplines' => $this->calendarDisciplines()];
        }

        $fields = $ctx['calForm'];
        $fields['filtres[DisciplineCode]'] = $discipline;
        $fields['filtres[DateDebut]']      = $dateFrom;
        $fields['filtres[DateFin]']        = $dateTo;
        if ($pers !== null) {
            $fields['filtres[Pers]'] = $pers;
        }
        $fields['filtres[__doSearch]'] = '';

        $r = $this->request(self::CAL_PAGE, $fields);
        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body'])) {
            return $this->expiredMessage($r);
        }
        $this->remember($r['body']);

        $xp = $this->dom($r['body']);
        $rawTotal = null;
        foreach ($xp->query('//h5[contains(@class,"mxgt")]') as $h5) {
            if (preg_match('/R[ée]sultats\s*:\s*(\d+)/u', self::txt($h5), $m)) {
                $rawTotal = (int) $m[1];
                break;
            }
        }

        $events = [];
        $noId   = 0;
        foreach ($xp->query('//tr[.//a[contains(@href,"ajaxEprv.php")] and not(.//tr)]') as $tr) {
            $ev = $this->parseCalendarRow($xp, $tr);
            if ($ev === null) {
                continue;
            }
            if ($ev['id'] === '') {
                $noId++;
                continue;
            }
            $this->rememberDetailLink($ev['id'], $ev['detailHref']);
            unset($ev['detailHref']);
            $events[] = $ev;
        }

        $res = [
            'ok'     => true,
            'events' => $events,
            'diag'   => [
                'pers'      => $pers,
                'raw_total' => $rawTotal,
                'parsed'    => count($events),
                'no_id'     => $noId,   // rows whose event number could not be read
            ],
        ];
        // The event number hides in the « Détail » link: if the extranet changes how it encodes
        // it, say so instead of offering events that could never be created.
        if ($noId > 0 && !$events) {
            return ['ok' => false, 'msg' => sfa_text('ErrCalNoId', $noId)];
        }
        $this->cacheSet($cacheKey, $res);

        return $res + ['disciplines' => $this->calendarDisciplines()];
    }

    /**
     * Keeps the « Détail » link of an event for eventDetail(). Only a link of this extranet is
     * kept (relative, or under its base): it is replayed with the session cookie.
     */
    private function rememberDetailLink(string $id, string $href): void
    {
        if ($href === '' || !preg_match('#^(/|' . preg_quote($this->base, '#') . '/)#', $href)) {
            return;
        }
        $links = $_SESSION[$this->ctxKey()]['links'] ?? [];
        unset($links[$id]);
        $links[$id] = $href;
        $_SESSION[$this->ctxKey()]['links'] = array_slice($links, -1000, null, true);
    }

    /** Event number in an ajaxEprv.php link: act = base64(serialize(['action'=>…,'EprvId'=>…])). */
    private static function eprvIdFromLink(string $href): string
    {
        if (!preg_match('/[?&]act=([^&#]+)/', $href, $m)) {
            return '';
        }
        // Read with a pattern, never unserialize(): the string comes from a remote page.
        $raw = (string) base64_decode(rawurldecode($m[1]), true);

        return preg_match('/"EprvId";(?:s:\d+:"(\d+)"|i:(\d+);)/', $raw, $id) ? ($id[1] ?: ($id[2] ?? '')) : '';
    }

    /** One row of the calendar results, or null when it is not an event row. */
    private function parseCalendarRow(DOMXPath $xp, DOMNode $tr): ?array
    {
        $tds = $xp->query('./td', $tr);
        if ($tds->length < 6) {
            return null;
        }

        // Event number, and the « Détail » link exactly as the calendar writes it (it carries
        // parameters besides act, e.g. Type=NOTURL, without which the box answers an error 500).
        $id = '';
        $detailHref = '';
        foreach ($xp->query('.//a[contains(@href,"ajaxEprv.php")]', $tr) as $a) {
            $href = $a->getAttribute('href');
            if ($id === '') {
                $id = self::eprvIdFromLink($href);
            }
            if ($detailHref === '' && ($a->getAttribute('rel') === 'dialog' || preg_match('/^D[ée]tail$/u', $a->getAttribute('title')))) {
                $detailHref = $href;
            }
        }

        // Dates: « 18/10/2026<br>18/10/2026 »
        preg_match_all('#(\d{2})/(\d{2})/(\d{4})#', $tds->item(0)->textContent, $dm, PREG_SET_ORDER);
        $iso = array_map(function ($d) {
            return $d[3] . '-' . $d[2] . '-' . $d[1];
        }, $dm);
        sort($iso);

        $state = self::txt($tds->item(1));
        $org   = self::txt($tds->item(2));                       // « 1166191 - PERPIGNAN »
        $orgCode = self::txt($xp->query('.//strong', $tds->item(2))->item(0));

        // Characteristics, before the referees block (<hr>), one piece per <br>: discipline in
        // <strong> then formula and the duels mark, season, event type, the para tag.
        $cell  = $tds->item(5);
        $html  = $cell->ownerDocument->saveHTML($cell);
        $html  = preg_split('/<hr\b/i', $html)[0];
        $parts = [];
        foreach (preg_split('/<br\s*\/{0,1}>/i', $html) as $p) {
            $p = trim(str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags($p), ENT_QUOTES, 'UTF-8')));
            if ($p !== '') {
                $parts[] = preg_replace('/\s+/u', ' ', $p);
            }
        }
        $discipline = self::txt($xp->query('.//strong', $cell)->item(0));
        $head   = $parts[0] ?? '';
        $pieces = array_map('trim', explode(' - ', $head));
        $duels  = false;
        if ($pieces && strcasecmp(end($pieces), 'Duels') === 0) {
            $duels = true;
            array_pop($pieces);
        }
        if ($pieces && $pieces[0] === $discipline) {
            array_shift($pieces);
        }
        $format = implode(' - ', $pieces);

        $season = 0;
        $type = '';
        $validePara = false;
        foreach (array_slice($parts, 1) as $p) {
            if (preg_match('/^Saison\s+(\d{4})$/u', $p, $sm)) {
                $season = (int) $sm[1];
            } elseif (stripos($p, 'valide + para') === 0) {
                $validePara = true;
            } elseif ($type === '') {
                $type = $p;
            }
        }
        $distinction = [];
        foreach ($xp->query('.//img[@title]', $cell) as $img) {
            $distinction[] = $img->getAttribute('title');
        }

        return [
            'id'           => $id,
            'detailHref'   => $detailHref,
            'etat'         => $state,
            'pills'        => [],
            'dates'        => implode(' ', array_map(function ($d) {
                return date('d/m/Y', strtotime($d));
            }, $iso)),
            'dateFrom'     => $iso[0] ?? '',
            'dateTo'       => $iso ? end($iso) : '',
            'nom'          => self::txt($tds->item(3)),
            'lieu'         => self::txt($tds->item(4)),
            'organisateur' => $org,
            'orgCode'      => $orgCode,
            'orgName'      => trim(preg_replace('/^' . preg_quote($orgCode, '/') . '\s*-\s*/u', '', $org)),
            // Same shape as the integration page: discipline first, so groupPara() still tells
            // the para row of a « Valide + Para » competition.
            'carac'        => implode(' · ', array_filter([$head, $type, $validePara ? 'Valide + Para' : ''])),
            'discipline'   => $discipline,
            'format'       => $format,
            'duels'        => $duels,
            'season'       => $season,
            'type'         => $type,
            'validePara'   => $validePara,
            'distinction'  => implode(', ', $distinction),
        ];
    }

    /**
     * « Détail » box of a calendar event: venue (name, address, coordinates), duels, distinction.
     * The organiser's phone and e-mail are in the box too: they are not read.
     */
    public function eventDetail(string $id): array
    {
        if (!ctype_digit($id)) {
            return ['ok' => false, 'msg' => sfa_text('ErrEventId')];
        }
        // The link of the event's row, as the calendar wrote it in a search of this session;
        // otherwise the same link rebuilt, in the form the live calendar uses.
        $href = $_SESSION[$this->ctxKey()]['links'][$id] ?? '';
        if ($href === '') {
            $act  = base64_encode(serialize(['action' => 'detail', 'EprvId' => $id]));
            $href = self::CAL_BOX . '?act=' . rawurlencode($act) . '&Type=NOTURL';
        }
        // Loaded the way the calendar page loads it (jQuery .load()): an XMLHttpRequest sent
        // from the calendar.
        $r = $this->request($href, null, [
            'X-Requested-With: XMLHttpRequest',
            'Accept: text/html, */*; q=0.01',
            'Referer: ' . $this->base . self::CAL_PAGE,
        ]);
        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body'])) {
            return $this->expiredMessage($r);
        }
        if ($r['code'] >= 500) {
            return ['ok' => false, 'msg' => sfa_text('ErrDetail500', $r['code'])];
        }

        $xp   = $this->dom($r['body']);
        $rows = [];
        foreach ($xp->query('//tr[count(td)=2]') as $tr) {
            $tds   = $xp->query('./td', $tr);
            $label = rtrim(self::txt($tds->item(0)), ' :');
            if ($label !== '') {
                $rows[$label] = $tds->item(1);
            }
        }
        if (!isset($rows['Lieu']) && !isset($rows['Adresse'])) {
            return ['ok' => false, 'msg' => sfa_text('ErrDetailRead')];
        }

        // Address: one piece per <br> — place name, street line(s), « 83300 DRAGUIGNAN - FRANCE »,
        // « Latitude : 43.51562 », « Longitude : 6.42848 ».
        $venue = ['name' => '', 'street' => '', 'zip' => '', 'city' => '', 'country' => '', 'lat' => null, 'lon' => null];
        if (isset($rows['Adresse'])) {
            $lines = $this->cellLines($rows['Adresse']);
            $before = [];
            foreach ($lines as $l) {
                if (preg_match('/^Latitude\s*:\s*(-?\d+(?:[.,]\d+)?)/iu', $l, $m)) {
                    $venue['lat'] = (float) str_replace(',', '.', $m[1]);
                } elseif (preg_match('/^Longitude\s*:\s*(-?\d+(?:[.,]\d+)?)/iu', $l, $m)) {
                    $venue['lon'] = (float) str_replace(',', '.', $m[1]);
                } elseif ($venue['zip'] === '' && preg_match('/^(\d{4,5})\s+(.+?)(?:\s+-\s+(.+))?$/u', $l, $m)) {
                    $venue['zip']     = $m[1];
                    $venue['city']    = trim($m[2]);
                    $venue['country'] = trim($m[3] ?? '');
                } elseif ($venue['zip'] === '') {
                    $before[] = $l;
                }
            }
            // A first line that starts with a number is a street, not a place name.
            if ($before && !preg_match('/^\d/', $before[0])) {
                $venue['name'] = array_shift($before);
            }
            $venue['street'] = implode(', ', $before);
        }

        $duels = null;
        $distinction = '';
        $more = null;
        foreach ($rows as $label => $cell) {
            if (preg_match('/^Compl[ée]ments$/iu', $label)) {
                $more = $cell;
            }
        }
        if ($more) {
            foreach ($this->cellLines($more) as $l) {
                if (preg_match('/^Duel\s*:\s*(\w+)/iu', $l, $m)) {
                    $duels = (mb_strtolower($m[1]) === 'oui');
                } elseif (preg_match('/^Distinction\s*:\s*(.+)$/iu', $l, $m)) {
                    $distinction = trim($m[1]);
                }
            }
        }

        return [
            'ok'          => true,
            'id'          => $id,
            'lieu'        => isset($rows['Lieu']) ? self::txt($rows['Lieu']) : '',
            'venue'       => $venue,
            'duels'       => $duels,
            'distinction' => $distinction,
        ];
    }

    /** Text lines of a cell, one per <br>. */
    private function cellLines(DOMNode $cell): array
    {
        $html  = $cell->ownerDocument->saveHTML($cell);
        $lines = [];
        foreach (preg_split('/<br\s*\/{0,1}>/i', $html) as $p) {
            $p = trim(str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags($p), ENT_QUOTES, 'UTF-8')));
            if ($p !== '') {
                $lines[] = preg_replace('/\s+/u', ' ', $p);
            }
        }

        return $lines;
    }

    // ── Step 4: event page ───────────────────────────────────────────────────

    public function event(string $id): array
    {
        $cacheKey = 'event|' . $id;
        if (($cached = $this->cacheGet($cacheKey)) !== null) {
            return $cached;
        }

        $r = $this->request('/gsportive/resultats-integrationtxt/epreuve-' . rawurlencode($id) . '.html');

        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body'])) {
            return $this->expiredMessage($r);
        }

        $xp = $this->dom($r['body']);

        // « Intégrer un fichier TXT » button: its presence allows the deposit
        $btn       = $xp->query('//a[contains(@class,"ajxPopInsertTxt")]')->item(0);
        $canInsert = $btn !== null;
        $vId       = $btn ? $btn->getAttribute('rel') : '';

        // PDF / files already deposited
        $links = [];
        foreach ($xp->query('//a[contains(@href,".pdf") or contains(@href,".txt")]') as $a) {
            $links[] = ['href' => $a->getAttribute('href'), 'label' => self::txt($a)];
        }

        $res = [
            'ok'           => true,
            'id'           => $id,
            'details'      => $this->parseBlock($xp, '/D[ée]tails de l.[ée]preuve/u'),
            // « Données actuelles » block: label/value list when a deposit exists, a plain
            // sentence otherwise — both are returned, the page chooses.
            'donnees'      => $this->parseBlock($xp, '/Donn[ée]es actuelles/u'),
            'donnees_text' => $this->blockText($xp, '/Donn[ée]es actuelles/u'),
            'pdf'          => $this->parseBlock($xp, '/PDF R[ée]sultats/u'),
            'pdf_text'     => $this->blockText($xp, '/PDF R[ée]sultats/u'),
            'links'        => $links,
            'can_insert'   => $canInsert,
            'vid'          => $vId ?: $id,
        ];
        $this->cacheSet($cacheKey, $res);

        return $res;
    }

    /** « label : value » block of an mxg card. */
    private function parseBlock(DOMXPath $xp, string $title): array
    {
        $c = $this->blockNode($xp, $title);
        if (!$c) {
            return [];
        }

        $cells = [];
        foreach ($xp->query('./div', $c) as $div) {
            if (strpos($div->getAttribute('class'), 'cl') !== false) {
                continue;
            }
            $cells[] = self::txt($div);
        }

        $out = [];
        for ($i = 0; $i + 1 < count($cells); $i += 2) {
            $label = rtrim($cells[$i], ' :');
            if ($label !== '') {
                $out[$label] = $cells[$i + 1];
            }
        }

        return $out;
    }

    private function blockText(DOMXPath $xp, string $title): string
    {
        $c = $this->blockNode($xp, $title);

        return $c ? self::txt($c) : '';
    }

    /** Body of the mxg card whose title matches the pattern $title (the extranet's own words). */
    private function blockNode(DOMXPath $xp, string $title): ?DOMNode
    {
        foreach ($xp->query('//h5[contains(@class,"mxgt")]') as $h5) {
            if (preg_match($title, self::txt($h5))) {
                return $xp->query('following-sibling::div[contains(@class,"mxgc")][1]', $h5)->item(0);
            }
        }

        return null;
    }

    // ── Step 5: deposit frame (form returned by the extranet) ───────────────

    public function insertForm(string $vId): array
    {
        $cacheKey = 'insert|' . $vId;
        if (($cached = $this->cacheGet($cacheKey)) !== null) {
            return $cached;
        }

        $r = $this->request('/actions/outils/AjaxInsertTxt.php', ['act' => 'file', 'vId' => $vId]);

        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body']) || trim($r['body']) === '') {
            return ['ok' => false, 'msg' => sfa_text('ErrNoDepositFrame')];
        }

        $xp    = $this->dom($r['body']);
        $form  = $xp->query('//form[@id="insertTxt"]')->item(0);
        $email = $xp->query('//input[@name="email"]')->item(0);
        $eprv  = $xp->query('//input[@name="EprvId"]')->item(0);
        $desc  = $xp->query('//form[@id="insertTxt"]/div')->item(0);

        $res = [
            'ok'       => true,
            'found'    => $form !== null,
            'email'    => $email ? $email->getAttribute('value') : '',
            'eprv_id'  => $eprv ? $eprv->getAttribute('value') : '',
            'descr'    => $desc ? self::txt($desc) : '',
            'endpoint' => $this->base . '/actions/outils/EprvGetFile.php',
        ];
        $this->cacheSet($cacheKey, $res);

        return $res;
    }

    // ── Step 6: actual deposit of the TXT file ───────────────────────────────

    /**
     * Deposits the results file on the extranet (insertTxt form → EprvGetFile.php).
     * @return array ['ok'=>bool, 'report'=>html, 'msg'=>?, 'relogin'=>?, 'wait'=>?]
     */
    public function deposit(string $vId, string $email, string $txtContent, string $filename = 'resultats.txt'): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'sfa_dep_');
        file_put_contents($tmp, $txtContent);

        $r = $this->http->request($this->base . '/actions/outils/EprvGetFile.php', [
            'EprvId'  => $vId,
            'email'   => $email,
            'submit'  => 'Ok',
            'txtfile' => new CURLFile($tmp, 'text/plain', $filename),
        ], ['multipart' => true, 'timeout' => 90]);
        @unlink($tmp);

        // Whatever happened, the event state shown before is no longer reliable.
        $this->forgetAnswers();

        if ($f = $this->fail($r)) {
            return $f;
        }
        if (self::isLoginPage($r['body']) || strpos($r['url'], '/login') !== false) {
            return $this->expiredMessage($r);
        }

        $clean = $this->cleanReport($r['body']);

        return ['ok' => true, 'report' => $clean['html'], 'ko' => $clean['ko']];
    }

    /**
     * Cleans the extranet's HTML report: removes scripts, UNFOLDS the KO details (#affKO block,
     * normally hidden and opened by a JS button that does not work outside the extranet), removes
     * that button (#btnaffKO), makes links absolute. Detects whether there are KO lines.
     * @return array ['html'=>string, 'ko'=>bool]
     */
    private function cleanReport(string $html): array
    {
        $xp  = $this->dom($html);
        $doc = $xp->document;

        foreach (iterator_to_array($xp->query('//script')) as $s) {
            $s->parentNode->removeChild($s);
        }
        // « Détail » button (JS toggle) is useless here.
        foreach (iterator_to_array($xp->query('//*[@id="btnaffKO"]')) as $b) {
            $b->parentNode->removeChild($b);
        }

        $ko = false;
        // KO details: normally hidden (display:none), shown here.
        foreach ($xp->query('//*[@id="affKO"]') as $d) {
            $d->setAttribute('style', preg_replace('/display\s*:\s*none;?/i', '', $d->getAttribute('style')));
            if (trim($d->textContent) !== '') {
                $ko = true;
            }
        }

        // Number of KO > 0 in the text, as a fallback.
        $text = $doc->textContent ?? '';
        if (preg_match('/(\d+)\s*(?:ligne[s]?\s*)?KO\b/i', $text, $m) && (int) $m[1] > 0) {
            $ko = true;
        }
        if (preg_match('/\bKO\b\s*[:=]?\s*(\d+)/i', $text, $m) && (int) $m[1] > 0) {
            $ko = true;
        }

        // Rebuilds the fragment (body content).
        $out   = '';
        $bodyN = $doc->getElementsByTagName('body')->item(0);
        if ($bodyN) {
            foreach ($bodyN->childNodes as $c) {
                $out .= $doc->saveHTML($c);
            }
        } else {
            $out = $doc->saveHTML();
        }

        $out = preg_replace('#(href|src)=(["\'])/(?!/)#i', '$1=$2' . $this->base . '/', $out);
        $out = preg_replace('#(href|src)=(["\'])\./#i', '$1=$2' . $this->base . '/', $out);

        return ['html' => trim($out), 'ko' => $ko];
    }
}
