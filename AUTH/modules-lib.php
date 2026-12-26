<?php
/**
 * modules-lib.php — switching the modules of Custom/ on and off (page admin/modules.php), and what a
 * module switched off leaves in the menus. The pages themselves are closed by gate.php.
 *
 * Loaded by the page, and by menu.php only while a module is off.
 */

require_once __DIR__ . '/gate.php';

define('AUT_GATE_BEGIN', '// === AUTH MODULES BEGIN');
define('AUT_GATE_END', '// === AUTH MODULES END ===');

/* ------------------------------------------------------------------ */
/* The modules installed                                                */
/* ------------------------------------------------------------------ */

/**
 * Modules that can be switched: the folders of Custom/ holding a module.json, AUTH excepted.
 * @return array folder => ['name', 'text' (what it does, may be ''), 'version', 'off', 'update' (bool: has an update page)]
 */
function aut_modules_list()
{
    $out = array();
    $shared = is_file(dirname(__DIR__) . '/_shared/update-ui.php');
    foreach (glob(dirname(__DIR__) . '/*/module.json') ?: array() as $file) {
        $dir = dirname($file);
        $name = basename($dir);
        if (!aut_modules_off_name($name)) continue;
        $about = aut_modules_json($dir . '/store.json');
        $out[$name] = array(
            'name' => aut_modules_title($dir, $about),
            'text' => aut_modules_lang($about['summary'] ?? null),
            'version' => (string) (aut_modules_json($dir . '/version.json')['version'] ?? ''),
            'off' => aut_module_off($name),
            'update' => $shared && is_file($dir . '/admin/update.php'),
        );
    }
    uasort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
    return $out;
}

/** A JSON file as an array; empty when it is absent or unreadable. */
function aut_modules_json($file)
{
    $json = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    return is_array($json) ? $json : array();
}

/** A text given per language in store.json: the visitor's, else English. */
function aut_modules_lang($texts)
{
    if (!is_array($texts)) return '';
    return trim((string) ($texts[mb_substr(aut_lang_code(), 0, 2)] ?? $texts['en'] ?? ''));
}

/** Name of a module: its catalogue file, else the title of its README, else its folder. */
function aut_modules_title($dir, array $about)
{
    $folder = basename($dir);
    $name = aut_modules_lang($about['name'] ?? null);
    if ($name !== '') return $name;
    $files = array('README_' . $folder . '.md', 'README_' . $folder . '_FR.md');
    if (mb_substr(aut_lang_code(), 0, 2) === 'fr') $files = array_reverse($files);
    foreach ($files as $file) {
        $head = is_file($dir . '/' . $file) ? (string) @file_get_contents($dir . '/' . $file, false, null, 0, 400) : '';
        if (preg_match('/^\s*#\s+(.+)$/mu', mb_scrub($head, 'UTF-8'), $m)) {
            return trim(preg_replace('/^' . preg_quote($folder, '/') . '\s+[—–-]\s+/u', '', trim($m[1])));
        }
    }
    return $folder;
}

/* ------------------------------------------------------------------ */
/* Saving the choice                                                    */
/* ------------------------------------------------------------------ */

/**
 * Keeps the list of the modules switched off, and puts the block of Common/DebugOverrides.php in
 * place (or takes it away when nothing needs it).
 * @return bool False when the list could not be written: nothing has changed then. The block has its
 *              own check, aut_gate_ready().
 */
function aut_modules_off_save(array $off)
{
    $off = array_values(array_unique(array_filter($off, 'aut_modules_off_name')));
    sort($off);
    $file = aut_modules_off_file();
    if ($off) {
        if (!aut_write_whole($file, json_encode(array('off' => $off), JSON_PRETTY_PRINT) . "\n")) return false;
    } elseif (is_file($file) && !@unlink($file)) {
        return false;
    }
    $GLOBALS['_custom_off'] = $off;
    aut_gate_install(aut_gate_needed());
    return true;
}

