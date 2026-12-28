<?php
/**
 * mcp/lib/out.php — the only way out: chosen fields, cleaned texts, bounded lists.
 *
 * A name of competition, place or club was typed by somebody: it goes out as the value of a field, never
 * inside a sentence written by a tool, and without anything that is not plain text.
 */

/** Plain text of a value typed by somebody: no markup, control nor direction characters, one line, cut. */
function mcp_clean($text, $max = 120)
{
    // Decoded first: a tag written with entities would come back to life otherwise.
    $t = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = str_replace(array('<', '>'), ' ', (string) preg_replace('/<[^<>]*>/', '', mb_convert_encoding($t, 'UTF-8', 'UTF-8')));
    $t = preg_replace('/[\x{0000}-\x{001F}\x{007F}-\x{009F}\x{200B}-\x{200F}\x{2028}-\x{202E}\x{2060}-\x{206F}\x{FEFF}\x{E0000}-\x{E007F}]+/u', ' ', $t);
    $t = trim(preg_replace('/\s+/u', ' ', (string) $t));
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}

/** Without the entries that say nothing (null, '' and empty lists): shorter answers. */
function mcp_some(array $row)
{
    return array_filter($row, function ($v) { return $v !== null && $v !== '' && $v !== array(); });
}

/** Date and time of a competition ('Y-m-d H:i:s', its local time) as ISO, without seconds; a day alone stays a day. */
function mcp_when($dt)
{
    $dt = trim((string) $dt);
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?: (\d{2}:\d{2}))?/', $dt, $m) || $m[1] === '0000-00-00') return '';
    return isset($m[2]) && $m[2] !== '00:00' ? $m[1] . 'T' . $m[2] : $m[1];
}

/** One page of a list: ['items', 'more', 'page']. */
function mcp_paged(array $rows, $page, callable $one)
{
    $from = (max(1, intval($page)) - 1) * MCP_ROWS;
    return array('items' => array_values(array_map($one, array_slice($rows, $from, MCP_ROWS))), 'more' => count($rows) > $from + MCP_ROWS,
        'total' => count($rows));
}

/** Refusal said to the assistant, in the language of the connection. */
class McpRefusal extends Exception
{
}

function mcp_refuse($key, $a = null)
{
    throw new McpRefusal(mcp_t($key, $a));
}

function mcp_t($key, $a = null)
{
    return aut_text($key, $a, 'mcp');
}
