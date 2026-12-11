<?php
/**
 * The check itself.
 *
 * The file is never rebuilt here: it is made by the core's FFTA export
 * (Modules/Sets/FR/exports/index.php), the very file the organiser sends, and
 * read back. The federation changes that export with its rules; a copy of its
 * logic would drift away from it. The competition's data is then read to say
 * where each problem comes from and to find the archers the export leaves out
 * without a word.
 *
 * Read only: nothing in the database, nothing on the disk.
 *
 * Entry points, usable by other modules once this file is included:
 *   ctx_run($tour, $lev)                          makes the file and checks it;
 *   ctx_analyse($tour, $lev, $content, $filename) checks a file already made.
 * Both return the report described in ctx_analyse().
 */

require_once __DIR__ . '/spec.php';
require_once __DIR__ . '/catalogue.php';

if (!function_exists('ctx_run')) {

    /** Age of a licence file after which its content is called old, in days. */
    define('CTX_LICENCE_FILE_MAX_AGE', 30);

    /**
     * The competition row the check needs.
     *
     * @param int $tour
     * @return object|null
     */
    function ctx_tournament($tour) {
        $q = safe_r_sql("SELECT ToId, ToCode, ToCommitee, ToCategory, ToWhenFrom, ToWhenTo, ToVenue, ToLocRule
            FROM Tournament WHERE ToId=" . intval($tour));
        $r = safe_fetch($q);
        return $r ?: null;
    }

    /**
     * Files the export can make for this competition: S able-bodied archers,
     * SP para archers, N everybody (French championship).
     *
     * @param int $tour
     * @return array level => bool
     */
    function ctx_levels($tour) {
        $para = 0;
        $other = 0;
        $q = safe_r_sql("SELECT DivIsPara, COUNT(*) AS n FROM Entries
            INNER JOIN Divisions ON DivId=EnDivision AND DivTournament=EnTournament
            WHERE EnTournament=" . intval($tour) . " GROUP BY DivIsPara");
        while ($r = safe_fetch($q)) {
            if (intval($r->DivIsPara)) $para += $r->n; else $other += $r->n;
        }
        return ['S' => $other > 0 || $para === 0, 'SP' => $para > 0, 'N' => true];
    }

    /**
     * Makes the file with the core's export, by an HTTP request to this very
     * server carrying the user's ianseo session, as the browser would.
     *
     * @param string $lev S, SP or N.
     * @return array ['ok' => bool, 'content' => string, 'filename' => string, 'http' => int]
     */
    function ctx_generate($lev) {
        global $CFG;
        $out = ['ok' => false, 'content' => '', 'filename' => '', 'http' => 0];
        if (!in_array($lev, ['S', 'SP', 'N'], true) || !function_exists('curl_init')) return $out;

        $sid  = session_id();
        $name = session_name();
        // The export opens the same session: release its lock for the time of the request.
        session_write_close();

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $scheme . '://' . $host . $CFG->ROOT_DIR
                                    . 'Modules/Sets/FR/exports/index.php?lev=' . urlencode($lev),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIE         => $name . '=' . $sid,
            CURLOPT_TIMEOUT        => 120,
            // Request to this very server: a local certificate is possible.
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $resp  = curl_exec($ch);
        $out['http'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ctype = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        @session_start();

        // The file comes as octet-stream; anything else is the export's HTML page.
        if ($resp === false || $out['http'] !== 200 || stripos($ctype, 'octet-stream') === false) return $out;

        // bytes: CURLINFO_HEADER_SIZE is a byte count.
        $headers = substr($resp, 0, $hsize);
        $out['content'] = substr($resp, $hsize);
        if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^"\r\n;]+)"?/i', $headers, $m)) {
            $out['filename'] = trim($m[1]);
        }
        $out['ok'] = true;
        return $out;
    }

    /**
     * Makes the file and checks it.
     *
     * @param int $tour
     * @param string $lev
     * @return array See ctx_analyse().
     */
    function ctx_run($tour, $lev) {
        $gen = ctx_generate($lev);
        if (!$gen['ok']) {
            $rep = ctx_empty_report($lev);
            ctx_add($rep, 'GEN_FAILED', ['params' => ['http' => $gen['http']]]);
            return ctx_finish($rep);
        }
        return ctx_analyse($tour, $lev, $gen['content'], $gen['filename']);
    }

    /**
     * Report skeleton.
     *
     * @param string $lev
     * @return array
     */
    function ctx_empty_report($lev) {
        return [
            'level'    => $lev,
            'filename' => '',
            'lines'    => 0,
            'archers'  => [],
            'issues'   => [],
            'counts'   => ['error' => 0, 'warning' => 0, 'info' => 0],
        ];
    }

    /**
     * Records a problem.
     *
     * @param array $rep
     * @param string $code A code of ctx_catalogue().
     * @param array $data line, col, value, enid, params.
     */
    function ctx_add(array &$rep, $code, array $data = []) {
        $cat = ctx_catalogue();
        $rep['issues'][] = [
            'code'     => $code,
            'severity' => $cat[$code]['severity'] ?? 'warning',
            'line'     => $data['line'] ?? null,
            'col'      => $data['col'] ?? null,
            'value'    => $data['value'] ?? null,
            'enid'     => $data['enid'] ?? null,
            'params'   => $data['params'] ?? [],
        ];
    }

    /**
     * Counts, and the issues sorted by severity then by line.
     *
     * @param array $rep
     * @return array
     */
    function ctx_finish(array $rep) {
        $order = array_flip(ctx_severities());
        usort($rep['issues'], function ($a, $b) use ($order) {
            return [$order[$a['severity']], $a['code'], $a['line'] ?? 0]
               <=> [$order[$b['severity']], $b['code'], $b['line'] ?? 0];
        });
        unset($rep['_once']);
        $rep['counts'] = ['error' => 0, 'warning' => 0, 'info' => 0];
        foreach ($rep['issues'] as $i) $rep['counts'][$i['severity']]++;
        return $rep;
    }

    /**
     * Name folded for comparison: upper case, no accent, letters only.
     *
     * @param string $s
     * @return string
     */
    function ctx_fold($s) {
        $s = (string)$s;
        if (class_exists('Normalizer')) {
            $n = Normalizer::normalize($s, Normalizer::FORM_D);
            if ($n !== false) $s = preg_replace('/\p{Mn}/u', '', $n);
        }
        return preg_replace('/[^\p{L}]/u', '', mb_strtoupper($s, 'UTF-8'));
    }

    /**
     * SQL LIKE pattern of TournamentDistances.TdClasses as a regular expression.
     *
     * @param string $like
     * @return string
     */
    function ctx_like_regex($like) {
        $re = '';
        $len = mb_strlen($like);
        for ($i = 0; $i < $len; $i++) {
            $c = mb_substr($like, $i, 1);
            $re .= $c === '%' ? '.*' : ($c === '_' ? '.' : preg_quote($c, '/'));
        }
        return '/^' . $re . '$/i';
    }

    /**
     * Everything the check reads from the competition, in a few queries.
     *
     * @param int $tour
     * @return array
     */
    function ctx_load($tour) {
        $tour = intval($tour);
        $d = ['entries' => [], 'faces' => [], 'sessions' => [], 'distances' => [], 'classes' => [],
              'lue' => [], 'luf' => ['loaded' => false, 'date' => null], 'judges' => [], 'resp' => 0];

        // LEFT JOIN on Qualifications, Divisions and Countries: the point is to find the
        // archers the export's INNER JOINs drop. Qualifications can lack a row until the
        // core's participants list repairs it.
        $q = safe_r_sql("SELECT EnId, EnCode, UPPER(EnCode) AS UCode, EnIocCode, EnFirstName, EnName,
                UPPER(EnFirstName) AS UFamily, UPPER(EnName) AS UGiven, EnSex, EnDivision, EnClass, EnAgeClass,
                EnTargetFace, EnCountry, CoId, CoCode, CoName, DivIsPara, QuId, QuSession, QuTargetNo, QuScore,
                QuD1Arrowstring,
                (SELECT COUNT(*) FROM Individuals WHERE IndId=EnId AND IndTournament=EnTournament) AS IndCount
            FROM Entries
            LEFT JOIN Qualifications ON QuId=EnId
            LEFT JOIN Divisions ON DivId=EnDivision AND DivTournament=EnTournament
            LEFT JOIN Countries ON CoId=EnCountry AND CoTournament=EnTournament
            WHERE EnTournament=$tour
            ORDER BY EnFirstName, QuSession");
        while ($r = safe_fetch($q)) $d['entries'][intval($r->EnId)] = $r;

        $q = safe_r_sql("SELECT TfId FROM TargetFaces WHERE TfTournament=$tour");
        while ($r = safe_fetch($q)) $d['faces'][intval($r->TfId)] = true;

        $q = safe_r_sql("SELECT DISTINCT DiSession FROM DistanceInformation WHERE DiTournament=$tour");
        while ($r = safe_fetch($q)) $d['sessions'][intval($r->DiSession)] = true;

        $q = safe_r_sql("SELECT TdClasses FROM TournamentDistances WHERE TdTournament=$tour");
        while ($r = safe_fetch($q)) $d['distances'][] = ctx_like_regex($r->TdClasses);

        $q = safe_r_sql("SELECT ClId, ClSex, ClAgeFrom, ClAgeTo, ClValidClass FROM Classes
            WHERE ClTournament=$tour AND ClAthlete='1'");
        while ($r = safe_fetch($q)) $d['classes'][] = $r;

        $q = safe_r_sql("SELECT TiCode, TiName, TiGivenName, TiType FROM TournamentInvolved WHERE TiTournament=$tour");
        while ($r = safe_fetch($q)) {
            $d['judges'][mb_strtoupper(trim($r->TiCode))] = trim($r->TiName . ' ' . $r->TiGivenName);
            if (intval($r->TiType) === 5) $d['resp']++;
        }

        // Licence file: one query for the licences of this competition and of its judges.
        $codes = [];
        foreach ($d['entries'] as $e) if (trim($e->EnCode) !== '') $codes[$e->UCode] = true;
        foreach ($d['judges'] as $c => $n) if ($c !== '') $codes[$c] = true;
        if ($codes) {
            $in = implode(',', array_map('StrSafe_DB', array_keys($codes)));
            $q = safe_r_sql("SELECT UPPER(LueCode) AS UCode, LueIocCode, LueFamilyName, LueName, LueSex,
                    LueCtrlCode, LueCountry, LueCoShort, LueStatus
                FROM LookUpEntries WHERE LueCode IN ($in)");
            while ($r = safe_fetch($q)) $d['lue'][$r->UCode][$r->LueIocCode] = $r;
        }
        $q = safe_r_sql("SELECT 1 FROM LookUpEntries WHERE LueIocCode='FRA' LIMIT 1");
        $d['luf']['loaded'] = (bool)safe_fetch($q);
        $q = safe_r_sql("SELECT LupLastUpdate FROM LookUpPaths WHERE LupIocCode='FRA'");
        if ($r = safe_fetch($q)) $d['luf']['date'] = $r->LupLastUpdate;

        return $d;
    }

    /**
     * Checks a file made by the export.
     *
     * Report: level, filename, lines (archer lines), archers (EnId => what
     * identifies the archer on screen), issues (code, severity, line, col,
     * value, enid, params), counts per severity.
     *
     * @param int $tour
     * @param string $lev
     * @param string $content The file as the export sent it.
     * @param string $filename The name the export gave it.
     * @return array
     */
    function ctx_analyse($tour, $lev, $content, $filename) {
        $rep = ctx_empty_report($lev);
        $rep['filename'] = (string)$filename;
        $t = ctx_tournament($tour);
        if (!$t) {
            ctx_add($rep, 'GEN_FAILED');
            return ctx_finish($rep);
        }
        $d = ctx_load($tour);
        $content = (string)$content;

        // Windows line ends, as the federation expects.
        if (preg_match("/(?<!\r)\n/", $content)) ctx_add($rep, 'FILE_EOL');
        $lines = preg_split("/\r?\n/", $content);
        while ($lines && end($lines) === '') array_pop($lines);

        // File name: A, the discipline, then the organiser's 7-digit affiliation number.
        if (!preg_match('/^[0-9]{7}$/', trim((string)$t->ToCommitee))
                || !preg_match('/^A[A-Z0-9][0-9]{7}\.txt$/', $rep['filename'])) {
            ctx_add($rep, 'FILE_NAME', ['value' => $rep['filename'], 'params' => ['commitee' => $t->ToCommitee]]);
        }

        ctx_check_header($rep, $lines, $d);

        $archer_lines = array_slice($lines, 4, null, true);
        $rep['lines'] = count($archer_lines);
        if (!$archer_lines) ctx_add($rep, 'GEN_NO_ARCHER');

        $used = [];
        $parsed = [];
        foreach ($archer_lines as $i => $line) {
            $no = $i + 1;
            $f = explode("\t", $line);
            $enid = ctx_match_entry($f, $d, $used);
            if ($enid) $used[$enid] = $no;
            $parsed[$no] = ['f' => $f, 'enid' => $enid];
            if (count($f) !== ctx_column_count()) {
                ctx_add($rep, 'COL_COUNT', ['line' => $no, 'enid' => $enid, 'value' => (string)count($f)]);
                continue;
            }
            ctx_check_line($rep, $no, $f, $enid, $t);
        }

        ctx_check_cross($rep, $parsed, $d);
        ctx_check_missing($rep, $lev, $d, $used);
        ctx_check_licences($rep, $parsed, $d, $t);

        // What identifies an archer on screen, for each archer a problem names.
        foreach ($rep['issues'] as $is) {
            if (!$is['enid'] || isset($rep['archers'][$is['enid']])) continue;
            $e = $d['entries'][$is['enid']] ?? null;
            if (!$e) continue;
            $rep['archers'][$is['enid']] = [
                'licence' => $e->EnCode,
                'name'    => trim($e->EnFirstName . ' ' . $e->EnName),
                'club'    => (string)$e->CoName,
                'session' => intval($e->QuSession),
                'target'  => ltrim(mb_substr((string)$e->QuTargetNo, 1), '0'),
                'cat'     => $e->EnDivision . ' ' . $e->EnClass,
            ];
        }
        return ctx_finish($rep);
    }

    /**
     * The four header lines: version, responsible judges, judges, coaches.
     *
     * @param array $rep
     * @param array $lines
     * @param array $d
     */
    function ctx_check_header(array &$rep, array $lines, array $d) {
        if (!preg_match("/^VERSION : \t[^\t]+/", $lines[0] ?? '')) {
            ctx_add($rep, 'HDR_FORMAT', ['line' => 1, 'value' => $lines[0] ?? '']);
        }
        $labels = [2 => 'RARBITRES', 3 => 'ARBITRES', 4 => 'ENTRAINEURS'];
        $lists = [];
        foreach ($labels as $no => $label) {
            $parts = explode("\t", $lines[$no - 1] ?? '');
            if ($parts[0] !== $label) {
                ctx_add($rep, 'HDR_FORMAT', ['line' => $no, 'value' => $lines[$no - 1] ?? '']);
                $lists[$no] = [];
                continue;
            }
            $lists[$no] = array_values(array_filter(array_map('trim', array_slice($parts, 1)), 'strlen'));
        }

        if (!$lists[2]) {
            ctx_add($rep, 'HDR_RESP_NONE', ['line' => 2]);
        } elseif ($d['resp'] === 0) {
            // The core takes the first judge as the responsible one when none is marked so.
            $code = mb_strtoupper($lists[2][0]);
            ctx_add($rep, 'HDR_RESP_IMPLICIT', ['line' => 2, 'value' => $lists[2][0],
                'params' => ['name' => $d['judges'][$code] ?? $lists[2][0]]]);
        }
        foreach ([2, 3] as $no) {
            foreach ($lists[$no] as $code) {
                $u = mb_strtoupper($code);
                $name = $d['judges'][$u] ?? '';
                if (!preg_match(CTX_RE_LICENCE, $u)) {
                    ctx_add($rep, 'HDR_JUDGE_LICENCE', ['line' => $no, 'value' => $code, 'params' => ['name' => $name]]);
                } elseif ($d['luf']['loaded'] && !isset($d['lue'][$u]['FRA'])) {
                    ctx_add($rep, 'HDR_JUDGE_UNKNOWN', ['line' => $no, 'value' => $code, 'params' => ['name' => $name]]);
                }
            }
        }
    }

    /**
     * The archer a line was made from: licence (or names, for the 999999 lines)
     * and session, then the score when two archers share them.
     *
     * @param array $f The line's columns.
     * @param array $d
     * @param array $used EnId already matched to a line.
     * @return int 0 when no archer of the competition matches.
     */
    function ctx_match_entry(array $f, array $d, array $used) {
        $lic = $f[3] ?? '';
        $ses = intval($f[51] ?? 0);
        $cands = [];
        foreach ($d['entries'] as $id => $e) {
            if (isset($used[$id]) || intval($e->QuSession) !== $ses) continue;
            if ($lic !== CTX_FOREIGN_LICENCE) {
                if ($e->UCode === $lic) $cands[] = $id;
            } elseif ($e->UFamily === ($f[4] ?? '') && $e->UGiven === ($f[5] ?? '')) {
                $cands[] = $id;
            }
        }
        if (count($cands) > 1) {
            foreach ($cands as $id) {
                if ((string)$d['entries'][$id]->QuScore === ($f[13] ?? '')) return $id;
            }
        }
        return $cands ? $cands[0] : 0;
    }

    /**
     * Column by column, against the federation's description.
     *
     * @param array $rep
     * @param int $no Line number in the file.
     * @param array $f
     * @param int $enid
     * @param object $t
     */
    function ctx_check_line(array &$rep, $no, array $f, $enid, $t) {
        // Problems that come from the competition are reported once, not on every line.
        if (!isset($rep['_once'])) $rep['_once'] = [];
        $comp_done = &$rep['_once'];
        $disc = $f[0];
        $course = in_array($disc, ctx_course_disciplines(), true);
        $foreign = $f[3] === CTX_FOREIGN_LICENCE;

        foreach (ctx_columns() as $n => $c) {
            $v = $f[$n - 1];
            $code = $c['code'];
            $ok = true;
            $empty = trim($v) === '';
            switch ($c['kind']) {
                case 'free':
                    continue 2;
                case 'text':
                    $ok = !$empty;
                    break;
                case 'list':
                    $ok = $empty ? !$c['req'] : in_array($v, $c['values'], true);
                    break;
                case 'licence':
                    $ok = $v === CTX_FOREIGN_LICENCE || preg_match(CTX_RE_LICENCE, $v);
                    break;
                case 'club':
                    // A foreign archer's club is outside the federation: no affiliation number.
                    $ok = $foreign || preg_match('/^[0-9]{7}$/', $v);
                    break;
                case 'int':
                    if ($empty) {
                        $ok = !$c['req'];
                    } else {
                        // bytes: digits only, one byte each. The Beursault score is
                        // longer by design (count of hits, then the score).
                        $ok = ctype_digit($v) && ($disc === 'B' && $n === 14 || strlen($v) <= $c['max']);
                    }
                    break;
                case 'distance':
                    if ($course) {
                        $code = 'PEG';
                        $ok = in_array($v, ['1', '2', '3', '4'], true);
                    } else {
                        $ok = in_array($v, ctx_distances(), true);
                    }
                    break;
                case 'face':
                    if ($course) $ok = $empty;
                    elseif ($disc === 'B') $ok = ctype_digit($v);
                    else $ok = in_array($v, ctx_faces(), true);
                    break;
                case 'date':
                    $ok = preg_match('#^([0-9]{2})/([0-9]{2})/([0-9]{4})$#', $v, $m) && checkdate($m[2], $m[1], $m[3]);
                    if ($ok && empty($comp_done['DATE_FUTURE']) && sprintf('%s-%s-%s', $m[3], $m[2], $m[1]) > date('Y-m-d')) {
                        $comp_done['DATE_FUTURE'] = true;
                        ctx_add($rep, 'DATE_FUTURE', ['line' => $no, 'col' => $n, 'value' => $v]);
                    }
                    break;
                case 'rank':
                    $ok = ctype_digit($v) && intval($v) > 0;
                    break;
                case 'opponent':
                    $ok = $empty || $v === CTX_FOREIGN_LICENCE || preg_match(CTX_RE_LICENCE, $v);
                    break;
            }
            if ($ok) continue;
            if (($c['scope'] ?? '') === 'comp') {
                if (!empty($comp_done[$code])) continue;
                $comp_done[$code] = true;
            }
            $params = ['column' => $n];
            if ($code === 'DISCIPLINE') $params['category'] = intval($t->ToCategory);
            if (isset($c['phase'])) $params['phase'] = $c['phase'];
            ctx_add($rep, $code, ['line' => $no, 'col' => $n, 'value' => $v, 'enid' => $enid, 'params' => $params]);
        }

        // Occasional promotion: right in ianseo, refused by the federation when the
        // archer holds a promotion for the whole season (its base already has the
        // higher category and compares it with column 7).
        if (in_array($f[6], ctx_age_categories(), true) && in_array($f[7], ctx_age_categories(), true)
                && $f[6] !== $f[7]) {
            ctx_add($rep, 'CAT_SURCLASS', ['line' => $no, 'col' => 8, 'value' => $f[7], 'enid' => $enid,
                'params' => ['cat' => $f[6], 'class' => $f[7], 'licence' => $f[3],
                             'name' => trim($f[4] . ' ' . $f[5])]]);
        }
    }

    /**
     * Checks between lines: duplicates, totals, places, opponents.
     *
     * @param array $rep
     * @param array $parsed line number => ['f' => columns, 'enid' => EnId]
     * @param array $d
     */
    function ctx_check_cross(array &$rep, array $parsed, array $d) {
        $licences = [];
        $first = [];
        foreach ($parsed as $no => $p) {
            if (count($p['f']) === ctx_column_count()) $licences[$p['f'][3]] = true;
        }
        foreach ($parsed as $no => $p) {
            $f = $p['f'];
            if (count($f) !== ctx_column_count()) continue;
            $who = $f[3] === CTX_FOREIGN_LICENCE ? $f[4] . '|' . $f[5] : $f[3];

            // Two first shots of one archer with one bow: two official results.
            if ($f[50] === '1') {
                $k = $who . '|' . $f[49];
                if (isset($first[$k])) {
                    ctx_add($rep, 'DUP_FIRST_SHOT', ['line' => $no, 'col' => 51, 'enid' => $p['enid'],
                        'params' => ['other' => $first[$k]]]);
                } else {
                    $first[$k] = $no;
                }
            }

            // Total and distance scores. Beursault: the score column holds something else.
            if ($f[0] !== 'B' && ctype_digit($f[13])) {
                $sum = 0;
                $n = 0;
                foreach ([22, 23, 24, 25] as $i) {
                    if (ctype_digit($f[$i])) {
                        $sum += intval($f[$i]);
                        $n++;
                    }
                }
                if ($n && $sum !== intval($f[13])) {
                    ctx_add($rep, 'SCORE_SUM', ['line' => $no, 'col' => 14, 'value' => $f[13], 'enid' => $p['enid'],
                        'params' => ['sum' => $sum]]);
                }
            }

            // Out of the official ranking.
            if ($f[21] === CTX_OUT_OF_RANKING) {
                $e = $p['enid'] ? $d['entries'][$p['enid']] : null;
                if ($e && intval($e->IndCount) === 0) {
                    ctx_add($rep, 'OUT_OF_EVENT', ['line' => $no, 'col' => 22, 'enid' => $p['enid'],
                        'params' => ['cat' => $e->EnDivision . $e->EnClass]]);
                } else {
                    ctx_add($rep, 'EXTRA_SHOT', ['line' => $no, 'col' => 51, 'value' => $f[50], 'enid' => $p['enid']]);
                }
            }

            // Opponents named in the matches: every one should have its own line.
            for ($i = 29; $i <= 47; $i += 3) {
                $opp = $f[$i - 1];
                if ($opp === '' || $opp === CTX_FOREIGN_LICENCE || isset($licences[$opp])) continue;
                if (!preg_match(CTX_RE_LICENCE, $opp)) continue; // already reported as a format error
                ctx_add($rep, 'MATCH_OPPONENT', ['line' => $no, 'col' => $i, 'value' => $opp, 'enid' => $p['enid'],
                    'params' => ['missing' => 1]]);
            }
        }
    }

    /**
     * Archers of the competition the export leaves out, and why: the same
     * filters as the export, in the same order.
     *
     * @param array $rep
     * @param string $lev
     * @param array $d
     * @param array $used EnId => line number.
     */
    function ctx_check_missing(array &$rep, $lev, array $d, array $used) {
        $seen = [];
        foreach ($d['entries'] as $id => $e) {
            // Only the archers this file is about.
            if ($e->DivIsPara !== null) {
                if ($lev === 'S' && intval($e->DivIsPara)) continue;
                if ($lev === 'SP' && !intval($e->DivIsPara)) continue;
            } elseif ($lev === 'SP') {
                continue;
            }
            $key = $e->UCode . '-' . intval($e->QuSession);
            $first = !isset($seen[$key]);
            if ($e->QuId !== null && $e->DivIsPara !== null && $e->CoId !== null
                    && isset($d['faces'][intval($e->EnTargetFace)]) && isset($d['sessions'][intval($e->QuSession)])
                    && ctx_has_distance($d, $e)) {
                $seen[$key] = true;
            }
            if (isset($used[$id])) continue;

            if ($e->QuId === null)                                   $code = 'MISS_NO_QUAL';
            elseif ($e->DivIsPara === null)                          $code = 'MISS_NO_DIVISION';
            elseif ($e->CoId === null)                               $code = 'MISS_NO_CLUB';
            elseif (!isset($d['sessions'][intval($e->QuSession)]))   $code = 'MISS_NO_SESSION';
            elseif (!isset($d['faces'][intval($e->EnTargetFace)]))   $code = 'MISS_NO_FACE';
            elseif (!ctx_has_distance($d, $e))                       $code = 'MISS_NO_DISTANCE';
            elseif (!$first)                                         $code = 'MISS_DUP_SESSION';
            elseif (mb_substr((string)$e->EnClass, 0, 1) === 'D')    $code = 'MISS_DISCOVERY';
            elseif (intval($e->QuScore) === 0 && trim((string)$e->QuD1Arrowstring) === '') $code = 'MISS_NO_SCORE';
            else                                                     $code = 'MISS_OTHER';

            ctx_add($rep, $code, ['enid' => $id, 'value' => $code === 'MISS_DUP_SESSION' ? $e->EnCode : null,
                'params' => ['session' => intval($e->QuSession), 'cat' => $e->EnDivision . $e->EnClass]]);
        }
    }

    /**
     * Does a distance row of the competition cover this archer's division and class?
     *
     * @param array $d
     * @param object $e
     * @return bool
     */
    function ctx_has_distance(array $d, $e) {
        foreach ($d['distances'] as $re) {
            if (preg_match($re, $e->EnDivision . $e->EnClass)) return true;
        }
        return false;
    }

    /**
     * Each archer of the file against the licence file loaded in ianseo.
     *
     * @param array $rep
     * @param array $parsed
     * @param array $d
     * @param object $t
     */
    function ctx_check_licences(array &$rep, array $parsed, array $d, $t) {
        $loaded = $d['luf']['loaded'];
        if (!$loaded) {
            ctx_add($rep, 'LUF_MISSING');
        } else {
            $date = $d['luf']['date'] ? mb_substr((string)$d['luf']['date'], 0, 10) : '';
            if ($date === '' || $date < date('Y-m-d', strtotime('-' . CTX_LICENCE_FILE_MAX_AGE . ' days'))) {
                ctx_add($rep, 'LUF_OLD', ['value' => $date, 'params' => ['days' => CTX_LICENCE_FILE_MAX_AGE]]);
            }
        }
        $year = intval(mb_substr((string)$t->ToWhenTo, 0, 4));

        foreach ($parsed as $no => $p) {
            $f = $p['f'];
            if (!$p['enid'] || count($f) !== ctx_column_count()) continue;
            $e = $d['entries'][$p['enid']];
            $lue = $d['lue'][$e->UCode] ?? [];
            $fr = $lue['FRA'] ?? null;
            $other = '';
            foreach ($lue as $ioc => $r) {
                if ($ioc !== 'FRA') { $other = $ioc; break; }
            }
            $base = ['line' => $no, 'enid' => $p['enid']];

            // The export writes the licence only when the archer's lookup table is FRA.
            if ($e->EnIocCode !== 'FRA') {
                if ($fr) {
                    ctx_add($rep, 'LUE_FRENCH_AS_FOREIGN', $base + ['col' => 4, 'value' => $f[3],
                        'params' => ['ioc' => $e->EnIocCode]]);
                } else {
                    ctx_add($rep, 'LUE_FOREIGN', $base + ['col' => 4, 'value' => $e->EnCode,
                        'params' => ['ioc' => $e->EnIocCode]]);
                }
                continue;
            }
            if (!$fr) {
                if ($other !== '') {
                    ctx_add($rep, 'LUE_FOREIGN_AS_FRA', $base + ['col' => 4, 'value' => $f[3], 'params' => ['ioc' => $other]]);
                } elseif ($loaded && preg_match(CTX_RE_LICENCE, $f[3])) {
                    ctx_add($rep, 'LUE_UNKNOWN', $base + ['col' => 4, 'value' => $f[3]]);
                }
                continue;
            }

            if (intval($fr->LueStatus) !== 0) {
                ctx_add($rep, 'LUE_STATUS', $base + ['col' => 4, 'value' => $f[3], 'params' => ['status' => $fr->LueStatus]]);
            }
            if (intval($fr->LueSex) !== intval($e->EnSex)) {
                ctx_add($rep, 'LUE_SEX', $base + ['col' => 9, 'value' => $f[8],
                    'params' => ['file' => intval($fr->LueSex) ? 'F' : 'H']]);
            }
            if (ctx_fold($fr->LueFamilyName) !== ctx_fold($e->EnFirstName) || ctx_fold($fr->LueName) !== ctx_fold($e->EnName)) {
                ctx_add($rep, 'LUE_NAME', $base + ['col' => 5, 'value' => trim($f[4] . ' ' . $f[5]),
                    'params' => ['file' => trim($fr->LueFamilyName . ' ' . $fr->LueName)]]);
            }
            if ((string)$fr->LueCountry !== '' && (string)$fr->LueCountry !== (string)$e->CoCode) {
                ctx_add($rep, 'LUE_CLUB', $base + ['col' => 13, 'value' => $f[12],
                    'params' => ['file' => $fr->LueCountry, 'club' => $fr->LueCoShort]]);
            }
            ctx_check_category($rep, $base, $f, $fr, $e, $d, $year);
        }
    }

    /**
     * Age category of column 7 against the year of birth of the licence file, with
     * the competition's own classes (the French rules move their bounds by a year
     * from September: they already hold the season's ages).
     *
     * @param array $rep
     * @param array $base line and enid.
     * @param array $f
     * @param object $fr Licence file row.
     * @param object $e Entry.
     * @param array $d
     * @param int $year Year of the competition's last day, as the core counts ages.
     */
    function ctx_check_category(array &$rep, array $base, array $f, $fr, $e, array $d, $year) {
        $birth = (string)$fr->LueCtrlCode;
        $by = intval(mb_substr($birth, 0, 4));
        if ($by < 1900) {
            ctx_add($rep, 'LUE_NO_BIRTH', $base + ['col' => 7, 'value' => $f[6]]);
            return;
        }
        $cat = $f[6];
        if (!in_array($cat, ctx_age_categories(), true)) return; // reported as CATEGORY
        $age = $year - $by;
        $expected = [];
        $allowed = [];
        foreach ($d['classes'] as $c) {
            if (intval($c->ClSex) !== -1 && intval($c->ClSex) !== intval($e->EnSex)) continue;
            if ($age < intval($c->ClAgeFrom) || $age > intval($c->ClAgeTo)) continue;
            $k = mb_substr($c->ClId, 0, -1);
            if (!in_array($k, ctx_age_categories(), true)) continue;
            $expected[] = $k;
            foreach (explode(',', (string)$c->ClValidClass) as $v) $allowed[] = mb_substr(trim($v), 0, -1);
        }
        if (!$expected || in_array($cat, $expected, true)) return;
        $params = ['cat' => $cat, 'expected' => implode('/', array_unique($expected)), 'year' => $by];
        // A higher category the rules allow: right when the federation holds a promotion
        // for the whole season, which ianseo cannot see.
        ctx_add($rep, in_array($cat, $allowed, true) ? 'CAT_ABOVE_AGE' : 'CAT_AGE',
            $base + ['col' => 7, 'value' => $cat, 'params' => $params]);
    }
}
