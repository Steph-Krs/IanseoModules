<?php
/**
 * lib/targets.php — target assignment and check of the federation rules.
 *
 * The planner itself is pure (lib/placement.php, rules in REGLES_PLACEMENT.md); this file reads
 * a departure from ianseo for it and writes its result. The targets of a departure come from its
 * Session row (SesFirstTarget, SesTar4Session, SesAth4Target), never from
 * createAvailableTargetSQL(): a filter on that derived table turns quadratic under MySQL 8
 * (derived_condition_pushdown). The AvailableTarget table is dead (its INSERT is commented out
 * in Fun_ManSessions.inc.php): never rely on it.
 *
 * ⚠️ Qualifications has no competition column: every read and every write goes through a join
 * on Entries (EnTournament).
 */

if (defined('BK_TARGETS_LOADED')) return;
define('BK_TARGETS_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/registration.php';
require_once __DIR__ . '/caps.php';
require_once __DIR__ . '/placement.php';
require_once __DIR__ . '/orgwishes.php';

/** ianseo format of QuTargetNo: departure + target on 3 digits + letter → 1004A. */
function bk_target_no($session, $target, $letter)
{
    // bytes: target letters and numbers are ASCII
    return intval($session) . str_pad(intval($target), 3, '0', STR_PAD_LEFT) . strtoupper($letter);
}

/** Archers of a departure, with their club and their place if already assigned. */
function bk_session_archers($tourId, $sessionOrder)
{
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, EnDivision, EnClass,
                EnCountry, EnTargetFace, EnWChair, CoCode, CoName,
                QuTarget, QuLetter, BrRequest, BrEnId AS BrRow, BrValidated
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT  JOIN Countries ON CoId = EnCountry
        LEFT  JOIN BookingRegistrations ON BrEnId = EnId
        WHERE EnTournament = $tourId AND EnAthlete = 1
          AND QuSession = " . intval($sessionOrder) . "
        ORDER BY CoCode, EnFirstName, EnName");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** Same, with the structured wishes and the origin of the registration. */
function bk_session_archers_full($tourId, $sessionOrder)
{
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, EnDivision, EnClass,
                EnCountry, EnTargetFace, EnWChair, EnDoubleSpace, CoCode, CoName,
                QuTarget, QuLetter,
                BrEnId, BrByRole, BrRequest, BrWantLetter, BrWantWith, BrValidated, UNIX_TIMESTAMP(BrCreated) AS BrSince,
                BoTargetNo
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT  JOIN Countries ON CoId = EnCountry
        LEFT  JOIN BookingRegistrations ON BrEnId = EnId
        LEFT  JOIN BookingAutoPlaces ON BoEnId = EnId
        WHERE EnTournament = $tourId AND EnAthlete = 1
          AND QuSession = " . intval($sessionOrder) . "
        ORDER BY CoCode, EnFirstName, EnName");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * What the planner (lib/placement.php) needs of a departure, read from ianseo: discipline,
 * rhythm, targets, field settings, order of the placement, archers already placed (they never
 * move) and archers to place, with their distances series by series, their face (family at each
 * distance, size, TfId), their category (bow, age, sex), their club and their wishes.
 *
 * $replan: the departure as the automatic re-planning sees it (bk_replan_session) — every archer
 * is to place even when they hold a target, except, on a departure where the organiser LOCKED their
 * placements (BcLockManual), the archers they placed by hand (bk_place_manual): those stay fixed.
 * A registration still waiting for validation is left out (its target is freed: 'drop').
 * $replan === 'all': the same for the final composition (lib/compose.php), except that a
 * registration still waiting for validation that holds a target stays fixed.
 *
 * Returns null when the departure does not exist, else
 * ['in' => planner input, 'rows' => [EnId => row], 'type' => ToType, 'disc' => discipline,
 *  'nDist' => int, 'classes' => [ClId => ['age', 'sex']], 'locked' => bool,
 *  'cur' => [EnId => ['t', 'l']] where the archers to place stand now, 'drop' => [EnId…],
 *  'dup' => [EnId…] archers to place again because another one holds their place].
 */
function bk_plan_read($tourId, $sessionOrder, $cfg = null, $replan = false)
{
    $tourId = intval($tourId);
    $sessionOrder = intval($sessionOrder);
    $tr = safe_fetch(safe_r_sql("SELECT ToType, ToTypeName, ToTypeSubRule, ToNumDist FROM Tournament WHERE ToId = $tourId"));
    $ses = safe_fetch(safe_r_sql("SELECT SesFirstTarget, SesTar4Session, SesAth4Target FROM Session
        WHERE SesTournament = $tourId AND SesOrder = $sessionOrder AND SesType = 'Q'"));
    if (!$tr || !$ses) return null;
    if ($cfg === null) $cfg = bk_comp_config($tourId);
    $type = $tr->ToType;
    $disc = bk_comp_discipline($type, $tr->ToTypeSubRule, $tr->ToTypeName)['key'];
    $nDist = max(1, intval($tr->ToNumDist));
    $order = bk_place_order($tourId, $cfg, $sessionOrder);

    $caps = array();
    foreach (bk_caps_get($tourId, $sessionOrder) as $t => $c) $caps[$t] = array('min' => $c['min'], 'max' => $c['max'], 'faces' => $c['f']);

    // Age and sex of each class: a class without an age range (discovery: 1 to 127) has no age.
    $classes = array();
    $rs = safe_r_sql("SELECT ClId, ClSex, ClAgeFrom, ClAgeTo FROM Classes WHERE ClTournament = $tourId");
    while ($r = safe_fetch($rs)) {
        $classes[(string) $r->ClId] = array(
            'age' => (intval($r->ClAgeFrom) <= 1 && intval($r->ClAgeTo) >= 99) ? null : intval($r->ClAgeFrom),
            'sex' => intval($r->ClSex));
    }

    $targets = array();
    for ($t = intval($ses->SesFirstTarget); $t < intval($ses->SesFirstTarget) + intval($ses->SesTar4Session); $t++) $targets[] = $t;

    $in = array('disc' => $disc, 'rhythm' => max(1, intval($ses->SesAth4Target)), 'targets' => $targets,
                'reverse' => $order['reverse'],
                'maxPerClub' => max(1, intval($cfg->BcMaxPerClubPerTarget ?? 2)),
                'minTargets' => max(0, intval($cfg->BcMinTargetsPerSession ?? 6)),
                'caps' => $caps, 'order' => $order['crit'], 'bows' => array_flip(array_keys($order['bows'])),
                'fixed' => array(), 'archers' => array());
    $rows = array();
    $cur = array();
    $drop = array();
    $locked = in_array($sessionOrder, bk_place_locked($cfg), true);
    $use = bk_place_wishes($cfg, $sessionOrder);   // a wish not taken into account is not read at all
    $byLicence = array();
    $archers = bk_session_archers_full($tourId, $sessionOrder);
    foreach ($archers as $a) $byLicence[bk_clean_licence($a->EnCode)] = intval($a->EnId);
    // Two archers on one place (written by hand, or by two placements at the same moment): one keeps
    // it, the one the organiser put there before any other, and the other is to place again.
    $holder = array();
    foreach ($archers as $a) {
        if (intval($a->QuTarget) <= 0) continue;
        $no = bk_target_no($sessionOrder, $a->QuTarget, $a->QuLetter);
        if (!isset($holder[$no]) || (bk_place_manual($a, $sessionOrder) && !bk_place_manual($holder[$no], $sessionOrder))) $holder[$no] = $a;
    }
    $dup = array();
    $orgWishes = null;   // read only when an organiser's entry is to place
    foreach ($archers as $a) {
        $id = intval($a->EnId);
        $rows[$id] = $a;
        $dist = bk_plan_series($tourId, $type, $a->EnDivision, $a->EnClass, $nDist);
        $face = bk_caps_face_profile($tourId, $disc, $a->EnTargetFace, max(1, count($dist)));
        $cl = $classes[(string) $a->EnClass] ?? array('age' => null, 'sex' => null);
        $one = array('id' => $id, 'dist' => $dist, 'fam' => $face['fams'], 'fsize' => $face['fsize'], 'phys' => $face['phys'],
                     'face' => intval($a->EnTargetFace), 'club' => (string) ($a->CoCode ?: '?'),
                     // Wheelchair or bow stand, ianseo's own fields (EnDoubleSpace: ticked by the
                     // organiser in the participants): two places on the target (B.1.2).
                     'wheelchair' => intval($a->EnWChair ?? 0) > 0 || intval($a->EnDoubleSpace ?? 0) > 0,
                     'div' => (string) $a->EnDivision, 'cls' => (string) $a->EnClass, 'age' => $cl['age'], 'sex' => $cl['sex']);
        $pending = !empty($a->BrEnId) && intval($a->BrValidated) === 0;
        $placed = intval($a->QuTarget) > 0;
        $manual = $locked && bk_place_manual($a, $sessionOrder);
        if ($placed && $holder[bk_target_no($sessionOrder, $a->QuTarget, $a->QuLetter)] !== $a
            && !(($locked || !$replan) && bk_place_manual($a, $sessionOrder))) {
            $placed = false;
            $dup[] = $id;
        }
        if ($replan === 'all') $held = $placed && ($pending || $manual);
        elseif ($replan)       $held = $placed && $manual;
        else                   $held = $placed;
        // bytes: target letters are ASCII
        $here = array('t' => intval($a->QuTarget), 'l' => strtoupper((string) $a->QuLetter));
        if ($held) {
            $in['fixed'][] = $one + $here;
            continue;
        }
        // Online registration not validated yet (manual mode) → not placed.
        if ($pending) {
            if ($placed) $drop[] = $id;
            continue;
        }
        if ($placed) $cur[$id] = $here;
        if (empty($a->BrEnId) && ($use['with'] || $use['letter'])) {
            if ($orgWishes === null) $orgWishes = bk_org_wishes($tourId);
            $a->BrWantLetter = $orgWishes[$id]['letter'] ?? '';
            $a->BrWantWith = $orgWishes[$id]['with'] ?? '';
        }
        $want = $use['with'] ? bk_clean_licence($a->BrWantWith ?? '') : '';
        $one['with'] = ($want !== '' && isset($byLicence[$want]) && $byLicence[$want] !== $id) ? $byLicence[$want] : null;
        // bytes: target letters are ASCII
        $one['letter'] = $use['letter'] ? strtoupper(trim((string) ($a->BrWantLetter ?? ''))) : '';
        // Seniority of the wishes: those the organiser chose for their own entries first, then the
        // oldest registration.
        $one['since'] = empty($a->BrEnId) || $a->BrByRole === 'IMPORT' ? 0 : (intval($a->BrSince ?? 0) ?: PHP_INT_MAX);
        $in['archers'][] = $one;
    }
    return array('in' => $in, 'rows' => $rows, 'type' => $type, 'disc' => $disc, 'nDist' => $nDist, 'classes' => $classes,
                 'locked' => $locked, 'cur' => $cur, 'drop' => $drop, 'dup' => $dup);
}

/**
 * Did the organiser place this archer (a row of bk_session_archers_full) by hand? The module
 * notes the place it gives (BookingAutoPlaces): an archer standing elsewhere was moved by hand. An
 * archer the module never placed: an online registration counts as the module's, an organiser's
 * entry (or one taken over from an import) as placed by hand. Moved by the module since, an
 * organiser's entry is the module's like any other, until the organiser moves it again.
 */
function bk_place_manual($a, $sessionOrder)
{
    if (intval($a->QuTarget) <= 0) return false;
    if ((string) ($a->BoTargetNo ?? '') !== '') return (string) $a->BoTargetNo !== bk_target_no($sessionOrder, $a->QuTarget, $a->QuLetter);
    return empty($a->BrEnId) || (string) ($a->BrByRole ?? '') === 'IMPORT';
}

/** Archers placed by hand per departure (bk_place_manual): [SesOrder => n]. */
function bk_place_manual_counts($tourId)
{
    $tourId = intval($tourId);
    $out = array();
    $rs = safe_r_sql("SELECT QuSession, COUNT(*) AS n FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT  JOIN BookingRegistrations ON BrEnId = EnId
        LEFT  JOIN BookingAutoPlaces ON BoEnId = EnId
        WHERE EnTournament = $tourId AND EnAthlete = 1 AND QuSession > 0 AND QuTarget > 0
          AND IF(BoEnId IS NULL OR BoTargetNo = '', BrEnId IS NULL OR BrByRole = 'IMPORT',
                 BoTargetNo <> CONCAT(QuSession, LPAD(QuTarget, 3, '0'), UPPER(QuLetter)) " . bk_coll() . ")
        GROUP BY QuSession", false, true);
    if ($rs) while ($r = safe_fetch($rs)) $out[intval($r->QuSession)] = intval($r->n);
    return $out;
}

/**
 * Writes the places of a departure the module decided: $places [EnId => ['t', 'l']] for the
 * archers $ids, from where they stand ($cur); an archer of $ids absent from $places loses their
 * target. Only the rows that change are written, and the module notes each place it gives, and
 * that of each online registration it leaves in place (BookingAutoPlaces). Returns the number of archers moved.
 */
function bk_place_write($tourId, $sessionOrder, $ids, $places, $cur = array())
{
    $tourId = intval($tourId);
    $sessionOrder = intval($sessionOrder);
    $n = 0;
    $noted = array();
    $gone = array();
    $kept = array();
    foreach ($ids as $id) {
        $id = intval($id);
        $p = $places[$id] ?? null;
        $c = $cur[$id] ?? null;
        if ($p === null && $c === null) continue;
        if ($p !== null && $c !== null && intval($p['t']) === intval($c['t']) && (string) $p['l'] === (string) $c['l']) {
            $kept[] = $id;
            continue;
        }
        $no = $p === null ? '' : bk_target_no($sessionOrder, $p['t'], $p['l']);
        // Redundant safeguard: the UPDATE aims at one EnId AND checks the competition again —
        // Qualifications alone would spill over the whole database.
        safe_w_sql("UPDATE Qualifications
            INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
            SET QuTarget = " . ($p === null ? 0 : intval($p['t'])) . ",
                QuLetter = " . StrSafe_DB($p === null ? '' : $p['l']) . ",
                QuTargetNo = " . StrSafe_DB($no) . ",
                QuTimestamp = QuTimestamp
            WHERE QuSession = $sessionOrder AND QuId = $id");
        if ($p === null) $gone[] = $id;
        else $noted[] = "($id, $tourId, " . StrSafe_DB($no) . ")";
        $n++;
    }
    if ($noted) safe_w_sql("REPLACE INTO BookingAutoPlaces (BoEnId, BoTournament, BoTargetNo) VALUES " . implode(',', $noted));
    // An online registration left in place is noted once, so that a later hand move shows. An
    // existing note is kept (the organiser moved this archer, the module did not), and an
    // organiser's entry gets none: it stays theirs until the module moves it.
    if ($kept) safe_w_sql("INSERT IGNORE INTO BookingAutoPlaces (BoEnId, BoTournament, BoTargetNo)
        SELECT BrEnId, $tourId, CONCAT(QuSession, LPAD(QuTarget, 3, '0'), UPPER(QuLetter))
        FROM BookingRegistrations
        INNER JOIN Qualifications ON QuId = BrEnId
        WHERE BrTournament = $tourId AND BrByRole <> 'IMPORT' AND QuSession = $sessionOrder AND QuTarget > 0
          AND BrEnId IN (" . implode(',', $kept) . ")");
    if ($gone) safe_w_sql("DELETE FROM BookingAutoPlaces WHERE BoTournament = $tourId AND BoEnId IN (" . implode(',', $gone) . ")");
    if ($n) bk_attention_dirty($tourId);
    return $n;
}

/**
 * Distances of a category, series by series, in metres (TournamentDistances: Td<n> / TdDist<n>,
 * the most specific TdClasses). A series without a distance ("-") is left out.
 */
function bk_plan_series($tourId, $type, $division, $class, $nDist)
{
    static $cache = array();
    $k = intval($tourId) . '|' . $type . '|' . $division . '|' . $class;
    if (isset($cache[$k])) return $cache[$k];
    $d = array();
    if ($r = bk_td_row($tourId, $type, $division, $class)) {
        for ($i = 1; $i <= min(8, max(1, intval($nDist))); $i++) {
            $lab = trim((string) ($r->{'Td' . $i} ?? ''));
            if ($lab === '' || $lab === '-') continue;
            $m = bk_td_metres($lab, $r->{'TdDist' . $i} ?? 0);
            if ($m > 0) $d[] = $m;
        }
    }
    return $cache[$k] = $d;
}

/**
 * Assigns a target to the archers of a departure who have none yet (lib/placement.php, rules in
 * REGLES_PLACEMENT.md).
 *
 * NEVER MOVES an archer already placed: the organiser may have adjusted by hand (or another tool
 * placed them), and a late registration must not reshuffle everyone. Writes QuTarget, QuLetter
 * and QuTargetNo, as the target screens of the core do.
 *
 * Returns ['places'=>N, 'restants'=>M, 'compromis'=>K, 'melanges'=>X, 'fauteuil'=>F,
 * 'incompatibles'=>I, 'voeux'=>W, 'voeuxOk'=>V]: `compromis` counts the archers placed beyond the
 * club quota, `melanges` the targets carrying both 40 and triple faces, `fauteuil` the targets where
 * the place beside a wheelchair archer is taken, `incompatibles` the archers no target of the departure can
 * take (field settings).
 */
function bk_assign_session($tourId, $sessionOrder, $cfg)
{
    $tourId = intval($tourId);
    $zero = array('places' => 0, 'restants' => 0, 'compromis' => 0, 'melanges' => 0, 'fauteuil' => 0,
                  'incompatibles' => 0, 'voeux' => 0, 'voeuxOk' => 0);
    $data = bk_plan_read($tourId, $sessionOrder, $cfg);
    if ($data === null || !$data['in']['archers']) return $zero;

    $res = bk_plan_session($data['in']);
    bk_place_write($tourId, $sessionOrder, array_keys($res['places']), $res['places']);
    return bk_assign_stats($data['in'], $res);
}

/** What bk_assign_session and bk_replan_session return, from a planner result. */
function bk_assign_stats($in, $res)
{
    // Those NO target of the departure can take (field settings), told apart from a lack of room.
    $ctx = bk_plan_ctx($in);
    $incompatibles = 0;
    foreach ($res['unplaced'] as $id) {
        $ok = false;
        foreach ($ctx['targets'] as $t) if (bk_plan_caps_ok($ctx, $t, $ctx['archers'][$id])) { $ok = true; break; }
        if (!$ok) $incompatibles++;
    }

    return array('places' => count($res['places']), 'restants' => count($res['unplaced']),
                 'compromis' => $res['overQuota'], 'melanges' => $res['mixed40tri'], 'fauteuil' => $res['wheelchairFull'],
                 'incompatibles' => $incompatibles,
                 'voeux' => $res['wishes']['asked'], 'voeuxOk' => $res['wishes']['kept']);
}

/**
 * Places STILL available on a departure for a given PROFILE (bow, category, face) — the
 * "specific gauge" of the registration, and the admission check: 0 ⇒ no target can take this
 * archer any more, the registration must be refused.
 *
 * "How many more archers of this profile would the NEXT automatic re-planning still place?"
 * (bk_replan_session moves every online registration) — never the room left around the archers
 * where they stand now. Measured around the current places, an archer of another category on a
 * target shared by two categories looked like a wall, while the next re-planning moves them
 * onto their own targets (bug of AUTH ≤ 1.10.0 seen on a real competition: recurve archers on
 * the barebow/recurve targets made the barebow look full). Returns null when the constraint is
 * unknown (no departure). With MANUAL validation, the pending registrations are not placed yet,
 * hence not counted.
 */
function bk_profile_remaining($tourId, $sessionOrder, $division, $class, $faceId, $wheel = false, $except = 0)
{
    $ctx = bk_profile_ctx($tourId, $sessionOrder, $except);
    return $ctx === null ? null : bk_profile_left($ctx, $division, $class, $faceId, $wheel);
}

/** Above this many archers on a departure (registered + measured), no simulation: the room around the planned places. */
const BK_GAUGE_SIM_MAX = 1500;

/**
 * What bk_profile_remaining needs of a departure, read once: several profiles can then be
 * measured against it (the table of the places left per category). null: no such departure.
 * $except: an EnId left out (a registration being changed: its own place is free for it).
 *
 * The departure twice, as the automatic re-planning reads it (bk_replan_pick): 'in' with every
 * online registration to place (bk_plan_read in replan mode, only the organiser's entries fixed)
 * and 'inKeep' as it stands (the archers placed stay, only those without a target are placed).
 * The re-planning itself is computed on demand (bk_profile_base): a gauge already in the cache
 * costs nothing more than reading the departure.
 */
function bk_profile_ctx($tourId, $sessionOrder, $except = 0)
{
    // Places frozen (bk_places_frozen): the next placement moves nobody, the gauge neither.
    $data = bk_plan_read($tourId, $sessionOrder, null, !bk_places_frozen($tourId, $sessionOrder));
    if ($data === null) return null;
    $data['inKeep'] = bk_plan_read($tourId, $sessionOrder)['in'];
    if ($except) {
        $keep = function ($f) use ($except) { return intval($f['id']) !== intval($except); };
        foreach (array('in', 'inKeep') as $k) {
            $data[$k]['fixed'] = array_values(array_filter($data[$k]['fixed'], $keep));
            $data[$k]['archers'] = array_values(array_filter($data[$k]['archers'], $keep));
        }
    }
    $data['tour'] = intval($tourId);
    $data['session'] = intval($sessionOrder);
    $data['left'] = array();
    $data['hash'] = md5(json_encode(array($data['in'], $data['inKeep'])) . '|' . bk_gauge_code_version());
    return $data;
}

/**
 * The plan the automatic re-planning keeps (bk_replan_session), for every archer of $inAll (the
 * departure as the re-planning reads it): everyone placed again, or the archers kept where they
 * stand ($inKeep: the departure as it stands, only those without a target placed). Each then
 * improved locally (bk_plan_improve: an archer alone or two drawings on a half are fixed by moving
 * the fewest archers), and the better kept by bk_plan_score: archers left out, targets impossible,
 * rules of the regulations, targets used, order of the faces, mixed faces, wishes, then archers moved —
 * a full tie keeps everyone where they stand. Re-planning from scratch around fixed archers spread over the
 * field can fail, or spread the others onto new targets, where the places held were a solution.
 * $cur: [id => ['t', 'l']] where the archers of $inAll stand now (default: read from $inKeep).
 * $quick (the gauge): only the archers left out count, which the improvement never changes (it
 * moves placed archers). The archers kept are planned first: nobody left out there settles it, no
 * new plan is computed. The improvement is only run to break a tie — both plans leave as many
 * out, no more than $most (above it the gauge answers no either way), and only one of them leaves
 * out an archer the gauge adds (an id below 0).
 * Returns [planner result over $inAll, 'all'|'keep'].
 */
function bk_replan_pick($inAll, $inKeep, $cur = null, $quick = false, $most = PHP_INT_MAX)
{
    $ctx = bk_plan_ctx($inAll);
    if ($cur === null) {
        $cur = array();
        foreach ($inKeep['fixed'] as $f) {
            // bytes: target letters are ASCII
            if (isset($ctx['archers'][intval($f['id'])])) $cur[intval($f['id'])] = array('t' => intval($f['t']), 'l' => strtoupper((string) $f['l']));
        }
    }
    $keep = $cur;
    foreach (bk_plan_session($inKeep, $quick)['places'] as $id => $p) if (isset($ctx['archers'][$id])) $keep[$id] = $p;
    if ($quick) {
        $rk = bk_plan_result($ctx, $keep);
        if (!$rk['unplaced']) return array($rk, 'keep');
    }
    $all = bk_plan_session($inAll, $quick)['places'];
    if ($quick) {
        $ra = bk_plan_result($ctx, $all);
        $nk = count($rk['unplaced']);
        $na = count($ra['unplaced']);
        if ($nk !== $na) return $nk < $na ? array($rk, 'keep') : array($ra, 'all');
        $neg = function ($r) { foreach ($r['unplaced'] as $id) if ($id < 0) return true; return false; };
        if ($nk > $most || $neg($rk) === $neg($ra)) return array($rk, 'keep');
    }
    $keep = bk_plan_improve($ctx, $keep, $cur);
    $all = bk_plan_improve($ctx, $all, $cur);
    $sk = bk_plan_score($ctx, $keep, $cur);
    $sa = bk_plan_score($ctx, $all, $cur);
    return bk_plan_vec_cmp($sk, $sa) <= 0 ? array(bk_plan_result($ctx, $keep), 'keep') : array(bk_plan_result($ctx, $all), 'all');
}

/**
 * The re-planning of the departure, once per context: 'base' (planner result of
 * bk_replan_pick), 'plan' + 'occ' (the archers where it leaves them, as obstacles), 'placed' (ids
 * holding a target then) and 'hard' + 'hardOcc' (only the archers no re-planning moves). A caller
 * of bk_profile_left_static may narrow $ctx['plan']['targets'] after this call: the room is
 * counted target by target.
 */
function bk_profile_base(&$ctx)
{
    if (isset($ctx['base'])) return;
    list($ctx['base']) = bk_replan_pick($ctx['in'], $ctx['inKeep']);
    $src = $ctx['in'];
    $fixed = $src['fixed'];
    foreach ($src['archers'] as $a) {
        if (isset($ctx['base']['places'][$a['id']])) $fixed[] = $a + $ctx['base']['places'][$a['id']];
    }
    $ctx['placed'] = array();
    foreach ($fixed as $f) $ctx['placed'][intval($f['id'])] = true;
    $static = $src;
    $static['fixed'] = $fixed;
    $static['archers'] = array();
    // The room a last resort still gives counts (bk_plan_session): the re-planning reaches it.
    $static['loose'] = true;
    $ctx['plan'] = bk_plan_ctx($static);
    $ctx['occ'] = bk_plan_occupants($ctx['plan'], array());
    $hard = $ctx['in'];
    $hard['archers'] = array();
    $hard['loose'] = true;
    $ctx['hard'] = bk_plan_ctx($hard);
    $ctx['hardOcc'] = bk_plan_occupants($ctx['hard'], array());
}

/** An archer of the profile, as the planner reads one (no wish, a club of their own). */
function bk_profile_probe(&$ctx, $division, $class, $faceId, $wheel)
{
    $dist = bk_plan_series($ctx['tour'], $ctx['type'], $division, $class, $ctx['nDist']);
    $face = bk_caps_face_profile($ctx['tour'], $ctx['disc'], $faceId, max(1, count($dist)));
    $cl = $ctx['classes'][(string) $class] ?? array('age' => null, 'sex' => null);
    // A wheelchair archer needs a place with the one beside it free (bk_wheel_pairs).
    return array('id' => -1, 'dist' => $dist, 'fam' => $face['fams'], 'fsize' => $face['fsize'], 'phys' => $face['phys'],
                 'face' => intval($faceId), 'club' => '~', 'wheelchair' => (bool) $wheel,
                 'div' => (string) $division, 'cls' => (string) $class, 'age' => $cl['age'], 'sex' => $cl['sex']);
}

/**
 * Room for archer $a on the targets of $pctx around $occ, archer by archer (bk_plan_room).
 * ⚠️ PLACES, not targets: an outdoor full face (122) is SHARED by up to SesAth4Target archers,
 * so each target is filled archer by archer. Empty targets with the same settings take the same
 * number: measured once (a departure of 9 999 targets stays cheap).
 */
function bk_profile_room_sum($pctx, $occ, $a)
{
    $n = 0;
    $empty = array();
    foreach ($pctx['targets'] as $t) {
        if (!empty($occ[$t])) { $n += bk_plan_room($pctx, $occ, $t, $a); continue; }
        $sig = json_encode($pctx['caps'][$t] ?? null);
        if (!isset($empty[$sig])) $empty[$sig] = bk_plan_room($pctx, $occ, $t, $a);
        $n += $empty[$sig];
    }
    return $n;
}

/**
 * Room around the planned places only, no re-planning simulated, on $ctx['plan']['targets'] —
 * which the caller may narrow (club quota of an archer coming back, lib/clubmoves.php).
 */
function bk_profile_left_static(&$ctx, $division, $class, $faceId, $wheel = false)
{
    bk_profile_base($ctx);
    return bk_profile_room_sum($ctx['plan'], $ctx['occ'], bk_profile_probe($ctx, $division, $class, $faceId, $wheel));
}

/**
 * Places of a departure (bk_profile_ctx) still open to one profile — see bk_profile_remaining.
 *
 * The largest k such that the re-planning with k more archers of the profile places all of them
 * without leaving out anyone it placed before. Bounds: from below, the room around the planned
 * places (the plan plus those archers is one solution); from above, the room around the
 * organiser's entries alone, less the online archers of the same distances and face (they take
 * seats this profile could use). Then a binary search, each step one re-planning (8 ms for 90
 * archers, 55 ms for 430). Profiles of one bow at the same distances and face share a key: the
 * class only orders the archers. Kept per request ($ctx['left']) and, between requests, in a file
 * of the system's temporary folder keyed by the departure's state (bk_gauge_cache): recomputed
 * only when a registration, a placement, the field plan or the code changes — and then searched
 * from the value of the former state (bk_gauge_hint).
 */
function bk_profile_left(&$ctx, $division, $class, $faceId, $wheel = false)
{
    $a = bk_profile_probe($ctx, $division, $class, $faceId, $wheel);
    $key = md5($division . '#' . implode('-', $a['dist']) . '#' . intval($faceId) . '#' . ($wheel ? 'w' : ''));
    if (isset($ctx['left'][$key])) return $ctx['left'][$key];
    $cached = bk_gauge_cache($ctx, $key);
    if ($cached !== null) return $ctx['left'][$key] = $cached;

    bk_profile_base($ctx);
    $low = bk_profile_room_sum($ctx['plan'], $ctx['occ'], $a);
    $high = bk_profile_room_sum($ctx['hard'], $ctx['hardOcc'], $a);
    $an = bk_plan_norm($a);
    foreach ($ctx['in']['archers'] as $o) {
        $o = bk_plan_norm($o);
        if ($o['dk'] === $an['dk'] && $o['face'] === $an['face'] && isset($ctx['placed'][$o['id']])) $high--;
    }
    $high = max($high, $low);
    $n = $low;
    if (count($ctx['in']['archers']) + $high <= BK_GAUGE_SIM_MAX) {
        $baseOut = count($ctx['base']['unplaced']);
        // Seats no fixed archer holds: more archers than that cannot all be placed, whatever the
        // room of an empty departure says.
        $seats = 0;
        foreach ($ctx['hard']['targets'] as $t) {
            foreach ($ctx['hard']['letters'] as $l) if (!isset($ctx['hardOcc'][$t][$l])) $seats++;
        }
        $high = max($low, min($high, $seats - count($ctx['in']['archers']) + $baseOut));
        // Each k is simulated once per gauge (the searches below may come back to one).
        $tried = array();
        $fits = function ($k) use (&$tried, &$fitsK) {
            if ($k <= 0) return true;
            if (isset($tried[$k])) return $tried[$k];
            return $tried[$k] = $fitsK($k);
        };
        $fitsK = function ($k) use ($ctx, $a, $baseOut) {
            $in = $ctx['in'];
            $keep = $ctx['inKeep'];
            for ($i = 1; $i <= $k; $i++) {
                $in['archers'][] = $keep['archers'][] = array('id' => -$i, 'club' => '~' . $i) + $a;
            }
            list($res) = bk_replan_pick($in, $keep, null, true, $baseOut);
            foreach ($res['unplaced'] as $id) if ($id < 0) return false;
            return count($res['unplaced']) <= $baseOut;
        };
        // Every number given is one the re-planning reaches: the planner starts from scratch and,
        // near a full departure, does not always find the solution the planned places prove
        // (the lower bound is then checked too, like any other).
        // A k that fits is cheap to answer (the archers kept, the new ones around them), one that
        // does not costs a whole new plan; and the answer is mostly close to the lower bound. So
        // go up from it (+1, +2, +4…) until a k fails, then halve the gap. When the departure
        // has changed since the gauge was last computed (a registration, a placement), the
        // answer is mostly the previous one or one less: the search starts there instead
        // (bk_gauge_hint), from above or below — two re-plannings instead of six or seven.
        $hint = bk_gauge_hint($ctx, $key);
        $start = $hint === null ? $low : max(0, min($high, $hint));
        $up = function ($lo, $hi) use ($fits) {
            for ($step = 1; $lo < $hi; $step *= 2) {
                $next = min($hi, $lo + $step);
                if ($fits($next)) $lo = $next; else $hi = $next - 1;
                if ($hi < $next) break;
            }
            return array($lo, $hi);
        };
        if ($fits($start)) {
            list($lo, $hi) = $up($start, $high);
        } elseif ($hint === null) {
            $lo = 0;
            $hi = $low - 1;
        } elseif ($start > 1 && $fits($start - 1)) {
            $lo = $hi = $start - 1;
        } else {
            // Gone down by more than one (several registrations since): every k that fails costs a
            // whole plan, so search up from the lower bound again, below what failed.
            $hi = max(0, $start - 2);
            $from = min($low, $hi);
            // From 0 as well (nothing free around the planned places): the re-planning may still
            // find some, and a 0 given without a try would close the departure to the profile.
            if ($fits($from)) list($lo, $hi) = $up($from, $hi);
            else { $lo = 0; $hi = $from - 1; }
        }
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi + 1, 2);
            if ($fits($mid)) $lo = $mid; else $hi = $mid - 1;
        }
        $n = $lo;
        // The admission check: one more archer of the profile must be placed by the re-planning.
        if ($n > 1 && !$fits(1)) $n = 0;
    }
    bk_gauge_cache($ctx, $key, $n);
    return $ctx['left'][$key] = $n;
}

/**
 * Does no target of the departure take this profile (distances, faces allowed: the organiser's
 * field settings)? "Full" is something else: a place may be freed, while here only another face, or
 * another departure, will do. $ctx: bk_profile_ctx().
 */
function bk_profile_never($ctx, $division, $class, $faceId)
{
    $a = bk_profile_probe($ctx, $division, $class, $faceId, false);
    foreach ($ctx['in']['targets'] as $t) if (bk_plan_caps_ok($ctx['in'], $t, $a)) return false;
    return (bool) $ctx['in']['targets'];
}

/**
 * Places of a departure (bk_profile_ctx) still open to SEVERAL profiles of one bow taken together
 * — the classes of an event. Two measures, the larger kept: target by target the best of them
 * around the planned places, summed (classes on different faces each count their own targets),
 * and the best gauge of a single profile (bk_profile_left: archers moved by the re-planning).
 * They share the targets, so the numbers of each profile do not add up. $profiles: [[class, face TfId]…].
 * $cacheOnly: null when the value is not known yet, instead of computing it (the invitation shows
 * the page first and asks for what is missing afterwards).
 */
function bk_profile_left_multi(&$ctx, $division, $profiles, $cacheOnly = false)
{
    $as = array();
    foreach ($profiles as $p) {
        $a = bk_profile_probe($ctx, $division, $p[0], $p[1], false);
        $as[implode('-', $a['dist']) . '#' . intval($p[1])] = array($a, $p);
    }
    $key = md5('multi#' . $division . '#' . implode(',', array_keys($as)));
    if (isset($ctx['left'][$key])) return $ctx['left'][$key];
    // Kept between requests like the single gauges: otherwise the re-planning (bk_profile_base)
    // runs again at every display.
    $cached = bk_gauge_cache($ctx, $key);
    if ($cached !== null) return $ctx['left'][$key] = $cached;
    if ($cacheOnly) return null;
    bk_profile_base($ctx);
    $n = 0;
    $empty = array();
    foreach ($ctx['plan']['targets'] as $t) {
        $busy = !empty($ctx['occ'][$t]);
        $sig = $busy ? null : json_encode($ctx['plan']['caps'][$t] ?? null);
        if (!$busy && isset($empty[$sig])) { $n += $empty[$sig]; continue; }
        $best = 0;
        foreach ($as as $x) $best = max($best, bk_plan_room($ctx['plan'], $ctx['occ'], $t, $x[0]));
        if (!$busy) $empty[$sig] = $best;
        $n += $best;
    }
    foreach ($as as $x) $n = max($n, bk_profile_left($ctx, $division, $x[1][0], $x[1][1]));
    bk_gauge_cache($ctx, $key, $n);
    return $ctx['left'][$key] = $n;
}

/** What changes the gauges besides the departure itself: the planner and this file. */
function bk_gauge_code_version()
{
    static $v = null;
    if ($v === null) {
        $v = @filemtime(__DIR__ . '/placement.php') . '.' . @filemtime(__DIR__ . '/cohabitation.php') . '.' . @filemtime(__FILE__);
    }
    return $v;
}

/**
 * Gauges of a departure kept between requests: one JSON file per departure in the system's
 * temporary folder (never in the module: Apache would serve it; never in the database: public
 * pages read the gauge), valid while the departure's state ($ctx['hash']) stays the same. Read
 * with $set null (null when absent), written otherwise. Unreadable or not writable: everything
 * still works, only slower. When the state changes, the values of the former state are kept
 * apart ('p'): they are where the next search starts (bk_gauge_hint), never an answer.
 */
function bk_gauge_cache(&$ctx, $key, $set = null)
{
    $file = bk_gauge_file($ctx);
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) $data = array();
    if (($data['h'] ?? '') !== $ctx['hash']) {
        if ($set === null) return null;
        $data = array('h' => $ctx['hash'], 'l' => array(), 'p' => bk_gauge_previous($data));
    }
    if ($set === null) return isset($data['l'][$key]) ? intval($data['l'][$key]) : null;
    $data['l'][$key] = intval($set);
    @file_put_contents($file, json_encode($data), LOCK_EX);
    return $set;
}

/** The file of bk_gauge_cache. */
function bk_gauge_file($ctx)
{
    global $CFG;
    // bytes: a hexadecimal digest is ASCII
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ianseo-gauge-'
        . substr(md5(__DIR__ . '|' . ($CFG->DB_NAME ?? '')), 0, 12) . '-' . $ctx['tour'] . '-' . $ctx['session'] . '.json';
}

/** Every value of a cache file known before its current state, the latest kept. */
function bk_gauge_previous($data)
{
    return array_replace((array) ($data['p'] ?? array()), (array) ($data['l'] ?? array()));
}

/**
 * Where the search of a gauge starts (bk_profile_left): its last value computed on an earlier
 * state of the departure, or null (never computed: the search starts from the lower bound).
 */
function bk_gauge_hint($ctx, $key)
{
    $raw = @file_get_contents(bk_gauge_file($ctx));
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) return null;
    $prev = ($data['h'] ?? '') === $ctx['hash'] ? (array) ($data['p'] ?? array()) : bk_gauge_previous($data);
    return isset($prev[$key]) ? intval($prev[$key]) : null;
}

/**
 * Plans a departure again to best meet the rules and the archers' wishes, then places everyone.
 *
 * Called after each registration: a "with someone" wish cannot be met by placing people one by
 * one in order of arrival — the cards must be reshuffled.
 *
 * Every archer may move (user's rule, 2026-12-19), except on a departure where the organiser
 * locked their own placements (BcLockManual): there, the archers they entered or moved by hand
 * keep their target and the others are placed around them (bk_plan_read). After a registration
 * ($all false), the plan of the archers kept where they stand competes with a new plan
 * (bk_replan_pick); the organiser's "Reassign" buttons ($all true) take the new plan. Only the
 * archers whose place changes are written.
 *
 * Once the places are frozen (bk_places_frozen: score sheets printed, or arrows already scored),
 * nobody moves any more but by the organiser's own buttons: the archers without a target take a
 * free place around the others.
 *
 * Read, planned and written under the competition's lock (bk_reg_lock, re-entrant): two of them
 * at the same moment would give one place twice.
 */
function bk_replan_session($tourId, $sessionOrder, $cfg, $all = false)
{
    $lock = bk_reg_lock($tourId);
    try {
        if (!$all && bk_places_frozen($tourId, $sessionOrder)) return bk_assign_session($tourId, $sessionOrder, $cfg);
        return bk_replan_session_run($tourId, $sessionOrder, $cfg, $all);
    } finally {
        if ($lock) bk_reg_unlock($tourId);
    }
}

/**
 * Do the places of a departure stand as they are? From an hour before it starts (the eve at 23:59
 * without a time: bk_session_limit_at — the score sheets are printed, the phones know the targets),
 * and as soon as a score is typed: an archer moved then would leave their arrows to another one.
 */
function bk_places_frozen($tourId, $sessionOrder)
{
    $tourId = intval($tourId);
    $limit = bk_session_limit_at($tourId, $sessionOrder);
    if ($limit !== '' && bk_comp_now($tourId) >= $limit) return true;
    return (bool) safe_fetch(safe_r_sql("SELECT QuId FROM Qualifications
        INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
        WHERE QuSession = " . intval($sessionOrder) . " AND (QuScore > 0 OR QuHits > 0) LIMIT 1"));
}

/** The re-planning itself (bk_replan_session). */
function bk_replan_session_run($tourId, $sessionOrder, $cfg, $all)
{
    $tourId = intval($tourId);
    $zero = array('places' => 0, 'restants' => 0, 'compromis' => 0, 'melanges' => 0, 'fauteuil' => 0,
                  'incompatibles' => 0, 'voeux' => 0, 'voeuxOk' => 0);
    $full = bk_plan_read($tourId, $sessionOrder, $cfg, true);
    if ($full === null) return $zero;
    $ctx = bk_plan_ctx($full['in']);
    if ($all) {
        $res = bk_plan_session($full['in']);
        $res = bk_plan_result($ctx, bk_plan_improve($ctx, $res['places'], $full['cur']));
    } else {
        $keep = bk_plan_read($tourId, $sessionOrder, $cfg);
        list($res) = bk_replan_pick($full['in'], $keep['in'], $full['cur']);
    }
    // A registration waiting for validation is not placed (manual mode): its target is freed.
    bk_place_write($tourId, $sessionOrder, $full['drop'], array(), array_fill_keys($full['drop'], array('t' => -1, 'l' => '')));
    // An archer whose place belongs to another one leaves it, a new one found or not.
    bk_place_write($tourId, $sessionOrder, array_keys($ctx['archers']), $res['places'],
        $full['cur'] + array_fill_keys($full['dup'], array('t' => -1, 'l' => '')));
    return $ctx['archers'] ? bk_assign_stats($full['in'], $res) : $zero;
}

/**
 * Plans again every departure where the module has registrations. $all: every departure with
 * archers, planned again by the organiser's "Reassign on every session".
 */
function bk_replan_all($tourId, $cfg, $all = false)
{
    $tourId = intval($tourId);
    $join = $all ? '' : ' INNER JOIN BookingRegistrations ON BrEnId = EnId';
    $rs = safe_r_sql("SELECT DISTINCT QuSession FROM Qualifications
        INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId$join
        WHERE QuSession > 0");
    $tot = array('places' => 0, 'restants' => 0, 'compromis' => 0, 'melanges' => 0, 'fauteuil' => 0,
                 'incompatibles' => 0, 'voeux' => 0, 'voeuxOk' => 0);
    while ($r = safe_fetch($rs)) {
        $x = bk_replan_session($tourId, intval($r->QuSession), $cfg, $all);
        foreach ($tot as $k => $v) $tot[$k] = $v + ($x[$k] ?? 0);
    }
    return $tot;
}

/* ---- Manual validation of the registrations ---------------------------- */

/** Online registrations waiting for validation (BrValidated=0). */
function bk_pending_registrations($tourId)
{
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT BrEnId, BrCreated, EnFirstName, EnName, EnCode,
                EnDivision, EnClass, DivDescription, ClDescription,
                CoName, CoCode, QuSession
        FROM BookingRegistrations
        INNER JOIN Entries        ON EnId = BrEnId
        /* 1:1 with Entries: INNER JOIN, never LEFT + IS NULL. */
        INNER JOIN Qualifications ON QuId = EnId
        LEFT  JOIN Divisions      ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT  JOIN Classes       ON ClTournament = EnTournament AND ClId = EnClass
        LEFT  JOIN Countries      ON CoId = EnCountry
        WHERE BrTournament = $tourId AND BrValidated = 0
        ORDER BY BrCreated, BrId");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** Number of registrations waiting for validation. */
function bk_pending_count($tourId)
{
    $tourId = intval($tourId);
    $r = safe_fetch(safe_r_sql("SELECT COUNT(*) n FROM BookingRegistrations
        WHERE BrTournament = " . $tourId . " AND BrValidated = 0"));
    return $r ? intval($r->n) : 0;
}

/** Validates a registration, then places its departure. Returns bool. */
function bk_validate_registration($tourId, $enId, $cfg)
{
    $tourId = intval($tourId); $enId = intval($enId);
    $r = safe_fetch(safe_r_sql("SELECT QuSession FROM BookingRegistrations
        INNER JOIN Qualifications ON QuId = BrEnId
        WHERE BrEnId = $enId AND BrTournament = $tourId AND BrValidated = 0"));
    if (!$r) return false;
    safe_w_sql("UPDATE BookingRegistrations SET BrValidated = 1 WHERE BrEnId = $enId AND BrTournament = $tourId");
    bk_replan_session($tourId, intval($r->QuSession), $cfg);
    bk_attention_dirty($tourId);
    return true;
}

/** Validates every pending registration + places the departures. Returns the number validated. */
function bk_validate_all($tourId, $cfg)
{
    $tourId = intval($tourId);
    $sessions = array(); $n = 0;
    $rs = safe_r_sql("SELECT QuSession FROM BookingRegistrations
        INNER JOIN Qualifications ON QuId = BrEnId
        WHERE BrTournament = $tourId AND BrValidated = 0");
    while ($r = safe_fetch($rs)) { $sessions[intval($r->QuSession)] = true; $n++; }
    if (!$n) return 0;
    safe_w_sql("UPDATE BookingRegistrations SET BrValidated = 1 WHERE BrTournament = $tourId AND BrValidated = 0");
    foreach (array_keys($sessions) as $so) bk_replan_session($tourId, $so, $cfg);
    bk_attention_dirty($tourId);
    return $n;
}

/** Frees the targets of a departure (archers back to waiting for a placement). */
function bk_clear_session($tourId, $sessionOrder)
{
    $tourId = intval($tourId);
    safe_w_sql("UPDATE Qualifications
        INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
        SET QuTarget = 0, QuLetter = '', QuTargetNo = '', QuTimestamp = QuTimestamp
        WHERE QuSession = " . intval($sessionOrder));
    $n = intval(safe_w_affected_rows());
    safe_w_sql("DELETE BookingAutoPlaces FROM BookingAutoPlaces
        INNER JOIN Qualifications ON QuId = BoEnId
        INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
        WHERE BoTournament = $tourId AND QuSession = " . intval($sessionOrder));
    bk_attention_dirty($tourId);
    return $n;
}

/**
 * Check of the rules, departure by departure. To run when registrations close (that is when the
 * check makes sense: before, the field still moves). It looks at the targets as they are, the
 * organiser's own moves in ianseo included.
 *
 * Returns an array per departure: club/target quota breaches, number of clubs present, targets
 * with 2 archers or more against the minimum, archers alone, two archers of one club alone,
 * the place beside a wheelchair archer taken, faces that cannot share their target (one
 * family per half of the buttress indoors, sharing rules outdoors, one distance), archers not
 * placed, the same licence twice. `moities`: targets where a recurve and a compound 40 triple
 * face share a half, which the regulations allow — said for the team putting the faces up, not a
 * breach.
 */
function bk_rules_check($tourId, $cfg)
{
    $tourId   = intval($tourId);
    $max      = max(1, intval($cfg->BcMaxPerClubPerTarget));
    $minClubs = max(1, intval($cfg->BcMinClubsPerSession));
    $minTargets = max(0, intval($cfg->BcMinTargetsPerSession ?? 0));

    $out = array();
    foreach (bk_comp_sessions($tourId) as $s) {
        $order   = intval($s->SesOrder);
        $archers = bk_session_archers($tourId, $order);
        if (!$archers) continue;

        $parCible = array(); $clubs = array(); $nonPlaces = 0; $doublons = array(); $meme = array();
        foreach ($archers as $a) {
            $club = (string) ($a->CoCode ?: '?');
            $clubs[$club] = true;
            if (intval($a->QuTarget) > 0) {
                $parCible[intval($a->QuTarget)][$club][] = $a;
                // bytes: target letters are ASCII
                $meme[intval($a->QuTarget) . strtoupper((string) $a->QuLetter)][] = trim($a->EnFirstName . ' ' . $a->EnName);
            } else {
                $nonPlaces++;
            }
        }

        // Targets with 2 archers or more (rule of the regulations, with the clubs); no archer
        // alone, nor 2 archers of one club alone (they would mark each other's scores) —
        // regulations B.1.2, after withdrawals too.
        $remplies = 0; $seuls = array(); $paires = array();
        foreach ($parCible as $cible => $parClub) {
            $n = 0;
            foreach ($parClub as $liste) $n += count($liste);
            if ($n >= 2) $remplies++;
            if ($n === 1) $seuls[] = $cible;
            if ($n === 2 && count($parClub) === 1) $paires[] = array('cible' => $cible, 'club' => (string) key($parClub));   // a numeric club code is an int key
        }

        // Wheelchair and faces, from the placement rules (lib/placement.php).
        $fauteuil = array(); $blasons = array(); $moities = array();
        $data = bk_plan_read($tourId, $order, $cfg);
        if ($data !== null) {
            $ctx = bk_plan_ctx($data['in']);
            foreach (bk_plan_occupants($ctx, array()) as $cible => $here) {
                if (bk_plan_target_issues($ctx, $here)[2]) $fauteuil[] = $cible;
                $ok = count(array_unique(array_map(function ($o) { return $o['dk']; }, $here))) === 1;
                $nd = count(reset($here)['fams']);
                $half = 0;
                for ($d = 0; $ok && $d < $nd; $d++) {
                    $by = array(); $ph = array();
                    foreach ($here as $l => $o) {
                        $by[$l] = $o['fams'][$d] ?? $o['fams'][0];
                        $ph[$l] = $o['phys'][$d] ?? ($o['phys'][0] ?? $by[$l]);
                    }
                    $r = bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph);
                    $ok = $r['ok'] || $r['half'];
                    $half = max($half, $r['half']);
                }
                if (!$ok) $blasons[] = $cible;
                elseif ($half) $moities[] = $cible;
            }
            sort($moities);
            sort($fauteuil);
            sort($blasons);
        }

        $exces = array();
        foreach ($parCible as $cible => $parClub) {
            foreach ($parClub as $club => $liste) {
                if (count($liste) > $max) {
                    $exces[] = array('cible' => $cible, 'club' => $club, 'n' => count($liste));
                }
            }
        }

        // Two archers on one place: written by hand, or by an earlier version. The next placement
        // separates them (bk_plan_read).
        $meme = array_filter($meme, function ($who) { return count($who) > 1; });

        // The same archer twice on one departure (should never happen through booking, but the
        // organiser also enters by hand).
        $vus = array();
        foreach ($archers as $a) {
            $k = bk_clean_licence($a->EnCode);
            if ($k === '') continue;
            if (isset($vus[$k])) $doublons[$k] = ($doublons[$k] ?? 1) + 1;
            $vus[$k] = true;
        }

        $out[] = array(
            'depart'     => $order,
            'nom'        => $s->SesName,
            'archers'    => count($archers),
            'clubs'      => count($clubs),
            'minClubs'   => $minClubs,
            'clubsOk'    => count($clubs) >= $minClubs,
            'remplies'   => $remplies,
            'minTargets' => $minTargets,
            'targetsOk'  => $remplies >= $minTargets,
            'max'        => $max,
            'exces'      => $exces,
            'nonPlaces'  => $nonPlaces,
            'doublons'   => $doublons,
            'meme'       => $meme,
            'seuls'      => $seuls,
            'paires'     => $paires,
            'fauteuil'   => $fauteuil,
            'blasons'    => $blasons,
            'moities'    => $moities,
            'ok'         => !$exces && count($clubs) >= $minClubs && $remplies >= $minTargets && $nonPlaces === 0 && !$doublons && !$meme
                            && !$seuls && !$paires && !$fauteuil && !$blasons,
        );
    }
    return $out;
}

/**
 * Plan of a departure for display: target → letter → archer.
 * Used by the organiser and by the archers.
 */
function bk_session_plan($tourId, $sessionOrder)
{
    $plan = array();
    foreach (bk_session_archers($tourId, $sessionOrder) as $a) {
        if (intval($a->QuTarget) > 0) {
            // bytes: target letters and numbers are ASCII
            $plan[intval($a->QuTarget)][strtoupper($a->QuLetter)] = $a;
        }
    }
    ksort($plan);
    foreach ($plan as &$c) ksort($c);
    return $plan;
}

/* ---- What the organiser should look at (menu ⚠️ / ⌛, page "Registration state") ---------- */

if (!defined('BK_ATT_RULES')) define('BK_ATT_RULES', 1);   // a departure breaks the rules
if (!defined('BK_ATT_WAIT')) define('BK_ATT_WAIT', 2);     // a waiting registration can be validated now
if (!defined('BK_ATT_MONEY')) define('BK_ATT_MONEY', 4);   // an account was paid too much: money to give back (payments page)
if (!defined('BK_ATT_TTL')) define('BK_ATT_TTL', 300);     // seconds before a passing look computes again

/**
 * Flags of a competition from what the state page reads anyway: $rules (bk_rules_check),
 * $waitSes ([BwId => first departure with a place, 0 = none], bk_attention_wait_sessions) and
 * the number of old registrations waiting for validation.
 */
function bk_attention_flags($rules, $waitSes, $pending)
{
    $f = 0;
    foreach ($rules as $rc) if (!$rc['ok']) { $f |= BK_ATT_RULES; break; }
    if ($pending > 0) $f |= BK_ATT_WAIT;
    foreach ($waitSes as $o) if ($o > 0) { $f |= BK_ATT_WAIT; break; }
    return $f;
}

/** Waiting rows of a competition: [BwId => first departure where a place is free now, or 0]. */
function bk_attention_wait_sessions($tourId)
{
    require_once __DIR__ . '/waitlist.php';
    $out = array();
    foreach (bk_comp_sessions($tourId) as $s) {
        foreach (bk_wait_places($tourId, intval($s->SesOrder)) as $id => $ok) {
            if (!isset($out[$id]) || (!$out[$id] && $ok)) $out[$id] = $ok ? intval($s->SesOrder) : 0;
        }
    }
    return $out;
}

/**
 * Stores the flags (one row, read by the menu with the query it already makes). Written when
 * they change, or to date a computation older than BK_ATT_TTL — never more than that. The money
 * flag has its own life (bk_attention_money): kept as it is.
 */
function bk_attention_save($tourId, $flags)
{
    $tourId = intval($tourId);
    $c = bk_comp_config($tourId);
    if (!isset($c->BcAttention)) return;   // no BookingCompetitions row yet, or the column is not there
    $flags = (intval($flags) & ~BK_ATT_MONEY) | (intval($c->BcAttention) & BK_ATT_MONEY);
    if (intval($c->BcAttention) === intval($flags) && !bk_attention_old($c)) return;
    safe_w_sql("UPDATE BookingCompetitions SET BcAttention = " . intval($flags) . ", BcAttentionAt = UTC_TIMESTAMP()
        WHERE BcTournament = $tourId", false, array(0, 1054));
    bk_rcache(null);
}

/**
 * Money to give back on some account of the competition, or not: set when a cancellation leaves an
 * account paid too much (bk_give_back), then by the payments page, which reads every account.
 */
function bk_attention_money($tourId, $on)
{
    $tourId = intval($tourId);
    $c = bk_comp_config($tourId);
    if (!isset($c->BcAttention) || (bool) (intval($c->BcAttention) & BK_ATT_MONEY) === (bool) $on) return;
    safe_w_sql("UPDATE BookingCompetitions SET BcAttention = " . ($on ? "BcAttention | " . BK_ATT_MONEY : "BcAttention & ~" . BK_ATT_MONEY) . "
        WHERE BcTournament = $tourId", false, array(0, 1054));
    bk_rcache(null);
}

/** Is the stored computation older than BK_ATT_TTL (or missing)? UTC on both sides. */
function bk_attention_old($cfg)
{
    $at = (string) ($cfg->BcAttentionAt ?? '');
    return $at === '' || strtotime($at . ' UTC') < time() - BK_ATT_TTL;
}

/** Computes and stores the flags of a competition (nothing for a competition over). */
function bk_attention_refresh($tourId)
{
    $tourId = intval($tourId);
    $cfg = bk_comp_config($tourId);
    if (!isset($cfg->BcAttention)) return;
    $flags = bk_comp_finished($tourId) ? 0
        : bk_attention_flags(bk_rules_check($tourId, $cfg), bk_attention_wait_sessions($tourId), bk_pending_count($tourId));
    bk_attention_save($tourId, $flags);
}

/**
 * Something that changes the flags was written (a place, a registration, a waiting row): they are
 * computed again once, at the end of the request (~100 ms), whatever the number of writes.
 * $on = false: the caller has just stored them itself (the state page), nothing left to do.
 */
function bk_attention_dirty($tourId, $on = true)
{
    static $tours = null;
    $tourId = intval($tourId);
    if ($tourId <= 0) return;
    if (!$on) {
        if ($tours !== null) unset($tours[$tourId]);
        return;
    }
    if ($tours === null) {
        $tours = array();
        register_shutdown_function(function () use (&$tours) {
            foreach (array_keys($tours) as $t) bk_attention_refresh($t);
        });
    }
    $tours[$tourId] = true;
}