/** Replaces a file in one go: it is read on every request, never half written. */
function aut_write_whole($file, $content)
{
    $tmp = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
        if (is_file($file)) @chmod($tmp, fileperms($file) & 0777);
        if (@rename($tmp, $file)) return true;
    }
    // Windows keeps a file that has just received read-only rights.
    @chmod($tmp, 0666);
    @unlink($tmp);
    // A folder closed to new files, or a file held open by Windows.
    return @file_put_contents($file, $content, LOCK_EX) !== false;
}

/** The core's file that config.php includes on every request, and that no update of ianseo replaces. */
function aut_gate_file()
{
    global $CFG;
    return $CFG->DOCUMENT_PATH . 'Common/DebugOverrides.php';
}

/** The block, a PHP section of its own. Does nothing without AUTH, and cannot break a page. */
function aut_gate_block()
{
    $gate = "__DIR__ . '/../Modules/Custom/" . basename(__DIR__) . "/gate.php'";
    return "<?php\n"
        . AUT_GATE_BEGIN . " - modules switched off on this server. Managed from the page\n"
        . '// Modules/Custom/' . basename(__DIR__) . "/admin/modules.php, does nothing once that module is removed.\n"
        . 'try { if (is_file(' . $gate . ')) { include_once ' . $gate . "; aut_gate(); } } catch (\\Throwable \$autError) {}\n"
        . AUT_GATE_END . "\n"
        . "?>\n";
}

/** The content of that file without the block. */
function aut_gate_without($content)
{
    $pattern = '/<\?php\s*' . preg_quote(AUT_GATE_BEGIN, '/') . '.*?' . preg_quote(AUT_GATE_END, '/') . '\s*\?>\n?/s';
    $rest = preg_replace($pattern, '', (string) $content);
    return $rest === null ? (string) $content : $rest;
}

/** Puts the block first in the file (before those of other modules, which may be off), or removes it. */
function aut_gate_install($on)
{
    $file = aut_gate_file();
    $old = is_file($file) ? (string) @file_get_contents($file) : '';
    $new = ($on ? aut_gate_block() : '') . aut_gate_without($old);
    if ($new === $old) return true;
    $done = trim($new) === '' ? @unlink($file) : aut_write_whole($file, $new);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    return $done;
}

/** Is the block needed? A module is off, or ISK Pro is open (aut_isk_handshake). */
function aut_gate_needed()
{
    return aut_modules_off() || aut_isk_pro_open();
}

/** Is the block in place, first in the file? */
function aut_gate_ready()
{
    $file = aut_gate_file();
    // bytes: strpos on the start of a file we wrote ourselves.
    return is_file($file) && strpos((string) @file_get_contents($file), aut_gate_block()) === 0;
}

/* ------------------------------------------------------------------ */
/* The menus                                                            */
/* ------------------------------------------------------------------ */

/**
 * Called by menu.php, the first of the modules' in alphabetical order, while a module is off. The
 * modules that follow add their entries as usual, unless they look at $GLOBALS['_custom_off']
 * themselves: those of the modules switched off are taken away at the end (AutMenuEnd).
 */
function aut_modules_menu(array &$ret)
{
    // What some of them print from their menu.php goes once per page: marked as already done.
    foreach (array('GUIDE' => '_guide_panel_done', 'PRONO' => '_prono_bar_done', 'THEME' => '_thm_css_done', 'TNM' => '_tnm_nav_done') as $name => $mark) {
        if (aut_module_off($name)) $GLOBALS[$mark] = true;
    }
    // TRAINING replaces the whole menu during a training, unless this cookie asks for the full one.
    if (aut_module_off('TRAINING')) $_COOKIE['TRN_FULL'] = '1';
    // The catalogue no longer keeps the modules up to date: they show their own update entry again.
    if (aut_module_off('STORE')) $GLOBALS['_store_handled'] = array();

    $ret[AutMenuEnd::KEY] = new AutMenuEnd($ret, aut_menu_titles($ret));
}

