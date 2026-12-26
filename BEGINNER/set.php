<?php
/**
 * Stores a display level, then goes back to the page the choice was made from.
 *
 * With accounts, the level belongs to the account of the user; without, to their
 * browser, so that several workstations each keep their own. "all=1" sets the level
 * of those who have not chosen, for the administrator only. The links carry a
 * session token: without it, nothing is stored and the module's page opens.
 */

require_once __DIR__ . '/lib/boot.php';

$level = (int)($_GET['level'] ?? 0);
$forAll = !empty($_GET['all']);
$acl = actualACL();
$allowed = $forAll ? bgn_may_set_everyone($acl) : bgn_may_choose($acl);

if (!isset(bgn_levels()[$level]) || !$allowed || !hash_equals(bgn_token(), (string)($_GET['t'] ?? ''))) {
    header('Location: ' . bgn_url() . 'index.php');
    exit;
}

if (!$forAll && bgn_account() === '') {
    bgn_store_browser($level);
} else {
    $user = $forAll ? BGN_EVERYONE : bgn_account();
    safe_w_sql("INSERT INTO BeginnerLevels SET BgnUser = " . StrSafe_DB($user) . ", BgnLevel = " . $level . "
        ON DUPLICATE KEY UPDATE BgnLevel = " . $level);
}

// Back to the page of this server the choice was made from, without its query
// string: some pages of the core act on it, and must not act twice.
$back = bgn_url() . 'index.php';
$parts = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
if (is_array($parts) && isset($parts['host'], $parts['path'])
    && strcasecmp($parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''), (string)($_SERVER['HTTP_HOST'] ?? '')) === 0
    && preg_match('#^/(?!/)#', $parts['path']) && strpos($parts['path'], (string)$CFG->ROOT_DIR) === 0) {
    $back = $parts['path'];
}
header('Location: ' . $back);
exit;
