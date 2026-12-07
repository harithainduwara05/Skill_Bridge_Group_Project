<?php



include "../../Config/db.php";

include "../../Session/Session.php";

require_once "../../Backend/Company/CompanyBackend.php";
require_once "../../Backend/SkillCatalog.php";
require_once "../../Backend/LocationCatalog.php";



require_role('company');



$user = current_user();



$companyEmail = isset($user['email'])

    ? $user['email']

    : (isset($user['Email']) ? $user['Email'] : '');



$companyManager = new CompanyManager($conn);





/* =========================

   GET COMPANY

========================= */



$company = $companyManager->getCompany($companyEmail);



if (!$company) {

    die('Company profile not found.');

}



$companyName = $company['Name'];

if (empty($_SESSION['company_internship_csrf'])) {
    $_SESSION['company_internship_csrf'] = bin2hex(random_bytes(32));
}
$internshipCsrfToken = $_SESSION['company_internship_csrf'];
$csrfError = '';
$internshipPostActions = ['create_internship', 'update_internship', 'delete_internship', 'request_reactivation'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedActionCount = 0;
    foreach ($internshipPostActions as $action) {
        if (isset($_POST[$action])) $submittedActionCount++;
    }

    $postedCsrfToken = $_POST['csrf_token'] ?? null;
    if ($submittedActionCount > 0
        && ($submittedActionCount !== 1
            || !is_string($postedCsrfToken)
            || $postedCsrfToken === ''
            || !hash_equals($internshipCsrfToken, $postedCsrfToken))) {
        $csrfError = 'Your session security check failed. Please reload the page and try again.';
    }
}



$createError = '';

$updateError = '';

$updateFormData = [];



/* =========================
   FILE UPLOAD HELPER
========================= */

function internshipUploadMimeType($filePath)
{
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($filePath);
        if (is_string($mimeType) && $mimeType !== '') return strtolower(trim($mimeType));
    }

    $imageInfo = @getimagesize($filePath);
    if (is_array($imageInfo) && is_string($imageInfo['mime'] ?? null)) {
        return strtolower(trim($imageInfo['mime']));
    }

    $file = fopen($filePath, 'rb');
    if ($file === false) return '';
    $signature = fread($file, 12);
    fclose($file);
    if (!is_string($signature)) return '';

    if (strncmp($signature, '%PDF-', 5) === 0) return 'application/pdf';
    if (substr($signature, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") return 'application/x-ole-storage';
    if (substr($signature, 0, 4) === "PK\x03\x04") return 'application/zip';
    return '';
}

function internshipDocxArchiveIsValid($filePath)
{
    if (!class_exists('PharData')) return false;

    try {
        $archive = new PharData($filePath, FilesystemIterator::SKIP_DOTS, null, Phar::ZIP);
        return isset($archive['[Content_Types].xml']) && isset($archive['word/document.xml']);
    } catch (Throwable $exception) {
        return false;
    }
}

function validateInternshipUpload($filePath, $originalName, $type)
{
    if (!is_file($filePath)) return false;
    $fileSize = filesize($filePath);
    if ($fileSize === false || $fileSize < 1 || $fileSize > 10 * 1024 * 1024) return false;

    $extension = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));
    $allowedMimeTypes = [
        'image' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
        ],
        'document' => [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip',
            ],
        ],
    ];

    if (!isset($allowedMimeTypes[$type][$extension])) return false;
    $mimeType = internshipUploadMimeType($filePath);
    if (!in_array($mimeType, $allowedMimeTypes[$type][$extension], true)) return false;

    return $extension !== 'docx' || internshipDocxArchiveIsValid($filePath);
}

function uploadInternshipFile($file, $type = 'document')
{
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;

    $temporaryPath = $file['tmp_name'] ?? '';
    $originalName = $file['name'] ?? '';
    if (!is_string($temporaryPath)
        || $temporaryPath === ''
        || !is_string($originalName)
        || $originalName === ''
        || !is_uploaded_file($temporaryPath)
        || !validateInternshipUpload($temporaryPath, $originalName, $type)) {
        return false;
    }

    $folder = $type === 'image' ? 'internship_images' : 'internship_documents';
    $uploadDir = __DIR__ . '/../../Assets/Uploads/Company/' . $folder . '/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) return false;

    $extension = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));
    $fileName = 'internship_' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($temporaryPath, $uploadDir . $fileName)) return false;

    return 'Assets/Uploads/Company/' . $folder . '/' . $fileName;
}

function normaliseInternshipDeadline($value)
{
    $value = trim((string) $value);
    if ($value === '') return '';
    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date('M j, Y', $timestamp);
}

function effectiveCompanyInternshipStatus(array $internship)
{
    $deadlineValue = $internship['deadline_date'] ?? $internship['deadline'] ?? '';
    $deadline = $deadlineValue !== '' ? strtotime($deadlineValue) : false;
    $deadlineExpired = $deadline !== false && $deadline < strtotime('today');
    $companyStatus = strtolower(trim((string) ($internship['company_status'] ?? $internship['status'] ?? '')));
    $moderationStatus = strtolower(trim((string) ($internship['moderation_status'] ?? '')));
    if (in_array($moderationStatus, ['suspended', 'terminated'], true)) return ucfirst($moderationStatus);
    if ($moderationStatus === 'active' && in_array($companyStatus, ['suspended', 'terminated'], true)) {
        return $deadlineExpired ? 'Expired' : 'Active';
    }
    if ($companyStatus === 'active') {
        return $deadlineExpired ? 'Expired' : 'Active';
    }
    if (in_array($companyStatus, ['closed', 'suspended', 'terminated'], true)) {
        return ucfirst($companyStatus);
    }
    if ($deadline !== false) {
        return $deadlineExpired ? 'Expired' : 'Active';
    }
    return 'Closed';
}

function companyInternshipStatusLabel($status)
{
    return strtolower(trim((string) $status)) === 'terminated' ? 'Revoked' : $status;
}

function validateTechTags($raw)
{
    $skills = [];
    $canonicalSkills = [];
    $seen = [];

    foreach (explode(',', (string) $raw) as $skill) {
        $skill = trim(preg_replace('/ +/', ' ', $skill));
        if ($skill === '') continue;
        $skills[] = $skill;
    }

    if (count($skills) === 0) {
        return ['', 'Please enter at least one skill, e.g. PHP, MySQL, JavaScript.'];
    }
    if (count($skills) > 15) {
        return ['', 'Please list no more than 15 skills.'];
    }

    foreach ($skills as $skill) {
        if (preg_match('/\p{L}/u', $skill) !== 1) {
            return ['', '"' . $skill . '" is not a valid skill. Skills must contain letters, not only numbers or symbols.'];
        }
        $key = skillKey($skill);
        $catalog = skillCatalogMap();
        if (!isset($catalog[$key])) {
            $hint = skillSuggestion($skill);
            $message = '"' . $skill . '" is not a recognised skill or technology.';
            $message .= $hint !== ''
                ? ' Did you mean "' . $hint . '"?'
                : ' Please enter a real skill such as PHP, MySQL or Communication.';
            return ['', $message];
        }
        $canonical = $catalog[$key];
        $canonicalKey = skillKey($canonical);
        if (isset($seen[$canonicalKey])) {
            return ['', 'Skill "' . $canonical . '" is listed more than once.'];
        }
        $seen[$canonicalKey] = true;
        $canonicalSkills[] = $canonical;
    }

    return [implode(', ', $canonicalSkills), ''];
}

function internshipIndustryOptions()
{
    return ['Information Technology', 'Software Development', 'Data Science & AI', 'Cyber Security',
        'Business & Management', 'Finance & Accounting', 'Marketing', 'Engineering', 'Design / UI-UX',
        'Human Resources', 'Other'];
}

function internshipTypeOptions()
{
    return ['Full-time', 'Part-time', 'Contract', 'Project-based', 'Flexible Hours'];
}

/**
 * Returns [valueToSave, errorMessage]. $type is the dropdown value, $other the free text used when $type === 'Other'.
 */
function resolveInternshipType($type, $other)
{
    $type = trim((string) $type);
    $other = trim(preg_replace('/\s+/u', ' ', (string) $other));

    if ($type === '') return ['', ''];
    foreach (internshipTypeOptions() as $option) {
        if (strcasecmp($option, $type) === 0) return [$option, ''];
    }
    if ($type !== 'Other') return ['', 'Please select a valid internship type.'];

    if ($other === '') return ['', 'Please describe the internship type for the "Other" option, e.g. Seasonal.'];
    if (mb_strlen($other) < 2 || mb_strlen($other) > 50) return ['', 'The internship type must be between 2 and 50 characters.'];
    if (preg_match('/^[\p{L}][\p{L}\s\/.\'\-]*$/u', $other) !== 1) {
        return ['', 'The internship type may only contain letters, spaces, hyphens and slashes.'];
    }
    return [$other, ''];
}

/**
 * Server-side validation for the create / update internship forms.
 * $existing is the stored internship when editing (unchanged legacy dates are not re-checked).
 * Returns [errorMessage, locationToSave, internshipTypeToSave]. errorMessage is '' when everything is valid.
 */
