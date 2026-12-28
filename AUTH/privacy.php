<?php
/**
 * What the assistants' service (mcp/) reads and keeps, for the privacy page (legal-lib.php): shown while
 * the service is on, and as long as its record of calls holds something. Same convention as the other
 * modules' privacy.php: [[title, text]…], plain text, none when there is nothing to say.
 */

// Opened by its own address: nothing to show.
if (!function_exists('safe_r_sql')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/mcp/lib/conf.php';

return (function () {
    if (!is_file(MCP_CONF)) return array();
    if (!mcp_on()) {
        $rs = safe_r_sql("SELECT 1 AS x FROM AuthMcpCalls LIMIT 1", false, true);
        if (!$rs || !safe_fetch($rs)) return array();
    }
    return array(array(aut_text('PvTitle', null, 'mcp'), aut_text('PvText', null, 'mcp')));
})();
