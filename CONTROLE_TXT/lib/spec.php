<?php
/**
 * Layout of the FFTA results file, column by column.
 *
 * Source: the federation's description of the file (one sheet, 54 columns; the
 * last two are filled by the federation's own software, so ianseo writes 52).
 * "Mandatory" is the federation's own marking (bold in that sheet).
 *
 * Where the description and the file accepted by the extranet disagree, the
 * accepted file wins, and the difference is written next to the column:
 *  - column 2: the core writes S (selective), which the extranet accepts;
 *  - opponent licences: the description says 7 characters, licences have had
 *    8 for years (7 digits and a letter);
 *  - column 18: the core's French rules also set 10 and 15 m (U11).
 *
 * Each column: label key, mandatory, kind of value, values allowed, and whether
 * a wrong value comes from the competition (same on every line, reported once)
 * or from the archer.
 */

if (!function_exists('ctx_columns')) {

    /** Licence of a French member: 7 digits and a letter. */
    define('CTX_RE_LICENCE', '/^[0-9]{7}[A-Z]$/');
    /** Licence written for every archer who is not a French member. */
    define('CTX_FOREIGN_LICENCE', '999999');
    /** Place written for a second shot, or an archer outside every event. */
    define('CTX_OUT_OF_RANKING', '99999');

    /**
     * Age categories of column 7.
     *
     * @return array
     */
    function ctx_age_categories() {
        return ['U11', 'U13', 'U15', 'U18', 'U21', 'S1', 'S2', 'S3'];
    }

    /**
     * Bow styles of columns 10 and 50: the federation's list, plus the para codes
     * the core writes (1 or 2, then the sex, for W1 / visually impaired archers).
     *
     * @return array
     */
    function ctx_weapons() {
        return ['CL', 'CO', 'AD', 'AC', 'TL', 'BB', '1F', '1H', '2F', '2H'];
    }

    /**
     * Shooting classes of column 8: the age categories, the promotion class, and
     * the para classes the core writes.
     *
     * @return array
     */
    function ctx_shooting_classes() {
        return array_merge(ctx_age_categories(),
            ['D', 'OP', 'FED', 'W1', 'HV1', 'HV2', 'CHA', 'CRI', 'HVL', 'SU1', 'SU2']);
    }

    /**
     * Disciplines of column 1 and of the file name.
     *
     * S 18 m, T outdoor target, C field, N nature, B Beursault, 3 3D,
     * H para outdoor, I para 18 m.
     *
     * @return array
     */
    function ctx_disciplines() {
        return ['S', 'T', 'C', 'N', 'B', '3', 'H', 'I'];
    }

    /**
     * Distances of column 18 on a target discipline: the federation's list, plus
     * 10 and 15 m, which the core's French rules give to U11 archers.
     *
     * @return array
     */
    function ctx_distances() {
        return ['10', '15', '18', '20', '25', '30', '40', '50', '60', '70', '90'];
    }

    /**
     * Target faces of column 19, in cm, on a target discipline.
     *
     * @return array
     */
    function ctx_faces() {
        return ['40', '60', '80', '122'];
    }

    /**
     * Disciplines shot on a course, where column 18 holds a peg colour and
     * column 19 stays empty.
     *
     * @return array
     */
    function ctx_course_disciplines() {
        return ['C', 'N', '3'];
    }

    /**
     * The 52 columns written by ianseo, numbered as in the federation's sheet.
     *
     * code: the problem reported for a wrong value (lib/catalogue.php).
 * kind: 'text' anything not empty, 'int' digits only, 'list' one of 'values',
     * 'date' DD/MM/YYYY, 'licence', 'free' not checked.
     * scope: 'comp' when a wrong value comes from the competition settings.
     *
     * @return array
     */
    function ctx_columns() {
        static $cols = null;
        if ($cols !== null) return $cols;
        $cols = [
            1  => ['key' => 'ColDiscipline', 'code' => 'DISCIPLINE',   'req' => true,  'kind' => 'list', 'values' => ctx_disciplines(), 'scope' => 'comp'],
            2  => ['key' => 'ColLevel', 'code' => 'LEVEL',        'req' => true,  'kind' => 'list', 'values' => ['N', 'R', 'D', 'C', 'I', 'S'], 'scope' => 'comp'],
            3  => ['key' => 'ColType', 'code' => 'TYPE',         'req' => true,  'kind' => 'list', 'values' => ['I', 'E'], 'scope' => 'comp'],
            4  => ['key' => 'ColLicence', 'code' => 'LIC_FORMAT',      'req' => true,  'kind' => 'licence'],
            5  => ['key' => 'ColFamilyName', 'code' => 'NAME_EMPTY',   'req' => true,  'kind' => 'text'],
            6  => ['key' => 'ColGivenName', 'code' => 'NAME_EMPTY',    'req' => true,  'kind' => 'text'],
            7  => ['key' => 'ColCategory', 'code' => 'CATEGORY',     'req' => true,  'kind' => 'list', 'values' => ctx_age_categories()],
            8  => ['key' => 'ColClass', 'code' => 'CLASS',        'req' => false, 'kind' => 'list', 'values' => ctx_shooting_classes()],
            9  => ['key' => 'ColSex', 'code' => 'SEX',          'req' => false, 'kind' => 'list', 'values' => ['F', 'H']],
            10 => ['key' => 'ColWeapon', 'code' => 'WEAPON',       'req' => true,  'kind' => 'list', 'values' => ctx_weapons()],
            11 => ['key' => 'ColRating', 'code' => '',       'req' => false, 'kind' => 'free'],
            12 => ['key' => 'ColClubName', 'code' => 'CLUB_NAME',     'req' => false, 'kind' => 'text'],
            13 => ['key' => 'ColClubCode', 'code' => 'CLUB_CODE',     'req' => false, 'kind' => 'club'],
            14 => ['key' => 'ColScore', 'code' => 'SCORE_FORMAT',        'req' => true,  'kind' => 'int', 'max' => 4],
            15 => ['key' => 'ColGolds', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 2],
            16 => ['key' => 'ColTens', 'code' => 'SCORE_FORMAT',         'req' => false, 'kind' => 'int', 'max' => 2],
            17 => ['key' => 'ColNines', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 2],
            18 => ['key' => 'ColDistance', 'code' => 'DISTANCE',     'req' => true,  'kind' => 'distance'],
            19 => ['key' => 'ColFace', 'code' => 'FACE',         'req' => true,  'kind' => 'face'],
            20 => ['key' => 'ColDate', 'code' => 'DATE',         'req' => true,  'kind' => 'date', 'scope' => 'comp'],
            21 => ['key' => 'ColVenue', 'code' => 'VENUE',        'req' => true,  'kind' => 'text', 'scope' => 'comp'],
            22 => ['key' => 'ColQualRank', 'code' => 'RANK_ZERO',     'req' => true,  'kind' => 'rank'],
            23 => ['key' => 'ColDist1', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 3],
            24 => ['key' => 'ColDist2', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 3],
            25 => ['key' => 'ColDist3', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 3],
            26 => ['key' => 'ColDist4', 'code' => 'SCORE_FORMAT',        'req' => false, 'kind' => 'int', 'max' => 3],
        ];
        // Matches, from the 1/32 final to the final: score, tie-break, opponent.
        $phases = ['32', '16', '8', '4', '2', 'B', 'G'];
        $n = 27;
        foreach ($phases as $p) {
            $cols[$n++] = ['key' => 'ColMatchScore',    'code' => 'MATCH_FORMAT', 'phase' => $p, 'req' => false, 'kind' => 'int', 'max' => 3];
            $cols[$n++] = ['key' => 'ColMatchTie',      'code' => 'MATCH_FORMAT', 'phase' => $p, 'req' => false, 'kind' => 'int', 'max' => 2];
            $cols[$n++] = ['key' => 'ColMatchOpponent', 'code' => 'MATCH_OPPONENT', 'phase' => $p, 'req' => false, 'kind' => 'opponent'];
        }
        $cols[48] = ['key' => 'ColFinalRank', 'code' => 'RANK_ZERO',  'req' => true,  'kind' => 'rank'];
        $cols[49] = ['key' => 'ColOfficial', 'code' => 'OFFICIAL',   'req' => true,  'kind' => 'list', 'values' => ['0', '1']];
        $cols[50] = ['key' => 'ColWeaponUsed', 'code' => 'WEAPON', 'req' => false, 'kind' => 'list', 'values' => ctx_weapons()];
        $cols[51] = ['key' => 'ColShotNumber', 'code' => 'SHOT_NUMBER', 'req' => true,  'kind' => 'int', 'max' => 1];
        $cols[52] = ['key' => 'ColSession', 'code' => 'SESSION_NUMBER',    'req' => true,  'kind' => 'int', 'max' => 1];
        return $cols;
    }

    /** Number of columns ianseo writes on an archer line. */
    function ctx_column_count() {
        return 52;
    }
}
