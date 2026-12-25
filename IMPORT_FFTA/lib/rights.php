<?php
/**
 * Who may import: whoever may create a competition on this server.
 */

/**
 * May the user create a competition, or this one when a code is given?
 *
 * Same rule as the core's own creation page: without an account module, the access rules of
 * ianseo; with one, the administrator and the organisers. Asking for a code records the claim of
 * the organiser on it, and the competition is then theirs.
 *
 * @param string|null $code
 * @return bool
 */
function ifa_may_create($code = null) {
    global $CFG;
    if (empty($CFG->USERAUTH) || empty($_SESSION['AUTH_ENABLE'])) return hasFullACL(AclRoot, '', AclReadWrite);
    return !empty($_SESSION['AUTH_ROOT']) || (bool)possibleFeature(AclRoot, AclReadWrite, $code);
}
