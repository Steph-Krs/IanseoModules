<?php
/**
 * admin/news.php — the "what's new" items (news-lib.php), for the archers and for the
 * organisers: add, change, unpublish, delete. Texts in the five languages of the module, French
 * required (the fallback of the others). Image: one of the module's drawings, or a PNG / JPEG /
 * GIF / WebP of at most 1 MB, stored in the database (it survives updates and is in the backups).
 *
 * Same guard as the other administrator pages: AclRoot, plus the server administrator view when
 * an account is signed in.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');
require_once(dirname(__DIR__) . '/news-lib.php');
require_once(dirname(__DIR__, 2) . '/_shared/update-lib.php');

upd_admin_guard();
aut_ensure_schema();
aut_news_schema();

$self = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/news.php';
$langs = explode(',', AUT_NEWS_LANGS);
$err = '';
$who = $_SESSION['AUTH_User'] ?? 'local';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } elseif (($_POST['act'] ?? '') === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        safe_w_sql("DELETE FROM AuthNewsSeen WHERE NsNews = $id AND NsNews > 0");
        safe_w_sql("DELETE FROM AuthNews WHERE NwId = $id");
        aut_log('NEWS_DELETE', mb_substr($who . ' #' . $id, 0, 64));
        CD_redirect($self . '?ok=del');
        die();
    } elseif (($_POST['act'] ?? '') === 'save') {
        $id = intval($_POST['id'] ?? 0);
        $aud = in_array($_POST['aud'] ?? '', aut_news_audiences(), true) ? $_POST['aud'] : 'archer';
        $date = (string) ($_POST['date'] ?? '');
        $link = trim((string) ($_POST['link'] ?? ''));
        $texts = array();
        foreach ($langs as $l) {
            $t = trim((string) ($_POST['t'][$l] ?? ''));
            $d = trim((string) ($_POST['d'][$l] ?? ''));
            if ($t !== '' || $d !== '') $texts[$l] = array('t' => mb_substr($t, 0, 120), 'd' => mb_substr($d, 0, 400));
        }
        $img = null;
        $f = $_FILES['img'] ?? null;
        if ($f && intval($f['error']) !== UPLOAD_ERR_NO_FILE) {
            $info = (intval($f['error']) === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) && filesize($f['tmp_name']) <= AUT_NEWS_IMG_MAX)
                ? @getimagesize($f['tmp_name']) : false;
            $types = array(IMAGETYPE_PNG => 'image/png', IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_GIF => 'image/gif', IMAGETYPE_WEBP => 'image/webp');
            if (!$info || !isset($types[$info[2]])) {
                $err = aut_t('NwAdmBadImage');
            } else {
                $bytes = (string) file_get_contents($f['tmp_name']);
                $img = array($bytes, $types[$info[2]], md5($bytes));
            }
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if ($err === '' && (!$dt || $dt->format('Y-m-d') !== $date)) $err = aut_t('NwAdmBadDate');
        if ($err === '' && empty($texts['fr']['t'])) $err = aut_t('NwAdmNeedFr');
        if ($err === '' && !aut_news_link_ok($link)) $err = aut_t('NwAdmBadLink');
        if ($err === '') {
            $set = "NwAudience = " . StrSafe_DB($aud) . ", NwDate = " . StrSafe_DB($date)
                . ", NwPinned = " . (!empty($_POST['pinned']) ? 1 : 0) . ", NwActive = " . (!empty($_POST['active']) ? 1 : 0)
                . ", NwTexts = " . StrSafe_DB(json_encode($texts, JSON_UNESCAPED_UNICODE)) . ", NwLink = " . StrSafe_DB($link)
                . ", NwUpdated = NOW()";
            if ($img) {
                $set .= ", NwImage = " . StrSafe_DB($img[0]) . ", NwImageType = " . StrSafe_DB($img[1])
                    . ", NwImageHash = " . StrSafe_DB($img[2]) . ", NwImageFile = ''";
            } elseif (!empty($_POST['noimg'])) {
                $set .= ", NwImage = NULL, NwImageType = '', NwImageHash = '', NwImageFile = ''";
            }
            if ($id > 0) {
                safe_w_sql("UPDATE AuthNews SET $set WHERE NwId = $id");
            } else {
                safe_w_sql("INSERT INTO AuthNews SET $set, NwCreated = NOW()");
                $id = intval(safe_w_last_id());
            }
            aut_log('NEWS_SAVE', mb_substr($who . ' #' . $id, 0, 64));
            CD_redirect($self . '?ok=save');
            die();
        }
    }
}

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
$editId = intval($_GET['edit'] ?? 0);
$newAud = in_array($_GET['new'] ?? '', aut_news_audiences(), true) ? $_GET['new'] : '';
$edit = $editId > 0 ? aut_news_get($editId) : null;
$showForm = $edit || $newAud !== '' || $err !== '';

$PAGE_TITLE = aut_t('MenuNewsAdmin');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('admin/news.php');
echo '<style>
#aut-nw .msg { padding:8px 12px; border-radius:6px; margin:0 0 10px; }
#aut-nw .ok  { background:#d2f4cd; border:1px solid #75ae77; color:#04ac0b; }
#aut-nw .err { background:#ffd6db; border:1px solid #bb7575; color:#a80000; }
#aut-nw img.thumb { width:96px; height:54px; object-fit:cover; border-radius:4px; background:#f0f4ff; display:block; }
#aut-nw .off td { color:#9a9ea1; }
#aut-nw .desc { font-size:11px; color:#4c4e50; }
#aut-nw form.inline { display:inline; margin:0; }
#aut-nw input[type=text], #aut-nw textarea { width:100%; box-sizing:border-box; }
#aut-nw textarea { height:44px; }
</style><div id="aut-nw">' . "\n";

if (isset($_GET['ok'])) echo '<div class="msg ok">' . $e(aut_t($_GET['ok'] === 'del' ? 'NwAdmDeleted' : 'NwAdmSaved')) . '</div>';
if ($err !== '') echo '<div class="msg err">' . $e($err) . '</div>';

echo '<table class="Tabella"><tr><th class="Title">' . $e(aut_t('MenuNewsAdmin')) . '</th></tr><tr><td>'
    . $e(aut_t('NwAdmIntro', AUT_NEWS_RECENT_DAYS)) . "</td></tr></table>\n";

/* ---- Form (new item or change) ---- */
if ($showForm) {
    $p = $err !== '' ? $_POST : array();
    $r = $edit;
    $texts = $err !== '' ? array() : ($r ? aut_news_texts($r) : array());
    $val = function ($k, $def) use ($p) { return array_key_exists($k, $p) ? $p[$k] : $def; };
    $aud = $val('aud', $r ? $r->NwAudience : ($newAud ?: 'archer'));
    $date = $val('date', $r ? $r->NwDate : date('Y-m-d'));
    $pinned = $err !== '' ? !empty($p['pinned']) : ($r ? (bool) $r->NwPinned : false);
    $active = $err !== '' ? !empty($p['active']) : ($r ? (bool) $r->NwActive : true);
    $link = $val('link', $r ? $r->NwLink : '');
    $img = $r ? aut_news_img_url($r) : '';
    echo '<form method="post" action="' . $e($self) . '" enctype="multipart/form-data" id="aut-nw-form">' . aut_csrf_field()
        . aut_adm_default_submit()
        . '<input type="hidden" name="act" value="save"><input type="hidden" name="id" value="' . intval($r ? $r->NwId : intval($p['id'] ?? 0)) . '">'
        . '<table class="Tabella"><tr><th class="Title" colspan="3">' . $e(aut_t($r ? 'NwAdmEdit' : 'NwAdmNew')) . '</th></tr>'
        . '<tr><th class="TitleLeft" style="width:16%">' . $e(aut_t('NwAdmAudience')) . '</th><td colspan="2"><select name="aud">';
    foreach (aut_news_audiences() as $a) echo '<option value="' . $a . '"' . ($aud === $a ? ' selected' : '') . '>' . $e(aut_t('NwAdmAud_' . $a)) . '</option>';
    echo '</select></td></tr>'
        . '<tr><th class="TitleLeft">' . $e(aut_t('NwAdmDate')) . '</th><td colspan="2"><input type="date" name="date" value="' . $e($date) . '"></td></tr>'
        . '<tr><th class="TitleLeft">' . $e(aut_t('NwAdmFlags')) . '</th><td colspan="2">'
        . '<label><input type="checkbox" name="pinned" value="1"' . ($pinned ? ' checked' : '') . '> ' . $e(aut_t('NwAdmPinned')) . '</label><br>'
        . '<span class="desc">' . $e(aut_t('NwAdmPinnedHint', AUT_NEWS_RECENT_DAYS)) . '</span><br>'
        . '<label><input type="checkbox" name="active" value="1"' . ($active ? ' checked' : '') . '> ' . $e(aut_t('NwAdmActive')) . '</label></td></tr>'
        . '<tr><th class="TitleLeft">' . $e(aut_t('NwAdmLink')) . '</th><td colspan="2"><input type="text" name="link" value="' . $e($link) . '" maxlength="255">'
        . '<span class="desc">' . $e(aut_t('NwAdmLinkHint')) . '</span></td></tr>'
        . '<tr><th class="TitleLeft">' . $e(aut_t('NwAdmImage')) . '</th><td colspan="2">'
        . ($img !== '' ? '<img class="thumb" src="' . $e($img) . '" alt=""><label><input type="checkbox" name="noimg" value="1"> ' . $e(aut_t('NwAdmNoImage')) . '</label><br>' : '')
        . '<input type="file" name="img" accept="image/png,image/jpeg,image/gif,image/webp"> <span class="desc">' . $e(aut_t('NwAdmImageHint')) . '</span></td></tr>'
        . '<tr><th class="Title">' . $e(aut_t('NwAdmLang')) . '</th><th class="Title" style="width:30%">' . $e(aut_t('NwAdmTitle')) . '</th><th class="Title">' . $e(aut_t('NwAdmDesc')) . '</th></tr>';
    foreach ($langs as $l) {
        $t = $err !== '' ? (string) ($p['t'][$l] ?? '') : (string) ($texts[$l]['t'] ?? '');
        $d = $err !== '' ? (string) ($p['d'][$l] ?? '') : (string) ($texts[$l]['d'] ?? '');
        echo '<tr><th class="TitleLeft">' . $e(mb_strtoupper($l)) . ($l === 'fr' ? ' *' : '') . '</th>'
            . '<td><input type="text" name="t[' . $l . ']" value="' . $e($t) . '" maxlength="120"></td>'
            . '<td><textarea name="d[' . $l . ']" maxlength="400">' . $e($d) . '</textarea></td></tr>';
    }
    echo '<tr><td colspan="3" class="Right"><a href="' . $e($self) . '">' . $e(aut_t('NwAdmCancel')) . '</a></td></tr>'
        . "</table></form>\n" . aut_adm_save('aut-nw-form');
}

