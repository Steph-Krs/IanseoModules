<?php
/**
 * mcp/lib/caller.php — who a tool works for, and what they may name.
 *
 * Built from the connection alone. An archer's licence and an organiser's competitions come from here,
 * never from an argument: a tool has no other way to designate a person or a competition.
 */
final class McpCaller
{
    /** @var string arch or org */
    public $space;
    /** @var int BaId or AuId */
    public $id;
    /** @var string */
    public $licence = '';
    /** @var string */
    public $role = '';
    /** @var string */
    public $scope = '';
    /** @var array ToId => ToCode, competitions of an organiser */
    private $tours = array();

    /** $grant: a live connection; $who: the account's row, as mcp_who() read it. */
    public function __construct($grant, $who)
    {
        $this->space = (string) $grant->MgSpace;
        $this->id = intval($grant->MgAccount);
        if ($this->space === 'arch') {
            $this->licence = (string) $who->BaLicence;
        } elseif ($this->space === 'org') {
            $this->role = (string) $grant->MgRole;
            $this->scope = (string) $grant->MgScope;
            $codes = aut_compute_comp($this->role, $this->scope);
            if (!$codes) return;
            $rs = safe_r_sql("SELECT ToId, ToCode FROM Tournament WHERE ToCode IN (" . implode(',', array_map('StrSafe_DB', $codes)) . ")");
            // The database compares codes without case nor accents: here, as they stand.
            while ($r = safe_fetch($rs)) if (in_array((string) $r->ToCode, $codes, true)) $this->tours[intval($r->ToId)] = (string) $r->ToCode;
        }
    }

    /**
     * Number of a competition the caller may read. Anything else is refused with one answer, whether the
     * competition belongs to somebody else or does not exist.
     */
    public function tour($id)
    {
        $id = intval($id);
        if ($this->space === 'org' && isset($this->tours[$id])) return $id;
        // An archer sees what the calendar of the site shows, and nothing of a competition closed since.
        if ($this->space === 'arch' && $id > 0 && bk_comp_one($id)) return $id;
        mcp_refuse('NoSuchCompetition');
    }

    /** Numbers of the competitions of an organiser. */
    public function tours()
    {
        return array_keys($this->tours);
    }

    /** Name to write in AUTH's log. */
    public function label()
    {
        return $this->space . ':' . $this->id;
    }
}
