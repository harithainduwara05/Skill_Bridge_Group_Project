<?php

include "../../Session/Session.php";
require_role('company');

$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Use the Internship management page to update internship listings.');
}

$idValue = $_GET['id'] ?? '';
$internshipId = is_scalar($idValue)
    ? filter_var((string) $idValue, FILTER_VALIDATE_INT)
    : false;
$destination = 'internships.php';
if ($internshipId !== false && $internshipId > 0) {
    $destination .= '?edit_id=' . (int) $internshipId;
}

header('Location: ' . $destination, true, 302);
exit;
