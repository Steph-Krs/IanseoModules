<?php
/**
 * SYNCHRO_FFTA — AJAX endpoints of the « creation from the extranet » flow.
 * Works WITHOUT an open competition. Creates no competition itself (create-run.php does): it
 * searches the FFTA calendar, reads an event and proposes the ianseo settings. The events read
 * are kept in the FftaEvents table (lib/events.php) for every module of the server.
 */
// Before anything is loaded: any stray output (warning/notice, BOM) sent before the JSON would
// break the Content-Length computed by JsonOut (length of the JSON alone) → truncated answer in
// the browser. Output is therefore captured from the first line and dropped before answering.
ob_start();

define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/ExtranetClient.php');
require_once(__DIR__ . '/mapping.php');
require_once(__DIR__ . '/session.php');
require_once(__DIR__ . '/lib/schema.php');
require_once(__DIR__ . '/lib/events.php');

CheckTourSession(false);

// Right to create a competition, as on the core page (Tournament/index.php): blocked only when
// AUTH is active AND the user lacks the right. On localhost (AUTH bypassed, AUTH_ENABLE empty),
// creating stays allowed, as for the core's « New ».
$sfaAuthOn = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
if ($sfaAuthOn && empty($_SESSION['AUTH_ROOT']) && !possibleFeature(AclRoot, AclReadWrite)) {
    http_response_code(403);
    sfa_json(['ok' => false, 'msg' => sfa_text('ErrCreateRight')]);
}

sfa_schema();

// The extranet base comes from sfa_base('ext') (session.php): production for the creation.
$action = $_POST['sfa_action'] ?? '';

/** Clean JSON output: whatever may have been emitted before is dropped first. */
function sfa_json($data) {
    while (ob_get_level()) { ob_end_clean(); }
    $data += ['error' => empty($data['ok']) ? 1 : 0, 'msg' => ''];
    JsonOut($data);
}

/** ianseo time offset (±hh:mm) of Paris on that ISO date. */
function sfa_timezone(string $isoDate): string
{
    try {
        return (new DateTime($isoDate, new DateTimeZone('Europe/Paris')))->format('P');
    } catch (Exception $e) {
        return '+01:00';
    }
}

/** [y, m, d] of an ISO date, today when empty. */
function sfa_ymd(?string $isoDate): array
{
    $t = $isoDate ? strtotime($isoDate) : time();

    return ['y' => (int) date('Y', $t), 'm' => (int) date('n', $t), 'd' => (int) date('j', $t)];
}

