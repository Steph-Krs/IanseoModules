<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Modules switched off on the server (admin/modules.php): the list, the block of
 * Common/DebugOverrides.php, and the menus without them.
 */
final class ModulesOffTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!defined('MENU_DIVIDER')) define('MENU_DIVIDER', '---');
        self::loadModule('AUTH', array_merge(self::LIBS, array('gate.php', 'modules-lib.php')));
        self::loadModule('BEGINNER', array('lib/levels.php', 'lib/schema.php', 'lib/steps.php', 'lib/menu-end.php'));
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['_custom_off']);
        parent::tearDown();
    }

    private static function entry(string $label, string $path): string
    {
        global $CFG;
        return $label . '|' . $CFG->ROOT_DIR . $path;
    }

    private static function page(string $module, string $page = 'index.php'): string
    {
        return self::entry($module . ' ' . $page, 'Modules/Custom/' . $module . '/' . $page);
    }

    /** The menus once every module has added its entries. */
    private static function addModules(array &$ret): void
    {
        $ret['MODS'][] = self::page('POULES');
        $ret['MODS'][] = MENU_DIVIDER;
        // A sub-menu that also holds a link to a page of ianseo, and separators.
        $ret['MODS']['TNM'] = array('TNM', self::page('TNM', 'config.php'), MENU_DIVIDER, self::entry('Table', 'Modules/RoundRobin/InsertPoint.php?team=1'));
        // An entry added to a sub-menu of the core.
        $ret['COMP']['EXPT'][] = self::page('EXPORT_LISTE');
        $ret['COMP'][] = self::page('SYNCHRO_FFTA', 'create.php');
        // A menu of its own.
        $ret['TRAINING'] = array('Training', self::page('TRAINING'), self::entry('Scores', 'Qualification/index.php'));
    }

    private static function core(): array
    {
        return array(
            'COMP' => array('Competition', self::entry('New', 'Tournament/index.php?New='), MENU_DIVIDER,
                'EXPT' => array('Export', self::entry('Export', 'Tournament/TournamentExport.php'))),
            'MODS' => array('Modules'),
        );
    }

    /** What get_which_menu() does: the modules' menus in alphabetical order, then the menus left with a title dropped. */
    private static function build(array $off): array
    {
        $GLOBALS['_custom_off'] = $off;
        $ret = self::core();
        if ($off) aut_modules_menu($ret);
        self::addModules($ret);
        foreach ($ret as $k => $v) if (count($ret[$k]) == 1) unset($ret[$k]);
        return $ret;
    }

    /* ---------- The menus ---------- */

    public function testNothingOffChangesNothing(): void
    {
        $want = self::core();
        self::addModules($want);
        $this->assertSame($want, self::build(array()));
    }

    public function testEntriesOfAModuleSwitchedOffGo(): void
    {
        $menu = self::build(array('SYNCHRO_FFTA', 'EXPORT_LISTE'));
        $this->assertArrayNotHasKey('AUT_END', $menu);
        // The separator before the entry removed stays, the sub-menu of the core still follows it.
        $this->assertSame(array('Competition', self::entry('New', 'Tournament/index.php?New='), MENU_DIVIDER,
            array('Export', self::entry('Export', 'Tournament/TournamentExport.php'))),
            array_map(static function ($e) { return is_array($e) ? array_values($e) : $e; }, array_values($menu['COMP'])));
        $this->assertArrayHasKey('TRAINING', $menu);
    }

    public function testASubMenuGoesWithItsLinksToIanseo(): void
    {
        $menu = self::build(array('TNM'));
        $this->assertSame(array('Modules', self::page('POULES')), $menu['MODS'], 'no separator left at the end either');
        $this->assertArrayNotHasKey('TRAINING', self::build(array('TRAINING')));
    }

    public function testTheMenuModulesGoesWhenAllAreOff(): void
    {
        $menu = self::build(array('EXPORT_LISTE', 'POULES', 'SYNCHRO_FFTA', 'TNM', 'TRAINING'));
        $this->assertSame(array('COMP'), array_keys($menu));
        $this->assertStringNotContainsString('Modules/Custom', json_encode($menu, JSON_UNESCAPED_SLASHES));
    }

    public function testTheCaseOfAFolderNameDoesNotMatter(): void
    {
        $this->assertArrayNotHasKey('TRAINING', self::build(array('training')));
        $this->assertTrue(aut_module_off('Training'));
        $this->assertFalse(aut_module_off('TRAINING2'));
    }

    public function testBeginnerStillFiltersAfterwards(): void
    {
        $GLOBALS['_custom_off'] = array('TNM', 'TRAINING');
        bgn_custom_levels(array());
        $ret = self::core();
        aut_modules_menu($ret);
        $ret[BeginnerMenuEnd::KEY] = new BeginnerMenuEnd($ret, bgn_menu_work(BGN_NOVICE, ''));
        self::addModules($ret);
        foreach ($ret as $k => $v) if (count($ret[$k]) == 1) unset($ret[$k]);
        $this->assertSame(array('COMP', 'MODS'), array_keys($ret));
        $this->assertStringNotContainsString('TNM', json_encode($ret));
        $this->assertStringContainsString('POULES', json_encode($ret));
    }

    /* ---------- The list ---------- */

    public function testNamesAccepted(): void
    {
        foreach (array('TNM', 'SYNCHRO_FFTA', 'My-Module2') as $ok) $this->assertTrue(aut_modules_off_name($ok), $ok);
        foreach (array('AUTH', 'auth', '_shared', '', '..', '../x', "TNM\0", 'a b', 7, null, array()) as $no) $this->assertFalse(aut_modules_off_name($no), var_export($no, true));
    }

    public function testEveryModuleOfTheListCanBeSwitched(): void
    {
        $GLOBALS['_custom_off'] = array('BEGINNER');
        $list = aut_modules_list();
        $this->assertArrayHasKey('BEGINNER', $list);
        $this->assertArrayNotHasKey('AUTH', $list);
        $this->assertTrue($list['BEGINNER']['off']);
        foreach ($list as $name => $m) {
            $this->assertNotSame('', $m['name'], $name);
            $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $m['version'], $name);
        }
    }

    /* ---------- The block of Common/DebugOverrides.php ---------- */

    public function testBlockGoesFirstAndLeavesNoTrace(): void
    {
        $other = "<?php\n// === THEME BEGIN\n\$x = 1;\n// === THEME END ===\n?>\n";
        foreach (array('', $other, "<?php\n\$CFG->x = 1;\n") as $file) {
            $with = aut_gate_block() . aut_gate_without($file);
            $this->assertSame(0, strpos($with, "<?php\n" . AUT_GATE_BEGIN));   // bytes
            $this->assertSame($file, aut_gate_without($with));
            // Written twice: one block only.
            $this->assertSame($with, aut_gate_block() . aut_gate_without($with));
        }
    }

    public function testBlockIsValidAndHarmlessWithoutTheModule(): void
    {
        $dir = sys_get_temp_dir() . '/aut_gate_' . getmypid();
        mkdir($dir . '/Common', 0777, true);
        $file = $dir . '/Common/DebugOverrides.php';
        file_put_contents($file, aut_gate_block() . "<?php\necho 'next';\n");
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file), $out, $code);
        unlink($file);
        rmdir($dir . '/Common');
        rmdir($dir);
        $this->assertSame(array(0, 'next'), array($code, implode("\n", $out)));
    }

    public function testWritingAFileLeavesNothingBehind(): void
    {
        $dir = sys_get_temp_dir() . '/aut_whole_' . getmypid();
        mkdir($dir);
        foreach (array('one', 'two') as $text) {
            $this->assertTrue(aut_write_whole($dir . '/list.json', $text));
            $this->assertSame($text, file_get_contents($dir . '/list.json'));
        }
        $this->assertSame(array('.', '..', 'list.json'), scandir($dir));
        unlink($dir . '/list.json');
        rmdir($dir);
    }
}
