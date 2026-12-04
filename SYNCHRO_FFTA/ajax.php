<?php
/**
 * SYNCHRO_FFTA AJAX endpoint — « deposit » flow (TXT results to the extranet).
 * One action per step of the assistant. Extranet sessions (own cookie, cookie published by AUTH,
 * role aligned on the AUTH view) are those of session.php, shared with the creation flow.
 */
// Before anything is loaded: any stray output (warning, notice, BOM) sent before the JSON would
// make the Content-Length computed by JsonOut (the JSON alone) wrong, and the browser would get a
// truncated answer. So output is captured from the first line, and dropped before answering.
ob_start();

define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/session.php');   // shared FFTA sessions (cookies, login, AUTH role)

CheckTourSession(true);
checkFullACL(AclCompetition, 'cExport', AclReadOnly);

$action = $_POST['itxt_action'] ?? '';

/** Clean JSON output: whatever may have been emitted before is dropped first. */
function itxt_json($data) {
    while (ob_get_level()) { ob_end_clean(); }
    $data += ['error' => empty($data['ok']) ? 1 : 0, 'msg' => ''];
    JsonOut($data);
}

/** The open ianseo competition: used to prefill and to match. */
function itxt_tournament(): stdClass
{
    $q = safe_r_sql('SELECT ToName, ToCommitee, ToComDescr, ToWhere, ToVenue, ToWhenFrom, ToWhenTo,
        ToCategory, ToTypeSubRule
        FROM Tournament WHERE ToId=' . intval($_SESSION['TourId']));

    $t = safe_fetch($q);
    // The town of the competition is in ToVenue (what the FFTA export uses) or, for a competition
    // made by hand, in ToWhere. The right one is given.
    $t->City = ($t->ToVenue !== '') ? $t->ToVenue : $t->ToWhere;

    return $t;
}

/** Date of a date field (YYYY-MM-DD) to the extranet's format (DD/MM/YYYY). */
function itxt_date_fr(string $iso, string $fallback): string
{
    $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $iso) ? $iso : $fallback;

    return date('d/m/Y', strtotime($d));
}

/**
 * Extranet discipline code (search[Discipline]) of the ianseo competition.
 * Same mapping as Modules/Sets/FR/exports/index.php; only filters the list, never makes the TXT.
 * '' when the category is not known.
 */
function itxt_discipline(stdClass $t): string
{
    switch ((int) $t->ToCategory) {
        case 1:
            if ($t->ToTypeSubRule === 'SetFrBeursault') {
                return 'B';
            }
            if ($t->ToWhenFrom >= '2019-01-01') {
                return 'T';
            }

            return $t->ToTypeSubRule === 'SetFRChampsFederal' ? 'E' : 'F';
        case 2:  return 'S';
        case 4:  return 'C';
        case 8:  return '3';
        case 16: return 'B';
    }

    return '';
}

/** Name of an extranet discipline, in the user's language. */
function itxt_discipline_label(string $code): string
{
    return isset(itxt_discipline_patterns()[$code]) ? sfa_text('Disc' . ($code === '3' ? '3D' : $code)) : '';
}

/** How each discipline begins the characteristics of an extranet event (the extranet's words). */
function itxt_discipline_patterns(): array
{
    return [
        'T' => '/^Tir à l.Arc Ext[ée]rieur/iu', 'S' => '/^Tir à 18 ?m/iu', 'C' => '/^Tir en Campagne/iu',
        '3' => '/^Tir 3D/iu', 'B' => '/^Tir Beursault/iu', 'F' => '/^Tir Fita/iu', 'E' => '/^Tir F[ée]d[ée]ral/iu',
        'H' => '/^Para-tir à l.arc en ext[ée]rieur/iu', 'I' => '/^Para-tir à l.arc à 18 ?m/iu',
    ];
}

