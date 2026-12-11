<?php
/**
 * Path and schema helpers of the Interactive Guide module.
 *
 * These are faithful copies of the functions the module used to borrow from
 * _shared/paths.php and _shared/schema-lib.php, renamed under the module's own
 * prefix. The module catalogue installs a module by copying its folder alone,
 * so _shared/ is not there on every server; borrowing from it made menu.php —
 * included on every ianseo page — call a function that did not exist, which
 * took the whole installation down. Owning the copies gives the module a single
 * behaviour, whatever else is installed beside it.
 *
 * Loaded by lib/guide-lib.inc.php, hence on every page: nothing here writes
 * unless asked to, and nothing here can abort the page.
 */

/* =======================================================================
 * Paths
 * =====================================================================*/

/**
 * ianseo document root (the directory holding config.php), or null.
 *
 * Found by walking up rather than counting directory levels, so the module keeps
 * working wherever it is installed. The Common/ check matters: a module may ship
 * its own config.php, and stopping at the first one found would pick the wrong
 * root.
 *
 * @param string $start File or directory to search upwards from.
 * @return string|null Absolute path without trailing slash.
 */
function guide_root_dir($start) {
    static $cache = [];
    if (isset($cache[$start])) return $cache[$start];

    $cur = is_dir($start) ? $start : dirname($start);
    // 12 levels is far beyond any realistic install depth and stops runaway loops
    // on exotic filesystems where dirname() never reaches a fixed point.
    for ($i = 0; $i < 12; $i++) {
        if (is_file($cur . '/config.php') && is_dir($cur . '/Common')) {
            return $cache[$start] = $cur;
        }
        $parent = dirname($cur);
        if ($parent === $cur) break;
        $cur = $parent;
    }
    return $cache[$start] = null;
}

/**
 * Web URL of a directory inside the ianseo tree, with a trailing slash.
 *
 * Derived from the filesystem position, so it follows the module when it moves
 * and honours whatever ROOT_DIR the installation is served under.
 *
 * @param string $dir Absolute path inside the ianseo document root.
 * @return string URL such as "/Modules/Custom/GUIDE/".
 */
function guide_url($dir) {
    global $CFG;

    $base = isset($CFG->ROOT_DIR) ? rtrim($CFG->ROOT_DIR, '/') : '';
    $root = guide_root_dir($dir);
    $real = realpath(is_dir($dir) ? $dir : dirname($dir));
    $rroot = $root === null ? false : realpath($root);

    // Compare with the separator appended so that a sibling directory sharing a
    // name prefix (…/htdocs2) is not mistaken for a child of …/htdocs.
    // bytes throughout here: these are filesystem paths compared and cut at
    // offsets strncmp and strlen produce, and those count bytes.
    if ($real === false || $rroot === false
        || strncmp($real . DIRECTORY_SEPARATOR, $rroot . DIRECTORY_SEPARATOR, strlen($rroot) + 1) !== 0) {
        // Outside the document root (a symbolic link, an unusual layout): the
        // conventional place is a better answer than an empty URL, which would
        // point every link of the module at the ianseo home page.
        return $base . '/Modules/Custom/' . basename(is_dir($dir) ? $dir : dirname($dir)) . '/';
    }

    // bytes: cutting the path at the byte offset strlen just produced.
    $rel = str_replace('\\', '/', substr($real, strlen($rroot)));
    return $base . rtrim($rel, '/') . '/';
}

/**
 * Cache-busting suffix for a static asset, based on its modification time.
 *
 * Browsers hold on to a stale guide.js long after a module update, producing
 * symptoms that look like server-side bugs. Returns "" when the file is gone so
 * a caller can still build a usable URL.
 *
 * @param string $file Absolute path to the asset.
 * @return string Such as "?v=1716903254", ready to append to the URL.
 */
function guide_asset_version($file) {
    $t = @filemtime($file);
    return $t ? '?v=' . $t : '';
}

/* =======================================================================
 * Schema
 *
 * safe_w_sql() reports a failure through safe_error(), which sends a 404 and
 * calls exit(): nothing catches it. A single failing statement in the schema
 * function would therefore stop it half way, and every table declared after the
 * failure would never be created. These helpers test with information_schema
 * first (a catalog, so it never errors on a missing table) and wrap their own
 * writes, so an unexpected failure means "not done yet, retry next session".
 * =====================================================================*/

/**
 * What kind of object carries this name in the current database.
 *
 * MySQL and MariaDB compare table names case-insensitively unless
 * lower_case_table_names=0, so this matches the way the server itself resolves
 * the name; it cannot be used to detect a casing mistake.
 *
 * @param string $name Table or view name.
 * @return string|null 'BASE TABLE', 'VIEW', or null when nothing carries the name.
 */
