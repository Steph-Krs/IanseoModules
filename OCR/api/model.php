<?php
/**
 * One of the reading networks (assets/model/), for the pages and their workers.
 *
 *   GET name=arrow|digit|number|text  v=<the network's print>
 *
 * Through a script rather than as a file, for the browser to keep it as long as its weights do not
 * change (v), whatever the server says of its files. The networks are published with the module: no
 * access to check, so ianseo is not loaded and no session is locked.
 */

$name = (string)($_GET['name'] ?? '');
$file = dirname(__DIR__) . '/assets/model/' . $name . '.bin';
if (!in_array($name, ['arrow', 'digit', 'number', 'text'], true) || !is_file($file)) {
    http_response_code(404);
    exit;
}
$tag = '"' . filemtime($file) . '-' . filesize($file) . '"';
header('Content-Type: application/octet-stream');
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $tag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) {
    http_response_code(304);
    exit;
}
header('Content-Length: ' . filesize($file));
readfile($file);
