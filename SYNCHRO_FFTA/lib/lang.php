<?php
/**
 * Translations of SYNCHRO_FFTA, resolved the way the core's get_text() is.
 *
 * The core loads Common/Languages/en/<Module>.php, then merges the user's language over it, so a
 * key missing from a translation falls back to English instead of disappearing. This does the same
 * with the module's own languages/ folder: a custom module cannot put files in Common/Languages/
 * without the next ianseo update erasing them. One $lang array per file, as in the core.
 *
 * Loaded by menu.php on every ianseo page: functions only, no database, no disk beyond its files.
 */

if (!function_exists('sfa_text')) {

    /** Language code selected in ianseo, lower case ("fr", "pt-br"…). */
    function sfa_lang_code(): string
    {
        if (!function_exists('SelectLanguage')) return 'en';
        // bytes: a language code is ASCII by definition, nothing to fold.
        $code = strtolower((string) SelectLanguage());
        return $code !== '' ? $code : 'en';
    }

    /** The whole string table of a language (the current one by default), English underneath. */
    function sfa_lang_all(?string $code = null): array
    {
        static $cache = [];
        $code = $code ?? sfa_lang_code();
        if (isset($cache[$code])) return $cache[$code];
        $dir = dirname(__DIR__) . '/languages/';
        $lang = [];
        if (is_file($dir . 'en.php')) include $dir . 'en.php';
        $strings = is_array($lang) ? $lang : [];
        // Regional codes (fr-ca, pt-br) try the exact code, then the base language.
        foreach (array_unique([$code, mb_substr($code, 0, 2)]) as $try) {
            if ($try === 'en' || !preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $try) || !is_file($dir . $try . '.php')) continue;
            $lang = [];
            include $dir . $try . '.php';
            if (is_array($lang)) $strings = array_merge($strings, $lang);
            break;
        }
        return $cache[$code] = $strings;
    }

    /**
     * A translated text. $a replaces {$a}, or {$a[name]} for each key of an array. $code asks for
     * a given language instead of the user's. An unknown key gives the core's marker, which the
     * test bench looks for.
     */
    function sfa_text(string $key, $a = null, ?string $code = null): string
    {
        $strings = sfa_lang_all($code);
        if (!isset($strings[$key])) return '[[' . $key . ']@[' . ($code ?? sfa_lang_code()) . ']@[SYNCHRO_FFTA]]';
        $s = $strings[$key];
        if ($a === null) return $s;
        if (is_scalar($a)) return str_replace('{$a}', (string) $a, $s);
        foreach ((array) $a as $k => $v) $s = str_replace('{$a[' . $k . ']}', (string) $v, $s);
        return $s;
    }

    /** Escapes for HTML text or a double-quoted attribute. */
    function sfa_e($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /** A translated text, escaped for HTML. */
    function sfa_t(string $key, $a = null): string
    {
        return sfa_e(sfa_text($key, $a));
    }

    /**
     * The texts a page script needs, as a JSON object for its T() helper: [key => text]. The
     * script defines function T(k) { return SFA_T[k] || k; }.
     */
    function sfa_js_texts(array $keys): string
    {
        $out = [];
        foreach ($keys as $k) $out[$k] = sfa_text($k);
        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