function guide_table_type($name) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) return null;

    $rs = safe_r_sql(
        "SELECT TABLE_TYPE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . StrSafe_DB($name) . " LIMIT 1",
        false,
        true   // $force: return false instead of killing the page
    );
    if (!$rs) return null;

    $row = safe_fetch($rs);
    return $row ? $row->TABLE_TYPE : null;
}

/**
 * Does a base table (not a view) with this name exist?
 *
 * @param string $name Table name.
 * @return bool
 */
function guide_table_exists($name) {
    return guide_table_type($name) === 'BASE TABLE';
}

/**
 * Does this column exist on this table?
 *
 * @param string $table Table name.
 * @param string $column Column name.
 * @return bool False when the table itself is missing.
 */
function guide_column_exists($table, $column) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return false;
    if (!preg_match('/^[A-Za-z0-9_]+$/', $column)) return false;

    $rs = safe_r_sql(
        "SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = "  . StrSafe_DB($table) . "
           AND COLUMN_NAME = " . StrSafe_DB($column) . " LIMIT 1",
        false,
        true
    );
    return $rs ? (bool)safe_fetch($rs) : false;
}

/**
 * Run a write that must never be able to abort the caller.
 *
 * safe_w_sql() takes a list of tolerated mysqli error numbers, but it can also
 * raise mysqli_sql_exception depending on the driver's error reporting mode, so
 * the call needs a try/catch as well as the list.
 *
 * @param string $sql Statement to execute.
 * @param array $tolerate mysqli error numbers to accept as success.
 * @return bool True when the statement ran without an untolerated error.
 */
function guide_try_write($sql, $tolerate = []) {
    try {
        safe_w_sql($sql, false, array_merge([0], $tolerate));
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Add a column only if it is missing, without ever being fatal.
 *
 * MUST be called AFTER the CREATE TABLE of the same table. Before it, this
 * returns false on a fresh installation and the column only appears at the next
 * session.
 *
 * @param string $table Table to alter.
 * @param string $column Column to add.
 * @param string $definition SQL type and clauses, e.g. "TINYINT(1) NOT NULL DEFAULT 0".
 * @param string $after Optional column name to place it after.
 * @return bool TRUE ONLY when the column was just added. Gate every data
 *              migration on this: the schema body replays each session.
 */
function guide_add_column($table, $column, $definition, $after = '') {
    if (!guide_table_exists($table)) return false;
    if (guide_column_exists($table, $column)) return false;
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return false;
    if (!preg_match('/^[A-Za-z0-9_]+$/', $column)) return false;

    $pos = ($after !== '' && preg_match('/^[A-Za-z0-9_]+$/', $after)) ? " AFTER `$after`" : '';
    if (!guide_try_write("ALTER TABLE `$table` ADD COLUMN `$column` $definition$pos")) return false;

    // Confirm rather than trust: an ALTER tolerated as a known error code would
    // otherwise be reported as a successful migration.
    return guide_column_exists($table, $column);
}

/**
 * Rename a table, keeping the data.
 *
 * MUST be called BEFORE the CREATE TABLE of $new: in the other order CREATE
 * makes an empty table, the rename then refuses to run because its target
 * exists, and the module serves empty data with no SQL error anywhere.
 *
 * Idempotent across sessions:
 *   - old is a base table, new absent  -> rename
 *   - both are base tables             -> refuse: a human decides which wins
 *   - old absent, or not a base table  -> nothing to do
 *
 * @param string $old Current table name.
 * @param string $new Target table name.
 * @return string 'renamed', 'conflict', 'absent' or 'failed'.
 */
function guide_rename_table($old, $new) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $old)) return 'failed';
    if (!preg_match('/^[A-Za-z0-9_]+$/', $new)) return 'failed';

    if (guide_table_type($old) !== 'BASE TABLE') return 'absent';
    if (guide_table_type($new) !== null)          return 'conflict';

    if (!guide_try_write("RENAME TABLE `$old` TO `$new`")) return 'failed';
    return guide_table_exists($new) ? 'renamed' : 'failed';
}

/**
 * Drop a view, and only a view: called with the name of a base table it does
 * nothing, so a wrong name cannot destroy data.
 *
 * @param string $name View name.
 * @return bool True when no view carries the name any more.
 */
function guide_drop_view($name) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) return false;

    $type = guide_table_type($name);
    if ($type !== 'VIEW') return $type === null;
    return guide_try_write("DROP VIEW `$name`");
}
