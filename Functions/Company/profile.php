<?php
require_once __DIR__ . "/../../Config/db.php";
require_once __DIR__ . "/../../Session/Session.php";
require_once __DIR__ . "/Company_Backend.php";

require_role('company');
$user = current_user();
$email = trim((string) ($user['Email'] ?? $user['email'] ?? ''));

$flash = null;
$fieldErrors = [];
$postedProfile = [];
if (empty($_SESSION['company_profile_csrf'])) {
    $_SESSION['company_profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['company_profile_csrf'];
$websiteIsValid = static function ($value) {
    $value = trim((string) $value);
    if ($value === '') {
        return true;
    }

    $valueLength = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    $candidate = preg_match('/\Ahttps?:\/\//i', $value) ? $value : 'https://' . $value;
    $parts = parse_url($candidate);
    if ($valueLength > 200
        || filter_var($candidate, FILTER_VALIDATE_URL) === false
        || !is_array($parts)
        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])) {
        return false;
    }

    $host = trim((string) $parts['host'], '[]');
    $domain = rtrim($host, '.');
    $validIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
    $validDomain = preg_match(
        '/\A(?=.{1,253}\z)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+(?:[A-Za-z]{2,63}|xn--[A-Za-z0-9-]{2,59})\z/i',
        $domain
    ) === 1;
    return $validIp || $validDomain;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if ($postedToken === '' || !hash_equals($csrfToken, $postedToken)) {
        $flash = ['type' => 'error', 'title' => 'Session Expired', 'message' => 'Refresh the page and try your request again.'];
    } else {
        $_SESSION['company_profile_csrf'] = bin2hex(random_bytes(32));
        $csrfToken = $_SESSION['company_profile_csrf'];

        if ($action === 'upload_photo') {
            $upload = $_FILES['profile_image'] ?? null;
            $uploadError = is_array($upload) ? (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            $errorMessage = '';
            if ($uploadError !== UPLOAD_ERR_OK) {
                $errorMessage = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
                    ? 'Image size must not exceed 3MB.'
                    : 'Please choose a valid image file to upload.';
            } else {
                $fileTmp = (string) ($upload['tmp_name'] ?? '');
                $fileName = (string) ($upload['name'] ?? '');
                $fileSize = (int) ($upload['size'] ?? 0);
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $mimeByExtension = [
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                ];

                if ($fileSize < 1 || $fileSize > 3 * 1024 * 1024) {
                    $errorMessage = 'Image size must be greater than zero and not exceed 3MB.';
                } elseif (!isset($mimeByExtension[$fileExt]) || !is_uploaded_file($fileTmp)) {
                    $errorMessage = 'Only genuine JPG, PNG, and WEBP image files are allowed.';
                } else {
                    $imageInfo = function_exists('getimagesize') ? @getimagesize($fileTmp) : false;
                    $validImage = $imageInfo
                        && ($imageInfo['mime'] ?? '') === $mimeByExtension[$fileExt]
                        && (int) $imageInfo[0] > 0
                        && (int) $imageInfo[1] > 0
                        && (int) $imageInfo[0] * (int) $imageInfo[1] <= 25000000;

                    if (!$validImage) {
                        $errorMessage = 'The selected file is not a supported, valid image.';
                    } else {
                        $targetDir = __DIR__ . '/../../Assets/Images/Company/';
                        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                            $errorMessage = 'The image upload directory is unavailable.';
                        } else {
                            $newFileName = 'company_' . bin2hex(random_bytes(16)) . '.' . $fileExt;
                            $destPath = $targetDir . $newFileName;
                            if (!move_uploaded_file($fileTmp, $destPath)) {
                                $errorMessage = 'Failed to save the uploaded image.';
                            } elseif ($companyDB->updateCompanyProfileImage($email, $newFileName)) {
                                $flash = ['type' => 'success', 'title' => 'Photo Updated', 'message' => 'Your company profile image has been updated successfully.'];
                            } else {
                                if (is_file($destPath) && !unlink($destPath)) {
                                    error_log('Unable to remove a company profile upload that was not saved to the database.');
                                }
                                $errorMessage = 'Failed to save the profile photo. Save your company details first, then try again.';
                            }
                        }
                    }
                }
            }

            if ($errorMessage !== '') {
                $flash = ['type' => 'error', 'title' => 'Photo Upload Failed', 'message' => $errorMessage];
            }
        } elseif ($action === 'remove_photo') {
            $removed = $companyDB->removeCompanyProfileImage($email);
            if ($removed) {
                $flash = ['type' => 'success', 'title' => 'Photo Removed', 'message' => 'Your profile photo has been removed.'];
            } else {
                $flash = ['type' => 'error', 'title' => 'Action Failed', 'message' => 'Could not remove profile photo.'];
            }
        } elseif ($action === 'update_profile') {
            $postValue = static function ($key) {
                return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            };
            $companyName = $postValue('company_name');
            $companyType = $postValue('company_type');
            $contactPerson = $postValue('contact_person');
            $contactNumber = $postValue('contact_number');
            $website = $postValue('website');
            $location = $postValue('location');
            $postedProfile = [
                'company_name' => $companyName,
                'company_type' => $companyType,
                'contact_person' => $contactPerson,
                'contact_number' => $contactNumber,
                'website' => $website,
                'location' => $location,
            ];
            $length = static function ($value) {
                return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
            };

            if ($companyName === '') {
                $fieldErrors['company_name'] = 'Company name is required.';
            } elseif ($length($companyName) > 100) {
                $fieldErrors['company_name'] = 'Company name must be 100 characters or fewer.';
            }
            if ($contactPerson === '') {
                $fieldErrors['contact_person'] = 'Contact person is required.';
            } elseif ($length($contactPerson) > 100) {
                $fieldErrors['contact_person'] = 'Contact person must be 100 characters or fewer.';
            }
            if ($length($companyType) > 100) {
                $fieldErrors['company_type'] = 'Industry must be 100 characters or fewer.';
            }
            if ($contactNumber !== '') {
                $digits = preg_replace('/\D/', '', $contactNumber);
                if (strlen($contactNumber) > 17
                    || !preg_match('/\A\+?[0-9][0-9\s().-]*\z/', $contactNumber)
                    || strlen($digits) < 7
                    || strlen($digits) > 15) {
                    $fieldErrors['contact_number'] = 'Enter a valid Sri Lankan or international phone number (7–15 digits).';
                }
            }
            if (array_key_exists('website', $_POST) && !is_string($_POST['website'])) {
                $fieldErrors['website'] = 'Enter a valid website address, such as www.example.com.';
            } elseif (!$websiteIsValid($website)) {
                $fieldErrors['website'] = 'Enter a valid website address, such as www.example.com.';
            }
            if ($length($location) > 100) {
                $fieldErrors['location'] = 'Office location must be 100 characters or fewer.';
            }

            if ($fieldErrors) {
                $flash = ['type' => 'error', 'title' => 'Check Company Details', 'message' => 'Correct the highlighted fields and try again.'];
            } else {
                $updated = $companyDB->updateCompanyProfile(
                    $email,
                    $companyName,
                    $companyType,
                    $contactPerson,
                    $contactNumber,
                    $website,
                    $location
                );

                if ($updated) {
                    if (isset($_SESSION['user'])) {
                        $_SESSION['user']['username'] = $contactPerson;
                    }
                    $flash = ['type' => 'success', 'title' => 'Profile Updated', 'message' => 'Your company details have been updated successfully.'];
                } else {
                    $flash = ['type' => 'error', 'title' => 'Update Failed', 'message' => 'Failed to save company information to the database.'];
                }
            }
        } elseif ($action === 'change_password') {
            $currPass = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
            $newPass = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $confPass = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

            if ($currPass === '') {
                $fieldErrors['current_password'] = 'Enter your current password.';
            }
            if ($newPass === '') {
                $fieldErrors['new_password'] = 'Enter a new password.';
            } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $newPass)) {
                $fieldErrors['new_password'] = 'Use at least 8 characters with uppercase, lowercase, and a number.';
            }
            if ($confPass === '') {
                $fieldErrors['confirm_password'] = 'Confirm your new password.';
            } elseif ($newPass !== $confPass) {
                $fieldErrors['confirm_password'] = 'The passwords do not match.';
            }

            if ($fieldErrors) {
                $flash = ['type' => 'error', 'title' => 'Check Password Details', 'message' => 'Correct the highlighted fields and try again.'];
            } else {
                $res = $companyDB->changeCompanyPassword($email, $currPass, $newPass);
                if ($res['success']) {
                    $flash = ['type' => 'success', 'title' => 'Password Changed', 'message' => $res['message']];
                } else {
                    if (strpos($res['message'], 'Current password') === 0) {
                        $fieldErrors['current_password'] = $res['message'];
                    }
                    $flash = ['type' => 'error', 'title' => 'Password Update Failed', 'message' => $res['message']];
                }
            }
        } else {
            $flash = ['type' => 'error', 'title' => 'Invalid Request', 'message' => 'The requested profile action is not available.'];
        }
    }
}

