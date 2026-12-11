<?php
/**
 * Administration home of the Interactive Guide module: the list of every
 * content item, with the way in to create, edit or delete one.
 *
 * Content lives in content/*.json, one file per item, and this page is a view
 * over that folder — nothing enumerates the items anywhere else, so dropping a
 * file in or removing one is enough.
 *
 * Three editors are reachable from here, chosen by content type: the visual
 * course editor (edit.php), the JSON editor used by checklists and
 * troubleshooting trees (edit-json.php), and the condition builder
 * (conditions.php) shared by both.
 *
 * It is also where the courses are updated (see lib/guide-courses.inc.php):
 * the shipped courses that wait for a decision, and the check against the
 * courses published online. That lives here rather than on the update page
 * because the update page does not exist on a server where the module
 * catalogue keeps the module up to date.
 */

// Walk up to the ianseo root instead of counting directory levels, so the module
// keeps working if it is installed somewhere other than Modules/Custom/.
$_guide_root = __DIR__;
while ($_guide_root !== dirname($_guide_root) && !is_file($_guide_root . '/config.php')) {
    $_guide_root = dirname($_guide_root);
}
define('HTDOCS', $_guide_root);
unset($_guide_root);

require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib/guide-lib.inc.php');
require_once(dirname(__DIR__) . '/lib/guide-courses.inc.php');

// AclRoot is not enough on its own when an account module is installed — see
// guide_check_admin(). This aborts rather than degrading the page.
guide_check_admin();

// Taking a newer version marks the progress made on the older one obsolete, so
// the tables have to exist; the automatic pass of the shipped courses runs here
// as on every page of the module.
guide_ensure_schema();
guide_courses_sync();

$moduleUrl = guide_url(dirname(__DIR__));
$adminUrl  = $moduleUrl . 'admin/';

/* ---- Deletion ---- */

if (($_POST['action'] ?? '') === 'delete' && !empty($_POST['id'])) {
    // The identifier is reduced to lower-case letters, digits and hyphens, and
    // is then matched against the id INSIDE each file rather than used to build
    // a filename: a request can therefore never name a path of its own.
    $id = preg_replace('/[^a-z0-9\-]/', '', strtolower($_POST['id']));

    foreach (glob(guide_content_dir() . '*.json') as $file) {
        $data = json_decode(file_get_contents($file), true);
        if (isset($data['id']) && $data['id'] === $id) {
            unlink($file);
            break;
        }
    }
    header('Location: ' . $adminUrl);
    exit;
}

/* ---- Course updates ---- */

$messages = [];
$online   = null;   // id => report row, once "check online" has run
$action   = $_POST['action'] ?? '';
$source   = ($_POST['source'] ?? '') === 'online' ? 'online' : 'dist';

if (in_array($action, ['courses-check', 'courses-take', 'courses-merge', 'courses-replace'], true)) {
    $error   = '';
    $sources = $source === 'online' ? guide_online_sources($error) : guide_dist_sources();

    if ($sources === null) {
        $messages[] = ['err', $error];
    } elseif ($action !== 'courses-check') {
        $state = guide_dist_state_load();
        if ($action === 'courses-take') {
            $id = (string)($_POST['id'] ?? '');
            $ok = guide_course_take($sources, $id, $state);
            $messages[] = $ok ? ['ok', guide_text('ShipTaken')] : ['err', guide_text('ShipWriteFailed', guide_content_dir())];
        } else {
            $r = guide_courses_apply($sources, $action === 'courses-replace' ? 'replace' : 'merge', $state);
            $messages[] = ['ok', guide_text('ShipResult', $r)];
            if ($r['failed']) $messages[] = ['err', guide_text('ShipWriteFailed', guide_content_dir())];
        }
        guide_dist_state_save($state);
    }
    if ($source === 'online' && $sources !== null) $online = guide_courses_report($sources);
}

$shipped = array_filter(guide_courses_report(guide_dist_sources()), function ($c) {
    return in_array($c['status'], ['removed', 'modified', 'modified_update'], true);
});
$origins  = guide_courses_origin();
$writable = is_dir(guide_content_dir()) ? is_writable(guide_content_dir()) : is_writable(dirname(guide_content_dir()));

/* ---- Content list ---- */

