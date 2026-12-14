<?php
/**
 * The programs a video computer can run the graphics with, and how to install each of them.
 *
 * This table is the only place to touch to add one: a key, what it is for, what it needs, and
 * for each operating system either its installation steps and downloads, or the reason it does
 * not exist there with the system to use instead. Every text is a translation key; the steps of
 * one string are separated by "|". setup.php draws a tab per entry, in this order.
 *
 * "links" lists the competition's own links shown in the tab: tv, venue, screen, 9x16, 4x5, 1x1, or
 * "caspar" (the form that downloads casparcg.config) and "control" (the control page).
 */

/**
 * Official download pages, never a mirror: the installer is always the publisher's current one.
 *
 * @return array Key => URL. The label is the translation key "Dl_<key>".
 */
function gfx_downloads() {
    return [
        'desktopvideo' => 'https://www.blackmagicdesign.com/support/family/capture-and-playback',
        'vcredist'     => 'https://aka.ms/vc14/vc_redist.x64.exe',
        'caspar'       => 'https://github.com/CasparCG/server/releases',
        'obs'          => 'https://obsproject.com/download',
        'chrome'       => 'https://www.google.com/chrome/',
        'firefox'      => 'https://www.mozilla.org/firefox/new/',
        'vmix'         => 'https://www.vmix.com/software/download.aspx',
        'streamdeck'   => 'https://www.elgato.com/s/downloads',
        'companion'    => 'https://github.com/bitfocus/companion/releases',
    ];
}

/**
 * Operating systems, in tab order.
 *
 * @return string[]
 */
function gfx_os_list() {
    return ['win', 'mac', 'linux'];
}

/**
 * The systems and their installation.
 *
 * @return array
 */
function gfx_systems() {
    return [
        'caspar' => [
            'steps' => 'Sys_caspar_steps',
            'links' => ['caspar'],
            'os' => [
                'win'   => ['install' => 'Sys_caspar_win', 'dl' => ['desktopvideo', 'vcredist', 'caspar']],
                'mac'   => ['none' => 'Sys_caspar_mac', 'goto' => 'obs'],
                'linux' => ['install' => 'Sys_caspar_linux', 'dl' => ['desktopvideo', 'caspar']],
            ],
        ],
        'obs' => [
            'steps' => 'Sys_obs_steps',
            'links' => ['tv', 'venue', '9x16', '4x5', '1x1'],
            'os' => [
                'win'   => ['install' => 'Sys_obs_win', 'dl' => ['obs']],
                'mac'   => ['install' => 'Sys_obs_mac', 'dl' => ['obs']],
                'linux' => ['install' => 'Sys_obs_linux', 'dl' => ['obs']],
            ],
        ],
        'browser' => [
            'steps' => 'Sys_browser_steps',
            'links' => ['screen'],
            'os' => [
                'win'   => ['install' => 'Sys_browser_win', 'dl' => ['chrome', 'firefox']],
                'mac'   => ['install' => 'Sys_browser_mac', 'dl' => ['chrome', 'firefox']],
                'linux' => ['install' => 'Sys_browser_linux', 'dl' => ['chrome', 'firefox']],
            ],
        ],
        'vmix' => [
            'steps' => 'Sys_vmix_steps',
            'links' => ['tv', 'venue'],
            'os' => [
                'win'   => ['install' => 'Sys_vmix_win', 'dl' => ['vmix']],
                'mac'   => ['none' => 'Sys_vmix_none', 'goto' => 'obs'],
                'linux' => ['none' => 'Sys_vmix_none', 'goto' => 'obs'],
            ],
        ],
        'deck' => [
            'steps' => 'Sys_deck_steps',
            'links' => ['control'],
            'os' => [
                'win'   => ['install' => 'Sys_deck_win', 'dl' => ['streamdeck', 'companion']],
                'mac'   => ['install' => 'Sys_deck_mac', 'dl' => ['streamdeck', 'companion']],
                'linux' => ['install' => 'Sys_deck_linux', 'dl' => ['companion']],
            ],
        ],
    ];
}
