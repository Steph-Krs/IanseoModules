<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * How AUTH's pages and printouts look: the logos, the default bib in the colour of the invitation, the
 * links of the programme, the dark look, the seasonal decor.
 */
final class AppearanceTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/mandate.php', 'booking/lib/bib-colour.php',
            'theme-lib.php', 'season-lib.php', 'logos-lib.php')));
    }

    /** Colours spread over the whole cube, the ones an organiser may choose. */
    private static function colours(): array
    {
        $out = array();
        for ($r = 0; $r < 256; $r += 51) for ($g = 0; $g < 256; $g += 51) for ($b = 0; $b < 256; $b += 51) $out[] = sprintf('#%02x%02x%02x', $r, $g, $b);
        return $out;
    }

    /* ---------- Logos ---------- */

    public function testALogoTooLargeToOpenIsLeftAside(): void
    {
        $im = imagecreatetruecolor(40, 40);
        imagefill($im, 0, 0, imagecolorallocate($im, 26, 138, 63));
        ob_start();
        imagepng($im);
        $small = ob_get_clean();
        $this->assertSame('#1a8a3f', bk_ct_dominant($small));

        // The same file saying 9000 x 9000: ianseo keeps any logo of less than 256 KB, whatever its dimensions.
        $head = pack('NNCCCCC', 9000, 9000, 8, 6, 0, 0, 0);
        // bytes: the parts of a PNG file
        $large = substr($small, 0, 12) . 'IHDR' . $head . pack('N', crc32('IHDR' . $head)) . substr($small, 33);
        $this->assertSame(9000, getimagesizefromstring($large)[0]);
        $before = ini_set('memory_limit', '512M');
        try {
            $this->assertFalse(bk_img_open($large));
            $this->assertSame('', bk_ct_dominant($large));
            $this->assertSame('', bk_ct_render($large));
            $this->assertNotFalse(bk_img_open($small));
            // The logos of the clubs, fetched at night: that one is skipped, the next ones are not.
            $this->assertNull(aut_logos_to_jpeg($large));
            $this->assertSame(array(40, 40), array_slice(getimagesizefromstring(aut_logos_to_jpeg($small)), 0, 2));
        } finally {
            ini_set('memory_limit', $before);
        }
        $this->assertFalse(bk_img_open('not a picture'));
        $this->assertFalse(bk_img_open(''));
    }

    /* ---------- Default bib ---------- */

    public function testBibColoursReadOnPaper(): void
    {
        foreach (self::colours() as $hex) {
            $s = bk_bib_shades($hex);
            $this->assertGreaterThanOrEqual(4.5, bk_ct_contrast($s['main'], '#ffffff'), "text of $hex");
            $this->assertGreaterThanOrEqual(7.0, bk_ct_contrast($s['qr'], '#ffffff'), "QR code of $hex");
            $this->assertLessThanOrEqual(102, hexdec(mb_substr($s['qr'], 1, 2)), "red of the QR code of $hex");
        }
        $this->assertSame(BK_BIB_BLUE, bk_bib_shades(BK_CT_DEFAULT)['main']);
        $this->assertSame(BK_BIB_BLUE, bk_bib_shades('not a colour')['main']);
    }

    private function element(int $tour, int $order, string $type, string $colour): void
    {
        TestDb::exec("INSERT INTO IdCardElements SET IceTournament = $tour, IceCardType = 'A', IceCardNumber = 1, IceCardPage = 1,
            IceOrder = $order, IceType = " . TestDb::quote($type) . ", IceContent = '', IceMimeType = '',
            IceOptions = " . TestDb::quote(serialize(array('X' => 5, 'Col' => $colour, 'BackCol' => ''))));
    }

    private function colour(int $tour, int $order): string
    {
        return unserialize((string) TestDb::value("SELECT IceOptions FROM IdCardElements WHERE IceTournament = $tour AND IceOrder = $order"))['Col'];
    }

    public function testBibFollowsTheInvitationAndKeepsWhatTheOrganiserSet(): void
    {
        $tour = Fixtures::competition();
        $this->element($tour, 1, 'CompName', '#082C7C');
        $this->element($tour, 2, 'AthQrCode', '#082c7c');
        $this->element($tour, 3, 'Club', '#c0ffee');

        $green = bk_bib_shades('#1a8a3f');
        $this->assertSame(2, bk_bib_sync($tour, '#1a8a3f'));
        $this->assertSame($green['main'], $this->colour($tour, 1));
        $this->assertSame($green['qr'], $this->colour($tour, 2));
        $this->assertSame('#c0ffee', $this->colour($tour, 3), 'a colour chosen by hand');
        $this->assertSame(0, bk_bib_sync($tour, '#1a8a3f'), 'nothing left to change');

        // Another colour later, then the site's own: the bib follows, and takes its blue back.
        $this->assertSame(2, bk_bib_sync($tour, '#7d3c98'));
        $this->assertSame(bk_bib_shades('#7d3c98')['main'], $this->colour($tour, 1));
        $this->assertSame(2, bk_bib_sync($tour, BK_CT_DEFAULT));
        $this->assertSame(BK_BIB_BLUE, $this->colour($tour, 1));
        $this->assertSame('#c0ffee', $this->colour($tour, 3));
    }

    /* ---------- Programme of the invitation ---------- */

    public function testProgrammeLinks(): void
    {
        $html = bk_mandate_program_links('<td class="a1">09:00-12:30</td><td>Info: https://exemple.org/a?x=1&amp;y=2, club@exemple.org</td>');
        $this->assertStringContainsString('<td class="a1">09:00-12:30</td>', $html, 'times are not links');
        $this->assertStringContainsString('href="https://exemple.org/a?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('mailto:club@exemple.org', $html);
        $plain = '<td>D&eacute;part 1 &amp; 2</td>';
        $this->assertSame($plain, bk_mandate_program_links($plain));
        $evil = bk_mandate_program_links('<td>&lt;script&gt;alert(1)&lt;/script&gt; www.exemple.org</td>');
        $this->assertStringNotContainsString('<script', $evil);
    }

    /* ---------- Dark look ---------- */

    public function testThemeFollowsTheDeviceUntilTheVisitorChooses(): void
    {
        $name = aut_theme_cookie();
        unset($_COOKIE[$name]);
        $this->assertSame('auto', aut_theme_mode());
        $this->assertStringContainsString('media="screen and (prefers-color-scheme: dark)"', aut_theme_head());
        $_COOKIE[$name] = 'dark';
        $this->assertStringContainsString('media="screen"', aut_theme_head());
        $_COOKIE[$name] = 'light';
        $this->assertStringContainsString('media="not all"', aut_theme_head());
        $_COOKIE[$name] = '"><script>';
        $this->assertSame('auto', aut_theme_mode());
        unset($_COOKIE[$name]);
    }

    public function testColourOfACompetitionReadsInTheDark(): void
    {
        foreach (self::colours() as $hex) {
            $p = bk_ct_palette_dark($hex);
            $this->assertGreaterThanOrEqual(3.0, bk_ct_contrast($p['pri'], $p['light']), "stripe of $hex");
            $this->assertGreaterThanOrEqual(6.0, bk_ct_contrast($p['dark'], $p['light']), "title of $hex");
            $this->assertGreaterThanOrEqual(6.0, bk_ct_contrast($p['dark'], BK_CT_DARK_CARD), "title of $hex on the card");
        }
    }

    /* ---------- Seasonal decor ---------- */

    public function testDecorCalendar(): void
    {
        foreach (array(2024 => '2024-03-31', 2025 => '2025-04-20', 2026 => '2026-04-05', 2027 => '2027-03-28', 2038 => '2038-04-25') as $y => $day) {
            $this->assertSame($day, aut_season_easter($y));
        }
        $this->assertSame('2027-02-09', aut_season_day('E-47', 2027), 'Shrove Tuesday');

        $set = aut_season_settings('{"mode":"all"}');
        $days = array('2026-12-09' => '', '2026-12-10' => 'snow', '2026-12-24' => 'christmas', '2026-12-26' => 'snow',
            '2026-12-30' => 'snow', '2026-12-31' => 'newyear', '2027-01-02' => 'newyear', '2027-01-03' => 'snow',
            '2027-01-20' => 'sebastien', '2027-01-31' => 'snow', '2027-02-01' => '', '2027-02-02' => 'candlemas',
            '2027-02-14' => 'valentine', '2027-03-20' => 'spring', '2027-03-25' => 'spring',
            '2027-03-26' => 'easter', '2027-03-28' => 'easter', '2027-03-29' => 'easter', '2027-03-30' => '',
            '2027-04-01' => 'april', '2027-05-01' => 'mayday', '2027-06-21' => 'music', '2027-06-22' => 'summer',
            '2027-07-14' => 'july14', '2027-07-15' => '', '2027-07-29' => 'medals', '2027-08-03' => 'medals',
            '2027-08-04' => '', '2027-08-10' => 'medals', '2027-08-12' => 'medals', '2027-09-22' => 'autumn',
            '2027-10-31' => 'halloween', '2027-11-01' => '');
        foreach ($days as $day => $theme) $this->assertSame($theme, aut_season_of_day($set, $day), $day);

        $set = aut_season_settings('{"mode":"all","themes":{"newyear":{"on":0},"snow":{"on":1,"from":"02-01","to":"02-01"}}}');
        $this->assertSame('snow', aut_season_of_day($set, '2027-02-01'), 'a single day');
        $this->assertSame('', aut_season_of_day($set, '2026-12-31'), 'switched off');
        // The first days of April may be both: a single day is shorter than the Easter weekend.
        $this->assertSame('april', aut_season_of_day(aut_season_settings('{"mode":"all"}'), '2029-04-01'), 'Easter 2029');
    }

    public function testMedalsAreRememberedOnTwoPagesOnly(): void
    {
        $set = aut_season_settings('{"mode":"all"}');
        foreach (array('/Modules/Custom/AUTH/login.php', '/ianseo/Modules/Custom/AUTH/booking/public/index.php') as $page) {
            $this->assertSame('medals', aut_season_of_day($set, '2027-08-03', $page), $page);
        }
        foreach (array('/Modules/Custom/AUTH/booking/public/registrations.php', '/Modules/Custom/AUTH/index.php', '') as $page) {
            $this->assertSame('', aut_season_of_day($set, '2027-08-03', $page), $page);
        }
        // A theme of the season keeps the other pages.
        $all = aut_season_settings('{"mode":"all","themes":{"summer":{"on":1,"from":"07-01","to":"08-31"}}}');
        $this->assertSame('summer', aut_season_of_day($all, '2027-08-03', '/Modules/Custom/AUTH/booking/public/registrations.php'));
        $this->assertSame('medals', aut_season_of_day($all, '2027-08-03', '/Modules/Custom/AUTH/login.php'));
        // Their days cannot be moved, only switched off.
        $moved = aut_season_settings('{"mode":"all","themes":{"medals":{"on":1,"from":"01-01","to":"12-31"}}}');
        $this->assertSame('', aut_season_of_day($moved, '2027-05-20'));
        $this->assertSame('', aut_season_of_day(aut_season_settings('{"mode":"all","themes":{"medals":{"on":0}}}'), '2027-08-03'));
        $this->assertCount(2, aut_season_medals()['08-03'], '1992 and 2024');
    }

    public function testEveryDecorHasItsTexts(): void
    {
        $keys = array_column(aut_season_themes(), 'label');
        foreach (aut_season_medals() as $medals) $keys = array_merge($keys, array_column($medals, 2));
        foreach (array('fr', 'en', 'es', 'de', 'it') as $code) {
            $lang = array();
            include HTDOCS . "/Modules/Custom/AUTH/languages/$code.php";
            foreach ($keys as $k) $this->assertNotEmpty($lang[$k] ?? '', "$k in $code");
        }
    }

    /** Every greeting names the archer, and each moment of the day has a short one for a phone. */
    public function testGreetingsNameTheArcher(): void
    {
        foreach (array('fr', 'en', 'es', 'de', 'it') as $code) {
            $lang = array();
            include HTDOCS . "/Modules/Custom/AUTH/languages/booking/$code.php";
            foreach (array('Night', 'Early', 'Morning', 'Noon', 'Afternoon', 'Evening') as $slot) {
                $texts = explode(' | ', $lang['HomeHi' . $slot] ?? '');
                $this->assertGreaterThanOrEqual(3, count($texts), "$slot in $code");
                foreach ($texts as $t) $this->assertSame(1, substr_count($t, '{$a}'), "$t ($slot in $code)");
                // Measured with an eight-letter name: 21 characters still fit on a line 320 pixels wide.
                $this->assertLessThanOrEqual(21, min(array_map('mb_strlen', $texts)), "$slot in $code");
            }
        }
        $html = bk_greeting("N'Golo </script><b>");
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertSame(1, substr_count($html, '</script>'));
        $this->assertStringNotContainsString('<script>', bk_greeting(' '), 'no name: the plain greeting');
    }

    public function testDecorIsOffUntilTheAdministratorTurnsItOn(): void
    {
        foreach (array('', '{broken', '{"mode":"everyone"}', '[]') as $raw) $this->assertSame('off', aut_season_settings($raw)['mode'], $raw);
        $bad = aut_season_settings('{"mode":"admin","themes":{"snow":{"on":1,"from":"02-30","to":"03-01"}}}');
        $this->assertSame('admin', $bad['mode']);
        $this->assertSame('12-10', $bad['themes']['snow']['from'], 'impossible dates: the ones of the module');
        $this->assertFalse(aut_season_valid_day('02-29'));
        // Reading the setting never writes it.
        aut_season_settings();
        $this->assertSame(0, (int) TestDb::value("SELECT COUNT(*) FROM Parameters WHERE ParId = 'AutSeason'"));
        $this->assertSame('', aut_season_head());
        $this->assertSame('', aut_season_menu_item());
    }

    public function testEveryDecorHasItsScriptAndIsDownloaded(): void
    {
        $dir = HTDOCS . '/Modules/Custom/AUTH/';
        $files = json_decode((string) file_get_contents($dir . 'version.json'), true)['files'];
        foreach (array_keys(aut_season_themes()) as $id) {
            $file = 'assets/season/' . aut_season_file($id);
            $this->assertFileExists($dir . $file);
            $this->assertContains($file, $files);
            $this->assertStringContainsString("'$id'", (string) file_get_contents($dir . $file));
        }
    }

    /* ---------- Preferences kept with an account ---------- */

    public function testPreferencesAreShortNamesAndValues(): void
    {
        $this->assertSame(array(), aut_prefs_read(''));
        $this->assertSame(array('a' => 'b'), aut_prefs_read('{"a":"b","c":["d"]}'));
        $this->assertSame('{"theme":"dark.green"}', aut_prefs_with('', 'theme', 'dark.green'));
        $this->assertSame('{"x":"1","theme":"auto"}', aut_prefs_with('{"x":"1","theme":"dark"}', 'theme', 'auto'));
        $this->assertSame('', aut_prefs_with('{"theme":"dark"}', 'theme', ''));
        foreach (array(array('theme', 'dark'), array('Theme', 'x'), array("theme\n", 'x'), array('theme', '<b>'), array('theme', "x\n"),
            array('theme', str_repeat('x', 65))) as $c) {
            $this->assertNull(aut_prefs_with('{"theme":"dark"}', $c[0], $c[1]), json_encode($c));
        }
        $json = '';
        for ($n = 0; $n < 40 && ($new = aut_prefs_with($json, 'k' . $n, str_repeat('v', 60))) !== null; $n++) $json = $new;
        $this->assertLessThan(40, $n);
        $this->assertLessThanOrEqual(1000, mb_strlen($json));
    }

    public function testAnOrganiserFindsTheirPreferencesAgain(): void
    {
        aut_ensure_schema();
        $this->assertNull(aut_pref_get('theme'), 'nobody signed in');
        $this->assertFalse(aut_pref_set('theme', 'dark.green'));
        TestDb::exec("INSERT INTO AuthUsers SET AuUsername = 'one', AuPassword = '', AuRole = 'CLUB'");
        TestDb::exec("INSERT INTO AuthUsers SET AuUsername = 'two', AuPassword = '', AuRole = 'CLUB'");
        $read = function ($name) { return safe_fetch(safe_r_sql("SELECT * FROM AuthUsers WHERE AuUsername = '$name'")); };
        aut_pref_account($read('one'));
        $this->assertSame('', aut_pref_get('theme'));
        $this->assertTrue(aut_pref_set('theme', 'dark.green'));
        $this->assertTrue(aut_pref_set('theme', 'dark.green'), 'the same choice again');
        $this->assertFalse(aut_pref_set('theme', '<script>'));
        aut_pref_account($read('two'));
        $this->assertSame('', aut_pref_get('theme'), 'another account');
        aut_pref_account($read('one'));
        $this->assertSame('dark.green', aut_pref_get('theme'));
    }

    public function testTheChoiceOfTheSignInPageGoesToTheAccount(): void
    {
        bk_schema();
        TestDb::exec("INSERT INTO BookingArchers SET BaLicence = '0000001B', BaPassword = '', BaFamilyName = 'TEST', BaName = 'Test'");
        $read = function () { return safe_fetch(safe_r_sql("SELECT * FROM BookingArchers WHERE BaLicence = '0000001B'")); };
        $_COOKIE = array(aut_theme_cookie() => 'dark');
        aut_theme_adopt($read());
        $this->assertSame('', (string) $read()->BaPrefs, 'an old choice of this browser is not theirs');
        $_COOKIE[aut_theme_new_cookie()] = '1';
        aut_theme_adopt($read());
        $this->assertSame(array('look' => 'dark'), aut_prefs_read($read()->BaPrefs));
        $_COOKIE = array(aut_theme_new_cookie() => '1');
        aut_theme_adopt($read());
        $this->assertSame(array('look' => 'auto'), aut_prefs_read($read()->BaPrefs), 'back to the setting of the device');

        $this->assertTrue(aut_archer_pref_set($read(), 'decor', 'off'));
        $this->assertFalse(aut_archer_pref_set($read(), 'decor', 'maybe'));
        $this->assertFalse(aut_archer_pref_set($read(), 'theme', 'dark'));
        $this->assertSame(array('look' => 'auto', 'decor' => 'off'), aut_prefs_read($read()->BaPrefs));
        $_COOKIE = array();
    }
}
