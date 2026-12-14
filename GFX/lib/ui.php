<?php
/**
 * Small HTML helpers shared by the settings page and the video computer setup page.
 */

/**
 * One settings block.
 *
 * @param string $title Translation key.
 * @param string $body HTML.
 * @param string $note Translation key of the explanation, or ''.
 * @return string
 */
function gfx_block($title, $body, $note = '') {
    return '<fieldset class="gfx-grp"><legend>' . gfx_t($title) . '</legend>'
        . ($note !== '' ? '<div class="gfx-note">' . gfx_t($note) . '</div>' : '') . $body . '</fieldset>';
}

/**
 * Numbered steps: translated strings, steps separated by "|". Several keys make one list whose
 * numbering runs on (installation steps of a system, then the steps every system shares).
 *
 * @param string|string[] $keys
 * @return string
 */
function gfx_steps($keys) {
    $out = '';
    foreach ((array)$keys as $key) {
        foreach (explode('|', gfx_text($key)) as $step) $out .= '<li>' . gfx_esc(trim($step)) . '</li>';
    }
    return '<ol class="gfx-steps">' . $out . '</ol>';
}

/**
 * A select built from value => label pairs.
 *
 * @param string $name
 * @param array $options
 * @param string $current
 * @param string $attr
 * @return string
 */
function gfx_select($name, array $options, $current, $attr = '') {
    $html = '<select name="' . gfx_esc($name) . '"' . $attr . '>';
    foreach ($options as $v => $label) {
        $html .= '<option value="' . gfx_esc($v) . '"' . ((string)$v === (string)$current ? ' selected' : '') . '>' . gfx_esc($label) . '</option>';
    }
    return $html . '</select>';
}