switch ($action) {

    case 'status':
        // The calendar page itself: it checks the session AND gives the search form, which the
        // first search then does not have to read again. A dead extranet session is reopened
        // through the Espace Dirigeant when that one still lives.
        [$res, $client, $shared] = sfa_ext_session(ExtranetClient::CAL_PAGE);
        if (!$res['ok']) {
            if (!empty($res['wait'])) {
                sfa_json($res);   // the page waits and asks again
            }
            // Offline or blocked: the session is not dead, the cookie is kept and the reason said.
            if (!empty($res['offline']) || !empty($res['blocked'])) {
                sfa_json(['ok' => true, 'logged' => false, 'offline' => !empty($res['offline']),
                          'blocked' => !empty($res['blocked']), 'msg' => $res['msg'] ?? '']);
            }
            sfa_json(['ok' => true, 'logged' => false]);
        }
        // AUTH present: the extranet role follows its view, no manual selector (create.php).
        $roles = sfa_sync_role_with_auth($client, $res['roles']);
        sfa_json(['ok' => true, 'logged' => true, 'roles' => $roles, 'shared' => $shared,
                  'disciplines' => $client->calendarDisciplines()]);
        break;

    case 'login':
        $user = $_POST['sfa_user'] ?? '';
        $pass = $_POST['sfa_pass'] ?? '';
        $otp  = $_POST['sfa_otp']  ?? '';
        unset($_POST['sfa_user'], $_POST['sfa_pass'], $_POST['sfa_otp']);
        // Opens both spaces (as few sign-ins as can be). The creation needs the extranet: its
        // result drives the page; the Espace Dirigeant status comes along.
        $res = sfa_login($user, $pass, $otp, ['ext', 'dir']);
        $out = $res['ext'];
        if (!empty($out['ok'])) {
            // AUTH present: the extranet role follows its view, no manual selector (create.php).
            $extClient    = new ExtranetClient(sfa_own_cookie('ext'), sfa_base('ext'));
            $out['roles'] = sfa_sync_role_with_auth($extClient, $out['roles'] ?? []);
            $out['disciplines'] = $extClient->calendarDisciplines();
        }
        $out['dir'] = ['ok' => !empty($res['dir']['ok']), 'msg' => $res['dir']['msg'] ?? ''];
        sfa_json($out);
        break;

    case 'role':
        $client = sfa_client('ext');
        sfa_json($client->switchRole($_POST['sfa_role'] ?? ''));
        break;

    case 'logout':
        sfa_logout();   // our two cookies; AUTH's are never touched
        sfa_json(['ok' => true]);
        break;

    case 'list':
        $client = sfa_client('ext');
        $from   = $_POST['sfa_from'] ?? '';
        $to     = $_POST['sfa_to']   ?? '';
        $from   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? date('d/m/Y', strtotime($from)) : $from;
        $to     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)   ? date('d/m/Y', strtotime($to))   : $to;
        // A value of the calendar's own discipline list (« S|all », « C|12 CONNUES + 12 INCONNUES »):
        // free text, only sent back to the extranet form.
        $disc   = (string) ($_POST['sfa_disc'] ?? 'all');
        if ($disc === '' || mb_strlen($disc) > 120 || preg_match('/[\x00-\x1F]/', $disc)) {
            $disc = 'all';
        }
        $res = $client->calendar($from, $to, $disc);
        if (!empty($res['ok'])) {
            sfa_events_save_list($res['events']);
            $res['events'] = ExtranetClient::groupPara($res['events']);   // merges the able-bodied + para rows
        }
        sfa_json($res);
        break;

    case 'event':
        // The event as the last search kept it: nothing the page sends is trusted for it.
        $id  = preg_replace('/\D/', '', (string) ($_POST['sfa_id'] ?? ''));
        $row = $id !== '' ? sfa_event_get((int) $id) : null;
        if (!$row) {
            sfa_json(['ok' => false, 'msg' => sfa_text('ErrEventGone')]);
        }

        // Venue: the « Détail » box of the calendar, unless it was read a short while ago.
        $venueMsg = '';
        if (!sfa_event_detail_fresh($row)) {
            $detail = sfa_client('ext')->eventDetail($id);
            if (!empty($detail['wait'])) {
                sfa_json($detail);   // the page waits and asks again
            }
            if (!empty($detail['ok'])) {
                sfa_events_save_detail((int) $id, $detail);
                $row = sfa_event_get((int) $id);
            } else {
                $venueMsg = $detail['msg'] ?? '';
            }
        }

        $code     = sfa_event_code($id, (string) $row->FeDateFrom);
        // bytes: the code and the event number are ASCII
        $codeWarn = strlen($code) > 8
            ? sfa_text('ErrCodeLong', ['len' => strlen($code), 'digits' => strlen($id)])
            : '';

        // Same text as the calendar shows (« Tir 3D - 1 X 24 CIBLES - Duels »): the §3 rows of the
        // mapping file are matched on it, duels included.
        $head = $row->FeDiscipline
            . ($row->FeFormat !== '' ? ' - ' . $row->FeFormat : '')
            . ($row->FeDuels ? ' - Duels' : '');
        $validePara = !empty($row->FeValidePara) || !empty($_POST['sfa_vp']);
        $prop = sfa_propose($head, $head, $row->FeChampionship, $row->FeName, $validePara);

        // Already created on this server: said at once, before the form is filled in for nothing.
        $exists = null;
        $q = safe_r_sql('SELECT ToId, ToName FROM Tournament WHERE ToCode=' . StrSafe_DB($code));
        if ($r = safe_fetch($q)) {
            $exists = ['id' => (int) $r->ToId, 'name' => $r->ToName];
        }

        $fromD = sfa_ymd($row->FeDateFrom);
        $toD   = sfa_ymd($row->FeDateTo ?: $row->FeDateFrom);
        $city  = preg_match(SFA_VENUE_UNKNOWN, trim($row->FeCity)) ? '' : $row->FeCity;

        sfa_json([
            'ok'       => true,
            'exists'   => $exists,
            'proposal' => $prop,
            'event'    => [
                'discipline'  => $head,
                'type'        => $row->FeChampionship,
                'duels'       => $row->FeDuels === null ? null : (bool) $row->FeDuels,   // null: not said
                'distinction' => $row->FeDistinction,
            ],
            'venue'    => [
                'text' => sfa_event_venue_text($row),
                'lat'  => $row->FeLatitude !== null ? (float) $row->FeLatitude : null,
                'lon'  => $row->FeLongitude !== null ? (float) $row->FeLongitude : null,
                'msg'  => $venueMsg,
            ],
            'prefill'  => [
                'eprv'     => $id,
                'code'     => $code,
                'codeWarn' => $codeWarn,
                'name'     => $row->FeName,
                'commitee' => $row->FeOrgCode,
                'comdescr' => $row->FeOrgName,
                'where'    => $city,
                'country'  => 'FRA',
                'fromY'    => $fromD['y'], 'fromM' => $fromD['m'], 'fromD' => $fromD['d'],
                'toY'      => $toD['y'],   'toM'   => $toD['m'],   'toD'   => $toD['d'],
                'timezone' => sfa_timezone($row->FeDateFrom ?: date('Y-m-d')),
            ],
        ]);
        break;

    default:
        http_response_code(400);
        sfa_json(['ok' => false, 'msg' => sfa_text('ErrAction')]);
}
