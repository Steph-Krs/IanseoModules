<?php
/**
 * Reference competitions: the only past competitions the team sheet reads.
 *
 * The potential of a team (its archers' scores), its club's past results and
 * the earlier meetings of two teams are read ONLY from competitions somebody
 * chose for the open competition: the same competition last season, earlier
 * stages of the same division... Every other competition of the server is
 * ignored, so a club that sent other archers elsewhere does not blur the picture.
 *
 * The choice belongs to the competition, not to a browser: it is stored with the
 * core's per-competition module settings (ModulesParameters), so both
 * commentators and the organiser see the same list. Competitions are stored by
 * code, not by id: an id changes when a competition is imported on another
 * server, the code does not.
 *
 * VISIBILITY. On a server with an account module, an organiser only sees the
 * competitions their account may open (the core's own AUTH_COMP filter, applied
 * the way index.php and TourOn.php apply it). The filter is applied when the list
 * is offered AND every time it is read: a list saved by somebody who sees more
 * never shows another viewer what their account may not open.
 */

require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Modules.php';

const PL_REFS_PARAM = 'RefTours';
const PL_REFS_MAX   = 30;

/**
 * SQL condition on Tournament limiting rows to the competitions the viewer may open.
 *
 * Same rule as the core's index.php and Common/TourOn.php: no account module, or
 * the server administrator's view, sees everything.
 *
 * @return string A condition on ToCode, '1=1' when nothing is restricted.
 */
function pl_access_sql() {
    global $CFG;
    if (empty($CFG->USERAUTH) || empty($_SESSION['AUTH_ENABLE']) || !empty($_SESSION['AUTH_ROOT'])) return '1=1';
    $parts = [];
    $codes = [];
    foreach ((array)($_SESSION['AUTH_COMP'] ?? []) as $comp) {
        if (strpos((string)$comp, '%') !== false) $parts[] = 'ToCode LIKE ' . StrSafe_DB($comp);
        else $codes[] = StrSafe_DB($comp);
    }
    if ($codes) $parts[] = 'ToCode IN (' . implode(',', $codes) . ')';
    return $parts ? '(' . implode(' OR ', $parts) . ')' : '0=1';
}

/**
 * Code of the same competition one season earlier, when the code follows the
 * federation's pattern: a letter, two digits of season, the rest (F26FRD2 → F25FRD2).
 *
 * @param string $code
 * @return string Empty when the code does not follow the pattern.
 */
function pl_refs_previous_code($code) {
    if (!preg_match('/^([A-Za-z])(\d{2})(.+)$/', (string)$code, $m)) return '';
    $year = (int)$m[2] - 1;
    if ($year < 0) return '';
    return $m[1] . sprintf('%02d', $year) . $m[3];
}

/**
 * Accessible competitions among some codes, the open one excluded.
 *
 * @param array $codes
 * @param int $tourId Open competition.
 * @return array [code => ['id', 'code', 'name', 'date']], newest first.
 */
function pl_refs_resolve($codes, $tourId) {
    $codes = array_values(array_unique(array_filter(array_map('strval', (array)$codes))));
    if (!$codes) return [];
    $in = implode(',', array_map('StrSafe_DB', $codes));
    $out = [];
    $q = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhenFrom FROM Tournament
        WHERE ToCode IN ($in) AND ToId<>" . (int)$tourId . " AND " . pl_access_sql() . "
        ORDER BY ToWhenFrom DESC, ToId DESC");
    while ($r = safe_fetch($q)) {
        $out[$r->ToCode] = ['id' => (int)$r->ToId, 'code' => $r->ToCode, 'name' => $r->ToName,
            'date' => mb_substr((string)$r->ToWhenFrom, 0, 10)];
    }
    return $out;
}

