<?php
/**
 * AUTH module — "what's new": announcements of the module's features, for the archers (archer
 * space home) and for the organisers (ianseo home, in place of the core's presentation block).
 *
 * Kept for good (the history of the module as its users see it); the administrator writes them
 * on admin/news.php, in the five languages. A person sees an item in the box of their home page
 * until they open it (click: "discovered") or press "Understood"; the whole box can be hidden
 * too, and comes back only for items published after that. Every item stays readable on the
 * "What's new" page. "Featured" items stay in the box whatever their age (useful to new
 * accounts); the others leave it AUT_NEWS_RECENT_DAYS after their date.
 *
 * Loaded by the organiser pages (lib.php is there) AND by the archer space ($SKIP_AUTH): it
 * depends on nothing but the core's SQL helpers and lang-lib.php.
 */

if (defined('AUT_NEWS_LOADED')) return;
define('AUT_NEWS_LOADED', true);

require_once __DIR__ . '/lang-lib.php';

if (!defined('AUT_NEWS_RECENT_DAYS')) define('AUT_NEWS_RECENT_DAYS', 60);
define('AUT_NEWS_BOX_MAX', 4);
define('AUT_NEWS_IMG_MAX', 1048576);
define('AUT_NEWS_LANGS', 'fr,en,es,de,it');

/** States of AuthNewsSeen.NsState. Row NsNews = 0 = the person hid the whole box. */
define('AUT_NEWS_OPENED', 1);
define('AUT_NEWS_GOT', 2);
define('AUT_NEWS_BOX_HIDDEN', 3);

/**
 * Creates the two tables (and the first items when the table is new), then adds the items of
 * news-seed.json published since (aut_news_seed). Once per session.
 */