/* ---- Lists, one per audience ---- */
$counts = aut_news_counts();
foreach (aut_news_audiences() as $a) {
    $rows = aut_news_list($a, true);
    echo '<table class="Tabella" style="margin-top:14px"><tr><th class="Title" colspan="7">' . $e(aut_t('NwAdmAud_' . $a))
        . ' — <a href="' . $e($self . '?new=' . $a) . '">' . $e(aut_t('NwAdmAdd')) . '</a></th></tr>'
        . '<tr><th class="Title">' . $e(aut_t('NwAdmDate')) . '</th><th class="Title">' . $e(aut_t('NwAdmImage')) . '</th>'
        . '<th class="Title">' . $e(aut_t('NwAdmTitle')) . '</th><th class="Title">' . $e(aut_t('NwAdmFlags')) . '</th>'
        . '<th class="Title">' . $e(aut_t('NwAdmLink')) . '</th><th class="Title">' . $e(aut_t('NwAdmSeen')) . '</th><th class="Title"></th></tr>' . "\n";
    foreach ($rows as $r) {
        list($title, $desc) = aut_news_text($r);
        $img = aut_news_img_url($r);
        $c = $counts[intval($r->NwId)] ?? array('opened' => 0, 'got' => 0);
        echo '<tr' . ($r->NwActive ? '' : ' class="off"') . '><td style="white-space:nowrap">' . $e($r->NwDate) . '</td>'
            . '<td>' . ($img !== '' ? '<img class="thumb" src="' . $e($img) . '" alt="">' : '—') . '</td>'
            . '<td><b>' . $e($title) . '</b><div class="desc">' . $e($desc) . '</div></td>'
            . '<td style="white-space:nowrap">' . ($r->NwPinned ? $e(aut_t('NwAdmPinned')) . '<br>' : '')
            . $e(aut_t($r->NwActive ? 'NwAdmActive' : 'NwAdmInactive')) . '</td>'
            . '<td class="desc">' . $e($r->NwLink) . '</td>'
            . '<td style="white-space:nowrap">' . $e(aut_t('NwAdmCounts', array('o' => $c['opened'], 'g' => $c['got']))) . '</td>'
            . '<td style="white-space:nowrap"><a href="' . $e($self . '?edit=' . intval($r->NwId)) . '">' . $e(aut_t('NwAdmEditBtn')) . '</a> '
            . '<form method="post" action="' . $e($self) . '" class="inline">' . aut_csrf_field()
            . '<input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="' . intval($r->NwId) . '">'
            . '<button type="submit" data-confirm="' . $e(aut_t('NwAdmConfirmDelete')) . '" onclick="return confirm(this.dataset.confirm)">'
            . $e(aut_t('NwAdmDeleteBtn')) . '</button></form></td></tr>' . "\n";
    }
    if (!$rows) echo '<tr><td colspan="7" class="Center">' . $e(aut_t('NewsNone')) . "</td></tr>\n";
    echo "</table>\n";
}

echo '</div>' . aut_adm_close();
include('Common/Templates/tail.php');
