<?php
/**
 * lib/orgwishes.php — what the organiser decides for their own entries: placement wishes, duels and
 * team events.
 *
 * An archer registered online holds their wishes in their registration (BookingRegistrations) and
 * only they change them. An archer entered in ianseo has no registration, and must not get one for a
 * wish: it would count as an online registration everywhere. Their wishes are kept here, written by
 * the organiser on the registration status page (admin/targets.php). An entry taken over from a new
 * import (BrByRole = 'IMPORT') does have a row: its wishes are kept in it. The events are ianseo's own
 * switches (lib/events.php), nothing is kept beside them.
 */

if (defined('BK_ORGWISHES_LOADED')) return;
define('BK_ORGWISHES_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/events.php';

/**
 * Wishes of the organiser's entries: [EnId => ['letter', 'with']]. Tolerant: the assistants' database
 * accounts (mcp/) cannot read this table, and a check of the rules does without it.
 */
function bk_org_wishes($tourId)
{
    $out = array();
    $rs = safe_r_sql("SELECT OwEnId, OwLetter, OwWith FROM BookingOrgWishes WHERE OwTournament = " . intval($tourId), false, true);
    while ($rs && ($r = safe_fetch($rs))) $out[intval($r->OwEnId)] = array('letter' => $r->OwLetter, 'with' => $r->OwWith);
    return $out;
}

/**
 * An archer the organiser entered themselves (division and class of athletes), null when there is none
 * under this number in the competition or when the archer registered online: the choices are theirs.
 */
function bk_org_entry($tourId, $enId)
{
    $tourId = intval($tourId);
    $r = safe_fetch(safe_r_sql("SELECT EnId, EnCode, EnDivision, EnClass, " . implode(', ', bk_event_cols()) . ",
            QuSession, SesAth4Target, BrEnId, BrByRole
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        INNER JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision AND DivAthlete = 1
        INNER JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass AND ClAthlete = 1
        LEFT JOIN Session ON SesTournament = EnTournament AND SesOrder = QuSession AND SesType = 'Q'
        LEFT JOIN BookingRegistrations ON BrEnId = EnId
        WHERE EnId = " . intval($enId) . " AND EnTournament = $tourId"));
    return $r && (!$r->BrEnId || $r->BrByRole === 'IMPORT') ? $r : null;
}

/**
 * One wish of an organiser's entry: $field 'letter' or 'with', '' = no wish. The other one stays.
 * Returns false when the archer is not the organiser's entry (registered online: the wish is
 * theirs), or when the wish cannot be: letter out of the departure, archer not on it.
 */
function bk_org_wish_save($tourId, $enId, $field, $value)
{
    $tourId = intval($tourId);
    $enId = intval($enId);
    $r = bk_org_entry($tourId, $enId);
    if (!$r || !$r->SesAth4Target) return false;

    if ($field === 'letter') {
        $value = bk_wish_letter($value);
        if ($value !== '' && !in_array($value, bk_org_letters($r->SesAth4Target), true)) return false;
    } elseif ($field === 'with') {
        $value = bk_clean_licence($value);
        if ($value !== '' && !safe_fetch(safe_r_sql("SELECT EnId FROM Entries INNER JOIN Qualifications ON QuId = EnId
            WHERE EnTournament = $tourId AND EnAthlete = 1 AND EnCode = " . StrSafe_DB($value) . "
              AND QuSession = " . intval($r->QuSession) . " AND EnId <> $enId LIMIT 1"))) return false;
    } else {
        return false;
    }

    if ($r->BrEnId) {
        safe_w_sql("UPDATE BookingRegistrations SET " . ($field === 'letter' ? 'BrWantLetter' : 'BrWantWith') . " = " . StrSafe_DB($value) . "
            WHERE BrEnId = $enId AND BrTournament = $tourId");
        return true;
    }
    $col = $field === 'letter' ? 'OwLetter' : 'OwWith';
    $who = "OwTournament = $tourId, OwLicence = " . StrSafe_DB(bk_clean_licence($r->EnCode)) . ",
        OwDivision = " . StrSafe_DB($r->EnDivision) . ", OwSession = " . intval($r->QuSession) . ", $col = " . StrSafe_DB($value);
    safe_w_sql("INSERT INTO BookingOrgWishes SET OwEnId = $enId, $who ON DUPLICATE KEY UPDATE $who");
    // Nothing asked any more, or the entry is gone from ianseo: no row to keep.
    safe_w_sql("DELETE BookingOrgWishes FROM BookingOrgWishes LEFT JOIN Entries ON EnId = OwEnId
        WHERE OwTournament = $tourId AND (EnId IS NULL OR (OwLetter = '' AND OwWith = ''))");
    return true;
}

/**
 * Takes an organiser's entry in or out of the individual duels ('ind'), the team ('team') or the mixed
 * team ('mix') event of its category. The choice belongs to the bow, on all the archer's shoots
 * (bk_events_normalise): refused when one of them was registered online. Refused too once the core has
 * built the matches of the category: the recalculation could undo them. Returns '' or the text to show.
 */
function bk_org_event_save($tourId, $enId, $kind, $on)
{
    $tourId = intval($tourId);
    $col = array('ind' => 'EnIndFEvent', 'team' => 'EnTeamFEvent', 'mix' => 'EnTeamMixEvent')[$kind] ?? null;
    $r = $col === null ? null : bk_org_entry($tourId, $enId);
    if (!$r) return bk_t('TpEvBad');
    $cat = $r->EnDivision . '|' . $r->EnClass;
    if ($kind === 'ind' ? empty(bk_ev_duel_cats($tourId)[$cat]) : empty(bk_ev_team_kinds($tourId)[$cat][$kind])) return bk_t('TpEvBad');
    $bow = " EnTournament = $tourId AND EnCode = " . StrSafe_DB($r->EnCode) . " AND EnDivision = " . StrSafe_DB($r->EnDivision);
    if ((string) $r->EnCode !== '' && safe_fetch(safe_r_sql("SELECT EnId FROM Entries INNER JOIN BookingRegistrations ON BrEnId = EnId
        WHERE $bow AND BrByRole <> 'IMPORT' LIMIT 1"))) return bk_t('TpEvBad');
    if (safe_fetch(safe_r_sql("SELECT EvCode FROM EventClass
        INNER JOIN Events ON EvTournament = EcTournament AND EvCode = EcCode AND EvTeamEvent = " . ($kind === 'ind' ? 0 : 1) . "
        WHERE EcTournament = $tourId AND EcTeamEvent " . ($kind === 'ind' ? '= 0' : '> 0') . " AND EvShootOff = 1
          AND EcDivision = " . StrSafe_DB($r->EnDivision) . " AND EcClass = " . StrSafe_DB($r->EnClass) . " LIMIT 1"))) return bk_t('TpEvBuilt');

    if (!bk_reg_lock($tourId)) return bk_t('RegBusy');
    try {
        return bk_with_tournament($tourId, function () use ($tourId, $r, $col, $kind, $on) {
            if (IsBlocked(BIT_BLOCK_PARTICIPANT)) return bk_t('TgLocked');
            // Without a licence nothing links two shoots: this entry alone.
            $shoots = (string) $r->EnCode === '' ? array($r) : bk_shoots_in_order($tourId, $r->EnCode, $r->EnDivision);
            $carry = array_fill_keys(bk_ev_carry_cols(), 0);
            foreach ($shoots as $s) foreach ($carry as $c => $v) if (intval($s->$c) === 1) $carry[$c] = 1;
            $carry[$col] = $on ? 1 : 0;
            // As for an online registration (bk_ev_flags): on with either team event, off without any.
            if ($kind !== 'ind') $carry['EnTeamClEvent'] = $carry['EnTeamFEvent'] || $carry['EnTeamMixEvent'] ? 1 : 0;
            if ((string) $r->EnCode === '') {
                $changed = array(intval($r->EnId) => array());
                foreach (array('EnIndClEvent' => 1) + $carry as $c => $v) if (intval($r->$c) !== $v) $changed[intval($r->EnId)][] = $c;
                bk_event_flags_set($tourId, $r->EnId, array('EnIndClEvent' => 1) + $carry);
            } else {
                $changed = bk_events_normalise($tourId, $r->EnCode, $r->EnDivision, $carry);
                bk_events_store_opts($tourId, $r->EnCode, $r->EnDivision, bk_ev_opts_from_entry((object) $carry));
            }
            if ($changed) bk_events_recalc($tourId, $changed);
            return '';
        });
    } finally {
        bk_reg_unlock($tourId);
    }
}

/** Positions of a departure with $rhythm archers per target: A, B, C… as in the registration form. */
function bk_org_letters($rhythm)
{
    $out = array();
    for ($i = 0; $i < min(26, intval($rhythm)); $i++) $out[] = chr(65 + $i);
    return $out;
}

/**
 * After a new import (bk_adopt): the entries of the organiser have just received a row 'IMPORT', their
 * wishes go into it. An archer is found again by licence: same departure and bow, then bow, then any.
 */
function bk_org_wishes_adopt($tourId)
{
    $tourId = intval($tourId);
    $wishes = array();
    $rs = safe_r_sql("SELECT * FROM BookingOrgWishes WHERE OwTournament = $tourId ORDER BY OwEnId");
    while ($r = safe_fetch($rs)) $wishes[] = $r;
    if (!$wishes) return;

    $rows = array();
    $rs = safe_r_sql("SELECT BrId, BrEnId, BrLicence, BrDivision, BrSession FROM BookingRegistrations
        WHERE BrTournament = $tourId AND BrByRole = 'IMPORT' AND BrWantLetter = '' AND BrWantWith = '' ORDER BY BrId");
    while ($r = safe_fetch($rs)) $rows[] = $r;
    $same = array(
        // The file brought the wishes along (lib/transfer.php): they already point at the new entry.
        function ($w, $r) { return intval($r->BrEnId) === intval($w->OwEnId); },
        function ($w, $r) { return (string) $r->BrDivision === (string) $w->OwDivision && intval($r->BrSession) === intval($w->OwSession); },
        function ($w, $r) { return (string) $r->BrDivision === (string) $w->OwDivision; },
        function ($w, $r) { return true; },
    );
    foreach ($same as $ok) {
        foreach ($wishes as $i => $w) {
            foreach ($rows as $k => $r) {
                if ((string) $w->OwLicence === '' && intval($r->BrEnId) !== intval($w->OwEnId)) continue;
                if (bk_clean_licence($r->BrLicence) !== (string) $w->OwLicence || !$ok($w, $r)) continue;
                safe_w_sql("UPDATE BookingRegistrations SET BrWantLetter = " . StrSafe_DB($w->OwLetter) . ", BrWantWith = " . StrSafe_DB($w->OwWith) . "
                    WHERE BrId = " . intval($r->BrId));
                unset($wishes[$i], $rows[$k]);
                break;
            }
        }
    }
    safe_w_sql("DELETE FROM BookingOrgWishes WHERE OwTournament = $tourId");
}
