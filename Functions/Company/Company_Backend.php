<?php
require_once __DIR__ . "/../../Config/db.php";

class CompanyDB
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    private function runQuery($sql, $types = "", ...$params)
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt) {
            if ($types && !empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            return $stmt->get_result();
        }
        return false;
    }

    private function runAction($sql, $types, ...$params)
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            return $stmt->execute();
        }
        return false;
    }

    private function companyAccountExists($email)
    {
        $account = $this->runQuery("SELECT Email FROM user WHERE Email = ? AND role = 'company' LIMIT 1", "s", $email);
        return $account && $account->num_rows > 0;
    }

    /**
     * Fetch full company profile details joined with user account
     */
    public function getCompanyProfile($email)
    {
        $sql = "
            SELECT 
                c.Email AS email,
                c.Name AS company_name,
                c.companytype AS company_type,
                c.contactPersonName AS contact_person,
                c.contactNumber AS contact_number,
                c.website AS website,
                c.location AS location,
                c.Status AS company_status,
                c.profile_img AS profile_image,
                u.role AS role,
                u.status AS user_status,
                u.created_at AS created_at
            FROM company c
            JOIN user u ON c.Email = u.Email AND u.role = 'company'
            WHERE c.Email = ?
            LIMIT 1
        ";
        $res = $this->runQuery($sql, "s", $email);
        if ($res && $res->num_rows > 0) {
            return $res->fetch_assoc();
        }

        // Keep the signed-in account usable when its company row has not been created yet.
        $userQuery = $this->runQuery("SELECT Email AS email, role, status, created_at FROM user WHERE Email = ? AND role = 'company'", "s", $email);
        if ($userQuery && $userQuery->num_rows > 0) {
            $u = $userQuery->fetch_assoc();
            return [
                'email' => $u['email'],
                'company_name' => '',
                'company_type' => '',
                'contact_person' => '',
                'contact_number' => '',
                'website' => '',
                'location' => '',
                'company_status' => '',
                'profile_image' => '',
                'role' => $u['role'] ?? 'company',
                'user_status' => $u['status'] ?? 'Active',
                'created_at' => $u['created_at'] ?? null,
            ];
        }

        return null;
    }

    /**
     * Update Company Profile Information
     */
    public function updateCompanyProfile($email, $companyName, $companyType, $contactPerson, $contactNumber, $website, $location, $profileImg = null)
    {
        if (!$this->companyAccountExists($email)) {
            return false;
        }

        $companyName   = trim($companyName);
        $companyType   = trim($companyType);
        $contactPerson = trim($contactPerson);
        $contactNumber = trim($contactNumber);
        $website       = trim($website);
        $location      = trim($location);

        // Check if row already exists in company table
        $chk = $this->runQuery("SELECT Email FROM company WHERE Email = ?", "s", $email);
        if (!$chk || $chk->num_rows === 0) {
            $img = $profileImg !== null ? $profileImg : '';
            $insertSql = "INSERT INTO company (Email, Name, companytype, contactPersonName, contactNumber, website, location, profile_img) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            return $this->runAction($insertSql, "ssssssss", $email, $companyName, $companyType, $contactPerson, $contactNumber, $website, $location, $img);
        }

        if ($profileImg !== null) {
            $updateSql = "UPDATE company SET Name = ?, companytype = ?, contactPersonName = ?, contactNumber = ?, website = ?, location = ?, profile_img = ? WHERE Email = ?";
            return $this->runAction($updateSql, "ssssssss", $companyName, $companyType, $contactPerson, $contactNumber, $website, $location, $profileImg, $email);
        } else {
            $updateSql = "UPDATE company SET Name = ?, companytype = ?, contactPersonName = ?, contactNumber = ?, website = ?, location = ? WHERE Email = ?";
            return $this->runAction($updateSql, "sssssss", $companyName, $companyType, $contactPerson, $contactNumber, $website, $location, $email);
        }
    }

    /**
     * Update only the company profile image
     */
    public function updateCompanyProfileImage($email, $fileName)
    {
        if (!$this->companyAccountExists($email)) {
            return false;
        }
        $current = $this->getCompanyProfile($email);
        $companyRow = $this->runQuery("SELECT Email FROM company WHERE Email = ? LIMIT 1", "s", $email);
        if (!$companyRow || $companyRow->num_rows === 0) {
            return false;
        }
        $sql = "UPDATE company SET profile_img = ? WHERE Email = ?";
        $updated = $this->runAction($sql, "ss", $fileName, $email);
        if ($updated && $current && !empty($current['profile_image'])) {
            $this->deleteStoredCompanyImage($current['profile_image']);
        }
        return $updated;
    }

    /**
     * Remove company profile image
     */
    public function removeCompanyProfileImage($email)
    {
        if (!$this->companyAccountExists($email)) {
            return false;
        }
        $current = $this->getCompanyProfile($email);
        $companyRow = $this->runQuery("SELECT Email FROM company WHERE Email = ? LIMIT 1", "s", $email);
        if (!$companyRow || $companyRow->num_rows === 0) {
            return false;
        }
        $sql = "UPDATE company SET profile_img = '' WHERE Email = ?";
        $removed = $this->runAction($sql, "s", $email);
        if ($removed && $current && !empty($current['profile_image'])) {
            $this->deleteStoredCompanyImage($current['profile_image']);
        }
        return $removed;
    }

    private function deleteStoredCompanyImage($fileName)
    {
        $fileName = (string) $fileName;
        if ($fileName === '' || basename($fileName) !== $fileName
            || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|webp)\z/i', $fileName)) {
            return;
        }

        $references = $this->runQuery("SELECT Email FROM company WHERE profile_img = ? LIMIT 1", "s", $fileName);
        if (!$references) {
            error_log('Unable to verify company profile image ownership before cleanup.');
            return;
        }
        if ($references->num_rows > 0) {
            return;
        }

        $directory = realpath(__DIR__ . '/../../Assets/Images/Company');
        $path = $directory === false ? false : realpath($directory . DIRECTORY_SEPARATOR . $fileName);
        if ($path !== false && dirname($path) === $directory && is_file($path) && !unlink($path)) {
            error_log('Unable to remove the previous company profile image.');
        }
    }

    /**
     * Change Company Account Password
     */
    public function changeCompanyPassword($email, $currentPassword, $newPassword)
    {
        $currHash = sha1($currentPassword);
        $newHash  = sha1($newPassword);

        $account = $this->runQuery("SELECT password FROM user WHERE Email = ? AND role = 'company' LIMIT 1", "s", $email);
        if (!$account) {
            return ['success' => false, 'message' => 'Unable to verify your password right now. Please try again.'];
        }
        $accountRow = $account->fetch_assoc();
        if (!$accountRow || !hash_equals((string) $accountRow['password'], $currHash)) {
            return ['success' => false, 'message' => 'Current password does not match our records.'];
        }

        $updated = $this->runAction("UPDATE user SET password = ? WHERE Email = ? AND role = 'company'", "ss", $newHash, $email);
        if ($updated) {
            return ['success' => true, 'message' => 'Your password has been changed successfully.'];
        }
        return ['success' => false, 'message' => 'Database error while updating password.'];
    }
}

$companyDB = new CompanyDB($conn);
?>
