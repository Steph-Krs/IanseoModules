<?php
/** The menu filter of BEGINNER: what each level shows, and what it must never touch. */
final class MenuFilterTest extends IanseoTestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!defined('MENU_DIVIDER')) define('MENU_DIVIDER', '---');
        self::loadModule('BEGINNER', array('lib/levels.php', 'lib/schema.php', 'lib/steps.php', 'lib/menu-end.php'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        unset($_SESSION['MenuFinIDo'], $_SESSION['MenuFinTDo']);
        bgn_custom_levels(array());
    }

    private static function entry(string $label, string $path): string
    {
        global $CFG;
        return $label . '|' . $CFG->ROOT_DIR . $path;
    }

    private static function menu(): array
    {
        return array(
            'COMP' => array(
                'Competition',
                self::entry('Open', 'index.php'),
                MENU_DIVIDER,
                self::entry('Training', 'Final/ManTraining.php'),
                MENU_DIVIDER,
                self::entry('Info', 'Main.php'),
                'BLOCK' => array(self::entry('Security', 'Tournament/BlockTour.php'), self::entry('Lock', 'Tournament/BlockTour.php')),
                'EXPT' => array('Export', self::entry('Export', 'Tournament/TournamentExport.php'),
                    self::entry('With photos', 'Tournament/TournamentExport.php?Complete=1')),
                MENU_DIVIDER,
                self::entry('Field', 'Final/FopSetup.php'),
            ),
            'PRNT' => array('Printout', self::entry('Final rounds', 'Final/PrintOut.php'), self::entry('New page', 'Some/NewPage.php')),
            'MODS' => array('Modules', self::entry('Flags', 'Modules/Boinx/ManageTVFlags.php'),
                'TNM' => array('TNM', self::entry('Scan', 'Modules/Barcodes/GetRobinScoreBarCode.php'))),
            'TRAINING' => array('Training', self::entry('Table', 'Qualification/index.php')),
        );
    }

    public function testExpertChangesNothing(): void
    {
        $this->assertSame(self::menu(), bgn_filter(self::menu(), BGN_EXPERT));
    }

    public function testNoviceKeepsTheEssentialsWithoutLooseSeparators(): void
    {
        $menu = bgn_filter(self::menu(), BGN_NOVICE);
        $this->assertSame(array('Competition', self::entry('Open', 'index.php'), MENU_DIVIDER, self::entry('Info', 'Main.php'),
            array('Export', self::entry('With photos', 'Tournament/TournamentExport.php?Complete=1'))),
            array_map(static function ($e) { return is_array($e) ? array_values($e) : $e; }, array_values($menu['COMP'])));
    }

    public function testEveryNovicePageIsAlsoShownToTheIntermediate(): void
    {
        $novice = bgn_filter(self::menu(), BGN_NOVICE);
        $intermediate = bgn_filter(self::menu(), BGN_INTERMEDIATE);
        foreach ($novice as $key => $menu) {
            $this->assertSame(array(), array_diff_key($menu, $intermediate[$key]), $key);
        }
        $this->assertContains(self::entry('Training', 'Final/ManTraining.php'), $intermediate['COMP']);
        $this->assertArrayNotHasKey('BLOCK', $intermediate['COMP']);
    }

    public function testUnknownPagesAndOtherModulesStay(): void
    {
        $menu = bgn_filter(self::menu(), BGN_NOVICE);
        $this->assertContains(self::entry('New page', 'Some/NewPage.php'), $menu['PRNT']);
        $this->assertSame(self::menu()['MODS']['TNM'], $menu['MODS']['TNM']);
        $this->assertSame(self::menu()['TRAINING'], $menu['TRAINING']);
        $this->assertNotContains(self::entry('Flags', 'Modules/Boinx/ManageTVFlags.php'), $menu['MODS']);
        $this->assertTrue(bgn_shows('Manual|https://www.ianseo.net/Release/Manual_ENG.pdf', BGN_NOVICE));
    }

    public function testAnAlertOfTheCoreIsNeverHidden(): void
    {
        $this->assertFalse(bgn_shows(self::entry('Swaps', 'Final/SwapMatches.php'), BGN_NOVICE));
        $this->assertTrue(bgn_shows(self::entry('Swaps <b class="ShootOffMenu">(1M)</b>', 'Final/SwapMatches.php'), BGN_NOVICE));
    }

    public function testFinalRoundsComeWithTheCompetition(): void
    {
        $entry = self::entry('Final rounds', 'Final/PrintOut.php');
        $this->assertFalse(bgn_shows($entry, BGN_NOVICE));
        $this->assertTrue(bgn_shows($entry, BGN_INTERMEDIATE));
        $_SESSION['MenuFinIDo'] = true;
        $this->assertTrue(bgn_shows($entry, BGN_NOVICE));
    }

    public function testTheAdministratorDecidesForEveryPage(): void
    {
        bgn_custom_levels(array('Main.php' => BGN_EXPERT, 'Final/ManTraining.php' => BGN_NOVICE,
            'Qualification/index.php' => BGN_INTERMEDIATE, 'Modules/Barcodes/GetRobinScoreBarCode.php' => BGN_EXPERT));
        $menu = bgn_filter(self::menu(), BGN_NOVICE);
        $this->assertNotContains(self::entry('Info', 'Main.php'), $menu['COMP']);
        $this->assertContains(self::entry('Training', 'Final/ManTraining.php'), $menu['COMP']);
        $this->assertSame(array('Training'), $menu['TRAINING']);
        $this->assertArrayNotHasKey('TNM', $menu['MODS']);
        $this->assertSame(self::menu()['TRAINING'], bgn_filter(self::menu(), BGN_INTERMEDIATE)['TRAINING']);
        $this->assertSame(self::menu(), bgn_filter(self::menu(), BGN_EXPERT));
    }

    public function testTheModuleItselfIsNeverHidden(): void
    {
        bgn_custom_levels(array('Modules/Custom/BEGINNER/index.php' => BGN_EXPERT));
        $this->assertTrue(bgn_shows(self::entry('Steps', 'Modules/Custom/BEGINNER/index.php'), BGN_NOVICE));
    }

    public function testAnEntryIsAddedAfterItsAnchorOrNotAtAll(): void
    {
        $menu = self::menu()['COMP'];
        $added = bgn_add_after($menu, 'Main.php', 'Steps|x');
        $this->assertCount(count($menu) + 1, $added);
        $values = array_values($added);
        $this->assertSame('Steps|x', $values[array_search(self::entry('Info', 'Main.php'), $values, true) + 1]);
        $this->assertSame($menu['EXPT'], $added['EXPT']);
        $this->assertSame($menu, bgn_add_after($menu, 'Elsewhere.php', 'Steps|x'));
    }

    public function testTheFilterRunsAfterTheOtherModules(): void
    {
        // What get_which_menu() does: the menus of the modules, then the empty ones dropped.
        $ret = self::menu() + array('EMPTY' => array('Empty'));
        $ret['MODS']['BEGINNER'] = array('Display', self::entry('Steps', 'Modules/Custom/BEGINNER/index.php'));
        $ret[BeginnerMenuEnd::KEY] = new BeginnerMenuEnd($ret, bgn_menu_work(BGN_NOVICE, 'Steps|/x'));
        array_splice($ret['COMP'], 1, 0, self::entry('Added later', 'Final/RunningEvent.php'));
        $ret['LATER'] = array('Later', self::entry('Page', 'Modules/Custom/LATER/index.php'));
        $ret['ALONE'] = array('Alone');
        foreach ($ret as $k => $v) {
            if (count($ret[$k]) == 1) unset($ret[$k]);
        }
        $this->assertSame(array('COMP', 'PRNT', 'MODS', 'TRAINING', 'LATER'), array_keys($ret));
        $this->assertNotContains(self::entry('Added later', 'Final/RunningEvent.php'), $ret['COMP']);
        $this->assertContains('Steps|/x', $ret['COMP']);
        $this->assertArrayHasKey('BEGINNER', $ret['MODS']);
        // Left in the menu by a core that would no longer count: a mere separator.
        $menu = array();
        $this->assertTrue((new BeginnerMenuEnd($menu, 'strval')) == MENU_DIVIDER);
    }

    /** Steps by key, for a competition as bgn_counts() describes it. */
    private static function steps(array $counts, array $checked = array()): array
    {
        $entries = array();
        foreach (array_keys(bgn_page_levels()) as $path) {
            $entries[$path] = array('label' => $path, 'url' => '/' . $path, 'target' => '', 'menu' => 'Menu', 'page' => array($path, $path));
        }
        $counts += array('sessions' => 1, 'sessionsEmpty' => 0, 'staff' => 0, 'archers' => 10, 'unplaced' => 0, 'scored' => 0,
            'finals' => 0, 'finalsOver' => 0, 'waiting' => array(), 'duels' => 0, 'duelsReady' => 0, 'duelsBegun' => 0,
            'matches' => 0, 'matchesOver' => 0);
        return array_column(bgn_steps($entries, $counts, $checked), null, 'key');
    }

    public function testMatchesArePreparedWithTargetsAndTimes(): void
    {
        $_SESSION['MenuFinIDo'] = true;
        $this->assertSame('todo', self::steps(array('duels' => 2))['Duels']['state']);
        $this->assertSame('doing', self::steps(array('duels' => 2, 'duelsBegun' => 2, 'duelsReady' => 1))['Duels']['state']);
        $this->assertSame('done', self::steps(array('duels' => 2, 'duelsBegun' => 2, 'duelsReady' => 2))['Duels']['state']);
        $this->assertFalse(self::steps(array('duels' => 2, 'duelsReady' => 2))['Duels']['check']['on']);
    }

    public function testNoMatchesRemovesTheFinalRounds(): void
    {
        $_SESSION['MenuFinIDo'] = true;
        $this->assertArrayHasKey('Finals', self::steps(array('duels' => 2)));
        $this->assertFalse(self::steps(array('duels' => 2))['Duels']['folded']);
        $steps = self::steps(array('duels' => 2), array('Duels'));
        $this->assertTrue($steps['Duels']['folded']);
        $this->assertSame('done', $steps['Duels']['state']);
        $this->assertArrayNotHasKey('Finals', $steps);
        unset($_SESSION['MenuFinIDo']);
        $steps = self::steps(array());
        $this->assertTrue($steps['Duels']['check']['auto']);
        $this->assertArrayNotHasKey('Finals', $steps);
    }

    public function testATickedStepIsDone(): void
    {
        $steps = self::steps(array());
        $this->assertSame(array('doing', 'todo', 'todo'), array($steps['Entries']['state'], $steps['Scorecards']['state'], $steps['Publish']['state']));
        $steps = self::steps(array(), array('Entries', 'Scorecards', 'Publish'));
        $this->assertSame(array('done', 'done', 'done'), array($steps['Entries']['state'], $steps['Scorecards']['state'], $steps['Publish']['state']));
        $this->assertNull($steps['Prepare']['check']);
        $this->assertTrue(self::steps(array('scored' => 1))['Entries']['check']['auto']);
    }

    public function testVolunteersAreLeftToTheirOwnMenu(): void
    {
        $_SESSION['AUTH_User'] = 'vol:12';
        $this->assertTrue(bgn_is_volunteer());
        $this->assertFalse(bgn_may_choose(actualACL()));
        unset($_SESSION['AUTH_User']);
        $this->assertFalse(bgn_is_volunteer());
    }

    public function testEachBrowserHasItsLevelWithoutAccounts(): void
    {
        bgn_schema();
        $none = array('own' => 0, 'level' => BGN_EXPERT);
        $this->assertSame($none, array_slice(bgn_current(true), 1), 'nobody has chosen');
        safe_w_sql("INSERT INTO BeginnerLevels SET BgnUser = '', BgnLevel = " . BGN_INTERMEDIATE);
        $this->assertSame(BGN_INTERMEDIATE, bgn_current(true)['level'], 'the default');
        $_COOKIE[bgn_cookie_name()] = (string) BGN_NOVICE;
        $this->assertSame(array('everyone' => BGN_INTERMEDIATE, 'own' => BGN_NOVICE, 'level' => BGN_NOVICE), bgn_current(true));
        foreach (array('0', '4', 'x', '1x', '', array('1')) as $bad) {
            $_COOKIE[bgn_cookie_name()] = $bad;
            $this->assertSame(BGN_INTERMEDIATE, bgn_current(true)['level'], json_encode($bad));
        }
        $this->assertTrue(bgn_may_choose(array()), 'whatever the rights: only this browser changes');

        // An account does not look at the browser.
        $_COOKIE[bgn_cookie_name()] = (string) BGN_NOVICE;
        $_SESSION['AUTH_User'] = 'someone';
        $this->assertSame(array('everyone' => BGN_INTERMEDIATE, 'own' => 0, 'level' => BGN_INTERMEDIATE), bgn_current(true));
        safe_w_sql("INSERT INTO BeginnerLevels SET BgnUser = 'someone', BgnLevel = " . BGN_EXPERT);
        $this->assertSame(BGN_EXPERT, bgn_current(true)['level']);
        $_SESSION['AUTH_User'] = 'vol:3';
        $this->assertFalse(bgn_may_choose(array()));
        unset($_SESSION['AUTH_User'], $_COOKIE[bgn_cookie_name()]);
        bgn_current(true);
    }
}