function validateInternshipDetails(array $d, $existing = null)
{
    $today = strtotime('today');
    $fail = function ($message) { return [$message, '', '']; };

    $title = (string) ($d['title'] ?? '');
    if ($title === '') return $fail('Please enter the internship title.');
    if (mb_strlen($title) < 3 || mb_strlen($title) > 255) return $fail('The internship title must be between 3 and 255 characters.');
    if (preg_match('/\p{L}/u', $title) !== 1) return $fail('The internship title must contain letters.');

    if (!in_array((string) ($d['industry'] ?? ''), internshipIndustryOptions(), true)) {
        return $fail('Please select a valid industry category.');
    }

    $description = (string) ($d['description'] ?? '');
    if (!empty($d['require_description']) && $description === '') {
        return $fail('Please enter the internship description.');
    }
    if ($description !== '' && mb_strlen($description) < 20) {
        return $fail('The description is too short. Please write at least 20 characters.');
    }
    if (mb_strlen($description) > 5000) return $fail('The description is too long (maximum 5000 characters).');

    if (!in_array((string) ($d['academic_year'] ?? ''), ['3rd Year', '4th Year'], true)) {
        return $fail('Please select the preferred academic year: 3rd Year or 4th Year (only 3rd and 4th year students can apply).');
    }
    if (!in_array((string) ($d['experience_level'] ?? ''), ['', 'Beginner', 'Intermediate', 'Advanced'], true)) {
        return $fail('Please select a valid experience level.');
    }

    $vacancies = (int) ($d['vacancies'] ?? 0);
    if ($vacancies < 1 || $vacancies > 999) return $fail('Number of vacancies must be between 1 and 999.');

    $duration = (string) ($d['duration'] ?? '');
    if ($duration === '') return $fail('Please enter the internship duration, e.g. 6 Months.');
    if (preg_match('/\d/', $duration) !== 1 || preg_match('/(day|week|month|year)/i', $duration) !== 1) {
        return $fail('Duration must include a number and a unit, e.g. 6 Months or 12 Weeks.');
    }

    list($internshipType, $typeError) = resolveInternshipType($d['internship_type'] ?? '', $d['internship_type_other'] ?? '');
    if ($typeError !== '') return $fail($typeError);
    if (!in_array((string) ($d['work_mode'] ?? ''), ['', 'On-site', 'Remote', 'Hybrid'], true)) {
        return $fail('Please select a valid work mode.');
    }

    list($location, $locationError) = resolveInternshipLocation(
        $d['work_mode'] ?? '', $d['location'] ?? '', $d['location_other'] ?? ''
    );
    if ($locationError !== '') return $fail($locationError);

    // Dates
    $deadlineInput = (string) ($d['deadline_input'] ?? '');
    $deadlineTs = $deadlineInput === '' ? false : strtotime($deadlineInput);
    if ($deadlineTs === false) return $fail('Please select a valid application deadline.');
    $deadlineUnchanged = $existing && normaliseInternshipDeadline($deadlineInput) === normaliseInternshipDeadline($existing['deadline'] ?? '');
    if (!$deadlineUnchanged && $deadlineTs < $today) {
        return $fail('The application deadline cannot be in the past.');
    }

    $startDate = (string) ($d['start_date'] ?? '');
    if ($startDate !== '') {
        $startObj = DateTime::createFromFormat('Y-m-d', $startDate);
        if (!$startObj || $startObj->format('Y-m-d') !== $startDate) {
            return $fail('Please select a valid start date.');
        }
        $startUnchanged = $existing && $startDate === (string) ($existing['start_date'] ?? '');
        if (!($startUnchanged && $deadlineUnchanged) && $startObj->getTimestamp() < $deadlineTs) {
            return $fail('The start date must be on or after the application deadline.');
        }
    }

    // Allowance
    $paidStatus = (string) ($d['paid_status'] ?? '');
    if (!in_array($paidStatus, ['Paid', 'Unpaid'], true)) return $fail('Please select Paid or Unpaid.');
    $stipend = (float) ($d['stipend'] ?? 0);
    if ($paidStatus === 'Paid' && $stipend <= 0) {
        return $fail('Please enter the monthly allowance for a paid internship.');
    }
    if ($stipend < 0 || $stipend > 10000000) return $fail('Please enter a valid monthly allowance.');

    if (mb_strlen((string) ($d['responsibilities'] ?? '')) > 5000 || mb_strlen((string) ($d['benefits'] ?? '')) > 5000) {
        return $fail('Responsibilities and benefits must each be under 5000 characters.');
    }

    return ['', $location, $internshipType];
}


/* =========================
   CREATE INTERNSHIP
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_internship']) && $csrfError === '') {
    $title = trim($_POST['title'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $techTags = trim($_POST['tech_tags'] ?? '');
    $academicYear = trim($_POST['academic_year'] ?? '');
    $experienceLevel = trim($_POST['experience_level'] ?? '');
    $vacancies = max(0, (int) ($_POST['vacancies'] ?? 0));
    $duration = trim($_POST['duration'] ?? '');
    $internshipType = trim($_POST['internship_type'] ?? '');
    $workMode = trim($_POST['work_mode'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $locationOther = trim($_POST['location_other'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $deadlineInput = trim($_POST['deadline'] ?? '');
    $deadline = normaliseInternshipDeadline($deadlineInput);
    $paidStatus = trim($_POST['paid_status'] ?? 'Unpaid');
    $stipend = ($_POST['stipend'] ?? '') !== '' ? (float) $_POST['stipend'] : 0;
    $responsibilities = trim($_POST['responsibilities'] ?? '');
    $benefits = trim($_POST['benefits'] ?? '');

    // Validate the text fields first so nothing is uploaded for an invalid form.
    list($createError, $location, $internshipType) = validateInternshipDetails([
        'title' => $title, 'industry' => $industry, 'description' => $description,
        'academic_year' => $academicYear, 'experience_level' => $experienceLevel,
        'vacancies' => $vacancies, 'duration' => $duration, 'internship_type' => $internshipType,
        'internship_type_other' => trim($_POST['internship_type_other'] ?? ''),
        'work_mode' => $workMode, 'location' => $location, 'location_other' => $locationOther,
        'start_date' => $startDate, 'deadline_input' => $deadlineInput, 'paid_status' => $paidStatus,
        'stipend' => $stipend, 'responsibilities' => $responsibilities, 'benefits' => $benefits,
        'require_description' => true,
    ]);

    $coverImage = $createError === '' ? uploadInternshipFile($_FILES['cover_image'] ?? null, 'image') : '';
    if ($coverImage === false) {
        $createError = 'Invalid cover image. Upload JPG, JPEG, PNG or WEBP under 10MB.';
    }

    $supportingDocument = '';
    if ($createError === '') {
        $supportingDocument = uploadInternshipFile($_FILES['supporting_document'] ?? null, 'document');
        if ($supportingDocument === false) {
            $createError = 'Invalid document. Upload PDF, DOC or DOCX under 10MB.';
        }
    }

    if ($createError === '') {
        list($techTags, $techTagsError) = validateTechTags($techTags);
        if ($techTagsError !== '') $createError = $techTagsError;
    }

    if ($createError === '') {
        $created = $companyManager->createInternship(
            $title, $companyName, $industry, $description, $coverImage, $techTags,
            $academicYear, $experienceLevel, $vacancies, $duration, $internshipType,
            $workMode, $location, $startDate, $deadline, $paidStatus, $stipend,
            $responsibilities, $benefits, $supportingDocument
        );

        if ($created) {
            header('Location: internships.php?success=added');
            exit;
        }

        $createError = 'Unable to create internship. Please try again.';
    }
}


/* =========================
   UPDATE INTERNSHIP
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_internship']) && $csrfError === '') {
    $internshipId = (int) ($_POST['internship_id'] ?? 0);
    $internshipToUpdate = $companyManager->getCompanyInternshipById($internshipId, $companyEmail);

    if (!$internshipToUpdate) {
        $updateError = 'Internship not found.';
    } elseif (effectiveCompanyInternshipStatus($internshipToUpdate) === 'Terminated') {
        $updateError = 'Revoked internships cannot be edited.';
    } else {
        $internshipToUpdate['status'] = effectiveCompanyInternshipStatus($internshipToUpdate);
        if ($internshipToUpdate['status'] === 'Expired') {
            $internshipToUpdate['status'] = 'Closed';
        }
        $title = trim($_POST['title'] ?? '');
        $industry = trim($_POST['industry'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $techTags = trim($_POST['tech_tags'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '');
        $experienceLevel = trim($_POST['experience_level'] ?? '');
        $vacancies = max(0, (int) ($_POST['vacancies'] ?? 0));
        $duration = trim($_POST['duration'] ?? '');
        $internshipType = trim($_POST['internship_type'] ?? '');
        $workMode = trim($_POST['work_mode'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $locationOther = trim($_POST['location_other'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $deadlineInput = trim($_POST['deadline'] ?? '');
        $deadline = normaliseInternshipDeadline($deadlineInput);
        $paidStatus = trim($_POST['paid_status'] ?? 'Unpaid');
        $stipend = ($_POST['stipend'] ?? '') !== '' ? (float) $_POST['stipend'] : 0;
        $responsibilities = trim($_POST['responsibilities'] ?? '');
        $benefits = trim($_POST['benefits'] ?? '');

        // Validate the text fields first so nothing is uploaded for an invalid form.
        list($updateError, $resolvedLocation, $resolvedType) = validateInternshipDetails([
            'title' => $title, 'industry' => $industry, 'description' => $description,
            'academic_year' => $academicYear, 'experience_level' => $experienceLevel,
            'vacancies' => $vacancies, 'duration' => $duration, 'internship_type' => $internshipType,
            'internship_type_other' => trim($_POST['internship_type_other'] ?? ''),
            'work_mode' => $workMode, 'location' => $location, 'location_other' => $locationOther,
            'start_date' => $startDate, 'deadline_input' => $deadlineInput, 'paid_status' => $paidStatus,
            'stipend' => $stipend, 'responsibilities' => $responsibilities, 'benefits' => $benefits,
            'require_description' => false,
        ], $internshipToUpdate);
        if ($updateError === '') {
            $location = $resolvedLocation;
            $internshipType = $resolvedType;
        }

        $coverImage = $internshipToUpdate['cover_image'] ?? '';
        $newCover = $updateError === '' ? uploadInternshipFile($_FILES['cover_image'] ?? null, 'image') : '';
        if ($newCover === false) {
            $updateError = 'Invalid cover image. Upload JPG, JPEG, PNG or WEBP under 10MB.';
        } elseif ($newCover !== '') {
            $coverImage = $newCover;
        }

        $supportingDocument = $internshipToUpdate['supporting_document'] ?? '';
        if ($updateError === '') {
            $newDocument = uploadInternshipFile($_FILES['supporting_document'] ?? null, 'document');
            if ($newDocument === false) {
                $updateError = 'Invalid document. Upload PDF, DOC or DOCX under 10MB.';
            } elseif ($newDocument !== '') {
                $supportingDocument = $newDocument;
            }
        }

        $editStatus = ucfirst(strtolower(trim($internshipToUpdate['status'] ?? '')));
        $editDeadlineTimestamp = strtotime($internshipToUpdate['deadline'] ?? '');
        if ($editStatus === 'Active' && $editDeadlineTimestamp !== false && $editDeadlineTimestamp < strtotime('today')) {
            $editStatus = 'Closed';
        }

        $updateFormData = [
            'id' => $internshipId, 'status' => $editStatus, 'title' => $title, 'industry' => $industry,
            'description' => $description, 'tech_tags' => $techTags,
            'academic_year' => $academicYear, 'experience_level' => $experienceLevel,
            'vacancies' => $vacancies, 'duration' => $duration,
            'internship_type' => $internshipType, 'work_mode' => $workMode,
            'location' => $location, 'start_date' => $startDate,
            'deadline' => $deadlineInput, 'paid_status' => $paidStatus,
            'stipend' => $stipend, 'responsibilities' => $responsibilities,
            'benefits' => $benefits
        ];

        if ($updateError === '' && $techTags !== '') {
            $submittedTechTags = $techTags;
            list($techTags, $techTagsError) = validateTechTags($techTags);
            $updateFormData['tech_tags'] = $techTagsError === '' ? $techTags : $submittedTechTags;
            if ($techTagsError !== '') $updateError = $techTagsError;
        }

        if ($updateError === '') {
            $updated = $companyManager->updateInternship(
                $internshipId, $companyName, $title, $industry, $description, $coverImage,
                $techTags, $academicYear, $experienceLevel, $vacancies, $duration,
                $internshipType, $workMode, $location, $startDate, $deadline, $paidStatus,
                $stipend, $responsibilities, $benefits, $supportingDocument, $companyEmail
            );

            if ($updated) {
                if (isset($_POST['status']) && $_POST['status'] !== '') {
                    $statusUpdated = $companyManager->setCompanyInternshipStatus(
                        $internshipId,
                        $companyName,
                        $_POST['status'],
                        $companyEmail
                    );
                    if (!$statusUpdated) {
                        $updateError = 'Internship details were saved, but the requested status change was not allowed.';
                    }
                }
                if ($updateError !== '') {
                    // Keep the edit dialog open to show the status validation message.
                } else {
                header('Location: internships.php?success=updated');
                exit;
                }
            }

            $updateError = 'Unable to update internship.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reactivation']) && $csrfError === '') {
    $id = (int) ($_POST['internship_id'] ?? 0);
    $requested = $companyManager->requestInternshipReactivation($id, $companyName, $companyEmail);
    header('Location: internships.php?notice=' . ($requested ? 'reactivation_requested' : 'reactivation_unavailable'));
    exit;
}


/* =========================

   DELETE INTERNSHIP

========================= */



