<?php
/**
 * prefs-lib.php — display preferences kept with an account, found again on any device.
 *
 * They are a short JSON in the row of the account (AuthUsers.AuPrefs, BookingArchers.BaPrefs), a row
 * every page already reads: keeping them there costs no query, and they go away with the account.
 *
 * ORGANISERS. Any module may keep its own, under a name of its own (THEME does):
 *     if (function_exists('aut_pref_get') && ($v = aut_pref_get('theme')) !== null) …
 * null means that nobody is signed in with an account here (server console, volunteer, page without
 * the accounts): the module then keeps its own way of remembering. '' means no choice made yet.
 *
 * ARCHERS. 'look' (theme-lib.php) and 'decor' (season-lib.php), saved by booking/public/look.php; 'moved' = the last
 * change of dates of a competition they have seen (booking/lib/postpone.php).
 * While an administrator observes an account, it is neither followed nor changed.
 */

/** The preferences of a row, name => value; anything unreadable counts as none. */
function aut_prefs_read($json)
{
    $all = json_decode((string) $json, true);
    return is_array($all) ? array_filter($all, 'is_string') : array();
}

/**
 * The JSON to store once a preference has changed, null when there is nothing to write: name or value
 * out of bounds, no room left, or same value.
 */
function aut_prefs_with($json, $key, $value)
{
    if (!preg_match('/^[a-z][a-z0-9_]{0,23}$/D', (string) $key) || !preg_match('/^[\w.-]{0,64}$/D', (string) $value)) return null;
    $all = aut_prefs_read($json);
    if (($all[$key] ?? '') === (string) $value) return null;
    if ((string) $value === '') unset($all[$key]);
    else $all[$key] = (string) $value;
    $new = $all ? json_encode($all) : '';
    // bytes: the JSON is ASCII, and the columns hold 1000
    return strlen($new) <= 1000 ? $new : null;
}

/** The organiser signed in on this page (their AuthUsers row), told once by aut_request_bootstrap(). */
function aut_pref_account($user = null)
{
    static $account = null;
    if ($user) $account = $user;
    return $account;
}

/** Preference of the organiser signed in: null without an account, '' when they have not chosen. */
function aut_pref_get($key)
{
    $u = aut_pref_account();
    return $u ? (aut_prefs_read($u->AuPrefs ?? '')[$key] ?? '') : null;
}

/** Keeps a preference of the organiser signed in. False without an account: nothing was kept. */
function aut_pref_set($key, $value)
{
    $u = aut_pref_account();
    if (!$u) return false;
    $new = aut_prefs_with($u->AuPrefs ?? '', $key, $value);
    if ($new === null) return aut_pref_get($key) === (string) $value;
    safe_w_sql("UPDATE AuthUsers SET AuPrefs = " . StrSafe_DB($new) . " WHERE AuId = " . intval($u->AuId));
    $u->AuPrefs = $new;
    return true;
}

/** The archer whose preferences this page follows, or null. */
function aut_archer_pref_account()
{
    $a = function_exists('bk_current_archer') ? bk_current_archer() : null;
    return $a && empty($a->BK_IMP) ? $a : null;
}

/** Preference of the archer signed in: null without an account, '' when they have not chosen. */
function aut_archer_pref_get($key)
{
    $a = aut_archer_pref_account();
    return $a ? (aut_prefs_read($a->BaPrefs ?? '')[$key] ?? '') : null;
}

/** Keeps a preference in the account of an archer (a BookingArchers row). */
function aut_archer_pref_set($archer, $key, $value)
{
    $allowed = array('look' => array('auto', 'light', 'dark'), 'decor' => array('on', 'off'));
    if (!in_array($value, $allowed[$key] ?? array(), true)) return false;
    $new = aut_prefs_with($archer->BaPrefs ?? '', $key, $value);
    if ($new === null) return true;
    safe_w_sql("UPDATE BookingArchers SET BaPrefs = " . StrSafe_DB($new) . " WHERE BaId = " . intval($archer->BaId));
    $archer->BaPrefs = $new;
    return true;
}
