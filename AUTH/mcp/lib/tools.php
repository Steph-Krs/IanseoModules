<?php
/**
 * mcp/lib/tools.php — list of the tools, control of what they are given.
 *
 * A tool: space (arch, org; nothing for the server administrator), run (function (McpCaller, array): array), text (what it does, in English,
 * fixed: nothing of the database ever goes into it), args (name => type), and what it needs:
 *   tour   — its "id" is a competition, checked against what the caller may read;
 *   people — tables of people it works on, given as the caller's own rows (people.php);
 *   heads  — the other participants of the competition too, reduced to what counts the places;
 *   names  — keeps the names (published results only);
 *   before — function run under the usual account, before the change;
 *   open   — setting of mcp.local.json that opens it;
 *   proof  — part of its answer that cannot be empty for a comparison to prove anything.
 */
function mcp_tools($space)
{
    static $all = array();
    if (!isset($all[$space])) $all[$space] = array_intersect_key(mcp_tools_written($space), array_flip(mcp_checked()['open']));
    return $all[$space];
}

/**
 * What the comparison of the last night says (cron/assistants.php): 'open', tools whose answer under the
 * restricted account was the same and held something; 'closed', those that differ. A tool in neither is
 * closed too: nothing proves its answer, which could be wrong without any error. A comparison is worth the
 * version it was made with: an update closes everything until the next one.
 */
function mcp_checked()
{
    $c = json_decode((string) GetParameter('AutMcpCheck', false, ''), true);
    if (!is_array($c) || ($c['version'] ?? '') !== mcp_version()) $c = null;
    return array('known' => is_array($c), 'open' => (array) ($c['open'] ?? array()), 'closed' => (array) ($c['closed'] ?? array()));
}

/** Version of the module. */
function mcp_version()
{
    static $v = null;
    if ($v === null) $v = (string) (json_decode((string) @file_get_contents(dirname(__DIR__, 2) . '/version.json'), true)['version'] ?? '');
    return $v;
}

/** Tools of a space that the settings open, compared or not. */
function mcp_tools_written($space)
{
    static $all = array();
    if (!isset($all[$space])) {
        $file = array('arch' => 'archer', 'org' => 'organiser')[$space] ?? '';
        if ($file !== '') require_once __DIR__ . '/tools/' . $file . '.php';
        $all[$space] = $file === '' ? array() : array_filter(call_user_func('mcp_tools_of_' . $file), function ($t) use ($space) {
            return $t['space'] === $space && (empty($t['open']) || !empty(mcp_conf()[$t['open']]));
        });
    }
    return $all[$space];
}

/** JSON Schema of the arguments of a tool. */
function mcp_args_schema(array $args)
{
    $p = $need = array();
    foreach ($args as $name => $t) {
        switch ($t[0]) {
            case 'int':  $s = array('type' => 'integer', 'minimum' => $t[1], 'maximum' => $t[2]); break;
            case 'date': $s = array('type' => 'string', 'format' => 'date', 'description' => 'YYYY-MM-DD'); break;
            case 'enum': $s = array('type' => 'string', 'enum' => $t[1]); break;
            case 'code': $s = array('type' => 'string', 'description' => $t[2]); break;
            case 'text': $s = array('type' => 'string', 'maxLength' => $t[1]); break;
            default:     $s = array('type' => 'boolean');
        }
        $p[$name] = $s;
        if (!empty($t[3])) $need[] = $name;
    }
    return array('type' => 'object', 'properties' => $p ?: new stdClass(), 'additionalProperties' => false) + ($need ? array('required' => $need) : array());
}

/** Arguments as the tool may use them; anything unexpected is refused, never corrected. */
function mcp_args_read(array $args, $given)
{
    $given = is_array($given) ? $given : array();
    $out = array();
    foreach ($given as $name => $v) {
        $t = $args[$name] ?? null;
        $ok = false;
        if ($t) switch ($t[0]) {
            case 'int':
                if (is_string($v) && preg_match('/^\d{1,10}$/D', $v)) $v = intval($v);
                if (is_float($v) && floor($v) === $v) $v = intval($v);
                $ok = is_int($v) && $v >= $t[1] && $v <= $t[2];
                break;
            case 'date': $ok = is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $m) && checkdate($m[2], $m[3], $m[1]); break;
            case 'enum': $ok = is_string($v) && in_array($v, $t[1], true); break;
            case 'code': $ok = is_string($v) && preg_match($t[1], $v); break;
            case 'text': $ok = is_string($v) && mb_check_encoding($v, 'UTF-8') && mb_strlen($v) <= $t[1]; break;
            case 'bool': $ok = is_bool($v); break;
        }
        if (!$ok) mcp_refuse('BadArgument', mcp_clean((string) $name, 30));
        $out[$name] = $v;
    }
    foreach ($args as $name => $t) if (!empty($t[3]) && !isset($out[$name])) mcp_refuse('BadArgument', $name);
    return $out;
}

/** Tools of a space as the protocol lists them, always in the same order. */
function mcp_tools_list($space)
{
    $out = array();
    foreach (mcp_tools($space) as $name => $t) {
        $title = mcp_t('Tool_' . $name);
        $out[] = array('name' => $name, 'title' => $title, 'description' => $t['text'], 'inputSchema' => mcp_args_schema($t['args']),
            'annotations' => array('title' => $title, 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false));
    }
    return $out;
}

/**
 * Runs a tool for a caller and returns its answer. What it needs is read first, under the usual account;
 * then the database is left to the restricted one for the rest of the request.
 */
function mcp_tool_run(McpCaller $who, array $tool, array $args, $full = false)
{
    $tour = 0;
    if (!empty($tool['tour'])) $tour = $args['id'] = $who->tour($args['id']);
    if (!empty($tool['before'])) $tool['before']($tour);
    $people = $tool['people'] ?? array();
    $twins = $who->space === 'arch' ? mcp_twins_of_archer($people, $who->licence, !empty($tool['heads']) ? $tour : 0)
        : mcp_twins_of_tour($people, $tour, !empty($tool['names']));
    if (!mcp_switch($who->space, $twins, $full)) mcp_refuse('NotReady');
    return $tool['run']($who, $args) + array('as_of' => gmdate('Y-m-d\TH:i:s\Z'));
}
