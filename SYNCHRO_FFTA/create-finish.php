<?php
/**
 * SYNCHRO_FFTA — filled in after the creation: logos (FFTA + club) and the default bib.
 *
 * Called as the BackTo of Common/TourOn.php (so AFTER create-run.php): the full competition
 * session (ACL, TourCodeSafe...) exists only once CreateTourSession() has run, which is true from
 * this page on — CheckTourSession(true) would still fail in create-run.php itself.
 *
 * The bib is imported by replaying EXACTLY what the core « Import » button does: an internal HTTP
 * request carrying the same session, never a rewrite of the .ianseo format
 * (gzcompress(serialize(...))). That button is in Accreditation/IdCardsSetup.php since ianseo
 * rev 127, in Accreditation/IdCards.php before.
 */
require_once __DIR__ . '/lib/lang.php';
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once($CFG->DOCUMENT_PATH . 'Common/CheckPictures.php');
require_once(__DIR__ . '/mapping.php');   // sfa_booking_present()
require_once(__DIR__ . '/ExtranetClient.php');   // BASE_PROD + FftaHttp (club logo)

CheckTourSession(true);

$tid = (int) $_SESSION['TourId'];

/**
 * Finds the image for a slot (ToLeft / ToRight / ToBottom) in assets/, as .jpg, .jpeg or .png.
 *
 * Two levels, in this order:
 *  1. `<name>-local.<ext>` — override of THIS server. It is not in the files[] of version.json,
 *     so no module update overwrites or deletes it: an organiser's way to put their own images
 *     without losing them. (Same idea and suffix as the `config.local.json` of other modules.)
 *  2. `<name>.<ext>` — the default image shipped with the module, updated from the repository.
 * Before both levels, another module may supply the image (`default-images.php`).
 *
 * At each level the most RECENTLY changed file wins: version.json holds exact names, so changing
 * an image's extension in the repository (seen: ToRight.png → ToRight.jpg) delivers the new one
 * without deleting the old one on servers that had it — both stay, and the last deployed wins.
 */
function sfa_asset_image(string $base): ?string
{
    // Another module of Custom/ may supply the image first: its default-images.php returns a
    // function ($base) giving the path of an image file, or null.
    foreach (glob(dirname(__DIR__) . '/*/default-images.php') ?: [] as $provider) {
        $fn = include $provider;
        $file = is_callable($fn) ? $fn($base) : null;
        if (is_string($file) && is_file($file)) {
            return $file;
        }
    }
    foreach ([$base . '-local', $base] as $name) {
        $found = [];
        foreach (['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'] as $ext) {
            foreach (glob(__DIR__ . '/assets/' . $name . '.' . $ext) ?: [] as $file) {
                // Key = real path: removes duplicates on a case-insensitive file system (Windows),
                // where 'jpg' and 'JPG' bring the same file. The FIRST one is kept (lower-case
                // extensions first), so the path has the file's own case, not the pattern's.
                $key = realpath($file);
                if (!isset($found[$key])) {
                    $found[$key] = $file;
                }
            }
        }
        if ($found) {
            $found = array_values($found);
            usort($found, function ($a, $b) {
                return filemtime($b) <=> filemtime($a);
            });

            return $found[0];
        }
    }

    return null;
}

// Logos and footer
// Written as Tournament/ManLogo.php does (StrSafe_DB(file_get_contents(...)), the core's limit of
// 262143 bytes for the mediumblob Tournament.ToImgL / ToImgR / ToImgB).
$leftFile = sfa_asset_image('ToLeft');
if ($leftFile && filesize($leftFile) > 0 && filesize($leftFile) <= 262143) {
    safe_w_sql("UPDATE Tournament SET ToImgL=" . StrSafe_DB(file_get_contents($leftFile)) . " WHERE ToId=$tid");
}

$bottomFile = sfa_asset_image('ToBottom');
if ($bottomFile && filesize($bottomFile) > 0 && filesize($bottomFile) <= 262143) {
    safe_w_sql("UPDATE Tournament SET ToImgB=" . StrSafe_DB(file_get_contents($bottomFile)) . " WHERE ToId=$tid");
}