/** Does the ianseo competition have para categories? */
function itxt_has_para(stdClass $t): bool
{
    if (stripos((string) $t->ToTypeSubRule, 'Para') !== false) {
        return true;   // able-bodied + para sub-rule (SetFRTAE-Para, SetFrSelectifPara…)
    }
    $q = safe_r_sql('SELECT 1 FROM Divisions
        WHERE DivTournament=' . intval($_SESSION['TourId']) . ' AND DivIsPara=1 LIMIT 1');

    return safe_num_rows($q) > 0;
}

/**
 * Extranet disciplines that fit this competition. An able-bodied + para competition has TWO
 * extranet events (able-bodied and para); the extranet filters on one discipline only, so beyond
 * one the search is widened and the module filters.
 * @return string[] e.g. ['T','H'] (outdoor able-bodied + para) or ['T'] (able-bodied only)
 */
function itxt_disciplines(stdClass $t): array
{
    $base = itxt_discipline($t);
    if ($base === '') {
        return [];
    }
    $set  = [$base];
    $para = ['T' => 'H', 'S' => 'I'];   // para counterpart (outdoor / 18 m)
    if (isset($para[$base]) && itxt_has_para($t)) {
        $set[] = $para[$base];
    }

    return $set;
}

/**
 * Makes the TXT results by calling the OFFICIAL export (Modules/Sets/FR/exports/index.php), never
 * by rewriting it. Internal HTTP request carrying the current ianseo session; the export answers
 * an octet-stream when the file is made (the HTML form otherwise).
 *
 * @param string $lev  S = selective (able-bodied), SP = selective para. NEVER N (French
 *                     championship): unfiltered, forbidden in this module.
 * @return array|null ['content'=>string, 'filename'=>string] (official name A+discipline+number.txt
 *                     read in the export's Content-Disposition header), or null on failure
 */
function itxt_generate_txt(string $lev): ?array
{
    global $CFG;

    $sid  = session_id();
    $name = session_name();
    session_write_close();   // releases the lock: the internal request shares the session

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $url    = $scheme . '://' . $host . $CFG->ROOT_DIR
            . 'Modules/Sets/FR/exports/index.php?lev=' . urlencode($lev);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,   // the header gives the official file name
        CURLOPT_COOKIE         => $name . '=' . $sid,   // same ianseo session
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_SSL_VERIFYPEER => false,   // request to this very server (local certificate possible)
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    $resp   = curl_exec($ch);
    $code   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ctype  = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $hsize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    @session_start();   // reopens the session for the rest of the script

    // TXT made = octet-stream; otherwise (bad lev, no data) = HTML page.
    if ($code !== 200 || stripos($ctype, 'octet-stream') === false || $resp === false) {
        return null;
    }

    // bytes: CURLINFO_HEADER_SIZE is a byte count
    $headers = substr($resp, 0, $hsize);
    $body    = substr($resp, $hsize);

    // OFFICIAL file name made by the export (A + discipline + number + .txt).
    $filename = 'export.txt';
    if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^"\r\n;]+)"?/i', $headers, $m)) {
        $filename = trim($m[1]);
    }

    return ['content' => $body, 'filename' => $filename];
}

/**
 * Entries per side (able-bodied / para) in the ianseo competition.
 * Decides where to deposit: para side to the para event, able-bodied side to the other.
 */
function itxt_side_counts(): array
{
    // Only athlete divisions (DivAthlete='1') are participants; the others (teams, technical
    // divisions) are not deposited.
    $q = safe_r_sql('SELECT DivIsPara AS p, COUNT(*) AS n FROM Entries
        INNER JOIN Divisions ON DivId=EnDivision AND DivTournament=EnTournament
        WHERE EnTournament=' . intval($_SESSION['TourId']) . " AND DivAthlete='1'
        GROUP BY DivIsPara");

    $out = ['valides' => 0, 'para' => 0];
    while ($r = safe_fetch($q)) {
        if ((int) $r->p === 1) {
            $out['para'] = (int) $r->n;
        } else {
            $out['valides'] = (int) $r->n;
        }
    }

    return $out;
}

/** How much an extranet row looks like the ianseo competition. */
function itxt_score(array $ev, stdClass $t): int
{
    $score = 0;

    $dates = [];
    foreach (preg_split('/\s+/', $ev['dates']) as $d) {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $d, $m)) {
            $dates[] = "$m[3]-$m[2]-$m[1]";
        }
    }
    if (in_array($t->ToWhenFrom, $dates, true)) {
        $score += 50;
    }
    if (in_array($t->ToWhenTo, $dates, true)) {
        $score += 20;
    }

    if ($t->ToCommitee !== '' && strpos($ev['organisateur'], $t->ToCommitee) !== false) {
        $score += 40;
    }

    foreach ([[$t->City, $ev['lieu'], 25], [$t->ToName, $ev['nom'], 20]] as [$a, $b, $w]) {
        if ($a === '' || $b === '') {
            continue;
        }
        similar_text(mb_strtoupper($a), mb_strtoupper($b), $pct);
        $score += (int) round($w * $pct / 100);
    }

    return $score;
}