if (

    $_SERVER['REQUEST_METHOD'] === 'POST'

    && isset($_POST['delete_internship'])
    && $csrfError === ''

) {

    $deleted = false;



    $internshipId = isset($_POST['internship_id'])

        ? (int) $_POST['internship_id']

        : 0;



    if ($internshipId > 0) {



        $deleted = $companyManager->deleteInternship(

            $internshipId,

            $companyName,
            $companyEmail

        );



    }



    header("Location: internships.php" . (!empty($deleted) ? "?success=deleted" : "?notice=delete_blocked"));

    exit;

}





/* =========================

   GET COMPANY INTERNSHIPS

========================= */



$internships = $companyManager->getCompanyInternships($companyName, $companyEmail);





/* =========================

   DASHBOARD COUNTS

========================= */



$totalInternships = count($internships);



$activeCount = 0;



$closingSoon = 0;



$totalApplications = 0;





foreach ($internships as $internship) {



    $totalApplications +=

        isset($internship['applicant_count'])

            ? (int) $internship['applicant_count']

            : 0;





    $deadlineTimestamp =

        strtotime($internship['deadline'] ?? '');





    $effectiveStatus = strtolower(effectiveCompanyInternshipStatus($internship));
    if ($effectiveStatus === 'active') {



        $activeCount++;





        $daysLeft = (int) ceil(

            (

                $deadlineTimestamp

                - strtotime('today')

            ) / 86400

        );





        if ($daysLeft <= 7) {



            $closingSoon++;



        }



    }



}





/*

This variable is used by the existing

company sidebar application badge.

*/



$companyApplicationCount =

    $totalApplications;





/* =========================

   PAGE CSS

========================= */



$extra_css = '

<link rel="stylesheet"

href="../../Assets/CSS/Company/internships.css?v=' . filemtime(__DIR__ . '/../../Assets/CSS/Company/internships.css') . '">

';





/* =========================

   SHARED LAYOUT

========================= */



include "../../Includes/actor_sidebar/company_sidebar.php";



include "../../Includes/actor_layout/actor_header.php";



$successMessages = [

    'added' => 'Internship added successfully',

    'updated' => 'Internship updated successfully',

    'deleted' => 'Internship deleted successfully',
    'reactivation_requested' => 'Your reactivation request has been successfully submitted. Please wait for administrator approval.',
    'status_updated' => 'Internship status updated.',

];

$successMessage = $successMessages[$_GET['notice'] ?? $_GET['success'] ?? ''] ?? '';
$requestActionError = '';
if ($csrfError !== '' && isset($_POST['request_reactivation'])) {
    $requestActionError = $csrfError;
} elseif (($_GET['notice'] ?? '') === 'reactivation_unavailable') {
    $requestActionError = 'The request could not be submitted. Please try again.';
}
$showReactivationSuccess = (($_GET['notice'] ?? '') === 'reactivation_requested' && $requestActionError === '');
$pageError = $requestActionError !== '' ? '' : $csrfError;
if ($pageError === '' && ($_GET['notice'] ?? '') === 'status_rejected') {
    $pageError = 'This status change is not allowed. Active status requires a valid future deadline.';
}



?>





