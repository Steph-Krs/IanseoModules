<?php
/**
 * lib/ics.php — the archer's competitions in iCalendar (RFC 5545).
 *
 * Two ways out, same content: the file downloaded from "My registrations" (public/calendar-ics.php,
 * a snapshot) and the subscription a calendar application reads again by itself
 * (public/agenda-feed.php, address with the archer's own key, public/agenda.php to manage it).
 *
 * One event per departure the archer is placed on: at its start time when the organiser typed one
 * (converted to UTC from the competition's time zone), the whole day otherwise. A registration
 * without a departure stands for the whole competition. Suspended registrations and waiting lists
 * are left out (choice of the user, 2026-12-13): only what the archer will actually shoot.
 *
 * The key (BookingArchers.BaIcsKey, 160 random bits) is kept as it is, unlike the session tokens:
 * it only opens the list of the archer's competitions — which the registrations themselves already
 * hold in the same database — and keeping it lets the page show the address again for a second
 * device. Changed or removed by the archer at any time; deleted with the account.
 */
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/registration.php';
require_once __DIR__ . '/sessionrules.php';
require_once __DIR__ . '/clock.php';
require_once __DIR__ . '/ui.php';   // bk_share_url

/** How often a calendar application is asked to read the subscription again. */
if (!defined('BK_ICS_REFRESH')) define('BK_ICS_REFRESH', 'PT3H');

/** iCalendar escaping (RFC 5545) of a text value. */
function bk_ics_esc($s)
{
    $s = str_replace('\\', '\\\\', (string) $s);
    $s = str_replace(array(';', ','), array('\\;', '\\,'), $s);
    return str_replace(array("\r\n", "\r", "\n"), '\\n', $s);
}

/** Folding of long lines: 75 bytes, continuation prefixed with a space (counted in bytes on
 *  purpose, as the RFC does; mb_strcut never splits a character). */
function bk_ics_fold($lines)
{
    $out = array();
    foreach ($lines as $line) {
        while (strlen($line) > 74) {   // bytes, as the RFC counts
            $head = mb_strcut($line, 0, 74, 'UTF-8');
            $out[] = $head;
            $line = ' ' . substr($line, strlen($head));   // bytes: offset of the cut
        }
        $out[] = $line;
    }
    return implode("\r\n", $out) . "\r\n";
}

/**
 * Time zone of a competition. ToTimeZone is a fixed offset taken from the organiser's browser on
 * the day the competition was created (a December competition created in August says +02:00): an
 * offset that is one of the server zone's own means "the server's zone", with the offset of the
 * day of the event; any other one (overseas) is used as it is — the rule of lib/clock.php.
 */
function bk_ics_zone($toTz)
{
    $srv = bk_server_tz();
    $toTz = trim((string) $toTz);
    if ($toTz === '') return $srv;
    $y = date('Y');
    foreach (array("$y-01-15 12:00", "$y-07-15 12:00") as $d) {
        if ((new DateTime($d, $srv))->format('P') === $toTz) return $srv;
    }
    try { return new DateTimeZone($toTz); } catch (\Throwable $e) { return $srv; }
}

/**
 * The calendar of a licence, as the text of an .ics file. $host names the server in the event
 * identifiers (they must stay the same from one reading to the next: the application updates an
 * event instead of adding a second one).
 */
