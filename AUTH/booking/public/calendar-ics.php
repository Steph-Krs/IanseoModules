<?php
/**
 * public/calendar-ics.php — iCalendar (.ics) file of the archer's competitions, downloaded from
 * "My registrations": a snapshot the phone imports once. The subscription that updates itself is
 * public/agenda.php; both are written by lib/ics.php. For the connected archer only, and ONLY
 * their own registrations.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/ics.php';

$archer = bk_require_archer();

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="mes-competitions.ics"');
echo bk_ics_build($archer->BaLicence, (string) ($_SERVER['HTTP_HOST'] ?? ''));
