<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Local settings handed out by the web server (health-lib.php), and texts of a competition written
 * inside a script of a page (booking/public/share.php).
 */
final class ServerFilesTest extends AuthTestCase
{
    private static $made = '';

    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('health-lib.php')));
        $file = dirname((new ReflectionFunction('aut_health_open_files'))->getFileName()) . '/config.local.json';
        if (!is_file($file)) {
            file_put_contents($file, '{}');
            self::$made = $file;
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$made !== '') unlink(self::$made);
    }

    private function answers(int $http, int $https)
    {
        return aut_health_open_files(function ($url) use ($http, $https) {
            return strpos($url, 'https://') === 0 ? $https : $http;
        });
    }

    public function testEachDoorIsLookedAt(): void
    {
        $this->assertSame(array('http://'), $this->answers(200, 403));
        $this->assertSame(array('http://', 'https://'), $this->answers(200, 200));
        $this->assertSame(array(), $this->answers(301, 403));
        $this->assertSame(array(), $this->answers(403, 0));
        $this->assertNull($this->answers(0, 0), 'nobody answers: nothing is concluded');
    }

    public function testNoPageWritesRawTagsInAScript(): void
    {
        $root = dirname((new ReflectionFunction('aut_health_open_files'))->getFileName());
        foreach (array_merge(glob($root . '/booking/public/*.php'), glob($root . '/booking/admin/*.php'), glob($root . '/*.php')) as $f) {
            foreach (file($f) as $i => $line) {
                if (strpos($line, 'JSON_UNESCAPED_SLASHES') === false || strpos($line, 'JSON_HEX_TAG') !== false) continue;
                $this->assertDoesNotMatchRegularExpression('/<\?=\s*json_encode|<script>/', $line, basename($f) . ':' . ($i + 1));
            }
        }
        $this->assertTrue(true);
    }
}
