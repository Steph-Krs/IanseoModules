<?php
/**
 * Wind and timing, received through the core's notifications ("Jack").
 *
 * The core's Api/JSON/WindReceiver.php and TimingReceiver.php store nothing: they hand what
 * the wind sensor or the timing system sent to every module registered for the "Wind" and
 * "Timing" notifications, by including this file and running one line of PHP. Registering is
 * done from the settings page, for one competition at a time (gfx_jack_register()).
 *
 * This runs inside the core's request, so it must never stop it: the include is guarded by
 * the core (is_file), the functions do not exist twice, and the only query tolerates every
 * error a missing or locked table can raise — safe_w_sql() would otherwise exit, and the
 * timing system would see its request fail.
 */

if (!function_exists('gfx_jack_store')) {

    /**
     * Merge one value into the competition's live document.
     *
     * @param int $tour
     * @param string $key wind | timing
     * @param array $value
     */
    function gfx_jack_store($tour, $key, array $value) {
        $tour = (int)$tour;
        if ($tour <= 0) return;
        $now = (int)round(microtime(true) * 1000);
        $value['at'] = $now;
        $tolerate = [1146, 1054, 1205, 1213, 2006, 2013];
        // Devices refused by the administrator (lib/shared.php): the reading is dropped.
        $q = safe_r_sql("SELECT GxhData FROM GfxShared WHERE GxhScope='store' AND GxhKey='module'", false, true);
        $m = $q ? safe_fetch($q) : null;
        $conf = $m ? json_decode((string)$m->GxhData, true) : null;
        if (is_array($conf) && isset($conf['devices']) && empty($conf['devices'])) return;
        $q = safe_r_sql("SELECT GxsLive FROM GfxSetup WHERE GxsTournament={$tour}", false, true);
        $r = $q ? safe_fetch($q) : null;
        if (!$r) return;
        $live = json_decode((string)$r->GxsLive, true);
        if (!is_array($live)) $live = [];
        $live[$key] = $value;
        safe_w_sql("UPDATE GfxSetup SET GxsLive=" . StrSafe_DB(json_encode($live)) . ", GxsLiveAt={$now}
            WHERE GxsTournament={$tour}", false, $tolerate);
    }

    /**
     * "Wind" notification of the core.
     *
     * @param float $speed
     * @param int $direction Degrees.
     * @param string $unit m/s, km/h, fps or mph.
     * @param int $tour
     */
    function gfx_jack_wind($speed, $direction, $unit, $tour) {
        gfx_jack_store($tour, 'wind', ['speed' => (float)$speed, 'dir' => ((int)$direction) % 360, 'unit' => (string)$unit]);
    }

    /**
     * "Timing" notification of the core, sent every second while an end is shot.
     *
     * @param int $time Seconds left.
     * @param string $side Left, Right or Both.
     * @param string $color red, yellow, green or redblink.
     * @param int $tour
     */
    function gfx_jack_timing($time, $side, $color, $tour) {
        gfx_jack_store($tour, 'timing', [
            'time'  => max(0, (int)$time),
            'side'  => in_array($side, ['Left', 'Right', 'Both'], true) ? $side : 'Both',
            'color' => in_array($color, ['red', 'yellow', 'green', 'redblink'], true) ? $color : 'red',
        ]);
    }

    /**
     * Register, or unregister, the module for one notification of a competition: the wind
     * sensor's or the timing system's, each with its own box on the settings page.
     *
     * The callbacks are written in the core's format: @Name is replaced by the value the
     * receiver passes, then the line is run.
     *
     * @param int $tour
     * @param string $kind Wind or Timing.
     * @param bool $on
     */
    function gfx_jack_register($tour, $kind, $on) {
        global $CFG;
        require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Modules.php';
        $tour = (int)$tour;
        $calls = [
            'Wind'   => 'gfx_jack_wind(@WindSpeed, @WindDirection, \'@WindUM\', @TourId);',
            'Timing' => 'gfx_jack_timing(@Time, \'@Side\', \'@Color\', @TourId);',
        ];
        if (!isset($calls[$kind])) return;
        if ($on) registerJack($kind, 'GFX', __FILE__, $calls[$kind], $tour);
        else removeJack($kind, 'GFX', $tour);
    }

    /**
     * Register the competition for the notifications its connectors ask for, when it is not
     * already: connectors shared between competitions (lib/shared.php) are set once, on any of
     * them, and each competition needs its own registration. Writes only when something differs.
     *
     * @param int $tour
     * @param array $theme The competition's look, shared parts included.
     */
    function gfx_jack_ensure($tour, array $theme) {
        global $CFG;
        require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Modules.php';
        foreach (['Timing' => 'conTiming', 'Wind' => 'conWind'] as $kind => $k) {
            $have = isset(((array)getModuleParameter('Jack', $kind, [], (int)$tour))['GFX']);
            if ($have !== !empty($theme[$k])) gfx_jack_register($tour, $kind, !empty($theme[$k]));
        }
    }
}