<main class="content company-internship-page">



    <?php if (($successMessage !== '' || $requestActionError !== '') && !$showReactivationSuccess): ?>

        <div class="company-toast<?= $requestActionError !== '' ? ' company-toast--error' : (($_GET['success'] ?? '') === 'deleted' ? ' company-toast--deleted' : '') ?>" id="companyToast" role="status" aria-live="polite" aria-atomic="true">

            <span class="toast-icon" aria-hidden="true">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">

                    <?= $requestActionError !== '' ? '<path d="M18 6 6 18M6 6l12 12" />' : '<path d="m5 12 4 4L19 6" />' ?>

                </svg>

            </span>

            <div class="toast-copy">

                <strong><?= $requestActionError !== '' ? 'Request Not Submitted' : (($_GET['notice'] ?? '') === 'reactivation_requested' ? 'Reactivation Request Sent' : 'Success') ?></strong>

                <span><?= htmlspecialchars($requestActionError !== '' ? $requestActionError : $successMessage, ENT_QUOTES, 'UTF-8') ?></span>

            </div>

            <button type="button" class="toast-close" aria-label="Close notification">

                <span aria-hidden="true">&times;</span>

            </button>

            <span class="toast-progress" aria-hidden="true"></span>

        </div>

    <?php endif; ?>
    <?php if ($showReactivationSuccess): ?>
        <div class="reactivation-request-modal reactivation-success-modal" id="reactivationSuccessModal" role="dialog" aria-modal="true" aria-labelledby="reactivationSuccessTitle" aria-describedby="reactivationSuccessMessage">
            <div class="reactivation-request-modal__backdrop"></div>
            <section class="reactivation-request-modal__panel" role="document">
                <div class="reactivation-request-modal__icon" aria-hidden="true"><span class="material-symbols-outlined">check_circle</span></div>
                <h2 id="reactivationSuccessTitle">Reactivation Request Sent</h2>
                <p id="reactivationSuccessMessage"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <div class="reactivation-request-modal__actions">
                    <button type="button" class="primary-btn" id="reactivationSuccessDone">Done</button>
                </div>
            </section>
        </div>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?><div class="internship-inline-error" role="alert"><?= htmlspecialchars($pageError) ?></div><?php endif; ?>
    <div class="internship-inline-error" id="deleteValidationMessage" role="alert" hidden></div>





    <!-- =========================

         PAGE HEADER

    ========================== -->



    <section class="internship-page-header">





        <div>



            <p class="page-label">

                RECRUITMENT

            </p>





            <h1>

                Internship Management

            </h1>





            <p class="page-description">



                Create, manage and monitor internship

                opportunities posted by your company.



            </p>



        </div>







        <button

            type="button"

            class="add-internship-btn"

            id="openInternshipModal"

            aria-haspopup="dialog"

            aria-controls="internshipModal"

        >



            <span class="material-symbols-outlined">

                add

            </span>



            Post Internship



        </button>





    </section>







    <!-- =========================

         SUMMARY CARDS

    ========================== -->



    <section class="internship-summary-grid">





        <!-- TOTAL INTERNSHIPS -->



        <article class="internship-summary-card">





            <div class="summary-icon blue">



                <img

                    src="../../Assets/Images/Icons/internship.png"

                    alt=""

                >



            </div>





            <div>



                <span>

                    Total Internships

                </span>



                <strong>

                    <?= $totalInternships ?>

                </strong>



            </div>





        </article>







        <!-- ACTIVE -->



        <article class="internship-summary-card">





            <div class="summary-icon green">



                <span class="material-symbols-outlined">

                    check_circle

                </span>



            </div>





            <div>



                <span>

                    Active

                </span>



                <strong>

                    <?= $activeCount ?>

                </strong>



            </div>





        </article>







        <!-- APPLICATIONS -->



        <article class="internship-summary-card">





            <div class="summary-icon orange">



                <img

                    src="../../Assets/Images/Icons/application.png"

                    alt=""

                >



            </div>





            <div>



                <span>

                    Total Applications

                </span>



                <strong>

                    <?= $totalApplications ?>

                </strong>



            </div>





        </article>







        <!-- CLOSING SOON -->



        <article class="internship-summary-card">





            <div class="summary-icon red">



                <span class="material-symbols-outlined">

                    schedule

                </span>



            </div>





            <div>



                <span>

                    Closing Soon

                </span>



                <strong>

                    <?= $closingSoon ?>

                </strong>



            </div>





        </article>





    </section>







    <!-- =========================

         SEARCH + FILTER

    ========================== -->



    <section class="internship-toolbar">





        <div class="internship-search">





            <span class="material-symbols-outlined">

                search

            </span>





            <input

                type="text"

                id="internshipSearch"

                placeholder="Search internships..."

            >





        </div>







        <div class="internship-filters">





            <select id="statusFilter">





                <option value="all">

                    All Status

                </option>





                <option value="active">

                    Active

                </option>





                        <option value="closed">Closed</option>
                <option value="expired">Expired</option>
                <option value="suspended">Suspended</option>
                <option value="revoked">Revoked</option>
            </select>

            <select id="workModeFilter" aria-label="Filter by Work Mode">
                <option value="all">All Modes</option>
                <option value="on-site">On-site</option>
                <option value="remote">Remote</option>
                <option value="hybrid">Hybrid</option>
            </select>

            <button type="button" class="internship-reset-btn" id="resetInternshipFiltersBtn" title="Reset filters">
                <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                <span>Reset</span>
            </button>
        </div>

    </section>







    <!-- =========================

         INTERNSHIP LIST

    ========================== -->



    <section class="internship-list-panel">





        <div class="internship-list-heading">





            <div>





                <h2>

                    Your Internship Opportunities

                </h2>





                <p>



                    Manage all internships posted

                    by your company.



                </p>





            </div>





        </div>







        <div class="internship-table-wrapper">





            <table

                class="internship-table"

                id="internshipTable"

            >





                <thead>





                    <tr>



                        <th>

                            INTERNSHIP

                        </th>



                        <th>

                            INDUSTRY

                        </th>



                        <th>

                            DURATION

                        </th>



                        <th>

                            DEADLINE

                        </th>



                        <th>

                            APPLICATIONS

                        </th>



                        <th>

                            STATUS

                        </th>



                        <th>

                            ACTION

                        </th>



                    </tr>





                </thead>







                <tbody>





                <?php if (empty($internships)): ?>





                    <tr>





                        <td

                            colspan="7"

                            class="empty-row"

                        >



                            No internships posted yet.



                        </td>





                    </tr>





                <?php else: ?>





                    <?php foreach ($internships as $internship): ?>





                        <?php





                        $deadlineTimestamp =

                            strtotime(

                                $internship['deadline'] ?? ''

                            );





                        $isActive =

                            $deadlineTimestamp !== false

                            &&

                            $deadlineTimestamp >=

                            strtotime('today');





                        $statusText = effectiveCompanyInternshipStatus($internship);
                        $statusLabel = companyInternshipStatusLabel($statusText);
                        $editStatusText = $statusText === 'Expired' ? 'Closed' : $statusText;





                        ?>





                        <tr

                            class="internship-row"

                            data-status="<?= strtolower($statusLabel) ?>"

                        >





                            <!-- INTERNSHIP -->





                            <td>





                                <div class="internship-title-cell">





                                    <div class="internship-icon-box">





                                        <img

                                            src="../../Assets/Images/Icons/internship.png"

                                            alt=""

                                        >





                                    </div>







                                    <div>





                                        <strong>



                                            <?= htmlspecialchars(

                                                $internship['title'] ?? ''

                                            ) ?>



                                        </strong>





                                        <span>



                                            <?= htmlspecialchars(

                                                $internship['tech_tags'] ?? ''

                                            ) ?>



                                        </span>





                                    </div>





                                </div>





                            </td>







                            <!-- INDUSTRY -->





                            <td>



                                <?= htmlspecialchars(

                                    $internship['industry'] ?? ''

                                ) ?>



                            </td>







                            <!-- DURATION -->





                            <td>



                                <?= htmlspecialchars(

                                    $internship['duration'] ?? ''

                                ) ?>



                            </td>







                            <!-- DEADLINE -->





                            <td>



                                <?= htmlspecialchars(

                                    $internship['deadline'] ?? ''

                                ) ?>



                            </td>







                            <!-- APPLICATION COUNT -->





                            <td>



                                <?= isset(

                                    $internship['applicant_count']

                                )

                                    ? (int)

                                    $internship['applicant_count']

                                    : 0

                                ?>



                            </td>







                            <!-- STATUS -->





                            <td>





                                <span

                                    class="status <?= strtolower($statusText) ?>"

                                >

                                    <?= $statusLabel ?>

                                </span>
                                <?php if ($statusText === 'Suspended' && strtolower(trim((string) ($internship['reactivation_status'] ?? ''))) === 'requested'): ?>
                                    <span class="reactivation-awaiting-approval">Reactivation requested</span>
                                <?php endif; ?>
                            </td>







                            <!-- ACTION BUTTONS -->





                            <td>





                                <div class="action-buttons">

                                    <button
                                        type="button"
                                        class="view-action"
                                        title="View Internship"
                                        aria-label="View Internship"
                                        data-view-internship='<?= htmlspecialchars(json_encode([
                                            'id' => (int) $internship['id'],
                                            'status' => $statusLabel,
                                            'title' => $internship['title'] ?? '',
                                            'company' => $internship['company'] ?? '',
                                            'industry' => $internship['industry'] ?? '',
                                            'description' => $internship['description'] ?? '',
                                            'tech_tags' => $internship['tech_tags'] ?? '',
                                            'academic_year' => $internship['academic_year'] ?? '',
                                            'experience_level' => $internship['experience_level'] ?? '',
                                            'vacancies' => (int) ($internship['vacancies'] ?? 1),
                                            'duration' => $internship['duration'] ?? '',
                                            'internship_type' => $internship['internship_type'] ?? '',
                                            'work_mode' => $internship['work_mode'] ?? '',
                                            'location' => $internship['location'] ?? '',
                                            'start_date' => !empty($internship['start_date']) ? date('M j, Y', strtotime($internship['start_date'])) : '',
                                            'deadline' => !empty($internship['deadline']) ? date('M j, Y', strtotime($internship['deadline'])) : '',
                                            'paid_status' => $internship['paid_status'] ?? 'Unpaid',
                                            'stipend' => !empty($internship['stipend']) ? number_format((float) $internship['stipend'], 2) : '',
                                            'responsibilities' => $internship['responsibilities'] ?? '',
                                            'benefits' => $internship['benefits'] ?? '',
                                            'cover_image' => !empty($internship['cover_image']) ? '../../' . ltrim($internship['cover_image'], '/') : '',
                                            'supporting_document' => !empty($internship['supporting_document']) ? '../../' . ltrim($internship['supporting_document'], '/') : '',
                                            'applicant_count' => (int) ($internship['applicant_count'] ?? 0)
                                        ]), ENT_QUOTES, 'UTF-8') ?>'
                                    >

                                        <span class="material-symbols-outlined">
                                            visibility
                                        </span>
                                    </button>





                                    <!-- UPDATE -->



                                    <?php if ($statusText !== 'Terminated'): ?><button

                                        type="button"

                                        class="edit-action"

                                        title="<?= $statusText === 'Suspended' ? 'Fix Internship' : 'Edit Internship' ?>"
                                        aria-label="<?= $statusText === 'Suspended' ? 'Fix Internship' : 'Edit Internship' ?>"
                                        <?= $statusText === 'Suspended' ? 'hidden' : '' ?>
                                        data-internship-id="<?= (int) $internship['id'] ?>"

                                        data-edit-internship='<?= htmlspecialchars(json_encode([

                                            'id' => (int) $internship['id'],
                                            'status' => $editStatusText,
                                            'title' => $internship['title'] ?? '',
                                            'industry' => $internship['industry'] ?? '',
                                            'description' => $internship['description'] ?? '',
                                            'tech_tags' => $internship['tech_tags'] ?? '',
                                            'academic_year' => $internship['academic_year'] ?? '',
                                            'experience_level' => $internship['experience_level'] ?? '',
                                            'vacancies' => $internship['vacancies'] ?? '',
                                            'duration' => $internship['duration'] ?? '',
                                            'internship_type' => $internship['internship_type'] ?? '',
                                            'work_mode' => $internship['work_mode'] ?? '',
                                            'location' => $internship['location'] ?? '',
                                            'start_date' => $internship['start_date'] ?? '',
                                            'deadline' => !empty($internship['deadline']) ? date('Y-m-d', strtotime($internship['deadline'])) : '',
                                            'paid_status' => $internship['paid_status'] ?? 'Unpaid',
                                            'stipend' => $internship['stipend'] ?? '',
                                            'responsibilities' => $internship['responsibilities'] ?? '',
                                            'benefits' => $internship['benefits'] ?? '',

                                        ]), ENT_QUOTES, 'UTF-8') ?>'

                                    >



                                        <span class="material-symbols-outlined">

                                            edit

                                        </span>



                                    </button><?php endif; ?>

                                    <?php if (in_array($statusText, ['Suspended', 'Terminated'], true)): ?>
                                        <button
                                            type="button"
                                            class="view-reason-action"
                                            data-admin-reason="<?= htmlspecialchars($internship['admin_reason'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-reason-title="<?= $statusText === 'Terminated' ? 'Internship Permanently Revoked' : 'Internship Suspended' ?>"
                                            data-moderation-date="<?= htmlspecialchars($internship['suspended_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-moderation-status="<?= $statusText ?>"
                                            data-reactivation-status="<?= htmlspecialchars($internship['reactivation_status'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-internship-id="<?= (int) $internship['id'] ?>"
                                            data-internship-title="<?= htmlspecialchars($internship['title'] ?? 'Internship Opportunity', ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="<?= $statusText === 'Terminated' ? 'View revocation reason' : 'Review suspension steps' ?>"
                                            title="<?= $statusText === 'Terminated' ? 'View revocation reason' : 'Review suspension steps' ?>"
                                        ><span class="material-symbols-outlined"><?= $statusText === 'Terminated' ? 'info' : 'gavel' ?></span></button>
                                    <?php endif; ?>







                                    <!-- DELETE -->



                                    <?php if ($statusText !== 'Suspended'): ?><form

                                        method="POST"

                                        action=""

                                        class="delete-form"

                                        data-applicant-count="<?= (int) ($internship['applicant_count'] ?? 0) ?>"

                                        data-status="<?= strtolower($statusText) ?>"

                                        data-internship-id="<?= (int) $internship['id'] ?>"

                                        data-internship-title="<?= htmlspecialchars($internship['title'] ?? 'Internship Opportunity', ENT_QUOTES, 'UTF-8') ?>"

                                    >

                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($internshipCsrfToken, ENT_QUOTES, 'UTF-8') ?>">





                                        <input

                                            type="hidden"

                                            name="internship_id"

                                            value="<?= (int) $internship['id'] ?>"

                                        >



                                        <input

                                            type="hidden"

                                            name="delete_internship"

                                            value="1"

                                        >





                                        <button

                                            type="submit"

                                            class="delete-action"

                                            title="Delete Internship"

                                        >



                                            <span class="material-symbols-outlined">

                                                delete

                                            </span>



                                        </button>





                                    </form><?php endif; ?>





                                </div>





                            </td>





                        </tr>





                    <?php endforeach; ?>





                <?php endif; ?>





                </tbody>





            </table>





        </div>





    </section>




