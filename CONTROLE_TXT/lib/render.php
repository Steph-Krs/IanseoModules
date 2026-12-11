<?php
/**
 * Texts of a report, shared by the page and the JSON endpoint: what is wrong,
 * where, and how to fix it. Nothing is fixed here, ever: the organiser makes the
 * change in ianseo's own screen, which the text names and links.
 */

if (!function_exists('ctx_issue_texts')) {

    /**
     * Does the current language table (English underneath) hold this key?
     *
     * @param string $key
     * @return bool
     */
    function ctx_has_text($key) {
        return isset(ctx_lang_all()[$key]);
    }

    /**
     * Name of a column, with its number, as the federation's sheet calls it.
     *
     * @param int $n
     * @return string
     */
    function ctx_column_label($n) {
        $cols = ctx_columns();
        if (!isset($cols[$n])) return (string)$n;
        $c = $cols[$n];
        $name = ctx_text($c['key'], isset($c['phase']) ? ctx_text('Phase' . $c['phase']) : null);
        return ctx_text('ColumnN', ['n' => $n, 'name' => $name]);
    }

    /**
     * Screen where a code is fixed, as a link target.
     *
     * @param string $code
     * @return array|null ['label' => …, 'url' => absolute path]
     */
    function ctx_issue_screen($code) {
        global $CFG;
        $cat = ctx_catalogue();
        $key = $cat[$code]['screen'] ?? '';
        $screens = ctx_screens();
        if ($key === '' || !isset($screens[$key])) return null;
        return ['label' => $screens[$key]['label'], 'url' => $CFG->ROOT_DIR . $screens[$key]['url']];
    }

    /**
     * Names of core fields the texts quote, as the core's screens show them.
     *
     * @return array
     */
    function ctx_core_labels() {
        return [
            'f_commitee' => get_text('TourCommitee', 'Tournament'),
            'f_venue'    => get_text('CompVenue', 'Tournament'),
            'f_chair'    => get_text('ChairmanJudge', 'Tournament'),
        ];
    }

    /**
     * Title, detail and fix of one problem, in the user's language.
     *
     * @param array $issue One entry of the report's issues.
     * @return array ['title' => …, 'detail' => …, 'fix' => …]
     */
    function ctx_issue_texts(array $issue) {
        $code = $issue['code'];
        $a = $issue['params'] + ctx_core_labels();
        $a['value'] = (string)$issue['value'];
        $a['line'] = (string)$issue['line'];
        $a['column'] = $issue['col'] ? ctx_column_label($issue['col']) : '';
        if (isset($a['phase'])) $a['phase'] = ctx_text('Phase' . $a['phase']);
        if (isset($a['other'])) $a['other'] = (string)$a['other'];

        if (ctx_has_text('Detail_' . $code)) {
            $detail = ctx_text('Detail_' . $code, $a);
        } elseif ($issue['col']) {
            $detail = ctx_text('DetailGeneric', $a);
        } else {
            $detail = '';
        }
        return [
            'title'  => ctx_text('Title_' . $code),
            'detail' => $detail,
            'fix'    => ctx_text('Fix_' . $code, $a),
        ];
    }

    /**
     * The catalogue in the user's language, for other modules (GUIDE).
     *
     * @return array code => ['severity', 'title', 'fix', 'screen']
     */
    function ctx_catalogue_texts() {
        $out = [];
        foreach (ctx_catalogue() as $code => $c) {
            $out[$code] = [
                'severity' => $c['severity'],
                'title'    => ctx_text('Title_' . $code),
                'fix'      => ctx_text('Fix_' . $code, ctx_core_labels()),
                'screen'   => ctx_issue_screen($code),
            ];
        }
        return $out;
    }

    /**
     * The report with every text resolved, as the JSON endpoint sends it.
     *
     * @param array $rep
     * @return array
     */
    function ctx_report_texts(array $rep) {
        foreach ($rep['issues'] as &$is) {
            $is += ctx_issue_texts($is);
            $is['screen'] = ctx_issue_screen($is['code']);
            $is['archer'] = $is['enid'] ? ($rep['archers'][$is['enid']] ?? null) : null;
        }
        unset($is);
        return $rep;
    }
}