$contents = [];
foreach (glob(guide_content_dir() . '*.json') as $file) {
    $data = json_decode(file_get_contents($file), true);
    if (!$data || empty($data['id'])) continue;

    // Text fields may carry several languages: resolve them for display, or
    // htmlspecialchars() would be handed an array and stop the page dead.
    $contents[] = [
        'id'          => $data['id'],
        'type'        => $data['type'] ?? 'formation',
        'title'       => guide_i18n($data['title'] ?? guide_text('Untitled')),
        'description' => guide_i18n($data['description'] ?? ''),
        'group'       => guide_i18n($data['group'] ?? ''),
        'steps_count' => count($data['steps'] ?? []),
        'has_quiz'    => !empty($data['quiz']['questions']),
        'has_chall'   => !empty($data['challenge']['conditions']),
        'version'     => $data['version'] ?? '',
        'file'        => basename($file),
    ];
}

// Grouped by type, then alphabetical. This is the editing view, so it is sorted
// for finding a known item — not by the learning path the catalogue uses.
usort($contents, function ($a, $b) {
    if ($a['type'] !== $b['type']) return strcmp($a['type'], $b['type']);
    return strcmp($a['title'], $b['title']);
});

$typeLabels = [
    'formation' => '🎓 ' . guide_text('AdmTypeCourse'),
    'checklist' => '🧰 ' . guide_text('Checklists'),
    'faq'       => '🛟 ' . guide_text('Troubleshooting'),
];

$PAGE_TITLE = guide_text('AdmTitle');
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>

