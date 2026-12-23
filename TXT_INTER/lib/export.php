<?php
/**
 * The results file, always made by the core's own FFTA export
 * (Modules/Sets/FR/exports/index.php), which the federation keeps up to date.
 */

/** Files a competition can have: the export's own level of each. */
const TXI_FILES = ['std' => 'S', 'para' => 'SP'];

/**
 * Run the core's export on the open competition.
 *
 * It is a page that ends the script: it is called over HTTP, with this session.
 * It only knows the levels of the national calendar; column 2 is then set to I
 * (international), and nothing else is touched. Para files are asked for as
 * such, which is what gives them their own discipline in column 1.
 *
 * @param string $kind Key of TXI_FILES.
 * @return array|null ['name', 'content', 'rows' => columns of each archer], null when it failed.
 */
function txi_export($kind) {
    global $CFG;
    if (!isset(TXI_FILES[$kind]) || !function_exists('curl_init')) return null;
    $cookie = session_name() . '=' . session_id();
    // The export opens the same session: release its lock for the time of the request.
    session_write_close();
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $ch = curl_init(($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $CFG->ROOT_DIR
        . 'Modules/Sets/FR/exports/index.php?lev=' . TXI_FILES[$kind]);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => $cookie, CURLOPT_TIMEOUT => 120,
        // Request to this very server: a local certificate is possible.
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false]);
    $resp = curl_exec($ch);
    $http = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $size = intval(curl_getinfo($ch, CURLINFO_HEADER_SIZE));
    @session_start();
    // The file comes as octet-stream; anything else is the export's HTML page.
    if ($resp === false || $http !== 200 || stripos($type, 'octet-stream') === false) return null;

    // bytes: CURLINFO_HEADER_SIZE is a byte count.
    $headers = substr($resp, 0, $size);
    $lines = explode("\r\n", substr($resp, $size)); // bytes: same count
    $rows = [];
    foreach ($lines as $i => $line) {
        $f = explode("\t", $line);
        if ($i < 4 || count($f) < 52) continue;
        $f[1] = 'I';
        $lines[$i] = implode("\t", $f);
        $rows[] = $f;
    }
    // The extranet's own writing of the name: AS0000000.TXT
    $name = preg_match('/filename=([^"\r\n;]+)/i', $headers, $m) ? mb_strtoupper(trim($m[1])) : 'EXPORT.TXT';
    return ['name' => $name, 'content' => implode("\r\n", $lines), 'rows' => $rows];
}