/**
 * The reference settings of a competition, as they apply to the viewer.
 *
 * Nothing saved yet: the same competition last season is proposed, if the
 * server has it and the viewer may open it, and the open competition counts.
 *
 * @param int $tourId
 * @param string $tourCode
 * @return array ['tours' => resolved competitions, 'current' => bool, 'saved' => bool]
 */
function pl_refs_effective($tourId, $tourCode) {
    $saved = getModuleParameter('POULES', PL_REFS_PARAM, '', (int)$tourId);
    if (is_array($saved)) {
        return [
            'tours'   => pl_refs_resolve($saved['codes'] ?? [], $tourId),
            'current' => !empty($saved['current']),
            'saved'   => true,
        ];
    }
    $prev = pl_refs_previous_code($tourCode);
    return [
        'tours'   => $prev !== '' ? pl_refs_resolve([$prev], $tourId) : [],
        'current' => true,
        'saved'   => false,
    ];
}

/**
 * Save the reference settings. Codes the saver may not open are dropped; codes
 * saved earlier by somebody who sees more, and that the saver was never shown,
 * are kept.
 *
 * @param int $tourId
 * @param array $codes
 * @param bool $current
 * @return array The settings as saved.
 */
function pl_refs_save($tourId, $codes, $current) {
    $hidden = [];
    $before = getModuleParameter('POULES', PL_REFS_PARAM, '', (int)$tourId);
    if (is_array($before) && !empty($before['codes'])) {
        $visible = pl_refs_resolve($before['codes'], $tourId);
        foreach ((array)$before['codes'] as $code) {
            if (!isset($visible[$code])) $hidden[] = (string)$code;
        }
    }
    $keep = array_keys(pl_refs_resolve($codes, $tourId));
    $keep = array_slice(array_values(array_unique(array_merge($keep, $hidden))), 0, PL_REFS_MAX);
    $value = ['codes' => $keep, 'current' => (bool)$current];
    setModuleParameter('POULES', PL_REFS_PARAM, $value, (int)$tourId);
    return $value;
}

/**
 * Competitions worth offering: accessible ones where a club of the open
 * competition's round-robin teams also took part, or matching a search.
 *
 * @param int $tourId
 * @param string $search Name or code fragment; empty for the shared-club list.
 * @return array Entries of ['code', 'name', 'date', 'type', 'clubs'].
 */
function pl_refs_candidates($tourId, $search = '') {
    $tourId = (int)$tourId;
    $clubs = [];
    $q = safe_r_sql("SELECT DISTINCT CoCode FROM RoundRobinParticipants
        INNER JOIN Countries ON CoId=RrPartParticipant AND CoTournament=RrPartTournament
        WHERE RrPartTournament=$tourId AND RrPartTeam=1 AND CoCode<>''");
    while ($r = safe_fetch($q)) $clubs[] = StrSafe_DB($r->CoCode);

    $shared = $clubs
        ? "(SELECT COUNT(DISTINCT CoCode) FROM Countries WHERE CoTournament=ToId AND CoCode IN (" . implode(',', $clubs) . "))"
        : "0";
    $where = "ToId<>$tourId AND " . pl_access_sql();
    if ($search !== '') {
        $like = StrSafe_DB('%' . $search . '%');
        $where .= " AND (ToName LIKE $like OR ToCode LIKE $like)";
    }
    $out = [];
    $q = safe_r_sql("SELECT ToCode, ToName, ToWhenFrom, ToTypeName, $shared AS Shared
        FROM Tournament WHERE $where
        " . ($search === '' ? "HAVING Shared>0" : "") . "
        ORDER BY ToWhenFrom DESC, ToId DESC LIMIT 200");
    while ($r = safe_fetch($q)) {
        $out[] = [
            'code'  => $r->ToCode,
            'name'  => $r->ToName,
            'date'  => mb_substr((string)$r->ToWhenFrom, 0, 10),
            'type'  => $r->ToTypeName ? get_text($r->ToTypeName, 'Tournament') : '',
            'clubs' => (int)$r->Shared,
        ];
    }
    return $out;
}
