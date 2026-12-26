<?php
/**
 * after-create.php — what AUTH does once a module has created a competition.
 *
 * Convention between modules (none requires another): the module that has just created a
 * competition includes the after-create.php of every folder of Custom/, each returning a function
 * ($tourId). SYNCHRO_FFTA calls it when the logos and the default bib are in place.
 *
 * Here: the default bib takes the colour of the invitation (booking/lib/bib-colour.php).
 */
return function ($tourId) {
    require_once __DIR__ . '/lib.php';
    require_once __DIR__ . '/booking/lib/schema.php';
    require_once __DIR__ . '/booking/lib/ui.php';
    require_once __DIR__ . '/booking/lib/bib-colour.php';
    bk_schema();
    bk_bib_sync(intval($tourId));
};