/** Titles of the sub-menus of each menu: [menu key => [title => true]]. Their keys may change later. */
function aut_menu_titles(array $menus)
{
    $out = array();
    foreach ($menus as $key => $menu) {
        if (!is_array($menu)) continue;
        $out[$key] = array();
        foreach ($menu as $entry) if (is_array($entry)) $out[$key][aut_menu_title($entry)] = true;
    }
    return $out;
}

/** Title of a sub-menu: its first entry. */
function aut_menu_title(array $menu)
{
    $first = reset($menu);
    return is_string($first) ? $first : '';
}

/** The modules an entry (or a whole sub-menu) leads to: [number switched off, number on]. */
function aut_menu_links($entry)
{
    if (is_array($entry)) {
        $sum = array(0, 0);
        foreach ($entry as $one) foreach (aut_menu_links($one) as $i => $n) $sum[$i] += $n;
        return $sum;
    }
    if (!is_string($entry) || !preg_match('~^[^|]*\|[^|?#]*/Modules/Custom/([^/|?#]+)/~i', $entry, $m)) return array(0, 0);
    return aut_module_off($m[1]) ? array(1, 0) : array(0, 1);
}

/**
 * A menu without the entries of the modules switched off. $known: titles of the sub-menus that were
 * there before the modules; any other whose modules are all off goes as a whole, with the links to
 * pages of ianseo it may hold. The title of the menu stays, the core drops a menu left with it alone.
 */
function aut_menu_without(array $menu, array $known = array())
{
    $out = array();
    $removed = false;
    $first = true;
    foreach ($menu as $key => $entry) {
        if ($first && !is_array($entry)) {
            $out[$key] = $entry;
            $first = false;
            continue;
        }
        $first = false;
        list($off, $on) = aut_menu_links($entry);
        if ($off && is_array($entry) && ($on || isset($known[aut_menu_title($entry)]))) {
            $entry = aut_menu_without($entry);
            $off = count($entry) < 2;
        }
        if ($off) $removed = true; else $out[$key] = $entry;
    }
    if (!$removed) return $menu;
    // Separators left at an end, or next to one another.
    $clean = array();
    $wait = null;
    foreach ($out as $key => $entry) {
        if (is_string($entry) && $entry === MENU_DIVIDER) {
            if (count($clean) > 1 && $wait === null) $wait = $key;
            continue;
        }
        if ($wait !== null) $clean[$wait] = MENU_DIVIDER;
        $wait = null;
        $clean[$key] = $entry;
    }
    return $clean;
}

/**
 * Work on the menu once every module has added its entries: after the last menu.php the core counts
 * each menu, to drop those left with their title alone. An object left among the menus is called at
 * that very moment, and dropped in turn since it counts for one. (BEGINNER does the same.)
 */
final class AutMenuEnd implements Countable
{
    /** Its key among the menus. */
    const KEY = 'AUT_END';

    private $menu;
    private $known;

    public function __construct(array &$menu, array $known)
    {
        $this->menu = &$menu;
        $this->known = $known;
    }

    #[\ReturnTypeWillChange]
    public function count()
    {
        if ($this->known === null) return 1;
        $known = $this->known;
        $this->known = null;
        $counted = true;   // the menus placed before this object have been counted already
        foreach (array_keys($this->menu) as $key) {
            if ($key === self::KEY) $counted = false;
            if (!is_array($this->menu[$key])) continue;
            list($off, $on) = aut_menu_links($this->menu[$key]);
            if (!$off) continue;
            $this->menu[$key] = isset($known[$key]) || $on ? aut_menu_without($this->menu[$key], $known[$key] ?? array())
                : array_slice($this->menu[$key], 0, 1);
            if ($counted && count($this->menu[$key]) === 1) unset($this->menu[$key]);
        }
        return 1;
    }

    /** Should the core stop counting: a plain separator, no error. */
    public function __toString()
    {
        return defined('MENU_DIVIDER') ? MENU_DIVIDER : '';
    }
}
