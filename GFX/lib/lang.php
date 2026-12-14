<?php
/**
 * Translations of the broadcast graphics module, resolved the way the core's get_text() is.
 *
 * The core loads Common/Languages/en/<Module>.php, then merges the user's language over it,
 * so a key missing from a translation falls back to English instead of disappearing. This
 * does the same with the module's own languages/ folder: a custom module cannot put files in
 * Common/Languages/ without the next ianseo update erasing them.
 *
 * Two languages can be in use at once: the operator's, for the control pages, and the one
 * chosen for the pictures on air, which the output page asks for explicitly.
 *
 * Loaded by menu.php on every ianseo page, so it defines functions only and touches neither
 * the database nor the disk beyond reading its own files.
 */

if (!function_exists('gfx_text')) {

    /**
     * Language codes the module ships, in the order the settings offer them.
     *
     * @return string[]
     */
    function gfx_languages() {
        return ['en', 'fr', 'it', 'de', 'es'];
    }

    /**
     * Language code currently selected in ianseo, lower-case.
     *
     * @return string Such as 'fr' or 'pt-br'.
     */
    function gfx_lang_code() {
        if (!function_exists('SelectLanguage')) return 'en';
        // bytes: a language code is ASCII by definition, nothing to fold.
        $code = strtolower((string)SelectLanguage());
        return $code !== '' ? $code : 'en';
    }

    /**
     * The whole string table of a language, English underneath.
     *
     * @param string|null $code Language wanted; the operator's when null.
     * @return array Key to translated string.
     */
    function gfx_lang_all($code = null) {
        static $cache = [];
        $code = $code === null ? gfx_lang_code() : (string)$code;
        if (isset($cache[$code])) return $cache[$code];

        $dir  = dirname(__DIR__) . '/languages/';
        $lang = [];
        if (is_file($dir . 'en.php')) include $dir . 'en.php';
        $strings = is_array($lang) ? $lang : [];

        // Regional codes (fr-ca, pt-br) try the exact code, then the base language.
        foreach (array_unique([$code, mb_substr($code, 0, 2)]) as $try) {
            if ($try === 'en' || !preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $try)) continue;
            if (!is_file($dir . $try . '.php')) continue;
            $lang = [];
            include $dir . $try . '.php';
            if (is_array($lang)) $strings = array_merge($strings, $lang);
            break;
        }
        return $cache[$code] = $strings;
    }

    /**
     * Translate a key in the operator's language.
     *
     * @param string $key Key defined in languages/en.php.
     * @param mixed $a Value substituted for {$a}, or an array for {$a[name]}.
     * @return string The translated text, or the core's marker for an unknown key.
     */
    function gfx_text($key, $a = null) {
        $strings = gfx_lang_all();
        if (!isset($strings[$key])) {
            return '[[' . $key . ']@[' . gfx_lang_code() . ']@[GFX]]';
        }
        $result = $strings[$key];
        if (is_null($a)) return $result;
        if (is_scalar($a)) return str_replace('{$a}', (string)$a, $result);
        foreach ((array)$a as $k => $v) {
            $result = str_replace('{$a[' . $k . ']}', (string)$v, $result);
        }
        return $result;
    }

    /**
     * Escape a value for HTML text or a double-quoted attribute.
     *
     * @param mixed $s
     * @return string
     */
    function gfx_esc($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Translated text, escaped for HTML.
     *
     * @param string $key
     * @param mixed $a
     * @return string
     */
    function gfx_t($key, $a = null) {
        return gfx_esc(gfx_text($key, $a));
    }

    /**
     * The strings shown on air, in the language chosen for the pictures.
     *
     * They are the keys starting with "Air" in the language files, published to the output
     * page without their prefix.
     *
     * @param string $code
     * @return array
     */
    function gfx_air_strings($code) {
        $out = [];
        foreach (gfx_lang_all($code) as $k => $v) {
            // bytes: the keys are ASCII identifiers.
            if (strncmp($k, 'Air', 3) === 0) $out[substr($k, 3)] = $v;
        }
        return $out;
    }
}