$profile = $companyDB->getCompanyProfile($email);
$companyName   = $profile['company_name'] ?? '';
$companyType   = $profile['company_type'] ?? '';
$contactPerson = $profile['contact_person'] ?? '';
$contactNumber = $profile['contact_number'] ?? '';
$website       = $profile['website'] ?? '';
$location      = $profile['location'] ?? '';
$companyPhoto  = $profile['profile_image'] ?? '';
$memberSince   = !empty($profile['created_at']) ? date('M d, Y', strtotime($profile['created_at'])) : '—';
$companyName = $postedProfile['company_name'] ?? $companyName;
$companyType = $postedProfile['company_type'] ?? $companyType;
$contactPerson = $postedProfile['contact_person'] ?? $contactPerson;
$contactNumber = $postedProfile['contact_number'] ?? $contactNumber;
$website = $postedProfile['website'] ?? $website;
$location = $postedProfile['location'] ?? $location;
$trimmedCompanyName = trim($companyName);
$initialCharacter = function_exists('mb_substr')
    ? mb_substr($trimmedCompanyName, 0, 1, 'UTF-8')
    : (function_exists('iconv_substr') ? iconv_substr($trimmedCompanyName, 0, 1, 'UTF-8') : substr($trimmedCompanyName, 0, 1));
