<?php
/**
 * lib/share-lang.php — language of a page reached from a link prepared for the social networks.
 *
 * To include BEFORE boot.php. The robot that builds the preview of a link asks for no language: it gets
 * the one of the announcement (?l=). A person keeps their own.
 */

if (preg_match('/^[a-z]{2}$/', (string) ($_GET['l'] ?? '')) && !isset($_COOKIE['UseLanguage'])
    && (empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])
        || preg_match('~facebook|meta-external|whatsapp|bot\b~i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')))) {
    $_COOKIE['UseLanguage'] = $_GET['l'];
}