function aut_news_schema()
{
    static $done = false;
    if ($done) return;
    $done = true;
    if (!empty($_SESSION['_aut_news_schema_v2'])) return;

    $q = safe_r_sql("SELECT 1 AS x FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'AuthNews'");
    $isNew = !safe_fetch($q);
    safe_w_sql("CREATE TABLE IF NOT EXISTS AuthNews (
        NwId        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        NwAudience  VARCHAR(8)   NOT NULL DEFAULT 'archer',
        NwDate      DATE         NOT NULL,
        NwPinned    TINYINT      NOT NULL DEFAULT 0,
        NwActive    TINYINT      NOT NULL DEFAULT 1,
        NwTexts     TEXT         NULL,
        NwLink      VARCHAR(255) NOT NULL DEFAULT '',
        NwImageFile VARCHAR(80)  NOT NULL DEFAULT '',
        NwImage     MEDIUMBLOB   NULL,
        NwImageType VARCHAR(16)  NOT NULL DEFAULT '',
        NwImageHash CHAR(32)     NOT NULL DEFAULT '',
        NwCreated   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        NwUpdated   DATETIME     NULL,
        KEY NwAudienceIdx (NwAudience, NwActive, NwDate)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // NsWho = 'A<BaId>' (archer account) or 'U<AuId>' (organiser account).
    safe_w_sql("CREATE TABLE IF NOT EXISTS AuthNewsSeen (
        NsNews  INT UNSIGNED NOT NULL,
        NsWho   VARCHAR(16)  NOT NULL,
        NsState TINYINT      NOT NULL DEFAULT 1,
        NsWhen  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (NsNews, NsWho),
        KEY NsWhoIdx (NsWho)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    aut_news_seed($isNew);

    $_SESSION['_aut_news_schema_v2'] = true;
}

/** Do the tables exist? Never fails (catalogue query): for menu.php, which must not write. */
function aut_news_ready()
{
    static $ok = null;
    if ($ok === null) {
        $q = safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ('AuthNews', 'AuthNewsSeen')", false, true);
        $r = $q ? safe_fetch($q) : null;
        $ok = $r && intval($r->n) === 2;
    }
    return $ok;
}

/**
 * Items of news-seed.json written into the table. When the table is created ($all): every item.
 * Afterwards: the items with a "key" not written yet on this installation — a feature announced by
 * a later version reaches the installations already running. The keys written are kept in the
 * core's Parameters table (AutNewsSeedKeys, comma separated), so that an item the administrator
 * deleted never comes back. The administrator edits the texts afterwards (admin/news.php).
 */
function aut_news_seed($all)
{
    $raw = @file_get_contents(__DIR__ . '/news-seed.json');
    $items = $raw ? json_decode($raw, true) : null;
    if (!is_array($items)) return;
    $p = safe_fetch(safe_r_sql("SELECT ParValue FROM Parameters WHERE ParId = 'AutNewsSeedKeys'"));
    $done = $p ? array_filter(explode(',', (string) $p->ParValue)) : array();
    $keys = $done;
    foreach ($items as $it) {
        if (!isset($it['audience'], $it['date'], $it['texts']) || !in_array($it['audience'], aut_news_audiences(), true)) continue;
        $key = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($it['key'] ?? '')));
        if (!$all && ($key === '' || in_array($key, $done, true))) continue;
        if ($key !== '') $keys[] = $key;
        $texts = $it['texts'];
        $it = array($it['audience'], $it['date'], intval($it['pinned'] ?? 0), (string) ($it['link'] ?? ''), (string) ($it['image'] ?? ''));
        safe_w_sql("INSERT INTO AuthNews (NwAudience, NwDate, NwPinned, NwActive, NwTexts, NwLink, NwImageFile, NwCreated)
            VALUES (" . StrSafe_DB($it[0]) . ", " . StrSafe_DB($it[1]) . ", " . intval($it[2]) . ", 1, "
            . StrSafe_DB(json_encode($texts, JSON_UNESCAPED_UNICODE)) . ", " . StrSafe_DB($it[3]) . ", "
            . StrSafe_DB($it[4]) . ", " . StrSafe_DB($it[1] . ' 00:00:00') . ")");
    }
    $keys = array_values(array_unique($keys));
    if ($keys !== $done) {
        safe_w_sql("INSERT INTO Parameters SET ParId = 'AutNewsSeedKeys', ParValue = " . StrSafe_DB(implode(',', $keys))
            . " ON DUPLICATE KEY UPDATE ParValue = VALUES(ParValue)");
    }
}
function aut_news_audiences()
{
    return array('archer', 'org');
}

/** Items of an audience, newest first (inactive ones too when $all). No image bytes. */
function aut_news_list($aud, $all = false)
{
    if (!aut_news_ready()) return array();
    $q = safe_r_sql("SELECT NwId, NwAudience, NwDate, NwPinned, NwActive, NwTexts, NwLink, NwImageFile, NwImageType, NwImageHash, NwCreated
        FROM AuthNews WHERE " . ($aud !== '' ? "NwAudience = " . StrSafe_DB($aud) : '1=1') . ($all ? '' : ' AND NwActive = 1')
        . " ORDER BY NwDate DESC, NwId DESC", false, true);
    $out = array();
    while ($q && ($r = safe_fetch($q))) $out[] = $r;
    return $out;
}

function aut_news_get($id)
{
    if (!aut_news_ready()) return null;
    $q = safe_r_sql("SELECT NwId, NwAudience, NwDate, NwPinned, NwActive, NwTexts, NwLink, NwImageFile, NwImageType, NwImageHash
        FROM AuthNews WHERE NwId = " . intval($id), false, true);
    return $q ? (safe_fetch($q) ?: null) : null;
}

/** All the texts of an item: [lang => ['t' => title, 'd' => description]]. */
function aut_news_texts($row)
{
    $a = json_decode((string) ($row->NwTexts ?? ''), true);
    return is_array($a) ? $a : array();
}

/** [title, description] in the visitor's language, French then the first one filled otherwise. */
function aut_news_text($row)
{
    $all = aut_news_texts($row);
    $code = mb_substr(aut_lang_code(), 0, 2);
    foreach (array($code, 'fr', 'en') as $l) {
        if (!empty($all[$l]['t'])) return array((string) $all[$l]['t'], (string) ($all[$l]['d'] ?? ''));
    }
    foreach ($all as $td) {
        if (!empty($td['t'])) return array((string) $td['t'], (string) ($td['d'] ?? ''));
    }
    return array('', '');
}

/** Address of the item's link ('' = none): absolute, or relative to the root of the site. */
function aut_news_link_url($row)
{
    global $CFG;
    $l = (string) ($row->NwLink ?? '');
    if ($l === '') return '';
    if (preg_match('#^https?://#i', $l)) return $l;
    return $CFG->ROOT_DIR . $l;
}

/** Is a link typed by the administrator acceptable? An http(s) address, or a path of the site. */
function aut_news_link_ok($l)
{
    if ($l === '') return true;
    if (preg_match('#^https?://[^\s"<>]+$#i', $l)) return true;
    return (bool) preg_match('#^[A-Za-z0-9_][A-Za-z0-9_./?=&%-]*$#', $l) && strpos($l, '..') === false;
}

/** Address of the item's image ('' = none). */
function aut_news_img_url($row)
{
    global $CFG;
    if (($row->NwImageHash ?? '') !== '') {
        return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/news-img.php?id=' . intval($row->NwId) . '&v=' . $row->NwImageHash;
    }
    $f = (string) ($row->NwImageFile ?? '');
    if ($f !== '' && preg_match('/^[a-z0-9-]+\.svg$/', $f) && is_file(__DIR__ . '/assets/news/' . $f)) {
        return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/assets/news/' . $f;
    }
    return '';
}

/** What a person did with the items: [NwId => state], plus [0 => time the box was hidden]. */
function aut_news_seen($who)
{
    if ($who === '' || !aut_news_ready()) return array();
    $q = safe_r_sql("SELECT NsNews, NsState, UNIX_TIMESTAMP(NsWhen) AS t FROM AuthNewsSeen WHERE NsWho = " . StrSafe_DB($who), false, true);
    $out = array();
    while ($q && ($r = safe_fetch($q))) $out[intval($r->NsNews)] = intval($r->NsNews) === 0 ? intval($r->t) : intval($r->NsState);
    return $out;
}

/**
 * Items of the box of a person's home page: active, neither opened nor understood, featured or
 * recent, and published after the box was hidden if it was. Featured first, then newest.
 */
function aut_news_box_items($aud, $who)
{
    $seen = aut_news_seen($who);
    $hiddenAt = $seen[0] ?? 0;
    $limit = date('Y-m-d', time() - AUT_NEWS_RECENT_DAYS * 86400);
    $out = array();
    foreach (aut_news_list($aud) as $r) {
        if (isset($seen[intval($r->NwId)])) continue;
        if (!$r->NwPinned && $r->NwDate < $limit) continue;
        if ($hiddenAt && strtotime((string) $r->NwCreated) <= $hiddenAt) continue;
        $out[] = $r;
    }
    usort($out, function ($a, $b) {
        if ($a->NwPinned != $b->NwPinned) return $b->NwPinned - $a->NwPinned;
        return strcmp($b->NwDate, $a->NwDate) ?: ($b->NwId - $a->NwId);
    });
    return array_slice($out, 0, AUT_NEWS_BOX_MAX);
}

/** Records what a person did: opened (click) or understood an item, or hid the box (id 0). */
function aut_news_mark($id, $who, $state)
{
    if ($who === '' || !preg_match('/^[AU][0-9]{1,12}$/', $who)) return;
    aut_news_schema();
    $id = intval($id);
    $state = intval($state);
    if ($id > 0 && !aut_news_get($id)) return;
    // Opening never downgrades "understood"; hiding the box again moves its date.
    safe_w_sql("INSERT INTO AuthNewsSeen (NsNews, NsWho, NsState, NsWhen) VALUES ($id, " . StrSafe_DB($who) . ", $state, NOW())
        ON DUPLICATE KEY UPDATE NsState = GREATEST(NsState, VALUES(NsState)), NsWhen = IF(NsNews = 0, NOW(), NsWhen)");
}

/** Counts per item, for the administrator: [NwId => ['opened' => n, 'got' => n]]. */
function aut_news_counts()
{
    if (!aut_news_ready()) return array();
    $q = safe_r_sql("SELECT NsNews, SUM(NsState = 1) AS o, SUM(NsState = 2) AS g FROM AuthNewsSeen WHERE NsNews > 0 GROUP BY NsNews", false, true);
    $out = array();
    while ($q && ($r = safe_fetch($q))) $out[intval($r->NsNews)] = array('opened' => intval($r->o), 'got' => intval($r->g));
    return $out;
}

/**
 * Box of the home page, shared by both spaces. $o: 'go' = function (NwId) → address that records
 * the click then follows the link; 'post' = address of the "Understood" / hide forms; 'csrf' =
 * [field name, token]; 'all' = address of the What's new page; 't' = function (key) → text
 * (aut_t on the organiser side, aut_text(…, 'booking') on the archer side).
 */
function aut_news_box_html($items, $o)
{
    if (!$items) return '';
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $t = $o['t'];
    $hidden = '<input type="hidden" name="' . $e($o['csrf'][0]) . '" value="' . $e($o['csrf'][1]) . '">';
    $h = '<section class="aut-news" data-aut-news>'
        . '<div class="aut-news-h"><h2>' . $e($t('NewsBoxTitle')) . '</h2>'
        . '<form method="post" action="' . $e($o['post']) . '" class="aut-news-hide" data-aut-news-form>' . $hidden
        . '<input type="hidden" name="act" value="hide"><button type="submit" class="aut-news-link">' . $e($t('NewsHideBox')) . '</button></form>'
        . '</div><ul class="aut-news-list" data-aut-news-list>';
    foreach ($items as $r) {
        list($title, $desc) = aut_news_text($r);
        $img = aut_news_img_url($r);
        $go = aut_news_link_url($r) !== '' ? $o['go'](intval($r->NwId)) : '';
        $wrap = function ($inner, $cls) use ($go, $e) {
            return $go !== '' ? '<a class="' . $cls . '" href="' . $e($go) . '">' . $inner . '</a>' : '<span class="' . $cls . '">' . $inner . '</span>';
        };
        $h .= '<li class="aut-news-item">'
            . ($img !== '' ? $wrap('<img src="' . $e($img) . '" alt="" loading="lazy">', 'aut-news-img') : '')
            . '<div class="aut-news-body">'
            . '<h3>' . $wrap($e($title), 'aut-news-title') . '</h3>'
            . ($desc !== '' ? '<p>' . $e($desc) . '</p>' : '')
            . '<div class="aut-news-act">'
            . ($go !== '' ? '<a class="aut-news-btn aut-news-go" href="' . $e($go) . '">' . $e($t('NewsDiscover')) . '</a>' : '')
            . '<form method="post" action="' . $e($o['post']) . '" data-aut-news-form>' . $hidden
            . '<input type="hidden" name="act" value="got"><input type="hidden" name="id" value="' . intval($r->NwId) . '">'
            . '<button type="submit" class="aut-news-btn">' . $e($t('NewsGotIt')) . '</button></form>'
            . '</div></div></li>';
    }
    $h .= '</ul><p class="aut-news-all"><a href="' . $e($o['all']) . '">' . $e($t('NewsAllLink')) . ' →</a></p></section>';
    return $h . aut_news_assets();
}

/** List of every item of the What's new page (dates, featured mark). */
function aut_news_page_html($rows, $o)
{
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $t = $o['t'];
    if (!$rows) return '<p>' . $e($t('NewsNone')) . '</p>';
    $h = '<ul class="aut-news-list aut-news-page">';
    foreach ($rows as $r) {
        list($title, $desc) = aut_news_text($r);
        $img = aut_news_img_url($r);
        $go = aut_news_link_url($r) !== '' ? $o['go'](intval($r->NwId)) : '';
        $h .= '<li class="aut-news-item">'
            . ($img !== '' ? '<span class="aut-news-img"><img src="' . $e($img) . '" alt="" loading="lazy"></span>' : '')
            . '<div class="aut-news-body">'
            . ($go !== '' ? '<div class="aut-news-act"><a class="aut-news-btn aut-news-go" href="' . $e($go) . '">' . $e($t('NewsDiscover')) . '</a></div>' : '')
            . '<div class="aut-news-date">' . $e($o['date']($r->NwDate)) . '</div>'
            . '<h3>' . $e($title) . '</h3>'
            . ($desc !== '' ? '<p>' . $e($desc) . '</p>' : '')
            . '</div></li>';
    }
    return $h . '</ul>' . aut_news_assets();
}

/** Style and script of the box and of the page, written once per page. */
function aut_news_assets()
{
    static $done = false;
    if ($done) return '';
    $done = true;
    return '<style>
.aut-news, #bk .aut-news { border:1px solid var(--bk-line, #d2d4d6); border-radius:8px; padding:12px 14px; margin:0 0 14px; background:var(--bk-card, #fff); color:var(--bk-text, #20263d); }
.aut-news-h, #bk .aut-news-h { display:flex; justify-content:space-between; align-items:center; gap:10px; margin:0 0 8px; }
.aut-news-h h2, #bk .aut-news-h h2 { margin:0; font-size:16px; color:var(--bk-title, #01367c); }
.aut-news-list, #bk .aut-news-list { list-style:none; margin:0; padding:0; display:grid; gap:12px; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); }
/* Page of every item: one column on a phone, two side by side on a computer. */
.aut-news-page, #bk .aut-news-page { grid-template-columns:minmax(0, 1fr); }
@media (min-width:900px) { .aut-news-page, #bk .aut-news-page { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
/* Box of the home page: rows and widths chosen by the script below (aut-news-flow). */
.aut-news-list[data-aut-news-list], #bk .aut-news-list[data-aut-news-list] { position:relative; }
.aut-news-list.aut-news-flow, #bk .aut-news-list.aut-news-flow { display:flex; flex-wrap:wrap; gap:12px; }
/* Picture with square text wrapping: the text runs beside it, then below it. */
.aut-news-item, #bk .aut-news-item { display:flow-root; box-sizing:border-box; min-width:0; border:1px solid var(--bk-line2, #e6e8ea); border-radius:8px; padding:10px; background:var(--bk-soft, #f7f9ff); }
.aut-news-img, #bk .aut-news-img { float:left; width:112px; margin:2px 12px 4px 0; display:block; }
.aut-news-img img, #bk .aut-news-img img { width:112px; height:63px; object-fit:cover; border-radius:6px; display:block; background:var(--bk-soft, #f0f4ff); }
.aut-news-body, #bk .aut-news-body { min-width:0; }
/* Page: the button in the top right corner, beside the date (the title wraps around it). */
.aut-news-page .aut-news-act, #bk .aut-news-page .aut-news-act { float:right; margin:0 0 4px 10px; }
/* Box: the buttons at the bottom right of every card, so cards of one row (same height) line them up. */
[data-aut-news-list] > .aut-news-item, #bk [data-aut-news-list] > .aut-news-item { position:relative; padding-bottom:40px; }
[data-aut-news-list] .aut-news-act, #bk [data-aut-news-list] .aut-news-act { position:absolute; right:10px; bottom:10px; justify-content:flex-end; }
.aut-news-body h3, #bk .aut-news-body h3 { margin:0 0 4px; font-size:14px; }
.aut-news-body h3 a, #bk .aut-news-body h3 a { color:var(--bk-link, #0254a8); text-decoration:none; }
.aut-news-body h3 a:hover, #bk .aut-news-body h3 a:hover { text-decoration:underline; }
.aut-news-body p, #bk .aut-news-body p { margin:0 0 8px; font-size:13px; line-height:1.4; color:var(--bk-text2, #4c4e50); }
.aut-news-date, #bk .aut-news-date { font-size:12px; color:var(--bk-muted, #7d8183); margin:0 0 2px; }
.aut-news-act, #bk .aut-news-act { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.aut-news-act form, #bk .aut-news-act form, .aut-news-hide, #bk .aut-news-hide { margin:0; }
.aut-news-btn, #bk .aut-news-btn { display:inline-block; padding:4px 10px; border:1px solid var(--bk-acc, #0254a8); border-radius:5px; background:var(--bk-card, #fff); color:var(--bk-link, #0254a8); font-size:12px; cursor:pointer; text-decoration:none; line-height:1.4; }
.aut-news-go, #bk .aut-news-go { background:var(--bk-fill, #0254a8); color:#fff; }
.aut-news-btn:hover, #bk .aut-news-btn:hover { background:var(--bk-fill-h, #01367c); border-color:var(--bk-acc, #01367c); color:#fff; }
.aut-news-link, #bk .aut-news-link { border:0; background:none; color:var(--bk-muted, #7d8183); font-size:12px; cursor:pointer; text-decoration:underline; padding:0; }
.aut-news-all, #bk .aut-news-all { margin:8px 0 0; font-size:13px; }
.aut-news-all a, #bk .aut-news-all a { color:var(--bk-link, #0254a8); }
@media (max-width:640px) { .aut-news-img, #bk .aut-news-img { width:72px; } .aut-news-img img, #bk .aut-news-img img { width:72px; height:54px; } }
</style>
<script>
/* Layout of the home page box: every order of the items, every split into rows (as many items
   per row as fit at MIN px), each item one or two shares of its row. Each item is measured at the
   width it would get; the layout kept is the lowest, then the one with the least empty space in
   the cards, then the closest to the original order (featured first, newest), then equal widths.
   A row is never left half empty: two items on a wide screen share the whole width. */
(function () {
  var GAP = 12, MIN = 250;
  function perms(a) {
    if (a.length < 2) return [a.slice()];
    var out = [];
    a.forEach(function (x, i) {
      perms(a.slice(0, i).concat(a.slice(i + 1))).forEach(function (p) { out.push([x].concat(p)); });
    });
    return out;
  }
  function splits(n, maxK) {
    if (!n) return [[]];
    var out = [];
    for (var k = 1; k <= Math.min(n, maxK); k++) splits(n - k, maxK).forEach(function (s) { out.push([k].concat(s)); });
    return out;
  }
  function shares(k) {
    var out = [];
    for (var m = 0; m < (1 << k); m++) {
      if (k > 1 && m === (1 << k) - 1) continue;
      var s = [];
      for (var i = 0; i < k; i++) s.push(m & (1 << i) ? 2 : 1);
      out.push(s);
    }
    return k > 1 ? out : [[1]];
  }
  function layoutList(ul) {
    var items = [].filter.call(ul.children, function (li) { return li.classList.contains("aut-news-item"); });
    ul.classList.remove("aut-news-flow");
    items.forEach(function (li) { li.style.flex = ""; li.style.order = ""; li.style.paddingBottom = ""; });
    var W = ul.clientWidth, n = items.length;
    ul.setAttribute("data-w", W);
    if (!W || !n) return;
    var maxK = Math.max(1, Math.min(n, Math.floor((W + GAP) / (MIN + GAP))));
    var probes = items.map(function (li) {
      var c = li.cloneNode(true);
      c.setAttribute("aria-hidden", "true");
      c.style.cssText = "position:absolute;left:0;top:0;visibility:hidden;pointer-events:none";
      ul.appendChild(c);
      return c;
    });
    var cache = items.map(function () { return {}; });
    function h(i, w) {
      w = Math.floor(w);
      if (cache[i][w] === undefined) { probes[i].style.width = w + "px"; cache[i][w] = probes[i].offsetHeight; }
      return cache[i][w];
    }
    var orders = perms(items.map(function (x, i) { return i; }));
    var best = null;
    splits(n, maxK).forEach(function (rows) {
      var rowShares = rows.map(shares);
      orders.forEach(function (ord) {
        var inv = 0;
        for (var a = 0; a < n; a++) for (var b = a + 1; b < n; b++) if (ord[a] > ord[b]) inv++;
        (function walk(r, pos, height, waste, unequal, plan) {
          if (r === rows.length) {
            var score = height + 0.25 * waste + 3 * inv + 4 * unequal;
            if (!best || score < best.score) best = { score: score, plan: plan };
            return;
          }
          var k = rows[r], room = W - (k - 1) * GAP;
          rowShares[r].forEach(function (sh) {
            var sum = sh.reduce(function (s, x) { return s + x; }, 0), hs = [], ws = [], ok = true;
            for (var j = 0; j < k; j++) {
              ws.push(room * sh[j] / sum);
              if (k > 1 && ws[j] < MIN) { ok = false; break; }
              hs.push(h(ord[pos + j], ws[j]));
            }
            if (!ok) return;
            var top = Math.max.apply(null, hs), w2 = 0;
            for (j = 0; j < k; j++) w2 += (top - hs[j]) * ws[j] / W;
            var next = plan.concat([{ ids: ord.slice(pos, pos + k), sh: sh, sum: sum, k: k }]);
            walk(r + 1, pos + k, height + top + (r ? GAP : 0), waste + w2, unequal + (sh.indexOf(2) >= 0 ? 1 : 0), next);
          });
        })(0, 0, 0, 0, 0, []);
      });
    });
    probes.forEach(function (c) { c.remove(); });
    if (!best) return;
    var o = 0;
    best.plan.forEach(function (row) {
      row.ids.forEach(function (id, j) {
        var li = items[id];
        li.style.order = o++;
        li.style.flex = "0 0 calc((100% - " + ((row.k - 1) * GAP) + "px) * " + (row.sh[j] / row.sum).toFixed(6) + " - 0.5px)";
      });
    });
    ul.classList.add("aut-news-flow");
    best.plan.forEach(function (row) { tuck(row.ids.map(function (id) { return items[id]; })); });
  }
  /* In each row, the card whose text ends lowest sets the height: when the last line of that text
     stops short of the buttons, the buttons move up beside it, half a line below the line above, (square wrapping, as for the picture)
     and the row gets lower. The other cards keep their room for the buttons. */
  function lastLine(li) {
    var el = li.querySelector(".aut-news-body p") || li.querySelector(".aut-news-body h3");
    if (!el) return null;
    var r = document.createRange();
    r.selectNodeContents(el);
    var rects = r.getClientRects();
    return rects.length ? rects[rects.length - 1] : null;
  }
  function tuck(cards) {
    var ends = cards.map(function (li) {
      var body = li.querySelector(".aut-news-body"), pic = li.querySelector(".aut-news-img");
      return Math.max(body ? body.getBoundingClientRect().bottom : 0, pic ? pic.getBoundingClientRect().bottom : 0);
    });
    var lowEnd = Math.max.apply(null, ends);
    cards.forEach(function (li, i) {
      if (ends[i] < lowEnd - 1) return;
      var line = lastLine(li), act = li.querySelector(".aut-news-act"), pic = li.querySelector(".aut-news-img");
      if (!line || !act) return;
      var a = act.getBoundingClientRect(), box = li.getBoundingClientRect();
      if (line.right > a.left - GAP) return;
      if (pic && pic.getBoundingClientRect().bottom > line.top) return;
      // Half a line of air between the line above and the buttons.
      var wanted = line.top + (line.bottom - line.top) / 2 + a.height + (box.bottom - a.bottom), cut = box.bottom - wanted;
      if (cut > 0) li.style.paddingBottom = Math.max(0, parseFloat(getComputedStyle(li).paddingBottom) - cut) + "px";
    });
  }

  window.autNewsLayout = function (force) {
    [].forEach.call(document.querySelectorAll("[data-aut-news-list]"), function (ul) {
      if (force || String(ul.clientWidth) !== ul.getAttribute("data-w")) layoutList(ul);
    });
  };
  var pending = false;
  window.addEventListener("resize", function () {
    if (pending) return;
    pending = true;
    window.requestAnimationFrame(function () { pending = false; window.autNewsLayout(false); });
  });
  document.addEventListener("DOMContentLoaded", function () { window.autNewsLayout(true); });
  window.addEventListener("load", function () { window.autNewsLayout(true); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { window.autNewsLayout(true); });
  window.autNewsLayout(true);
})();
(function () {
  document.addEventListener("submit", function (ev) {
    var f = ev.target;
    if (!f.hasAttribute || !f.hasAttribute("data-aut-news-form") || !window.fetch) return;
    ev.preventDefault();
    var box = f.closest("[data-aut-news]");
    var item = f.closest(".aut-news-item");
    fetch(f.action, { method: "POST", body: new FormData(f), credentials: "same-origin", headers: { "X-Aut-News": "1" } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || j.error !== 0) { f.submit(); return; }
        if (item && f.querySelector("[name=act]").value === "got") item.remove();
        if (!item || !box.querySelector(".aut-news-item")) box.remove();
        else if (window.autNewsLayout) window.autNewsLayout(true);
      })
      .catch(function () { f.submit(); });
  });
})();
</script>';
}

/**
 * Handles a POST of the box ("Understood" or hide) for $who: JSON for the page script (header
 * X-Aut-News), else a redirection to $back. The caller has checked the CSRF token.
 */
function aut_news_handle_post($who, $back)
{
    $act = (string) ($_POST['act'] ?? '');
    if ($act === 'got') aut_news_mark(intval($_POST['id'] ?? 0), $who, AUT_NEWS_GOT);
    elseif ($act === 'hide') aut_news_mark(0, $who, AUT_NEWS_BOX_HIDDEN);
    if (!empty($_SERVER['HTTP_X_AUT_NEWS'])) JsonOut(array('error' => 0, 'msg' => ''));
    header('Location: ' . $back);
    exit;
}

/**
 * Follows the link of an item after recording the click ("discovered"). Unknown or linkless
 * item: back to $fallback.
 */
function aut_news_follow($id, $who, $fallback)
{
    $r = aut_news_get($id);
    $url = $r && $r->NwActive ? aut_news_link_url($r) : '';
    if ($url === '') { header('Location: ' . $fallback); exit; }
    aut_news_mark($id, $who, AUT_NEWS_OPENED);
    header('Location: ' . $url);
    exit;
}