<style>
/* Scoped to this page's own class prefix: the module never restyles ianseo. */
.gadm-table { border-collapse: collapse; width: 100%; }
.gadm-table th { background: linear-gradient(80deg,#0254a8 10%,#082c7c 100%); color: #fff; padding: 8px 12px; text-align: left; }
.gadm-table td { padding: 8px 12px; border-bottom: 1px solid #eee; vertical-align: middle; }
.gadm-table tr:hover td { background: #f7f9ff; }
.gadm-btn      { padding: 4px 12px; border-radius: 4px; border: none; cursor: pointer; font-size: 12px; }
.gadm-btn-edit { background: #0254a8; color: #fff; }
.gadm-btn-del  { background: #c0392b; color: #fff; }
.gadm-btn-new  { background: linear-gradient(80deg,#0254a8 10%,#082c7c 100%); color: #fff; padding: 8px 20px; font-size: 14px; border-radius: 5px; border: none; cursor: pointer; }
.gadm-btn-upd  { background: #1a8a4a; color: #fff; padding: 8px 20px; font-size: 14px; border-radius: 5px; border: none; cursor: pointer; }
.gadm-btn-help { background: #f0f4ff; color: #0254a8; border: 1px solid #b0c4e8; padding: 8px 20px; font-size: 14px; border-radius: 5px; cursor: pointer; }
.gadm-meta { color: #888; font-size: 12px; }
.gadm-tag  { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 9px; font-size: 11px; font-weight: normal; background: #eef2f8; color: #4a5a72; }
.gadm-tag-mod { background: #fff3d6; color: #8a5a00; }
.gadm-tag-new { background: #e3f4ea; color: #1a6a3a; }
.gadm-msg     { padding: 8px 12px; border-radius: 4px; margin: 8px 0; }
.gadm-msg-ok  { background: #e3f4ea; color: #1a6a3a; }
.gadm-msg-err { background: #fdf0ef; color: #c0392b; }
.gadm-box     { margin-top: 24px; padding: 12px 16px; border: 1px solid #dde4f0; border-radius: 6px; }
.gadm-box h2  { margin: 0 0 6px; font-size: 16px; }
.gadm-btn-take { background: #1a8a4a; color: #fff; }
.gadm-btn-danger { background: #c0392b; color: #fff; padding: 8px 20px; font-size: 14px; border-radius: 5px; border: none; cursor: pointer; }
</style>

<?php
/**
 * The screen is produced in PHP rather than woven out of template tags: ianseo
 * asks that a file be in one language at a time, so the shape of the page — a
 * toolbar, then either an empty notice or a table — is readable in one place
 * instead of being spread over a loop that opens and closes screens apart.
 */

/** Every value that reaches the page goes through this. */
$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

/** One link-wrapped button of the toolbar. */
$toolButton = function ($href, $class, $label) use ($esc) {
    return '<a href="' . $esc($href) . '"><button class="' . $class . '">'
         . $esc($label) . '</button></a>&nbsp;';
};

/**
 * What a row shows in its "content" column: a course is summarised by what it
 * carries, the other types have no comparable measure so their identifier is
 * the useful thing to show.
 */
$rowContent = function (array $c) use ($esc) {
    if ($c['type'] !== 'formation') return $esc($c['id']);
    $out = $esc(guide_text('StepsCount', $c['steps_count']));
    if ($c['has_quiz'])  $out .= ' · ' . $esc(guide_text('Quiz'));
    if ($c['has_chall']) $out .= ' · ' . $esc(guide_text('Challenge'));
    return $out;
};

/** Where a course comes from, when that is worth saying. */
$originTag = function ($id) use ($esc, $origins) {
    $o = $origins[$id] ?? 'local';
    if ($o === 'modified') return '<span class="gadm-tag gadm-tag-mod">' . $esc(guide_text('ShipOriginModified')) . '</span>';
    if ($o === 'local')    return '<span class="gadm-tag">' . $esc(guide_text('ShipOriginLocal')) . '</span>';
    return '';
};

/** One row of the table: what the item is, and what can be done to it. */
$row = function (array $c) use ($esc, $adminUrl, $typeLabels, $rowContent, $originTag) {
    $editor  = $c['type'] === 'formation' ? 'edit.php' : 'edit-json.php';
    $confirm = $esc(json_encode(guide_text('AdmDeleteConfirm')));

    return '<tr>'
         . '<td class="gadm-meta">' . ($typeLabels[$c['type']] ?? $esc($c['type'])) . '</td>'
         . '<td><strong>' . $esc($c['title']) . '</strong>' . $originTag($c['id']) . '<br>'
         . '<span class="gadm-meta">' . $esc($c['description']) . '</span></td>'
         . '<td class="gadm-meta">' . $esc($c['group']) . '</td>'
         . '<td class="gadm-meta">' . $rowContent($c) . '</td>'
         . '<td class="gadm-meta">' . $esc($c['version']) . '</td>'
         . '<td>'
         . '<a href="' . $esc($adminUrl . $editor) . '?id=' . urlencode($c['id']) . '">'
         . '<button class="gadm-btn gadm-btn-edit">' . $esc(guide_text('AdmEdit')) . '</button></a>&nbsp;'
         . '<form method="post" style="display:inline" onsubmit="return confirm(' . $confirm . ')">'
         . '<input type="hidden" name="action" value="delete">'
         . '<input type="hidden" name="id" value="' . $esc($c['id']) . '">'
         . '<button type="submit" class="gadm-btn gadm-btn-del">' . $esc(guide_text('AdmDelete')) . '</button>'
         . '</form>'
         . '</td></tr>';
};

$page = '<h1>' . $esc(guide_text('AdmHeading')) . '</h1><p>'
      . $toolButton($adminUrl . 'edit.php', 'gadm-btn-new', '+ ' . guide_text('AdmNewCourse'))
      . $toolButton($adminUrl . 'edit-json.php?new=checklist', 'gadm-btn-help', '+ ' . guide_text('AdmNewChecklist'))
      . $toolButton($adminUrl . 'edit-json.php?new=faq', 'gadm-btn-help', '+ ' . guide_text('AdmNewFaq'))
      . $toolButton($adminUrl . 'conditions.php', 'gadm-btn-help', '⚡ ' . guide_text('AdmConditions'))
      . (guide_update_page_offered() ? $toolButton($adminUrl . 'update.php', 'gadm-btn-upd', '↑ ' . guide_text('AdmUpdates')) : '')
      . $toolButton($adminUrl . 'help.php', 'gadm-btn-help', '❔ ' . guide_text('AdmHelp'))
      . '<a href="' . $esc($moduleUrl) . '">← ' . $esc(guide_text('AdmBackCatalogue')) . '</a>'
      . '</p>';

foreach ($messages as [$type, $text]) {
    $page .= '<div class="gadm-msg gadm-msg-' . ($type === 'ok' ? 'ok' : 'err') . '">' . $esc($text) . '</div>';
}
if (!$writable) {
    $page .= '<div class="gadm-msg gadm-msg-err">' . $esc(guide_text('ShipWriteFailed', guide_content_dir())) . '</div>';
}

if (empty($contents)) {
    $page .= '<p><i>' . $esc(guide_text('AdmEmpty')) . '</i></p>';
} else {
    $headings = ['AdmColType', 'AdmColTitle', 'AdmColGroup', 'AdmColContent', 'AdmColVersion', 'AdmColActions'];
    $page .= '<table class="gadm-table"><thead><tr>';
    foreach ($headings as $key) $page .= '<th>' . $esc(guide_text($key)) . '</th>';
    $page .= '</tr></thead><tbody>';
    foreach ($contents as $c) $page .= $row($c);
    $page .= '</tbody></table>';
}

/** One form posting an action about the courses, behind an optional confirmation. */
$courseForm = function (array $fields, $class, $label, $confirm = '') use ($esc) {
    $html = '<form method="post" style="display:inline"'
          . ($confirm !== '' ? ' onsubmit="return confirm(' . $esc(json_encode($confirm)) . ')"' : '') . '>';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . $esc($name) . '" value="' . $esc($value) . '">';
    }
    return $html . '<button type="submit" class="' . $class . '">' . $esc($label) . '</button></form>';
};

/** Status badge of a course against a source. */
$statusTag = function ($status) use ($esc) {
    $map = [
        'new'             => ['gadm-tag gadm-tag-new', 'ShipStNew'],
        'update'          => ['gadm-tag gadm-tag-new', 'ShipStUpdate'],
        'same'            => ['gadm-tag', 'ShipStSame'],
        'current'         => ['gadm-tag', 'ShipStSame'],
        'modified'        => ['gadm-tag gadm-tag-mod', 'ShipStModified'],
        'modified_update' => ['gadm-tag gadm-tag-mod', 'ShipStModifiedUpdate'],
        'removed'         => ['gadm-tag gadm-tag-mod', 'ShipStRemoved'],
    ];
    [$class, $key] = $map[$status] ?? ['gadm-tag', 'ShipStSame'];
    return '<span class="' . $class . '" style="margin-left:0">' . $esc(guide_text($key)) . '</span>';
};

/** Table of courses from a source, each with its own way to take it. */
$courseTable = function (array $rows, $source) use ($esc, $statusTag, $courseForm) {
    $html = '<table class="gadm-table"><thead><tr>';
    foreach (['AdmColTitle', 'ShipColInstalled', 'ShipColAvailable', 'ShipColState', 'AdmColActions'] as $key) {
        $html .= '<th>' . $esc(guide_text($key)) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $id => $c) {
        $take = '';
        if (!in_array($c['status'], ['same', 'current'], true)) {
            $label   = $c['status'] === 'removed' ? 'ShipReinstall' : 'ShipTake';
            $confirm = in_array($c['status'], ['modified', 'modified_update'], true) ? guide_text('ShipTakeConfirm') : '';
            $take    = $courseForm(['action' => 'courses-take', 'source' => $source, 'id' => $id],
                                   'gadm-btn gadm-btn-take', guide_text($label), $confirm);
        }
        $html .= '<tr><td><strong>' . $esc(guide_i18n($c['title'])) . '</strong></td>'
               . '<td class="gadm-meta">' . $esc($c['local_version'] ?? '—') . '</td>'
               . '<td class="gadm-meta">' . $esc($c['version']) . '</td>'
               . '<td>' . $statusTag($c['status']) . '</td>'
               . '<td>' . $take . '</td></tr>';
    }
    return $html . '</tbody></table>';
};

if ($shipped) {
    $page .= '<div class="gadm-box"><h2>' . $esc(guide_text('ShipHeading')) . '</h2>'
           . '<p class="gadm-meta">' . $esc(guide_text('ShipIntro')) . '</p>'
           . $courseTable($shipped, 'dist') . '</div>';
}

$page .= '<div class="gadm-box"><h2>' . $esc(guide_text('ShipOnlineHeading')) . '</h2>'
       . '<p class="gadm-meta">' . $esc(guide_text('ShipOnlineIntro')) . '</p>'
       . $courseForm(['action' => 'courses-check', 'source' => 'online'], 'gadm-btn-help', guide_text('ShipOnlineCheck'));

if ($online !== null) {
    $page .= '<br><br>' . ($online
        ? $courseTable($online, 'online')
          . '<p>' . $courseForm(['action' => 'courses-merge', 'source' => 'online'], 'gadm-btn-upd', guide_text('ShipMerge'))
          . '&nbsp;' . $courseForm(['action' => 'courses-replace', 'source' => 'online'], 'gadm-btn-danger',
                                   guide_text('ShipReplace'), guide_text('ShipReplaceConfirm'))
          . '</p><p class="gadm-meta">' . $esc(guide_text('ShipMergeHint')) . '<br>'
          . $esc(guide_text('ShipReplaceHint')) . '</p>'
        : '<p><i>' . $esc(guide_text('ShipOnlineNone')) . '</i></p>');
}
$page .= '</div>';

echo $page;

include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