$initial = $initialCharacter !== false && $initialCharacter !== '' ? strtoupper($initialCharacter) : 'C';
$websiteCandidate = $website !== '' && !preg_match('/\Ahttps?:\/\//i', $website) ? 'https://' . $website : $website;
$websiteHref = $website !== '' && $websiteIsValid($website) ? $websiteCandidate : '';

$photoUrl = null;
$imageDirectory = realpath(__DIR__ . '/../../Assets/Images/Company');
if ($imageDirectory !== false && $companyPhoto !== '' && basename($companyPhoto) === $companyPhoto
    && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|webp)\z/i', $companyPhoto)) {
    $existingPhotoPath = realpath($imageDirectory . DIRECTORY_SEPARATOR . $companyPhoto);
    if ($existingPhotoPath !== false && dirname($existingPhotoPath) === $imageDirectory && is_file($existingPhotoPath)) {
        $photoUrl = $GLOBALS['BASE_URL'] . '/Assets/Images/Company/' . rawurlencode($companyPhoto);
    }
}
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

include "../../Includes/actor_sidebar/company_sidebar.php";
?>
<link rel="stylesheet" href="../../Assets/CSS/flash-toast.css">
<link rel="stylesheet" href="../../Assets/CSS/Company/profile.css?v=<?php echo time(); ?>">
<?php
include "../../Includes/actor_layout/actor_header.php";
?>

