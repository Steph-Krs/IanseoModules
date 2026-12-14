<?php
/**
 * A ready-to-use casparcg.config for the video computer.
 *
 * The operator answers a few questions on the setup page (which card outputs, which video mode,
 * which of the three outputs) and downloads the file: nothing to edit by hand. CasparCG opens
 * each output page by itself when it starts (<producers> of each channel), so no client program
 * and no command window are needed during the event.
 *
 * One channel per output: television and In-Venue on card outputs (fill and key, for a vision
 * mixer or a downstream keyer), the full screen display on a monitor of the computer.
 *
 * Written for CasparCG Server 2.3 and 2.4. Worth knowing:
 * - the HTML producer needs <enable-gpu>true</enable-gpu>, otherwise every animation is drawn
 *   by the processor — the stutter of a hot computer;
 * - screens are counted from 1: <device>0</device> gives "Invalid screen-index: -1".
 */

/**
 * Video modes offered on the settings page.
 *
 * @return array
 */
function gfx_caspar_modes() {
    return ['1080i5000', '1080p2500', '1080p5000', '1080i5994', '1080p2997', '1080p5994', '720p5000'];
}

/**
 * Clean the answers of the settings page.
 *
 * @param array $in
 * @return array
 */
function gfx_caspar_opts(array $in) {
    return [
        'mode'      => gfx_pick((string)($in['mode'] ?? ''), gfx_caspar_modes()),
        'device'    => max(1, min(8, (int)($in['device'] ?? 1))),
        'keyer'     => gfx_pick((string)($in['keyer'] ?? ''), ['default', 'external', 'external_separate_device', 'internal']),
        'keyDevice' => max(1, min(8, (int)($in['keyDevice'] ?? 2))),
        'tv'        => !isset($in['tv']) || !empty($in['tv']),
        'venue'     => !empty($in['venue']),
        'venueDevice' => max(1, min(8, (int)($in['venueDevice'] ?? 3))),
        'venueKey'  => max(1, min(8, (int)($in['venueKey'] ?? 4))),
        'full'      => !empty($in['full']),
        'monitor'   => max(1, min(4, (int)($in['monitor'] ?? 2))),
        'test'      => !empty($in['test']),
        'host'      => preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', (string)($in['host'] ?? '')) ? (string)$in['host'] : '',
        'https'     => !empty($in['https']),
    ];
}

/**
 * Build the file.
 *
 * @param array $o gfx_caspar_opts()
 * @param string $key Secret key of the competition's links.
 * @return string
 */
function gfx_caspar_config(array $o, $key) {
    $host = $o['host'] !== '' ? $o['host'] : (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $base = ($o['https'] ? 'https://' : 'http://') . $host . gfx_url() . 'out.php?k=' . $key;
    $x = function ($s) { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };

    $channel = function ($consumer, $output) use ($o, $x, $base) {
        return '        <channel>
            <video-mode>' . $o['mode'] . '</video-mode>
            <consumers>
' . $consumer . '
            </consumers>
            <producers>
                <producer id="10">[HTML] "' . $x($base . '&o=' . $output . '&m=pgm') . '"</producer>
            </producers>
        </channel>';
    };
    $screen = function ($device, $windowed) {
        return '                <screen>
                    <device>' . $device . '</device>
                    <windowed>' . ($windowed ? 'true' : 'false') . '</windowed>
                </screen>';
    };
    $card = function ($device, $key) use ($o) {
        return '                <decklink>
                    <device>' . $device . '</device>' . ($o['keyer'] === 'external_separate_device' ? '
                    <key-device>' . $key . '</key-device>' : '') . '
                    <embedded-audio>false</embedded-audio>
                    <latency>normal</latency>
                    <keyer>' . $o['keyer'] . '</keyer>
                    <key-only>false</key-only>
                    <buffer-depth>3</buffer-depth>
                </decklink>';
    };

    // Channel number => what it shows, for the comment at the top of the file.
    $channels = [];
    $what = [];
    if (!$o['tv'] && !$o['venue'] && !$o['full']) $o['tv'] = true;
    if ($o['tv']) {
        // Test without a card: the pictures in a window, over a checkerboard.
        $channels[] = $o['test'] ? $channel($screen(1, true), 'tv') : $channel($card($o['device'], $o['keyDevice']), 'tv');
        $what[] = 'television, ' . ($o['test'] ? 'test window' : 'card output ' . $o['device']);
    }
    if ($o['venue']) {
        $channels[] = $o['test'] ? $channel($screen(1, true), 'venue') : $channel($card($o['venueDevice'], $o['venueKey']), 'venue');
        $what[] = 'venue screens, ' . ($o['test'] ? 'test window' : 'card output ' . $o['venueDevice']);
    }
    if ($o['full']) {
        $channels[] = $channel($screen($o['test'] ? 1 : $o['monitor'], $o['test']), 'screen');
        $what[] = 'full screen display, ' . ($o['test'] ? 'test window' : 'monitor ' . $o['monitor']);
    }
    $notes = '';
    foreach ($what as $i => $w) $notes .= "\n    Channel " . ($i + 1) . ': ' . $w . '.';

    return '<?xml version="1.0" encoding="utf-8"?>
<!--
    ianseo GFX: CasparCG configuration.
    Generated on ' . date('Y-m-d H:i') . '. Put this file next to casparcg.exe, replacing the existing
    one (keep a copy of it), then start CasparCG: the pictures load by themselves.' . $notes . '
-->
<configuration>
    <paths>
        <media-path>media/</media-path>
        <log-path>log/</log-path>
        <data-path>data/</data-path>
        <template-path>template/</template-path>
    </paths>
    <lock-clear-phrase>secret</lock-clear-phrase>
    <channels>
' . implode("\n", $channels) . '
    </channels>
    <controllers>
        <tcp>
            <port>5250</port>
            <protocol>AMCP</protocol>
        </tcp>
    </controllers>
    <html>
        <enable-gpu>true</enable-gpu>
    </html>
</configuration>
';
}