function bk_ics_build($licence, $host)
{
    $host  = preg_replace('/[^A-Za-z0-9.\-]/', '', explode(':', (string) $host)[0]) ?: 'ianseo';   // port left out
    $stamp = gmdate('Ymd\THis\Z');
    $labels = bk_disc_labels();

    // Grouped by competition, then by departure (two bows on one departure = one event).
    $byComp = array();
    foreach (bk_my_registrations_read($licence) as $r) {
        if (!empty($r->BrLicHold)) continue;   // suspended: waiting for its licence or its club
        $tid = intval($r->BrTournament);
        if (!isset($byComp[$tid])) $byComp[$tid] = array('c' => $r, 'ses' => array());
        $so = intval($r->QuSession);
        $cat = trim(($r->DivDescription ?: $r->EnDivision) . ' ' . ($r->ClDescription ?: $r->EnClass));
        // The target as soon as it is given (always shown since 1.25.0), not while the registration waits for validation.
        $tgt = (intval($r->QuTarget) > 0 && intval($r->BrValidated ?? 1) !== 0) ? intval($r->QuTarget) . $r->QuLetter : '';
        $byComp[$tid]['ses'][$so][] = array('cat' => $cat, 'tgt' => $tgt);
    }

    $zones = array();
    if ($byComp) {
        $q = safe_r_sql("SELECT ToId, ToTimeZone FROM Tournament WHERE ToId IN (" . implode(',', array_keys($byComp)) . ")");
        while ($t = safe_fetch($q)) $zones[intval($t->ToId)] = bk_ics_zone($t->ToTimeZone);
    }

    $L = array('BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ianseo//Inscriptions en ligne//FR',
        'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
        'X-WR-CALNAME:' . bk_ics_esc(bk_t('IcsCalName')),
        'REFRESH-INTERVAL;VALUE=DURATION:' . BK_ICS_REFRESH,
        'X-PUBLISHED-TTL:' . BK_ICS_REFRESH);

    foreach ($byComp as $tid => $g) {
        $r = $g['c'];
        $from = substr((string) $r->ToWhenFrom, 0, 10);   // bytes: ASCII dates
        $to   = substr((string) $r->ToWhenTo, 0, 10);
        if ($from === '' || strpos($from, '0000') === 0) continue;   // invalid date: skipped
        if ($to === '' || strpos($to, '0000') === 0) $to = $from;

        $dd   = bk_comp_discipline($r->ToType, $r->ToTypeSubRule ?? '', $r->ToTypeName ?? '');
        $disc = $labels[$dd['key']] ?? '';
        $url  = bk_share_url('competition.php?t=' . $tid);
        // Place = precise place (ToWhere: gym, stadium) + town (ToVenue).
        $loc   = trim((string) $r->ToWhere);
        $venue = trim((string) ($r->ToVenue ?? ''));
        if ($venue !== '' && mb_stripos($loc, $venue) === false) $loc = ($loc !== '' ? $loc . ', ' : '') . $venue;

        $byOrder = array();
        foreach (bk_comp_sessions_read($tid) as $s) $byOrder[intval($s->SesOrder)] = $s;
        $tz = $zones[$tid] ?? bk_server_tz();

        $orders = array_keys($g['ses']);
        sort($orders);
        // A departure 0 (registration not placed in a departure) only matters when nothing else is.
        if (count($orders) > 1) $orders = array_values(array_filter($orders, function ($o) { return $o > 0; }));

        foreach ($orders as $so) {
            $s = $byOrder[$so] ?? null;
            $summary = (string) $r->ToName;
            $desc = '';
            if ($disc !== '') $desc .= $disc . "\n";
            foreach ($g['ses'][$so] as $one) {
                $desc .= $one['cat'] . ($one['tgt'] !== '' ? ' — ' . bk_t('IcsTarget', $one['tgt']) : '') . "\n";
            }
            $when = array();
            if ($so > 0 && $s) {
                $summary .= ' — ' . bk_t('DepCap', $so);
                if (trim((string) $s->SesName) !== '') $desc .= bk_t('DepCap', $so) . ' ' . bk_t('QuotedX', trim($s->SesName)) . "\n";
                $start = bk_session_start_at($tid, $so, $s);
                $min   = bk_session_format($tid, $so)['min'];
                // bytes: an ASCII date and time
                if ($start !== '' && substr($start, 11, 8) !== '00:00:00') {
                    $dt = new DateTime($start, $tz);
                    $dt->setTimezone(new DateTimeZone('UTC'));
                    $when[] = 'DTSTART:' . $dt->format('Ymd\THis\Z');
                    if ($min > 0) {
                        $when[] = 'DURATION:PT' . $min . 'M';
                        $desc  .= bk_t('DurationX', bk_dur_hm($min)) . "\n";
                    }
                } elseif ($start !== '') {
                    $day = substr($start, 0, 10);   // bytes: ASCII date
                    $when[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $day);
                    $when[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime($day . ' +1 day'));
                }
            }
            if (!$when) {
                // No departure or no date for it: the whole competition (DTEND is exclusive).
                $when[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $from);
                $when[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime($to . ' +1 day'));
            }
            $desc .= bk_t('IcsPage', $url);

            $L[] = 'BEGIN:VEVENT';
            $L[] = 'UID:bk-' . $tid . ($so > 0 ? '-' . $so : '') . '@' . $host;
            $L[] = 'DTSTAMP:' . $stamp;
            foreach ($when as $w) $L[] = $w;
            $L[] = 'SUMMARY:' . bk_ics_esc($summary);
            if ($loc !== '') $L[] = 'LOCATION:' . bk_ics_esc($loc);
            $L[] = 'DESCRIPTION:' . bk_ics_esc($desc);
            $L[] = 'URL:' . bk_ics_esc($url);
            // A timed departure keeps the archer busy; a whole day does not block the agenda.
            $L[] = 'TRANSP:' . (strpos($when[0], 'VALUE=DATE') === false ? 'OPAQUE' : 'TRANSPARENT');
            $L[] = 'END:VEVENT';
        }
    }
    $L[] = 'END:VCALENDAR';
    return bk_ics_fold($L);
}

/** A new key: 160 random bits, in hexadecimal. */
function bk_ics_new_key()
{
    return bin2hex(random_bytes(20));
}

/** Gives the archer a new subscription address (the previous one stops working). */
function bk_ics_key_set($archerId)
{
    $key = bk_ics_new_key();
    safe_w_sql("UPDATE BookingArchers SET BaIcsKey = " . StrSafe_DB($key) . " WHERE BaId = " . intval($archerId));
    return $key;
}

/** Turns the subscription off: the address answers "not found" from now on. */
function bk_ics_key_off($archerId)
{
    safe_w_sql("UPDATE BookingArchers SET BaIcsKey = '' WHERE BaId = " . intval($archerId));
}

/** Subscription address (https://…) of a key, in the archer's language. */
function bk_ics_feed_url($key)
{
    return bk_share_url('agenda-feed.php?k=' . rawurlencode((string) $key) . '&Lang=' . rawurlencode(aut_lang_code()));
}

/** The same address for the calendar applications that open "webcal:" links. */
function bk_ics_webcal_url($key)
{
    return preg_replace('#^https?://#i', 'webcal://', bk_ics_feed_url($key));
}

/** Google Calendar's own "add this calendar" page for the address. */
function bk_ics_google_url($key)
{
    return 'https://calendar.google.com/calendar/render?cid=' . rawurlencode(bk_ics_webcal_url($key));
}