</main>



<!-- =========================
     ADD INTERNSHIP MODAL
========================== -->

<div class="internship-modal" id="internshipModal" role="dialog" aria-modal="true"
    aria-labelledby="internshipModalTitle" aria-hidden="<?= $createError !== '' ? 'false' : 'true' ?>"
    <?= $createError !== '' ? '' : 'hidden' ?>>
    <div class="internship-modal__backdrop" data-modal-close></div>

    <section class="internship-modal__panel" role="document">
        <div class="internship-modal__header">
            <div>
                <p class="page-label">RECRUITMENT</p>
                <h2 id="internshipModalTitle">Post Internship Opportunity</h2>
                <p>Add complete internship details before publishing for students.</p>
            </div>
            <button type="button" class="internship-modal__close" data-modal-close aria-label="Close add internship form">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="internship-modal__body">
            <?php if ($createError !== ''): ?>
                <div class="form-error" role="alert"><?= htmlspecialchars($createError) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="internshipForm" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($internshipCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="create_internship" value="1">

                <div class="internship-form-section">
                    <h3>Basic Information</h3>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="title">Internship Title *</label>
                            <input id="title" type="text" name="title" maxlength="255" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="e.g. Software Engineering Intern" required>
                        </div>
                        <div class="form-group">
                            <label for="industry">Industry Category *</label>
                            <select id="industry" name="industry" required>
                                <option value="">Select Industry Category</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Software Development">Software Development</option>
                                <option value="Data Science & AI">Data Science & AI</option>
                                <option value="Cyber Security">Cyber Security</option>
                                <option value="Business & Management">Business & Management</option>
                                <option value="Finance & Accounting">Finance & Accounting</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Engineering">Engineering</option>
                                <option value="Design / UI-UX">Design / UI-UX</option>
                                <option value="Human Resources">Human Resources</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="cover_image">Cover Image</label>
                            <input id="cover_image" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/*">
                            <small>JPG, PNG or WEBP. Maximum 10MB.</small>
                        </div>
                        <div class="form-group full">
                            <label for="description">Internship Description *</label>
                            <textarea id="description" name="description" rows="5" placeholder="Describe the internship role, opportunity and main purpose..." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="internship-form-section">
                    <h3>Requirements</h3>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="tech_tags">Required Skills / Technologies *</label>
                            <input id="tech_tags" type="text" name="tech_tags" maxlength="255" value="<?= htmlspecialchars($_POST['tech_tags'] ?? '') ?>" placeholder="e.g. PHP, MySQL, JavaScript" required>
                            <small>Separate skills using commas. Use real skills, e.g. PHP, MySQL, JavaScript.</small>
                        </div>
                        <div class="form-group">
                            <label for="academic_year">Preferred Academic Year</label>
                            <select id="academic_year" name="academic_year" required>
                                <option value="">Select Year</option><option <?= ($_POST['academic_year'] ?? '') === '3rd Year' ? 'selected' : '' ?>>3rd Year</option><option <?= ($_POST['academic_year'] ?? '') === '4th Year' ? 'selected' : '' ?>>4th Year</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="experience_level">Experience Level</label>
                            <select id="experience_level" name="experience_level">
                                <option value="">Select Level</option><option>Beginner</option><option>Intermediate</option><option>Advanced</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="vacancies">Number of Vacancies *</label>
                            <input id="vacancies" type="number" name="vacancies" min="1" max="999" value="<?= htmlspecialchars($_POST['vacancies'] ?? '1') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="duration">Duration *</label>
                            <input id="duration" type="text" name="duration" maxlength="50" value="<?= htmlspecialchars($_POST['duration'] ?? '') ?>" placeholder="e.g. 6 Months" required>
                        </div>
                    </div>
                </div>

                <div class="internship-form-section">
                    <h3>Work Details</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="internship_type">Internship Type</label>
                            <select id="internship_type" name="internship_type" data-type-select>
                                <option value="">Select Type</option>
                                <?php foreach (internshipTypeOptions() as $typeOption): ?>
                                    <option value="<?= htmlspecialchars($typeOption) ?>" <?= ($_POST['internship_type'] ?? '') === $typeOption ? 'selected' : '' ?>><?= htmlspecialchars($typeOption) ?></option>
                                <?php endforeach; ?>
                                <option value="Other" <?= ($_POST['internship_type'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group" data-type-other-group hidden>
                            <label for="internship_type_other">Specify Type *</label>
                            <input id="internship_type_other" type="text" name="internship_type_other" maxlength="50" value="<?= htmlspecialchars($_POST['internship_type_other'] ?? '') ?>" placeholder="e.g. Seasonal" data-type-other>
                        </div>
                        <div class="form-group">
                            <label for="work_mode">Work Mode</label>
                            <select id="work_mode" name="work_mode"><option value="">Select Work Mode</option><option>On-site</option><option>Remote</option><option>Hybrid</option></select>
                        </div>
                        <div class="form-group" data-location-group>
                            <label for="location">Work Location <span data-location-required hidden>*</span></label>
                            <select id="location" name="location" data-location-select>
                                <option value="">Select District</option>
                                <?php foreach (sriLankaDistricts() as $district): ?>
                                    <option value="<?= htmlspecialchars($district) ?>" <?= ($_POST['location'] ?? '') === $district ? 'selected' : '' ?>><?= htmlspecialchars($district) ?></option>
                                <?php endforeach; ?>
                                <option value="Other" <?= ($_POST['location'] ?? '') === 'Other' ? 'selected' : '' ?>>Other / outside Sri Lanka</option>
                            </select>
                            <small data-location-hint>Where the intern will work. Not required for Remote internships.</small>
                        </div>
                        <div class="form-group" data-location-other-group hidden>
                            <label for="location_other">City, Country *</label>
                            <input id="location_other" type="text" name="location_other" maxlength="100" value="<?= htmlspecialchars($_POST['location_other'] ?? '') ?>" placeholder="e.g. Singapore, Singapore" data-location-other>
                        </div>
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input id="start_date" type="date" name="start_date" value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="deadline">Application Deadline *</label>
                            <input id="deadline" type="date" name="deadline" value="<?= htmlspecialchars($_POST['deadline'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>

                <div class="internship-form-section">
                    <h3>Additional Information</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="paid_status">Allowance / Stipend</label>
                            <select id="paid_status" name="paid_status"><option>Unpaid</option><option>Paid</option></select>
                        </div>
                        <div class="form-group">
                            <label for="stipend">Monthly Allowance (LKR)</label>
                            <input id="stipend" type="number" name="stipend" min="0" step="0.01" value="<?= htmlspecialchars($_POST['stipend'] ?? '') ?>" placeholder="e.g. 25000">
                        </div>
                        <div class="form-group full">
                            <label for="responsibilities">Responsibilities</label>
                            <textarea id="responsibilities" name="responsibilities" rows="4" placeholder="Describe the main responsibilities..."><?= htmlspecialchars($_POST['responsibilities'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label for="benefits">Learning Opportunities / Benefits</label>
                            <textarea id="benefits" name="benefits" rows="4" placeholder="Describe learning opportunities and benefits..."><?= htmlspecialchars($_POST['benefits'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label for="supporting_document">Supporting Document</label>
                            <input id="supporting_document" type="file" name="supporting_document" accept=".pdf,.doc,.docx">
                            <small>PDF, DOC or DOCX. Maximum 10MB.</small>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="secondary-btn" data-modal-close>Cancel</button>
                    <button type="submit" class="primary-btn"><span class="material-symbols-outlined" aria-hidden="true">publish</span>Publish Internship</button>
                </div>
            </form>
        </div>
    </section>
</div>

<!-- =========================
     EDIT INTERNSHIP MODAL
========================== -->

<div class="internship-modal" id="editInternshipModal" role="dialog" aria-modal="true"
    aria-labelledby="editInternshipModalTitle" aria-hidden="<?= $updateError !== '' ? 'false' : 'true' ?>"
    <?= $updateError !== '' ? '' : 'hidden' ?>>
    <div class="internship-modal__backdrop" data-edit-modal-close></div>

    <section class="internship-modal__panel" role="document">
        <div class="internship-modal__header">
            <div><p class="page-label">RECRUITMENT</p><h2 id="editInternshipModalTitle">Edit Internship</h2><p>Update the internship opportunity details.</p></div>
            <button type="button" class="internship-modal__close" data-edit-modal-close aria-label="Close edit internship form"><span class="material-symbols-outlined">close</span></button>
        </div>

        <div class="internship-modal__body">
            <?php if ($updateError !== ''): ?><div class="form-error" role="alert"><?= htmlspecialchars($updateError) ?></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="editInternshipForm" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($internshipCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="update_internship" value="1">
                <input type="hidden" name="internship_id" id="edit_internship_id" value="<?= (int) ($updateFormData['id'] ?? 0) ?>">

                <div class="internship-form-section"><h3>Basic Information</h3><div class="form-grid">
                    <div class="form-group full"><label for="edit_title">Internship Title *</label><input id="edit_title" type="text" name="title" maxlength="255" value="<?= htmlspecialchars($updateFormData['title'] ?? '') ?>" required></div>
                    <div class="form-group"><label for="edit_industry">Industry Category *</label><select id="edit_industry" name="industry" required><option value="">Select Industry Category</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Software Development">Software Development</option>
                                <option value="Data Science & AI">Data Science & AI</option>
                                <option value="Cyber Security">Cyber Security</option>
                                <option value="Business & Management">Business & Management</option>
                                <option value="Finance & Accounting">Finance & Accounting</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Engineering">Engineering</option>
                                <option value="Design / UI-UX">Design / UI-UX</option>
                                <option value="Human Resources">Human Resources</option>
                                <option value="Other">Other</option></select></div>
                    <div class="form-group"><label for="edit_cover_image">Replace Cover Image</label><input id="edit_cover_image" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/*"><small>Leave empty to keep the current image.</small></div>
                    <div class="form-group full"><label for="edit_description">Internship Description</label><textarea id="edit_description" name="description" rows="5"><?= htmlspecialchars($updateFormData['description'] ?? '') ?></textarea></div>
                </div></div>

                <div class="internship-form-section"><h3>Requirements</h3><div class="form-grid">
                    <div class="form-group full"><label for="edit_tech_tags">Required Skills / Technologies</label><input id="edit_tech_tags" type="text" name="tech_tags" maxlength="255" value="<?= htmlspecialchars($updateFormData['tech_tags'] ?? '') ?>"></div>
                    <div class="form-group"><label for="edit_academic_year">Preferred Academic Year</label><select id="edit_academic_year" name="academic_year" required><option value="">Select Year</option><option>3rd Year</option><option>4th Year</option></select></div>
                    <div class="form-group"><label for="edit_experience_level">Experience Level</label><select id="edit_experience_level" name="experience_level"><option value="">Select Level</option><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select></div>
                    <div class="form-group"><label for="edit_vacancies">Number of Vacancies</label><input id="edit_vacancies" type="number" name="vacancies" min="1" max="999" value="<?= htmlspecialchars($updateFormData['vacancies'] ?? '1') ?>"></div>
                    <div class="form-group"><label for="edit_duration">Duration *</label><input id="edit_duration" type="text" name="duration" maxlength="50" value="<?= htmlspecialchars($updateFormData['duration'] ?? '') ?>" required></div>
                </div></div>

                <div class="internship-form-section"><h3>Work Details</h3><div class="form-grid">
                    <div class="form-group"><label for="edit_internship_type">Internship Type</label><select id="edit_internship_type" name="internship_type" data-type-select><option value="">Select Type</option><?php foreach (internshipTypeOptions() as $typeOption): ?><option value="<?= htmlspecialchars($typeOption) ?>"><?= htmlspecialchars($typeOption) ?></option><?php endforeach; ?><option value="Other">Other</option></select></div>
                    <div class="form-group" data-type-other-group hidden><label for="edit_internship_type_other">Specify Type *</label><input id="edit_internship_type_other" type="text" name="internship_type_other" maxlength="50" placeholder="e.g. Seasonal" data-type-other></div>
                    <div class="form-group"><label for="edit_work_mode">Work Mode</label><select id="edit_work_mode" name="work_mode"><option value="">Select Work Mode</option><option>On-site</option><option>Remote</option><option>Hybrid</option></select></div>
                    <div class="form-group" data-location-group><label for="edit_location">Work Location <span data-location-required hidden>*</span></label><select id="edit_location" name="location" data-location-select><option value="">Select District</option><?php foreach (sriLankaDistricts() as $district): ?><option value="<?= htmlspecialchars($district) ?>"><?= htmlspecialchars($district) ?></option><?php endforeach; ?><option value="Other">Other / outside Sri Lanka</option></select><small data-location-hint>Where the intern will work. Not required for Remote internships.</small></div>
                    <div class="form-group" data-location-other-group hidden><label for="edit_location_other">City, Country *</label><input id="edit_location_other" type="text" name="location_other" maxlength="100" placeholder="e.g. Singapore, Singapore" data-location-other></div>
                    <div class="form-group"><label for="edit_start_date">Start Date</label><input id="edit_start_date" type="date" name="start_date" value="<?= htmlspecialchars($updateFormData['start_date'] ?? '') ?>"></div>
                    <div class="form-group"><label for="edit_deadline">Application Deadline *</label><input id="edit_deadline" type="date" name="deadline" value="<?= htmlspecialchars($updateFormData['deadline'] ?? '') ?>" required></div>
                </div></div>

                <div class="internship-form-section"><h3>Additional Information</h3><div class="form-grid">
                    <div class="form-group"><label for="edit_paid_status">Allowance / Stipend</label><select id="edit_paid_status" name="paid_status"><option>Unpaid</option><option>Paid</option></select></div>
                    <div class="form-group"><label for="edit_stipend">Monthly Allowance (LKR)</label><input id="edit_stipend" type="number" name="stipend" min="0" step="0.01" value="<?= htmlspecialchars($updateFormData['stipend'] ?? '') ?>"></div>
                    <div class="form-group full"><label for="edit_responsibilities">Responsibilities</label><textarea id="edit_responsibilities" name="responsibilities" rows="4"><?= htmlspecialchars($updateFormData['responsibilities'] ?? '') ?></textarea></div>
                    <div class="form-group full"><label for="edit_benefits">Learning Opportunities / Benefits</label><textarea id="edit_benefits" name="benefits" rows="4"><?= htmlspecialchars($updateFormData['benefits'] ?? '') ?></textarea></div>
                    <div class="form-group full"><label for="edit_supporting_document">Replace Supporting Document</label><input id="edit_supporting_document" type="file" name="supporting_document" accept=".pdf,.doc,.docx"><small>Leave empty to keep the current document.</small></div>
                </div></div>

                <div class="internship-edit-status" id="editStatusGroup" <?= in_array(ucfirst(strtolower($updateFormData['status'] ?? '')), ['Active', 'Closed', 'Suspended'], true) ? '' : 'hidden' ?>><label for="edit_status">Status</label><select id="edit_status" name="status" <?= in_array(ucfirst(strtolower($updateFormData['status'] ?? '')), ['Active', 'Closed'], true) ? '' : 'hidden disabled' ?>><option value="Active" <?= ucfirst(strtolower($updateFormData['status'] ?? '')) === 'Active' ? 'selected' : '' ?>>Active</option><option value="Closed" <?= ucfirst(strtolower($updateFormData['status'] ?? '')) === 'Closed' ? 'selected' : '' ?>>Closed</option></select><input id="edit_status_readonly" type="text" value="Suspended" readonly disabled <?= ucfirst(strtolower($updateFormData['status'] ?? '')) === 'Suspended' ? '' : 'hidden' ?>></div>
                <div class="form-actions"><button type="button" class="secondary-btn" data-edit-modal-close>Cancel</button><button type="submit" class="primary-btn">Save Changes</button></div>
            </form>
        </div>
    </section>
</div>

<!-- =========================
     VIEW INTERNSHIP MODAL
========================== -->
<div class="internship-modal" id="viewInternshipModal" role="dialog" aria-modal="true"
    aria-labelledby="viewModalMainTitle" aria-hidden="true" hidden>
    <div class="internship-modal__backdrop" data-view-modal-close></div>

    <section class="internship-modal__panel view-internship-modal__panel" role="document">
        <div class="internship-modal__header">
            <div>
                <p class="page-label">INTERNSHIP PREVIEW</p>
                <h2 id="viewModalTitle">Internship Details</h2>
                <p id="viewModalSubtitle">Detailed information about this opportunity.</p>
            </div>
            <button type="button" class="internship-modal__close" data-view-modal-close aria-label="Close view dialog">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="internship-modal__body" style="padding: 24px 30px;">
            <!-- COVER IMAGE (IF ANY) -->
            <div id="viewModalCoverContainer" style="display: none; margin-bottom: 20px; border-radius: 12px; overflow: hidden; max-height: 220px; background: #eef3f9;">
                <img id="viewModalCoverImg" src="" alt="Cover Image" style="width: 100%; height: 220px; object-fit: cover; display: block;">
            </div>

            <!-- TOP SUMMARY STRIP -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid #edf2f7; flex-wrap: wrap;">
                <div>
                    <h3 id="viewModalMainTitle" style="margin: 0 0 6px; color: #102d58; font-size: 20px; font-weight: 800;"></h3>
                    <p style="margin: 0; color: #64748b; font-size: 13.5px; display: flex; align-items: center; gap: 6px;">
                        <span class="material-symbols-outlined" style="font-size: 17px; color: #0284c7;">domain</span>
                        <span id="viewModalCompany"></span> &bull; <span id="viewModalIndustry"></span>
                    </p>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span id="viewModalStatusBadge" class="status-pill status-active" style="padding: 6px 14px; font-size: 12px; font-weight: 700; border-radius: 50px;">Active</span>
                </div>
            </div>

            <!-- DESCRIPTION -->
            <div class="internship-form-section" style="margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 10px; color: #102d58; font-weight: 700;">Description</h3>
                <p id="viewModalDescription" style="margin: 0; color: #475569; font-size: 13.5px; line-height: 1.7; white-space: pre-line; background: #f8fafc; border: 1px solid #e2e8f0; padding: 14px 16px; border-radius: 9px;"></p>
            </div>

            <!-- KEY ATTRIBUTES GRID -->
            <div class="internship-form-section" style="margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 12px; color: #102d58; font-weight: 700;">Overview &amp; Specifications</h3>
                <div class="detail-grid" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px;">
                    <div>
                        <span>Duration</span>
                        <strong id="viewModalDuration">-</strong>
                    </div>
                    <div>
                        <span>Internship Type</span>
                        <strong id="viewModalType">-</strong>
                    </div>
                    <div>
                        <span>Work Mode</span>
                        <strong id="viewModalWorkMode">-</strong>
                    </div>
                    <div>
                        <span>Location</span>
                        <strong id="viewModalLocation">-</strong>
                    </div>
                    <div>
                        <span>Vacancies</span>
                        <strong id="viewModalVacancies">-</strong>
                    </div>
                    <div>
                        <span>Experience Level</span>
                        <strong id="viewModalExperience">-</strong>
                    </div>
                    <div>
                        <span>Preferred Academic Year</span>
                        <strong id="viewModalAcademicYear">-</strong>
                    </div>
                    <div>
                        <span>Start Date</span>
                        <strong id="viewModalStartDate">-</strong>
                    </div>
                    <div>
                        <span>Application Deadline</span>
                        <strong id="viewModalDeadline">-</strong>
                    </div>
                    <div>
                        <span>Allowance / Stipend</span>
                        <strong id="viewModalPaidStatus">-</strong>
                    </div>
                    <div>
                        <span>Monthly Allowance</span>
                        <strong id="viewModalStipend">-</strong>
                    </div>
                    <div>
                        <span>Applications Received</span>
                        <strong id="viewModalApplicantsCount">-</strong>
                    </div>
                </div>
            </div>

            <!-- REQUIRED SKILLS -->
            <div class="internship-form-section" style="margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 10px; color: #102d58; font-weight: 700;">Required Skills / Technologies</h3>
                <div id="viewModalSkillsList" style="display: flex; flex-wrap: wrap; gap: 8px;">
                </div>
            </div>

            <!-- RESPONSIBILITIES -->
            <div class="internship-form-section" id="viewModalResponsibilitiesGroup" style="margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 10px; color: #102d58; font-weight: 700;">Key Responsibilities</h3>
                <p id="viewModalResponsibilities" style="margin: 0; color: #475569; font-size: 13.5px; line-height: 1.7; white-space: pre-line; background: #f8fafc; border: 1px solid #e2e8f0; padding: 14px 16px; border-radius: 9px;"></p>
            </div>

            <!-- BENEFITS -->
            <div class="internship-form-section" id="viewModalBenefitsGroup" style="margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 10px; color: #102d58; font-weight: 700;">Learning Opportunities &amp; Benefits</h3>
                <p id="viewModalBenefits" style="margin: 0; color: #475569; font-size: 13.5px; line-height: 1.7; white-space: pre-line; background: #f8fafc; border: 1px solid #e2e8f0; padding: 14px 16px; border-radius: 9px;"></p>
            </div>

            <!-- SUPPORTING DOCUMENT -->
            <div class="internship-form-section" id="viewModalDocumentGroup" style="display: none; margin-bottom: 20px;">
                <h3 style="font-size: 14.5px; margin-bottom: 10px; color: #102d58; font-weight: 700;">Supporting Document</h3>
                <a id="viewModalDocumentLink" href="#" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none;">
                    <span class="material-symbols-outlined" style="font-size: 18px;">description</span>
                    <span>Download / View Supporting Document</span>
                </a>
            </div>
        </div>

        <div class="form-actions view-modal-actions" style="padding: 16px 30px; border-top: 1px solid #e8edf3; display: flex; justify-content: center; align-items: center; gap: 14px; background: #fbfcfe;">
            <button type="button" class="secondary-btn" data-view-modal-close style="min-width: 130px;">Close</button>
            <button type="button" class="primary-btn" id="viewModalEditBtn" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-width: 160px;">
                <span class="material-symbols-outlined" style="font-size: 17px;">edit</span>
                <span>Edit Internship</span>
            </button>
        </div>
    </section>
</div>

<!-- =========================
     DELETE INTERNSHIP MODAL
========================== -->

<div

    class="delete-internship-modal"

    id="deleteInternshipModal"

    role="dialog"

    aria-modal="true"

    aria-labelledby="deleteInternshipModalTitle"

    aria-hidden="true"

    hidden
>

    <div class="delete-internship-modal__backdrop" data-delete-modal-close></div>

    <section class="delete-internship-modal__panel" role="document">

        <button type="button" class="delete-internship-modal__close" data-delete-modal-close aria-label="Close delete confirmation">

            <span class="material-symbols-outlined" aria-hidden="true">close</span>

        </button>

        <div class="delete-internship-modal__icon" aria-hidden="true">

            <span class="material-symbols-outlined">delete</span>

        </div>

        <h2 id="deleteInternshipModalTitle">Delete Internship?</h2>

        <p>Are you sure you want to delete this internship? This action cannot be undone.</p>

        <div class="delete-internship-modal__actions">

            <button type="button" class="secondary-btn" data-delete-modal-close>Cancel</button>

            <button type="button" class="delete-internship-modal__confirm" id="confirmDeleteInternship">

                <span class="material-symbols-outlined" aria-hidden="true">delete</span>

                Delete Internship

            </button>

        </div>

    </section>

</div>

<!-- =========================
     DELETE BLOCKED RESTRICTION MODAL
========================== -->
<div
    class="delete-blocked-modal"
    id="deleteBlockedModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="deleteBlockedModalTitle"
    aria-hidden="true"
    hidden
>
    <div class="delete-blocked-modal__backdrop" data-delete-blocked-close></div>

    <section class="delete-blocked-modal__panel" role="document">
        <button type="button" class="delete-blocked-modal__close" data-delete-blocked-close aria-label="Close message">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>

        <div class="delete-blocked-modal__header">
            <div class="delete-blocked-modal__icon" aria-hidden="true">
                <span class="material-symbols-outlined" id="deleteBlockedIcon">shield_lock</span>
            </div>
            <span class="delete-blocked-modal__tag" id="deleteBlockedTag">Action Restricted</span>
            <h2 id="deleteBlockedModalTitle">Cannot Delete Internship</h2>
            <p class="delete-blocked-modal__subtitle" id="deleteBlockedModalSubtitle">
                This internship posting is protected by platform data policies.
            </p>
        </div>

        <div class="delete-blocked-modal__body">
            <div class="delete-blocked-internship-card">
                <div class="delete-blocked-internship-info">
                    <span class="material-symbols-outlined icon">work</span>
                    <strong id="deleteBlockedInternshipTitle">Internship Opportunity</strong>
                </div>
                <div class="delete-blocked-pills">
                    <span class="delete-blocked-applicant-badge" id="deleteBlockedApplicantBadge">
                        <span class="material-symbols-outlined">group</span>
                        <span id="deleteBlockedApplicantCount">0</span> Applications
                    </span>
                    <span class="delete-blocked-status-badge status" id="deleteBlockedStatusBadge">
                        Active
                    </span>
                </div>
            </div>

            <div class="delete-blocked-callouts">
                <div class="delete-blocked-callout delete-blocked-callout--reason">
                    <div class="delete-blocked-callout__icon">
                        <span class="material-symbols-outlined">error</span>
                    </div>
                    <div class="delete-blocked-callout__content">
                        <strong id="deleteBlockedReasonTitle">Why is this action restricted?</strong>
                        <p id="deleteBlockedReasonText">
                            Students have already submitted applications for this opportunity. Deleting it would remove candidate submissions, interview logs, and historical evaluations.
                        </p>
                    </div>
                </div>

                <div class="delete-blocked-callout delete-blocked-callout--tip" id="deleteBlockedTipBox">
                    <div class="delete-blocked-callout__icon">
                        <span class="material-symbols-outlined">lightbulb</span>
                    </div>
                    <div class="delete-blocked-callout__content">
                        <strong>Recommended Alternative</strong>
                        <p id="deleteBlockedTipText">
                            Change the internship status to <strong>Closed</strong>. This removes it from the public student listing so no further applications can be submitted, while keeping existing applicant records safe.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="delete-blocked-modal__actions">
            <button type="button" class="secondary-btn" data-delete-blocked-close>Close</button>
            <button type="button" class="primary-btn" id="deleteBlockedEditBtn">
                <span class="material-symbols-outlined">edit_note</span>
                <span id="deleteBlockedEditBtnText">Edit Internship / Change Status</span>
            </button>
        </div>
    </section>
</div>







<div class="admin-reason-modal" id="adminReasonModal" role="dialog" aria-modal="true" aria-labelledby="adminReasonTitle" aria-hidden="true" hidden>
    <div class="admin-reason-modal__backdrop" data-reason-close></div>
    <section class="admin-reason-modal__panel" role="document">
        <header class="suspension-flow__header">
            <span class="material-symbols-outlined suspension-flow__icon" aria-hidden="true">pause_circle</span>
            <div class="suspension-flow__heading">
                <span class="suspension-flow__kicker" id="suspensionFlowContext">Administrative review</span>
                <h2 id="adminReasonTitle">Internship Suspended</h2>
                <p id="adminReasonInternshipTitle"></p>
            </div>
            <button type="button" class="suspension-flow__close" id="suspensionFlowClose" data-reason-close aria-label="Close dialog">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </header>

        <div class="suspension-flow__steps" id="suspensionFlowSteps">
            <div class="suspension-flow__step" data-suspension-step="1"><span>1</span> Admin's Reason</div>
            <span class="suspension-flow__step-line" aria-hidden="true"></span>
            <div class="suspension-flow__step" data-suspension-step="2"><span>2</span> Fix Internship</div>
            <span class="suspension-flow__step-line" aria-hidden="true"></span>
            <div class="suspension-flow__step" data-suspension-step="3"><span>3</span> Request Reactivation</div>
        </div>

        <p class="suspension-flow__pending" id="suspensionPendingMessage" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span>
            A reactivation request is pending administrator review.
        </p>

        <div class="suspension-flow__body">
            <section class="suspension-flow__panel" data-suspension-panel="1">
                <div class="suspension-flow__reason">
                    <strong>Administrator's Reason</strong>
                    <p id="adminReasonText"></p>
                </div>
                <p class="suspension-flow__date" id="adminReasonDate"></p>
                <p class="suspension-flow__permanent" id="revokedExplanation" hidden>
                    This internship has been permanently revoked. It cannot be edited or submitted for reactivation.
                </p>
            </section>

            <section class="suspension-flow__panel" data-suspension-panel="2" hidden>
                <p class="suspension-flow__copy">
                    Correct the details identified by the administrator using the existing internship editor and save valid changes.
                </p>
                <p class="suspension-flow__corrections" id="suspensionCorrectionsMessage">Save valid corrections before continuing.</p>
                <button type="button" class="primary-btn suspension-flow__action" id="fixSuspendedInternship">
                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                    Fix Internship
                </button>
            </section>

            <section class="suspension-flow__panel" data-suspension-panel="3" hidden>
                <p class="suspension-flow__copy">
                    Submit the saved corrections for administrator review. The internship will remain suspended until a decision is made.
                </p>
                <button type="button" class="primary-btn suspension-flow__action" id="suspensionRequestAction" data-open-reactivation-modal>
                    <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                    Request Reactivation
                </button>
            </section>
        </div>

        <footer class="suspension-flow__footer">
            <button type="button" class="suspension-flow__button suspension-flow__button--secondary" id="suspensionFlowBack" hidden>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span> Back
            </button>
            <div class="suspension-flow__footer-right">
                <button type="button" class="suspension-flow__button suspension-flow__button--secondary" data-reason-close>Close</button>
                <button type="button" class="suspension-flow__button suspension-flow__button--primary" id="suspensionFlowNext">
                    Next <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                </button>
            </div>
        </footer>
    </section>
</div>

<div class="reactivation-request-modal" id="reactivationRequestModal" role="dialog" aria-modal="true" aria-labelledby="reactivationRequestTitle" aria-hidden="true" hidden>
    <div class="reactivation-request-modal__backdrop" data-reactivation-close></div>
    <section class="reactivation-request-modal__panel" role="document">
        <button type="button" class="internship-modal__close reactivation-request-modal__close" data-reactivation-close aria-label="Close request dialog"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        <div class="reactivation-request-modal__icon" aria-hidden="true"><span class="material-symbols-outlined">restart_alt</span></div>
        <h2 id="reactivationRequestTitle">Request Reactivation?</h2>
        <p class="reactivation-request-modal__intro">Submit this internship for administrator review after correcting the identified issues.</p>
        <div class="reactivation-request-modal__internship"><span>Internship</span><strong id="reactivationInternshipTitle"></strong></div>
        <div class="reactivation-request-modal__notice"><span class="material-symbols-outlined" aria-hidden="true">info</span><p>Your internship will remain suspended until an administrator approves your request.</p></div>
        <form method="POST" id="reactivationRequestForm" class="reactivation-request-modal__form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($internshipCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="internship_id" id="reactivationInternshipId" value="">
            <input type="hidden" name="request_reactivation" value="1">
            <div class="reactivation-request-modal__actions">
                <button type="button" class="secondary-btn" data-reactivation-close>Cancel</button>
                <button type="submit" class="primary-btn" id="sendReactivationRequest"><span class="material-symbols-outlined request-submit-icon" aria-hidden="true">send</span><span class="request-submit-label">Submit Request</span><span class="material-symbols-outlined request-submit-spinner" aria-hidden="true" hidden>progress_activity</span></button>
            </div>
        </form>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-edit-internship]').forEach(function (button) {
        button.addEventListener('click', function () {
            try {
                var data = JSON.parse(button.getAttribute('data-edit-internship') || '{}');
                ['description','academic_year','experience_level','vacancies','internship_type','work_mode','location','start_date','paid_status','stipend','responsibilities','benefits']
                    .forEach(function (field) {
                        var el = document.getElementById('edit_' + field);
                        if (el) el.value = data[field] ?? '';
                    });
            } catch (e) { console.error(e); }
        });
    });

    var paid = document.getElementById('paid_status');
    var stipend = document.getElementById('stipend');
    function syncStipend() {
        if (!paid || !stipend) return;
        stipend.disabled = paid.value !== 'Paid';
        if (stipend.disabled) stipend.value = '';
    }
    if (paid) { paid.addEventListener('change', syncStipend); syncStipend(); }
});
</script>

<!-- =========================

     INTERNSHIP JAVASCRIPT

========================== -->



<script>window.SKILL_CATALOG = <?= json_encode(skillCatalogMap(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="../../Assets/JS/Company/internships.js?v=<?= filemtime(__DIR__ . '/../../Assets/JS/Company/internships.js') ?>"></script>









<?php



include "../../Includes/actor_layout/actor_footer.php";



?>
