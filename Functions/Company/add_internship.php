<?php

include "../../Session/Session.php";
require_role('company');

$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Use the Internship management page to create internship listings.');
}

header('Location: internships.php?open_add=1', true, 302);
exit;
