<?php
/**
 * booking/public/look.php — keeps in the archer's account what they just chose in their menu: light or
 * dark, seasonal decor shown or hidden (prefs-lib.php). Called by the script of the menu, the page
 * having already changed. POST only; an administrator's observation is refused by boot.php.
 */
require_once __DIR__ . '/boot.php';

$archer = bk_current_archer();
$ok = $archer && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && bk_csrf_check()
    && aut_archer_pref_set($archer, (string) ($_POST['k'] ?? ''), (string) ($_POST['v'] ?? ''));
JsonOut(array('error' => $ok ? 0 : 1, 'msg' => ''));
