<?php
/**
 * Every problem the check can report, under a STABLE code.
 *
 * The codes are a public interface: GUIDE (and any other module) may refer to
 * them to show how to fix a problem. A code is never renamed and never reused
 * for another meaning; a check that disappears keeps its code reserved here
 * with 'retired' => true.
 *
 * severity: 'error'   the line is rejected or the results are lost;
 *           'warning' to look at, can be right;
 *           'info'    what the file does, nothing wrong.
 * screen:   the ianseo screen where the fix is made (see ctx_screens()), or ''
 *           when nothing can be done in this competition.
 *
 * Texts: languages/<code>.php, keys Issue_<CODE> (what is wrong) and
 * Fix_<CODE> (how to fix it).
 *
 * Deliberately NOT checked, by the federation's rule: the number of clubs per
 * session and the minimum of 6 targets per session. Showing them before the
 * deposit would let an organiser who ran a non-compliant competition fix it
 * afterwards. Never add them.
 */

if (!function_exists('ctx_catalogue')) {

    /**
     * @return array code => ['severity' => …, 'screen' => …]
     */
    function ctx_catalogue() {
        return [
            // The file itself
            'GEN_FAILED'         => ['severity' => 'error',   'screen' => 'export'],
            'GEN_NO_ARCHER'      => ['severity' => 'warning', 'screen' => 'participants'],
            'FILE_NAME'          => ['severity' => 'error',   'screen' => 'tour_info'],
            'FILE_EOL'           => ['severity' => 'error',   'screen' => ''],
            'COL_COUNT'          => ['severity' => 'error',   'screen' => 'participants'],
            // Header lines
            'HDR_FORMAT'         => ['severity' => 'error',   'screen' => ''],
            'HDR_RESP_NONE'      => ['severity' => 'warning', 'screen' => 'staff'],
            'HDR_RESP_IMPLICIT'  => ['severity' => 'warning', 'screen' => 'staff'],
            'HDR_JUDGE_LICENCE'  => ['severity' => 'warning', 'screen' => 'staff'],
            'HDR_JUDGE_UNKNOWN'  => ['severity' => 'warning', 'screen' => 'staff'],
            // Competition settings, same on every line
            'DISCIPLINE'         => ['severity' => 'error',   'screen' => 'tour_info'],
            'LEVEL'              => ['severity' => 'error',   'screen' => 'export'],
            'TYPE'               => ['severity' => 'error',   'screen' => ''],
            'DATE'               => ['severity' => 'error',   'screen' => 'tour_info'],
            'DATE_FUTURE'        => ['severity' => 'warning', 'screen' => 'tour_info'],
            'VENUE'              => ['severity' => 'error',   'screen' => 'tour_info'],
            'OFFICIAL'           => ['severity' => 'error',   'screen' => ''],
            // Archer lines
            'LIC_FORMAT'         => ['severity' => 'error',   'screen' => 'participants'],
            'NAME_EMPTY'         => ['severity' => 'error',   'screen' => 'participants'],
            'CATEGORY'           => ['severity' => 'error',   'screen' => 'participants'],
            'CLASS'              => ['severity' => 'warning', 'screen' => 'participants'],
            'SEX'                => ['severity' => 'warning', 'screen' => 'participants'],
            'WEAPON'             => ['severity' => 'error',   'screen' => 'divclass'],
            'CLUB_NAME'          => ['severity' => 'warning', 'screen' => 'countries'],
            'CLUB_CODE'          => ['severity' => 'warning', 'screen' => 'countries'],
            'SCORE_FORMAT'       => ['severity' => 'error',   'screen' => 'scores'],
            'SCORE_SUM'          => ['severity' => 'warning', 'screen' => 'scores'],
            'DISTANCE'           => ['severity' => 'error',   'screen' => 'distances'],
            'PEG'                => ['severity' => 'error',   'screen' => 'faces'],
            'FACE'               => ['severity' => 'error',   'screen' => 'faces'],
            'RANK_ZERO'          => ['severity' => 'error',   'screen' => 'shootoff'],
            'SHOT_NUMBER'        => ['severity' => 'error',   'screen' => 'participants'],
            'SESSION_NUMBER'     => ['severity' => 'warning', 'screen' => 'sessions'],
            'DUP_FIRST_SHOT'     => ['severity' => 'error',   'screen' => 'participants'],
            'OUT_OF_EVENT'       => ['severity' => 'warning', 'screen' => 'event_access'],
            'EXTRA_SHOT'         => ['severity' => 'info',    'screen' => ''],
            // Matches
            'MATCH_FORMAT'       => ['severity' => 'error',   'screen' => 'matches'],
            'MATCH_OPPONENT'     => ['severity' => 'warning', 'screen' => ''],
            // Archers of the competition missing from the file
            'MISS_NO_QUAL'       => ['severity' => 'error',   'screen' => 'participants'],
            'MISS_NO_DIVISION'   => ['severity' => 'error',   'screen' => 'participants'],
            'MISS_NO_CLUB'       => ['severity' => 'error',   'screen' => 'participants'],
            'MISS_NO_SESSION'    => ['severity' => 'error',   'screen' => 'targets_assign'],
            'MISS_NO_FACE'       => ['severity' => 'error',   'screen' => 'participants'],
            'MISS_NO_DISTANCE'   => ['severity' => 'error',   'screen' => 'distances'],
            'MISS_DUP_SESSION'   => ['severity' => 'error',   'screen' => 'participants'],
            'MISS_DISCOVERY'     => ['severity' => 'info',    'screen' => ''],
            'MISS_NO_SCORE'      => ['severity' => 'info',    'screen' => 'scores'],
            'MISS_OTHER'         => ['severity' => 'warning', 'screen' => 'participants'],
            // Comparison with the licence file
            'LUF_MISSING'        => ['severity' => 'warning', 'screen' => 'lookup'],
            'LUF_OLD'            => ['severity' => 'warning', 'screen' => 'lookup'],
            'LUE_FOREIGN_AS_FRA' => ['severity' => 'error',   'screen' => 'participants'],
            'LUE_UNKNOWN'        => ['severity' => 'error',   'screen' => 'participants'],
            'LUE_FRENCH_AS_FOREIGN' => ['severity' => 'error', 'screen' => 'export'],
            'LUE_FOREIGN'        => ['severity' => 'info',    'screen' => ''],
            'LUE_STATUS'         => ['severity' => 'warning', 'screen' => 'participants'],
            'LUE_SEX'            => ['severity' => 'error',   'screen' => 'participants'],
            'LUE_NO_BIRTH'       => ['severity' => 'info',    'screen' => ''],
            'LUE_CLUB'           => ['severity' => 'warning', 'screen' => 'participants'],
            'LUE_NAME'           => ['severity' => 'warning', 'screen' => 'participants'],
            'CAT_AGE'            => ['severity' => 'error',   'screen' => 'participants'],
            'CAT_ABOVE_AGE'      => ['severity' => 'warning', 'screen' => 'participants'],
            'CAT_SURCLASS'       => ['severity' => 'warning', 'screen' => 'participants'],
        ];
    }

    /**
     * Screens of the core where a fix is made: path from the ianseo root, and the
     * core's own menu label, so that the link reads as the menu the organiser sees.
     *
     * @return array key => ['url' => …, 'label' => …]
     */
    function ctx_screens() {
        static $s = null;
        if ($s !== null) return $s;
        $def = [
            'tour_info'      => ['Tournament/index.php', 'MenuLM_Competition Info'],
            'staff'          => ['Tournament/ManStaffField.php', 'MenuLM_Field Crew'],
            'sessions'       => ['Tournament/ManSessions_kiss.php', 'MenuLM_Session'],
            'divclass'       => ['Tournament/ManDivClass.php', 'MenuLM_Divisions and Classes'],
            'distances'      => ['Tournament/ManDistances.php', 'MenuLM_Distances'],
            'faces'          => ['Tournament/ManTargets.php', 'MenuLM_Targets'],
            'countries'      => ['Tournament/Countries.php', ['TourCountries', 'Tournament']],
            'participants'   => ['Partecipants/index.php', 'MenuLM_List (Simple)'],
            'event_access'   => ['Partecipants/ManEventAccess.php', 'MenuLM_Athletes Participation to Ind/Team Event'],
            'targets_assign' => ['Partecipants/SetTarget_default.php?Ses=*', 'MenuLM_Manual Assignment'],
            'lookup'         => ['Partecipants/LookupTableLoad.php', 'MenuLM_Athletes Sync.'],
            'scores'         => ['Qualification/index.php', 'MenuLM_Standard Table'],
            'shootoff'       => ['Final/Individual/AbsIndividual.php', 'MenuLM_Check shoot-off before final phases'],
            'matches'        => ['Final/Individual/ListEvents.php', 'MenuLM_Manage Events'],
            'export'         => ['Modules/Sets/FR/exports/index.php', 'MenuLM_Export-FR-Results'],
        ];
        $s = [];
        foreach ($def as $k => $d) {
            $label = is_array($d[1]) ? get_text($d[1][0], $d[1][1]) : get_text($d[1]);
            $s[$k] = ['url' => $d[0], 'label' => $label];
        }
        return $s;
    }

    /**
     * Severities, from the most serious.
     *
     * @return array
     */
    function ctx_severities() {
        return ['error', 'warning', 'info'];
    }
}
