<?php
/**
 * Ticks or unticks a step of the open competition, then shows the steps again.
 *
 * The box belongs to the competition, not to the user: everyone who prepares it sees the same steps.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/steps.php';

$step = (string)($_POST['step'] ?? '');
// The number of the competition tells a page left open after another competition was opened.
if (CheckTourSession() && (int)($_POST['tour'] ?? 0) === (int)$_SESSION['TourId'] && isset(bgn_checks()[$step])
    && hash_equals(bgn_token(), (string)($_POST['t'] ?? '')) && bgn_may_check(actualACL())) {
    $checked = array_diff(bgn_checked(), [$step]);
    if (!empty($_POST['on'])) $checked[] = $step;
    if ($checked) setModuleParameter('BEGINNER', 'Steps', array_values($checked));
    else delModuleParameter('BEGINNER', 'Steps');
}
header('Location: ' . bgn_url() . 'index.php');
exit;