<main class="content">

    <!-- Flash Toast Notification -->
    <?php if (!empty($flash)): ?>
    <div class="flash-toast flash-<?= $escape($flash['type']) ?>" id="flashToast" role="status" aria-live="polite">
        <div class="flash-icon-wrap">
            <span class="material-symbols-outlined">
                <?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?>
            </span>
        </div>
        <div class="flash-content">
            <div class="flash-title"><?= $escape($flash['title'] ?? 'Notification') ?></div>
            <div class="flash-msg"><?= $escape($flash['message']) ?></div>
        </div>
        <button class="flash-close" type="button" aria-label="Close notification">
            <span class="material-symbols-outlined">close</span>
        </button>
        <div class="flash-progress"></div>
    </div>
    <?php endif; ?>

    <div class="company-profile-wrapper">

        <!-- Breadcrumb & Header -->
        <div class="profile-breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <span class="material-symbols-outlined">chevron_right</span>
            <span>Profile & Settings</span>
        </div>

        <div class="profile-title-row">
            <h1>Company Profile & Settings</h1>
            <p>Manage your corporate identity, recruiter contacts, and account security credentials.</p>
        </div>

        <div class="profile-layout-grid">

            <!--Left Column: Company Showcase Card-->
            <div class="profile-left-col">
                <div class="profile-section-card">
                    <div class="profile-card-header">
                        <h2>
                            <span class="material-symbols-outlined">corporate_fare</span>
                            Organization Overview
                        </h2>
                    </div>
                    <div class="profile-card-body">
                        <div class="company-showcase">
                            
                            <!-- Profile Photo Form & Upload Container -->
                            <form method="POST" action="" enctype="multipart/form-data" id="companyPhotoForm" style="display:flex; flex-direction:column; align-items:center;">
                                <input type="hidden" name="action" value="upload_photo">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <div class="company-avatar-container" tabindex="0" role="button" aria-label="Upload or change company profile photo" title="Click to upload / change profile photo">
                                    <?php if (!empty($photoUrl)): ?>
                                        <img src="<?= $escape($photoUrl) ?>?v=<?= time() ?>" alt="<?= $escape($companyName) ?>" class="company-photo-img" id="companyPhotoPreview">
                                    <?php else: ?>
                                        <div class="company-avatar-emblem" id="companyAvatarInitial">
                                            <?= $escape($initial) ?>
                                        </div>
                                        <img src="" alt="Preview" class="company-photo-img" id="companyPhotoPreview" style="display:none;">
                                    <?php endif; ?>

                                    <div class="avatar-hover-overlay">
                                        <span class="material-symbols-outlined">photo_camera</span>
                                        <span>Change</span>
                                    </div>
                                    <input type="file" name="profile_image" id="companyPhotoInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display:none;">
                                </div>
                            </form>
                            <span class="photo-upload-error" id="companyPhotoUploadError" role="alert"></span>

                            <?php if (!empty($photoUrl)): ?>
                                <form method="POST" action="" class="company-photo-remove-form" style="margin-top:-6px; margin-bottom:8px;">
                                    <input type="hidden" name="action" value="remove_photo">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <button type="button" class="avatar-remove-btn" id="companyPhotoRemoveButton">
                                        <span class="material-symbols-outlined" style="font-size:14px;">delete</span>
                                        Remove Photo
                                    </button>
                                </form>
                            <?php endif; ?>

                            <h2><?= $escape($companyName) ?></h2>
                            <p class="contact-sub">
                                <span class="material-symbols-outlined" style="font-size:14px; vertical-align:middle;">person</span>
                                <?= $escape($contactPerson !== '' ? $contactPerson : 'Primary Recruiter') ?>
                            </p>
                            <div class="company-badge-row">
                                <span class="badge-pill industry">
                                    <?= $escape($companyType !== '' ? $companyType : 'Industry not set') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Showcase Meta Info -->
                        <div class="showcase-meta-list">
                            <div class="showcase-meta-item">
                                <span class="material-symbols-outlined">mail</span>
                                <div>
                                    <strong>Email:</strong>
                                    <span><?= $escape($email) ?></span>
                                </div>
                            </div>
                            <div class="showcase-meta-item">
                                <span class="material-symbols-outlined">call</span>
                                <div>
                                    <strong>Contact:</strong>
                                    <span><?= $escape($contactNumber !== '' ? $contactNumber : 'Not provided') ?></span>
                                </div>
                            </div>
                            <?php if ($website !== ''): ?>
                            <div class="showcase-meta-item">
                                <span class="material-symbols-outlined">language</span>
                                <div>
                                    <strong>Website:</strong>
                                    <?php if ($websiteHref !== ''): ?>
                                        <a href="<?= $escape($websiteHref) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($website) ?></a>
                                    <?php else: ?>
                                        <span><?= $escape($website) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($location)): ?>
                            <div class="showcase-meta-item">
                                <span class="material-symbols-outlined">location_on</span>
                                <div>
                                    <strong>Location:</strong>
                                    <span><?= $escape($location) ?></span>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="showcase-meta-item">
                                <span class="material-symbols-outlined">calendar_today</span>
                                <div>
                                    <strong>Joined:</strong>
                                    <span><?= $escape($memberSince) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!--Right Column: Edit Forms -->
            <div class="profile-right-col">

                <!--Company Information Form -->
                <div class="profile-section-card">
                    <div class="profile-card-header">
                        <h2>
                            <span class="material-symbols-outlined">business</span>
                            Company Details
                        </h2>
                    </div>
                    <div class="profile-card-body">
                        <form method="POST" action="" id="companyProfileForm" novalidate>
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="company_name">Company Name *</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">apartment</span>
                                        <input type="text" id="company_name" name="company_name" value="<?= $escape($companyName) ?>" required maxlength="100" aria-describedby="company_name-error" aria-invalid="<?= isset($fieldErrors['company_name']) ? 'true' : 'false' ?>" placeholder="e.g. Acme Corporation">
                                    </div>
                                    <span class="field-error" id="company_name-error" role="alert"><?= $escape($fieldErrors['company_name'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="company_type">Industry / Sector</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">category</span>
                                        <input type="text" id="company_type" name="company_type" value="<?= $escape($companyType) ?>" maxlength="100" aria-describedby="company_type-error" aria-invalid="<?= isset($fieldErrors['company_type']) ? 'true' : 'false' ?>" placeholder="e.g. Information Technology, Finance">
                                    </div>
                                    <span class="field-error" id="company_type-error" role="alert"><?= $escape($fieldErrors['company_type'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="contact_person">Contact Person (HR / Recruiter) *</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">person</span>
                                        <input type="text" id="contact_person" name="contact_person" value="<?= $escape($contactPerson) ?>" required maxlength="100" aria-describedby="contact_person-error" aria-invalid="<?= isset($fieldErrors['contact_person']) ? 'true' : 'false' ?>" placeholder="e.g. John Doe">
                                    </div>
                                    <span class="field-error" id="contact_person-error" role="alert"><?= $escape($fieldErrors['contact_person'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="contact_number">Contact Number</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">phone</span>
                                        <input type="tel" id="contact_number" name="contact_number" value="<?= $escape($contactNumber) ?>" maxlength="17" aria-describedby="contact_number-error" aria-invalid="<?= isset($fieldErrors['contact_number']) ? 'true' : 'false' ?>" placeholder="e.g. +94 77 123 4567">
                                    </div>
                                    <span class="field-error" id="contact_number-error" role="alert"><?= $escape($fieldErrors['contact_number'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="website">Company Website</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">link</span>
                                        <input type="text" id="website" name="website" value="<?= $escape($website) ?>" maxlength="200" inputmode="url" aria-describedby="website-error" aria-invalid="<?= isset($fieldErrors['website']) ? 'true' : 'false' ?>" placeholder="e.g. www.company.com">
                                    </div>
                                    <span class="field-error" id="website-error" role="alert"><?= $escape($fieldErrors['website'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="location">Head Office / Location</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">pin_drop</span>
                                        <input type="text" id="location" name="location" value="<?= $escape($location) ?>" maxlength="100" aria-describedby="location-error" aria-invalid="<?= isset($fieldErrors['location']) ? 'true' : 'false' ?>" placeholder="e.g. Colombo 03, Sri Lanka">
                                    </div>
                                    <span class="field-error" id="location-error" role="alert"><?= $escape($fieldErrors['location'] ?? '') ?></span>
                                </div>

                                <div class="form-group full-width">
                                    <label for="registered_email">Registered Email Address</label>
                                    <div class="input-with-icon">
                                        <span class="material-symbols-outlined">lock</span>
                                        <input type="email" id="registered_email" value="<?= $escape($email) ?>" readonly>
                                    </div>
                                    <span class="field-hint">Primary account email cannot be changed directly. Contact administrator for support.</span>
                                </div>
                            </div>

                            <div class="form-actions-row">
                                <button type="submit" class="btn-save-profile">
                                    <span class="material-symbols-outlined">save</span>
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!--Security & Password Form -->
                <div class="profile-section-card">
                    <div class="profile-card-header">
                        <h2>
                            <span class="material-symbols-outlined">lock_reset</span>
                            Account Security & Password
                        </h2>
                    </div>
                    <div class="profile-card-body">
                        <div class="password-requirements-box">
                            <h4>
                                <span class="material-symbols-outlined">info</span>
                                Password Security Tips
                            </h4>
                            <ul>
                                <li>Use at least 8 characters, including uppercase and lowercase letters and a number.</li>
                                <li>Enter your current password to authorize the change.</li>
                            </ul>
                        </div>

                        <form method="POST" action="" id="companyPasswordForm" novalidate>
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                            <div class="form-grid-2">
                                <div class="form-group full-width">
                                    <label for="current_password">Current Password *</label>
                                    <div class="input-with-icon password-input-wrap">
                                        <span class="material-symbols-outlined">key</span>
                                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password" aria-describedby="current_password-error" aria-invalid="<?= isset($fieldErrors['current_password']) ? 'true' : 'false' ?>" placeholder="Enter current password">
                                        <button class="password-toggle" type="button" data-password-toggle="current_password" aria-label="Show current password" aria-pressed="false">
                                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                        </button>
                                    </div>
                                    <span class="field-error" id="current_password-error" role="alert"><?= $escape($fieldErrors['current_password'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="new_password">New Password *</label>
                                    <div class="input-with-icon password-input-wrap">
                                        <span class="material-symbols-outlined">lock</span>
                                        <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password" aria-describedby="new_password-error" aria-invalid="<?= isset($fieldErrors['new_password']) ? 'true' : 'false' ?>" placeholder="At least 8 characters">
                                        <button class="password-toggle" type="button" data-password-toggle="new_password" aria-label="Show new password" aria-pressed="false">
                                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                        </button>
                                    </div>
                                    <!-- Password Requirements (Smooth downward accordion list, appears on focus) -->
                                    <div class="password-requirements" id="companyPassRequirements">
                                        <div class="req-item" id="compReqLength">
                                            <span class="req-icon">✕</span>
                                            <span>At least 8 characters</span>
                                        </div>
                                        <div class="req-item" id="compReqUpper">
                                            <span class="req-icon">✕</span>
                                            <span>At least 1 uppercase (A-Z)</span>
                                        </div>
                                        <div class="req-item" id="compReqLower">
                                            <span class="req-icon">✕</span>
                                            <span>At least 1 lowercase (a-z)</span>
                                        </div>
                                        <div class="req-item" id="compReqNum">
                                            <span class="req-icon">✕</span>
                                            <span>At least 1 number (0-9)</span>
                                        </div>
                                    </div>
                                    <span class="field-error" id="new_password-error" role="alert"><?= $escape($fieldErrors['new_password'] ?? '') ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password *</label>
                                    <div class="input-with-icon password-input-wrap">
                                        <span class="material-symbols-outlined">check_circle</span>
                                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" aria-describedby="confirm_password-error" aria-invalid="<?= isset($fieldErrors['confirm_password']) ? 'true' : 'false' ?>" placeholder="Repeat new password">
                                        <button class="password-toggle" type="button" data-password-toggle="confirm_password" aria-label="Show password confirmation" aria-pressed="false">
                                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                        </button>
                                    </div>
                                    <span class="field-error" id="confirm_password-error" role="alert"><?= $escape($fieldErrors['confirm_password'] ?? '') ?></span>
                                </div>
                            </div>

                            <div id="companyPassMatchMsg" style="font-size:12.5px; margin-bottom:14px; display:none;"></div>

                            <div class="form-actions-row">
                                <button type="submit" class="btn-save-profile btn-save-password">
                                    <span class="material-symbols-outlined">key</span>
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

        </div>

    </div>

</main>

<div class="profile-confirm-backdrop" id="companyPhotoConfirm" hidden>
    <section class="profile-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="companyPhotoConfirmTitle">
        <h2 id="companyPhotoConfirmTitle">Remove profile photo?</h2>
        <p>Your current company profile photo will be removed.</p>
        <div class="profile-confirm-actions">
            <button type="button" class="profile-confirm-cancel" id="companyPhotoConfirmCancel">Cancel</button>
            <button type="button" class="profile-confirm-remove" id="companyPhotoConfirmRemove">Remove photo</button>
        </div>
    </section>
</div>

<script src="../../Assets/JS/Company/profile.js?v=<?= time() ?>" defer></script>

<?php include "../../Includes/actor_layout/actor_footer.php"; ?>
