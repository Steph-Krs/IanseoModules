<?php
/**
 * Is the module switched off on this server?
 *
 * The pages of ianseo are closed by the module that holds the switch (AUTH, page "Active modules").
 * The public address and the command line never load ianseo's config.php: they read its list here.
 * No list, or no such module: the module is on.
 */
function prono_closed(): bool
{
    $file = dirname(__DIR__, 2) . '/AUTH/modules-off.local.json';
    $json = @is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    foreach (is_array($json['off'] ?? null) ? $json['off'] : [] as $name) {
        if (is_string($name) && strcasecmp($name, basename(dirname(__DIR__))) === 0) return true;
    }
    return false;
}
