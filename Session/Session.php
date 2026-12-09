<?php

// App config
$APP_NAME     = 'Skill Bridge';
$docRoot      = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot  = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
if ($docRoot !== '' && $projectRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
    $BASE_URL = rtrim(substr($projectRoot, strlen($docRoot)), '/');
} else {
    $BASE_URL = '/Skill_Bridge_Group_Project';
}
$GLOBALS['BASE_URL'] = $BASE_URL;
$SESSION_NAME = 'skill_bridge_sess';

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_name($SESSION_NAME);
    session_start();
}
//this function use only this file only.
function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . $GLOBALS['BASE_URL'] . '/Auth/login.php');
        exit;
    }
}

function require_role($role): void
{
    if (!is_logged_in() || current_user()['role'] !== $role) {
        header('Location: ' . $GLOBALS['BASE_URL'] . '/Auth/login.php');
        exit;
    }
}