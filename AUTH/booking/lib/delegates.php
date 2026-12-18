<?php
/**
 * booking/lib/delegates.php — what an archer sets in "My profile" (public/profile.php) for the
 * registrations made for them.
 *
 * Delegates (BookingDelegates, user's request of 2026-12-18): licence numbers the archer allows to
 * register them, whatever the club — a coach of one club who also looks after a group of another.
 * It is the archer's own choice, kept until they take it back. It works like the registration of
 * a clubmate (public/register-comp.php): only an adult registers someone, the registration shows
 * on both accounts, the author follows, changes and cancels it (BrArcher), the archer too. Taking
 * the permission back stops new registrations only: what was made stays, as for a clubmate who
 * changes club.
 *
 * Default bow (BookingArchers.BaDefaultBow): a KIND of bow, not a division code — the codes are
 * the competition's (the French set names the bare bow CL in 3D and nature, BB elsewhere). The
 * registration form starts on the division of that kind when the competition has one, for the
 * archer and for whoever registers them.
 */
require_once __DIR__ . '/archer.php';

/** Most licences one archer may allow (a coach's group fits; a list of strangers does not). */
const BK_DELEGATES_MAX = 10;

/** Kinds of bow of the profile, in the order of the list: key => language key. */
function bk_bow_kinds()
{
    return array(
        'recurve'      => 'BowRecurve',
        'compound'     => 'BowCompound',
        'barebow'      => 'BowBarebow',
        'barecompound' => 'BowBareCompound',
        'longbow'      => 'BowLongbow',
        'hunting'      => 'BowHunting',
        'freestyle'    => 'BowFreestyle',
    );
}

/**
 * Kind of bow of a division, from its name in the competition (French set, or the international
 * names): '' when the name says none (para levels alone, "Néo-licencié"…).
 */
function bk_bow_kind($label)
{
    $l = mb_strtolower((string) $label, 'UTF-8');
    $has = function ($w) use ($l) { return mb_strpos($l, $w) !== false; };
    $bare = (bool) preg_match('/\bnu\b|bare ?bow/u', $l);
    if ($has('poulie') || $has('compound')) return $bare ? 'barecompound' : 'compound';
    if ($has('classique') || $has('recurve')) return 'recurve';
    if ($bare) return 'barebow';
    if ($has('droit') || $has('longbow')) return 'longbow';
    if ($has('chasse') || $has('hunting')) return 'hunting';
    if ($has('libre') || $has('freestyle')) return 'freestyle';
    return '';
}

/**
 * Division of a competition for a kind of bow: [DivId => name] of the registration form. Among
 * several (a para level shares the bow: "Open Arc Classique"), the shortest name — the bow alone.
 * '' when the competition has none.
 */
function bk_bow_division(array $divisions, $kind)
{
    if ($kind === '') return '';
    $best = '';
    foreach ($divisions as $id => $name) {
        if (bk_bow_kind($name) !== $kind) continue;
        if ($best === '' || mb_strlen($name) < mb_strlen($divisions[$best])) $best = (string) $id;
    }
    return $best;
}

/** Default bow of a licence ('' = none, or no account on this server). */
function bk_default_bow($licence)
{
    $q = safe_r_sql("SELECT BaDefaultBow FROM BookingArchers WHERE BaLicence = " . StrSafe_DB(bk_clean_licence($licence)), false, true);
    $r = $q ? safe_fetch($q) : null;
    $k = $r ? (string) $r->BaDefaultBow : '';
    return isset(bk_bow_kinds()[$k]) ? $k : '';
}

function bk_default_bow_set($archerId, $kind)
{
    $kind = isset(bk_bow_kinds()[$kind]) ? $kind : '';
    safe_w_sql("UPDATE BookingArchers SET BaDefaultBow = " . StrSafe_DB($kind) . " WHERE BaId = " . intval($archerId));
}

/** True when the archer accepts "same target as" requests from archers of other clubs. */
function bk_wish_open($archerId)
{
    $q = safe_r_sql("SELECT BaWishOpen FROM BookingArchers WHERE BaId = " . intval($archerId), false, true);
    $r = $q ? safe_fetch($q) : null;
    return $r && intval($r->BaWishOpen) === 1;
}

function bk_wish_open_set($archerId, $on)
{
    safe_w_sql("UPDATE BookingArchers SET BaWishOpen = " . ($on ? 1 : 0) . " WHERE BaId = " . intval($archerId));
}

/** "NAME Given name" of a licence of the licence files, '' when unknown. */
function bk_delegate_name($lue)
{
    return $lue ? trim(mb_strtoupper((string) $lue->LueFamilyName, 'UTF-8') . ' ' . bk_name_title($lue->LueName)) : '';
}

/** Licences $licence allows to register them: [licence => name], name '' when gone from the files. */
function bk_delegates_of($licence)
{
    $out = array();
    $q = safe_r_sql("SELECT BeDelegate FROM BookingDelegates WHERE BeLicence = " . StrSafe_DB(bk_clean_licence($licence))
        . " ORDER BY BeCreated, BeDelegate", false, true);
    while ($q && ($r = safe_fetch($q))) $out[(string) $r->BeDelegate] = bk_delegate_name(bk_lookup_licence($r->BeDelegate));
    return $out;
}

/** Archers who allow $licence to register them: [licence => name], those still in the files. */
function bk_delegators_of($licence)
{
    $out = array();
    $q = safe_r_sql("SELECT BeLicence FROM BookingDelegates WHERE BeDelegate = " . StrSafe_DB(bk_clean_licence($licence)), false, true);
    while ($q && ($r = safe_fetch($q))) {
        $lue = bk_lookup_licence($r->BeLicence);
        if ($lue) $out[bk_clean_licence($lue->LueCode)] = bk_delegate_name($lue);
    }
    asort($out);
    return $out;
}

/** Does $subject allow $author to register them? */
function bk_delegate_allows($subject, $author)
{
    $subject = bk_clean_licence($subject);
    $author = bk_clean_licence($author);
    if ($subject === '' || $author === '' || $subject === $author) return false;
    $q = safe_r_sql("SELECT 1 AS x FROM BookingDelegates WHERE BeLicence = " . StrSafe_DB($subject)
        . " AND BeDelegate = " . StrSafe_DB($author), false, true);
    return (bool) ($q && safe_fetch($q));
}

/**
 * $licence allows $delegate. Returns '' or the reason of a refusal (language key): the number
 * must be a licence of the files, not one's own, and the list is limited.
 */
function bk_delegate_add($licence, $delegate)
{
    $licence = bk_clean_licence($licence);
    $delegate = bk_clean_licence($delegate);
    if ($delegate === '') return 'DlgEmpty';
    if ($delegate === $licence) return 'DlgSelf';
    $lue = bk_lookup_licence($delegate);
    if (!$lue) return 'DlgUnknown';
    $delegate = bk_clean_licence($lue->LueCode);
    $mine = bk_delegates_of($licence);
    if (isset($mine[$delegate])) return 'DlgAlready';
    if (count($mine) >= BK_DELEGATES_MAX) return 'DlgTooMany';
    safe_w_sql("INSERT IGNORE INTO BookingDelegates SET BeLicence = " . StrSafe_DB($licence) . ", BeDelegate = " . StrSafe_DB($delegate));
    return '';
}

function bk_delegate_remove($licence, $delegate)
{
    safe_w_sql("DELETE FROM BookingDelegates WHERE BeLicence = " . StrSafe_DB(bk_clean_licence($licence))
        . " AND BeDelegate = " . StrSafe_DB(bk_clean_licence($delegate)), false, array(1146));
}