// ToRight = the club's logo, from the FFTA extranet (public endpoint, checked without signing in:
// it answers image/png directly). When the call fails (club without a logo, no Internet...), the
// default image assets/ToRight.* is used — the creation is never blocked for it.
$toRightData = null;
$q = safe_r_sql("SELECT ToCommitee FROM Tournament WHERE ToId=$tid");
if (($r = safe_fetch($q)) && trim((string) $r->ToCommitee) !== '') {
    // Shared transport (pacing, pauses): a delayed or refused request simply falls back below.
    $logo = (new FftaHttp())->request(ExtranetClient::BASE_PROD . '/ianseo/logo.php?png='
        . urlencode(trim($r->ToCommitee)), null, ['timeout' => 20, 'headers' => true]);
    $isImage = (bool) preg_match('/^Content-Type:\s*image\//mi', $logo['headers']);

    // bytes: the limit is the size of the mediumblob column
    if (FftaHttp::failure($logo, ExtranetClient::BASE_PROD) === null && $logo['code'] === 200 && $isImage
        && $logo['body'] !== '' && strlen($logo['body']) <= 262143) {
        $toRightData = $logo['body'];
    }
}
if ($toRightData === null) {
    $rightFile = sfa_asset_image('ToRight');
    if ($rightFile && filesize($rightFile) > 0 && filesize($rightFile) <= 262143) {
        $toRightData = file_get_contents($rightFile);
    }
}
if ($toRightData !== null) {
    safe_w_sql("UPDATE Tournament SET ToImgR=" . StrSafe_DB($toRightData) . " WHERE ToId=$tid");
}

CheckPictures($_SESSION['TourCodeSafe']);

// Default bib
// Since ianseo rev 127 the import FILLS an existing bib (IdCardsSetup.php leaves the page when the
// number is unknown) and keeps its name: the empty bib is created first, as its « + » button does.
//
// Before: NEVER send CardNumber. IdCards.php redirects (cd_redirect, before even reaching the
// import) as soon as CardNumber is in the request while no IdCards row matches yet — ALWAYS the
// case here (new competition). Leaving CardNumber out replays the very first core visit of the page
// (no bib yet): the script then goes on with CardNumber=0 by default.
$dossardFile = __DIR__ . '/assets/Dossard-A6-2027.ianseo';
if (is_readable($dossardFile)) {
    $page = 'IdCards.php';
    $fields = ['CardType' => 'Q'];
    if (is_file($CFG->DOCUMENT_PATH . 'Accreditation/IdCardsSetup.php')) {
        $page = 'IdCardsSetup.php';
        $fields += ['CardNumber' => 0, 'Action' => 'Import'];
        safe_w_sql("INSERT IGNORE INTO IdCards SET IcTournament=$tid, IcType='Q', IcNumber=0, IcBackground='',"
            . " IcSettings='', IcName=" . StrSafe_DB(sfa_text('BibCardName')));
    }
    $fields['ImportBackNumbers'] = new CURLFile($dossardFile, 'application/octet-stream', 'Dossard-A6-2027.ianseo');

    $sid  = session_id();
    $name = session_name();
    session_write_close();   // releases the lock: the internal request shares the session

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $url    = $scheme . '://' . $host . $CFG->ROOT_DIR . 'Accreditation/' . $page . '?CardType=Q';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $fields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIE         => $name . '=' . $sid,   // same ianseo session
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,   // request to this very server (local certificate possible)
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    curl_exec($ch);
    curl_close($ch);

    @session_start();   // reopens the session for the rest of the script

    // The import did not go through (server unable to call itself...): no blank bib left behind.
    if ($page === 'IdCardsSetup.php' && !safe_num_rows(safe_r_sql("SELECT 1 FROM IdCardElements"
        . " WHERE IceTournament=$tid AND IceCardType='Q' AND IceCardNumber=0 LIMIT 1"))) {
        safe_w_sql("DELETE FROM IdCards WHERE IcTournament=$tid AND IcType='Q' AND IcNumber=0");
    }

    // The import sends no label: before rev 127, IdCards.php then writes a generic one. The label
    // asked for is set here, the only deliberate difference with the core import.
    if (safe_num_rows(safe_r_sql("SELECT 1 FROM IdCards WHERE IcTournament=$tid AND IcType='Q' AND IcNumber=0"))) {
        safe_w_sql("UPDATE IdCards SET IcName=" . StrSafe_DB(sfa_text('BibCardName'))
            . " WHERE IcTournament=$tid AND IcType='Q' AND IcNumber=0");
    }
}

// Once the logos and the bib are in place, another module of Custom/ may finish the competition its
// own way: its after-create.php returns a function ($tourId).
foreach (glob(dirname(__DIR__) . '/*/after-create.php') ?: [] as $provider) {
    if (in_array(basename(dirname($provider)), $GLOBALS['_custom_off'] ?? [], true)) continue;   // switched off
    $fn = include $provider;
    if (is_callable($fn)) {
        $fn($tid);
    }
}

// Next step (the same as create-run.php)
$nextPage = sfa_booking_present()
    ? 'Modules/Custom/AUTH/booking/admin/competition.php'
    : 'Partecipants/index.php';

CD_redirect($CFG->ROOT_DIR . $nextPage);
exit;