switch ($action) {

    // Extranet session already open for this ianseo session? The password is asked once: while
    // the cookie lives, the work goes on.
    case 'status':
        // A dead extranet session is reopened through the Espace Dirigeant when that one lives.
        [$res, $client, $shared] = sfa_ext_session();
        if (!$res['ok']) {
            if (!empty($res['wait'])) {
                itxt_json($res);   // the page waits and asks again
            }
            // Offline or blocked: the session is not dead, the cookie is kept and the reason said.
            if (!empty($res['offline']) || !empty($res['blocked'])) {
                itxt_json(['ok' => true, 'logged' => false, 'offline' => !empty($res['offline']),
                           'blocked' => !empty($res['blocked']), 'msg' => $res['msg'] ?? '']);
            }
            itxt_json(['ok' => true, 'logged' => false]);
        }

        // AUTH present: the extranet role follows its view, no manual selector (index.php).
        $roles = sfa_sync_role_with_auth($client, $res['roles']);
        itxt_json([
            'ok'     => true,
            'logged' => true,
            'roles'  => $roles,
            'shared' => $shared,   // session opened by the ianseo login (AUTH)
        ]);
        break;

    case 'login':
        $user = $_POST['itxt_user'] ?? '';
        $pass = $_POST['itxt_pass'] ?? '';
        $otp  = $_POST['itxt_otp']  ?? '';
        unset($_POST['itxt_user'], $_POST['itxt_pass'], $_POST['itxt_otp']);

        // The extranet is entered through the Espace Dirigeant (its sign-in, MFA included).
        $res = sfa_login($user, $pass, $otp, ['ext'])['ext'];

        // bytes: every byte of the secrets is overwritten
        $user = str_repeat("\0", max(1, strlen($user)));
        $pass = str_repeat("\0", max(1, strlen($pass)));
        $otp  = str_repeat("\0", max(1, strlen($otp)));
        unset($user, $pass, $otp);

        if (empty($res['ok'])) {
            itxt_json($res);
        }

        // AUTH present: the extranet role follows its view, no manual selector (index.php).
        $client = new ExtranetClient(sfa_own_cookie('ext'), sfa_base('ext'));
        $roles  = sfa_sync_role_with_auth($client, $res['roles'] ?? []);

        $t = itxt_tournament();
        itxt_json([
            'ok'    => true,
            'base'  => sfa_base('ext'),
            'roles' => $roles,
            'tour'  => [
                'nom'       => $t->ToName,
                'lieu'      => $t->City,
                'club'      => $t->ToCommitee . ' — ' . $t->ToComDescr,
                'du'        => date('d/m/Y', strtotime($t->ToWhenFrom)),
                'au'        => date('d/m/Y', strtotime($t->ToWhenTo)),
            ],
        ]);
        break;

    case 'role':
        $client = sfa_client('ext');
        itxt_json($client->switchRole($_POST['itxt_role'] ?? ''));
        break;

    case 'list':
        $client = sfa_client('ext');
        $t      = itxt_tournament();

        $from = itxt_date_fr($_POST['itxt_from'] ?? '', $t->ToWhenFrom);
        $to   = itxt_date_fr($_POST['itxt_to']   ?? '', $t->ToWhenTo);

        $discSet = itxt_disciplines($t);
        $fDisc   = !empty($_POST['itxt_f_disc']) && !empty($discSet);
        $fOrg    = !empty($_POST['itxt_f_org'])  && $t->ToCommitee !== '';

        // The extranet filters on ONE discipline. One code: extranet filter; several (able-bodied +
        // para): everything is asked, then the module filters.
        $extDisc = ($fDisc && count($discSet) === 1) ? $discSet[0] : 'all';

        $res = $client->listEvents($from, $to, $extDisc);
        if (!$res['ok']) {
            itxt_json($res);
        }

        $res['total'] = count($res['events']);

        // Discipline filter of the module when the set has several disciplines.
        if ($fDisc && count($discSet) > 1) {
            $patterns = array_intersect_key(itxt_discipline_patterns(), array_flip($discSet));
            $res['events'] = array_values(array_filter($res['events'], function ($ev) use ($patterns) {
                $carac = ltrim($ev['carac']);
                foreach ($patterns as $re) {
                    if (preg_match($re, $carac)) {   // the discipline begins the characteristics
                        return true;
                    }
                }
                return false;
            }));
        }

        if ($fOrg) {
            $res['events'] = array_values(array_filter($res['events'], function ($ev) use ($t) {
                return strpos($ev['organisateur'], $t->ToCommitee) !== false;
            }));
        }

        // Groups the able-bodied row and the para row of one competition (para_id).
        $res['events'] = ExtranetClient::groupPara($res['events']);

        $discLabels = implode(' + ', array_filter(array_map('itxt_discipline_label', $discSet)));
        $res['filters'] = [
            'discipline'  => ['code' => implode('+', $discSet), 'label' => $discLabels, 'on' => $fDisc],
            'agrement'    => ['code' => $t->ToCommitee, 'on' => $fOrg],
        ];

        $best = -1;
        foreach ($res['events'] as $i => &$ev) {
            $ev['score'] = itxt_score($ev, $t);
            if ($best < 0 || $ev['score'] > $res['events'][$best]['score']) {
                $best = $i;
            }
        }
        unset($ev);

        $res['suggested'] = ($best >= 0 && $res['events'][$best]['score'] >= 60)
            ? $res['events'][$best]['id'] : null;
        itxt_json($res);
        break;

    case 'event':
        $client = sfa_client('ext');
        $res    = $client->event($_POST['itxt_id'] ?? '');

        // The deposit frame is loaded at once: it is what the user wants to see, no need for one
        // more click.
        if (!empty($res['ok']) && !empty($res['can_insert'])) {
            $res['insert'] = $client->insertForm($res['vid']);
        }

        if (!empty($res['ok'])) {
            $t              = itxt_tournament();
            $res['compare'] = [
                'agrement'  => ['ianseo' => $t->ToCommitee, 'extranet' => $res['details']['Structure Organisatrice'] ?? ''],
                'date'      => ['ianseo' => date('d/m/Y', strtotime($t->ToWhenFrom)), 'extranet' => $res['details']['Date'] ?? ''],
                'lieu'      => ['ianseo' => $t->City, 'extranet' => $res['details']['Lieu'] ?? ''],
            ];
            $res['counts'] = itxt_side_counts();   // able-bodied / para archers
            // Details shown on the page: the extranet's labels and values, in this order.
            $res['shown'] = [];
            foreach (['/^Nom de l.[ée]preuve$/u', '/^Discipline$/u', '/^Date$/u', '/^Lieu$/u',
                      '/^Structure Organisatrice$/u', '/^Type d.[ée]preuve$/u', '/^Caract[ée]ristiques$/u'] as $re) {
                foreach ($res['details'] as $k => $v) {
                    if ($v !== '' && preg_match($re, $k)) {
                        $res['shown'][] = [$k, $v];
                    }
                }
            }
        }

        itxt_json($res);
        break;

    case 'deposit':
        $client = sfa_client('ext');
        $email  = trim($_POST['itxt_email'] ?? '');
        $vVid   = trim($_POST['itxt_valides_vid'] ?? '');    // able-bodied extranet event
        $pVid   = trim($_POST['itxt_para_vid'] ?? '');       // para extranet event

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            itxt_json(['ok' => false, 'msg' => sfa_text('DepBadEmail')]);
        }

        $counts  = itxt_side_counts();
        $reports = [];

        // The file name (A + discipline + number + .txt) comes from the export itself: it is what
        // the extranet checks. It is never made by hand.
        // Able-bodied = 'S' (selective); para = 'SP'. Never 'N' (French championship, unfiltered).

        if ($counts['valides'] > 0) {
            if ($vVid === '') {
                $reports['valides'] = ['ok' => false, 'msg' => sfa_text('DepNoAbleEvent')];
            } else {
                $g = itxt_generate_txt('S');
                $reports['valides'] = (!$g || $g['content'] === '')
                    ? ['ok' => false, 'msg' => sfa_text('DepAbleEmpty')]
                    : $client->deposit($vVid, $email, $g['content'], $g['filename']);
            }
        }

        if ($counts['para'] > 0) {
            if ($pVid === '') {
                $reports['para'] = ['ok' => false, 'msg' => sfa_text('DepNoParaEvent')];
            } else {
                $g = itxt_generate_txt('SP');
                $reports['para'] = (!$g || $g['content'] === '')
                    ? ['ok' => false, 'msg' => sfa_text('DepParaEmpty')]
                    : $client->deposit($pVid, $email, $g['content'], $g['filename']);
            }
        }

        if (empty($reports)) {
            itxt_json(['ok' => false, 'msg' => sfa_text('DepNobody')]);
        }
        itxt_json(['ok' => true, 'reports' => $reports]);
        break;

    case 'logout':
        sfa_logout();   // our own cookies only; AUTH's are never touched
        itxt_json(['ok' => true]);
        break;

    default:
        http_response_code(400);
        itxt_json(['ok' => false, 'msg' => sfa_text('ErrAction')]);
}
