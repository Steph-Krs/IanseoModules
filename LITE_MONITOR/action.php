<?php
/**
 * JSON endpoint of the field monitor.
 *
 * what=grids:   POST, progress of the rows asked for: sel = JSON {key: {d:
 *               distance}}, keys of the core's session list. With list=1, also
 *               that list (the rows of the controller) and the rows active now;
 *               with auto=1 and no sel, the progress of those. Also brings the
 *               module's arrival log up to date.
 * what=end:     arrows of one end of one target (ses, dist, target, end), the
 *               values its target faces accept, and what may replace a correction.
 * what=edited:  POST, after the core's Qualification/UpdateArrow.php wrote the
 *               arrows: remember what the end holds now, to show later whether
 *               a device replaced the correction.
 * what=locks:   session keys locked right now in the core, checked by the
 *               browser before it toggles one through Api/ISK-NG/Sessions-Toggle.php
 *               (a toggle: sent on a stale display, it would do the opposite).
 * what=valid:   POST, validate (on=1) or unvalidate (on=0) the qualification
 *               scorecards of archers (ids, dist): the per-archer lock.
 * what=qr:      QR code of a qualification target for a session and a distance
 *               (ses, dist, target), as the core prints it for ISK Lite.
 */
define('HTDOCS', dirname(__DIR__, 3));
define('LMO_JSON', true);
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/qr.php';

// The answer reads the session no more: release its lock, the monitor is polled
// by several screens and must not hold the other pages of the same browser.
session_write_close();

$now = time();
$what = (string)($_REQUEST['what'] ?? '');

if ($what === 'grids') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        JsonOut(['error' => 1, 'msg' => 'POST only']);
    }
    // The list of sessions costs more than the rest of the answer (30-45 ms):
    // the page asks for it only now and then (list=1), not at every refresh.
    $seq = !empty($_POST['list']) ? lmo_sequences($LMO_TOUR, $now) : null;
    $sel = json_decode((string)($_POST['sel'] ?? ''), true);
    // First visit in a browser tab: the rows active now.
    if (!$sel && $seq && !empty($_POST['auto'])) $sel = array_fill_keys($seq['auto'], ['d' => 0]);
    $devices = lmo_devices($LMO_TOUR, $now);
    $grids = [];
    foreach (is_array($sel) ? $sel : [] as $key => $opt) {
        $k = lmo_key((string)$key);
        if (!$k || count($grids) >= 12) continue;
        $grids[$key] = $k['kind'] === 'M'
            ? lmo_grid_m($LMO_TOUR, $k['slot'], $devices, $now, $k['only'])
            : lmo_grid_q($LMO_TOUR, $k['ses'], intval(is_array($opt) ? ($opt['d'] ?? 0) : 0), $devices, $now);
    }
    JsonOut([
        'error'   => 0,
        'groups'  => $seq ? $seq['groups'] : null,
        'auto'    => $seq ? $seq['auto'] : null,
        'grids'   => (object)$grids,
        'devices' => $devices,
        'canLock' => hasFullACL(AclISKServer, 'iskManagement', AclReadWrite) ? 1 : 0,
        'canEdit' => hasFullACL(AclQualification, '', AclReadWrite) && !IsBlocked(BIT_BLOCK_QUAL) ? 1 : 0,
        'canQr'   => lmo_qr_allowed() ? 1 : 0,
    ]);
}

if ($what === 'locks') {
    JsonOut(['error' => 0, 'locked' => array_keys(lmo_locked_keys($LMO_TOUR))]);
}

if ($what === 'valid') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hasFullACL(AclQualification, '', AclReadWrite) || IsBlocked(BIT_BLOCK_QUAL)) {
        JsonOut(['error' => 1, 'msg' => 'Not allowed']);
    }
    $state = lmo_validate($LMO_TOUR, explode(',', (string)($_POST['ids'] ?? '')), intval($_POST['dist'] ?? 0),
        !empty($_POST['on']));
    JsonOut(['error' => $state ? 0 : 1, 'msg' => $state ? '' : 'Unknown archer', 'state' => $state]);
}

if ($what === 'end') {
    JsonOut(['error' => 0] + lmo_end_detail($LMO_TOUR, intval($_GET['ses'] ?? 0), intval($_GET['dist'] ?? 0),
        intval($_GET['target'] ?? 0), intval($_GET['end'] ?? 0), $now));
}

if ($what === 'edited') {
    // Called once the core's own scoring endpoint has written the arrows.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hasFullACL(AclQualification, '', AclReadWrite)) {
        JsonOut(['error' => 1, 'msg' => 'Not allowed']);
    }
    $ok = lmo_record_edit($LMO_TOUR, intval($_POST['entry'] ?? 0), intval($_POST['dist'] ?? 0), intval($_POST['end'] ?? 0), $now);
    JsonOut(['error' => $ok ? 0 : 1, 'msg' => $ok ? '' : 'Unknown archer']);
}

if ($what === 'qr') {
    if (!lmo_qr_allowed()) {
        JsonOut(['error' => 1, 'msg' => 'Not allowed']);
    }
    $qr = lmo_qr($LMO_TOUR, intval($_GET['ses'] ?? 0), intval($_GET['dist'] ?? 0), intval($_GET['target'] ?? 0));
    JsonOut($qr ? ['error' => 0] + $qr : ['error' => 1, 'msg' => 'Unknown target']);
}

JsonOut(['error' => 1, 'msg' => 'Unknown request']);
