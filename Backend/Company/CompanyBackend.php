<?php
require_once __DIR__ . '/CompanyRecruitmentCommunications.php';

class CompanyManager
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public static function isValidInterviewTimeRange($value)
    {
        $pattern = '/^(0?[1-9]|1[0-2]):([0-5][0-9])\s?(AM|PM)(?:\s*-\s*(0?[1-9]|1[0-2]):([0-5][0-9])\s?(AM|PM))?$/i';
        if (!preg_match($pattern, trim((string) $value), $matches)) return false;
        if (!isset($matches[4]) || $matches[4] === '') return true;

        $toMinutes = function ($hour, $minute, $period) {
            $hour = ((int) $hour) % 12;
            if (strtoupper($period) === 'PM') $hour += 12;
            return $hour * 60 + (int) $minute;
        };
        $startMinutes = $toMinutes($matches[1], $matches[2], $matches[3]);
        $endMinutes = $toMinutes($matches[4], $matches[5], $matches[6]);
        return $endMinutes > $startMinutes;
    }

    private function columnExists($tableName, $columnName)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ss', $tableName, $columnName);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result && $result->num_rows > 0;
    }

    private function tableExists($tableName)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
             LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('s', $tableName);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result && $result->num_rows > 0;
    }

    private function getStudentCommunicationProfile($email)
    {
        $profile = ['student_name' => '', 'student_phone' => ''];
        if ($this->tableExists('student')) {
            $phoneColumn = $this->phoneColumnForTable('student');
            $phoneSelect = $phoneColumn !== '' ? '`' . $phoneColumn . '`' : "''";
            $stmt = $this->conn->prepare("SELECT Name, {$phoneSelect} AS phone FROM student WHERE Email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $email);
                if ($stmt->execute()) {
                    $row = $stmt->get_result()->fetch_assoc();
                    if ($row) {
                        $profile['student_name'] = trim((string) ($row['Name'] ?? ''));
                        $profile['student_phone'] = trim((string) ($row['phone'] ?? ''));
                    }
                } else {
                    error_log('Unable to retrieve the student communication profile.');
                }
                $stmt->close();
            } else {
                error_log('Unable to prepare the student communication profile lookup.');
            }
        }

        if ($profile['student_phone'] === '') {
            $profile['student_phone'] = $this->phoneFromTable('user', $email);
        }
        return $profile;
    }

    private function phoneColumnForTable($tableName)
    {
        if (!in_array($tableName, ['student', 'user'], true)) return '';
        $columns = "'phone_number','phone','mobile_number','mobile','contact_number','contactNumber'";
        $stmt = $this->conn->prepare(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND COLUMN_NAME IN ({$columns})"
        );
        if (!$stmt) {
            error_log('Unable to inspect student phone fields.');
            return '';
        }
        $stmt->bind_param('s', $tableName);
        if (!$stmt->execute()) {
            $stmt->close();
            error_log('Unable to inspect student phone fields.');
            return '';
        }
        $available = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        foreach (['phone_number', 'phone', 'mobile_number', 'mobile', 'contact_number', 'contactNumber'] as $candidate) {
            foreach ($available as $column) {
                if ($column['COLUMN_NAME'] === $candidate) return $candidate;
            }
        }
        return '';
    }

    private function phoneFromTable($tableName, $email)
    {
        if (!$this->tableExists($tableName)) return '';
        $phoneColumn = $this->phoneColumnForTable($tableName);
        if ($phoneColumn === '') return '';
        $stmt = $this->conn->prepare("SELECT `{$phoneColumn}` AS phone FROM `{$tableName}` WHERE Email = ? LIMIT 1");
        if (!$stmt) return '';
        $stmt->bind_param('s', $email);
        if (!$stmt->execute()) {
            $stmt->close();
            error_log('Unable to retrieve the student phone number.');
            return '';
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return trim((string) ($row['phone'] ?? ''));
    }

    private function sendRecruitmentCommunication($event, array $context)
    {
        try {
            $studentEmail = trim((string) ($context['student_email'] ?? ''));
            $profile = $this->getStudentCommunicationProfile($studentEmail);
            if (trim((string) ($context['student_name'] ?? '')) === '') {
                $context['student_name'] = $profile['student_name'];
            }
            $context['student_phone'] = $profile['student_phone'];
            (new CompanyRecruitmentCommunications())->send($event, $context);
        } catch (Throwable $exception) {
            error_log('Recruitment communication dispatch failed: ' . $exception->getMessage());
        }
    }

    private function internshipUsesNormalizedSchema()
    {
        return $this->columnExists('internships', 'company_email')
            && $this->columnExists('internships', 'industry_id');
    }

    private function resolveCompanyEmailByName($companyName)
    {
        $companyName = trim((string) $companyName);
        if ($companyName === '') {
            return null;
        }

        $stmt = $this->conn->prepare(
            "SELECT Email
             FROM company
             WHERE TRIM(Name) = TRIM(?)
             LIMIT 1"
        );
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $companyName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['Email'] ?? null;
    }

    private function upsertIndustryId($industryName)
    {
        $industryName = trim((string) $industryName);
        if ($industryName === '') {
            return null;
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO internship_industries (industry_name)
             VALUES (?)
             ON DUPLICATE KEY UPDATE industry_name = VALUES(industry_name)"
        );
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $industryName);
        $stmt->execute();

        $lookup = $this->conn->prepare(
            "SELECT industry_id
             FROM internship_industries
             WHERE TRIM(industry_name) = TRIM(?)
             LIMIT 1"
        );
        if (!$lookup) {
            return null;
        }

        $lookup->bind_param('s', $industryName);
        $lookup->execute();
        $row = $lookup->get_result()->fetch_assoc();
        return $row['industry_id'] ?? null;
    }

    private function parseDurationParts($duration)
    {
        $duration = trim((string) $duration);
        if ($duration === '') {
            return [null, null];
        }

        if (preg_match('/^(\d+)\s*(day|days|week|weeks|month|months|year|years)$/i', $duration, $matches)) {
            $value = (int) $matches[1];
            $unit = strtolower($matches[2]);
            return [$value, rtrim($unit, 's')];
        }

        if (preg_match('/^(\d+)$/', $duration, $matches)) {
            return [(int) $matches[1], null];
        }

        $parts = preg_split('/\s+/', $duration, 2);
        $value = isset($parts[0]) && preg_match('/^\d+$/', $parts[0]) ? (int) $parts[0] : null;
        $unit = isset($parts[1]) ? preg_replace('/[^a-z]/i', '', strtolower($parts[1])) : null;
        $unit = $unit !== null && $unit !== '' ? rtrim($unit, 's') : null;
        return [$value, $unit];
    }

    private function parseDeadlineDate($deadline)
    {
        $deadline = trim((string) $deadline);
        if ($deadline === '') {
            return null;
        }

        $timestamp = strtotime($deadline);
        if ($timestamp === false) {
            return null;
        }

        return date('Y-m-d', $timestamp);
    }

    private function persistInternshipTechTags($internshipId, $techTags)
    {
        if (!$this->tableExists('internship_tech_tag_map')) {
            return;
        }

        $tags = [];
        foreach (explode(',', (string) $techTags) as $tag) {
            $tag = trim(preg_replace('/\s+/', ' ', (string) $tag));
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }

        $tags = array_values(array_unique($tags));
        if ($internshipId <= 0 || $tags === []) {
            return;
        }

        $this->conn->query("DELETE FROM internship_tech_tag_map WHERE internship_id = " . (int) $internshipId);

        foreach ($tags as $tag) {
            $tagInsert = $this->conn->prepare(
                "INSERT INTO internship_tech_tags (tag_name) VALUES (?)
                 ON DUPLICATE KEY UPDATE tag_name = VALUES(tag_name)"
            );
            if (!$tagInsert) {
                continue;
            }
            $tagInsert->bind_param('s', $tag);
            $tagInsert->execute();

            $tagLookup = $this->conn->prepare(
                "SELECT tag_id
                 FROM internship_tech_tags
                 WHERE TRIM(tag_name) = TRIM(?)
                 LIMIT 1"
            );
            if (!$tagLookup) {
                continue;
            }
            $tagLookup->bind_param('s', $tag);
            $tagLookup->execute();
            $tagRow = $tagLookup->get_result()->fetch_assoc();
            if (!$tagRow || !isset($tagRow['tag_id'])) {
                continue;
            }

            $mapStmt = $this->conn->prepare(
                "INSERT IGNORE INTO internship_tech_tag_map (internship_id, tag_id)
                 VALUES (?, ?)"
            );
            if ($mapStmt) {
                $mapStmt->bind_param('ii', $internshipId, $tagRow['tag_id']);
                $mapStmt->execute();
            }
        }
    }

    private function buildInternshipCompanyCondition($tableAlias = 'i', $companyTableAlias = 'c')
    {
        if ($this->internshipUsesNormalizedSchema()) {
            return "TRIM(COALESCE({$companyTableAlias}.Name, '')) = TRIM(?)";
        }

        return "TRIM({$tableAlias}.company) = TRIM(?)";
    }

    private function buildInternshipCompanyJoin($tableAlias = 'i', $companyTableAlias = 'c')
    {
        if ($this->internshipUsesNormalizedSchema()) {
            return "LEFT JOIN company {$companyTableAlias} ON {$companyTableAlias}.Email = {$tableAlias}.company_email";
        }

        return '';
    }

    private function buildInternshipIndustryJoin($tableAlias = 'i', $industryTableAlias = 'ii')
    {
        if ($this->internshipUsesNormalizedSchema()) {
            return "LEFT JOIN internship_industries {$industryTableAlias} ON {$industryTableAlias}.industry_id = {$tableAlias}.industry_id";
        }

        return '';
    }
    /* =====================================================
       COMPANY PROFILE
    ===================================================== */
    public function getCompany($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT
                Email,
                Name,
                companytype,
                contactPersonName,
                contactNumber,
                website,
                location,
                Status
             FROM company
             WHERE TRIM(Email) = TRIM(?)
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function updateCompany(
        $email,
        $currentName,
        $name,
        $industry,
        $contactPerson,
        $contactNumber,
        $website,
        $location
    ) {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "UPDATE company
                 SET
                    Name = ?,
                    companytype = ?,
                    contactPersonName = ?,
                    contactNumber = ?,
                    website = ?,
                    location = ?
                 WHERE TRIM(Email) = TRIM(?)"
            );

            $stmt->bind_param(
                "sssssss",
                $name,
                $industry,
                $contactPerson,
                $contactNumber,
                $website,
                $location,
                $email
            );

            $stmt->execute();

            if (
                $stmt->affected_rows < 1
                && trim($currentName) !== trim($name)
            ) {
                throw new Exception('Company profile could not be updated.');
            }

            if (trim($currentName) !== trim($name) && !$this->internshipUsesNormalizedSchema()) {
                $internshipStmt = $this->conn->prepare(
                    "UPDATE internships
                     SET company = ?
                     WHERE TRIM(company) = TRIM(?)"
                );

                $internshipStmt->bind_param(
                    "ss",
                    $name,
                    $currentName
                );

                $internshipStmt->execute();
            }

            $this->conn->commit();
            return true;

        } catch (Exception $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }

    /* =====================================================
       COMPANY DASHBOARD
    ===================================================== */

    public function getDashboardCompanyProfile($companyEmail)
    {
        $stmt = $this->conn->prepare('SELECT Email, Name, companytype, contactPersonName, contactNumber, website, location, Status, profile_img FROM company WHERE TRIM(Email) = TRIM(?) LIMIT 1');
        if (!$stmt) throw new RuntimeException('Could not prepare company dashboard profile query.');
        $companyEmail = trim((string) $companyEmail);
        $stmt->bind_param('s', $companyEmail);
        if (!$stmt->execute()) throw new RuntimeException('Could not load company dashboard profile.');
        $profile = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $profile;
    }

    public function getDashboardCounts($companyEmail, $companyName = '')
    {
        $normalized = $this->columnExists('internships', 'company_email');
        $hasInternshipStatus = $this->columnExists('internships', 'status');
        $deadlineColumn = $this->columnExists('internships', 'deadline_date') ? 'deadline_date' : ($this->columnExists('internships', 'deadline') ? 'deadline' : '');
        $hasInterviewTable = $this->tableExists('internship_interviews');
        $hasHireDate = $hasInterviewTable && $this->columnExists('internship_interviews', 'hire_start_date');
        $ownerJoin = $normalized ? '' : ' INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company) ';
        $ownerWhere = $normalized ? 'TRIM(i.company_email) = TRIM(?)' : 'TRIM(c.Email) = TRIM(?)';
        $ownerValue = $normalized ? trim((string) $companyEmail) : trim((string) $companyName);
        $statusExpr = $hasInternshipStatus ? "LOWER(TRIM(COALESCE(i.status, '')))" : "''";
        $moderation = $this->internshipModerationQueryParts();
        $moderationStatusExpr = "LOWER(TRIM({$moderation['moderation_status']}))";
        if ($deadlineColumn === '') {
            $deadlineActive = '0 = 1';
            $deadlineNotExpired = '1 = 1';
        } elseif ($deadlineColumn === 'deadline_date') {
            $deadlineActive = 'i.deadline_date IS NOT NULL AND i.deadline_date >= ?';
            $deadlineNotExpired = '(i.deadline_date IS NULL OR i.deadline_date >= ?)';
        } else {
            $parsedDeadline = "STR_TO_DATE(i.deadline, '%b %e, %Y')";
            $deadlineActive = "{$parsedDeadline} IS NOT NULL AND {$parsedDeadline} >= ?";
            $deadlineNotExpired = "({$parsedDeadline} IS NULL OR {$parsedDeadline} >= ?)";
        }
        $effectiveActive = "CASE
            WHEN {$moderationStatusExpr} IN ('suspended', 'terminated') THEN 0
            WHEN {$moderationStatusExpr} = 'active' AND {$statusExpr} IN ('suspended', 'terminated') THEN ({$deadlineNotExpired})
            WHEN {$statusExpr} = 'active' THEN ({$deadlineNotExpired})
            WHEN {$statusExpr} IN ('closed', 'suspended', 'terminated') THEN 0
            ELSE ({$deadlineActive})
        END";
        $interviewId = $hasInterviewTable ? 'iv.interview_id' : 'NULL';
        $hireExpr = $hasHireDate ? "(iv.hire_start_date IS NOT NULL AND CAST(iv.hire_start_date AS CHAR) NOT IN ('', '0000-00-00'))" : '0 = 1';
        $appStatus = "LOWER(TRIM(COALESCE(ia.status, '')))";
        $disqualifiedCondition = "{$appStatus} IN ('disqualified', 'rejected')";
        $hiredCondition = "(({$hireExpr} OR {$appStatus} IN ('hired', 'selected')) AND NOT ({$disqualifiedCondition}))";
        $scheduledCondition = $hasInterviewTable
            ? "({$interviewId} IS NOT NULL AND iv.interview_date IS NOT NULL AND CAST(iv.interview_date AS CHAR) <> '0000-00-00' AND TRIM(COALESCE(iv.interview_time, '')) <> '' AND TRIM(COALESCE(iv.interview_type, '')) <> '')"
            : '0 = 1';
        $interviewingCondition = "({$scheduledCondition} AND {$appStatus} IN ('accepted', 'shortlisted', 'interviewing', 'interview scheduled') AND NOT {$hiredCondition} AND NOT {$disqualifiedCondition})";
        $interviewJoin = $hasInterviewTable ? ' LEFT JOIN internship_interviews iv ON iv.application_id = ia.application_id ' : '';
        $sql = "SELECT COUNT(DISTINCT CASE WHEN {$effectiveActive} THEN i.id END) AS active_internships,
                       COUNT(DISTINCT ia.application_id) AS total_applications,
                       COUNT(DISTINCT CASE WHEN {$interviewingCondition} THEN ia.application_id END) AS interviewing_candidates,
                       COUNT(DISTINCT CASE WHEN {$hiredCondition} THEN ia.application_id END) AS hired_candidates
                FROM internships i {$ownerJoin} {$moderation['join']}
                LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                {$interviewJoin}
                WHERE {$ownerWhere}";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Could not prepare company dashboard counts query.');
        $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
        $ownerValue = $normalized ? trim((string) $companyEmail) : trim((string) $companyName);
        if ($deadlineColumn === '') $stmt->bind_param('s', $ownerValue);
        else $stmt->bind_param('ssss', $today, $today, $today, $ownerValue);
        if (!$stmt->execute()) throw new RuntimeException('Could not load company dashboard counts.');
        $row = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
        return [
            'active_internships' => (int) ($row['active_internships'] ?? 0),
            'total_applications' => (int) ($row['total_applications'] ?? 0),
            'interviewing_candidates' => (int) ($row['interviewing_candidates'] ?? 0),
            'hired_candidates' => (int) ($row['hired_candidates'] ?? 0),
        ];
    }

    public function getRecentApplications($companyEmail, $companyName = '', $limit = 4)
    {
        $limit = max(1, min(20, (int) $limit));
        $normalized = $this->columnExists('internships', 'company_email');
        $hasInterviewTable = $this->tableExists('internship_interviews');
        $hasHireDate = $hasInterviewTable && $this->columnExists('internship_interviews', 'hire_start_date');
        $interviewOrderColumn = $hasInterviewTable && $this->columnExists('internship_interviews', 'interview_id')
            ? 'iv.interview_id'
            : ($hasInterviewTable && $this->columnExists('internship_interviews', 'created_at') ? 'iv.created_at' : 'ia.application_id');
        $interviewColumns = ['interview_id', 'interview_date', 'interview_time', 'interview_type'];
        $interviewSelects = [];
        foreach ($interviewColumns as $column) {
            $interviewSelects[] = $hasInterviewTable && $this->columnExists('internship_interviews', $column)
                ? "(SELECT iv.{$column} FROM internship_interviews iv WHERE iv.application_id = ia.application_id ORDER BY {$interviewOrderColumn} DESC LIMIT 1) AS {$column}"
                : "NULL AS {$column}";
        }
        $interviewSelects[] = $hasHireDate
            ? "(SELECT iv.hire_start_date FROM internship_interviews iv WHERE iv.application_id = ia.application_id ORDER BY {$interviewOrderColumn} DESC LIMIT 1) AS hire_start_date"
            : 'NULL AS hire_start_date';
        $ownerWhere = $normalized ? 'TRIM(i.company_email) = TRIM(?)' : 'TRIM(i.company) = TRIM(?)';
        $ownerValue = $normalized ? trim((string) $companyEmail) : trim((string) $companyName);
        $sql = "SELECT ia.application_id, ia.status, ia.applied_date, i.title,
                       s.Name AS student_name, s.University, s.profile_image,
                       " . implode(",\n                       ", $interviewSelects) . "
                FROM internship_applications ia
                INNER JOIN internships i ON i.id = ia.internship_id
                INNER JOIN student s ON s.Email = ia.Email
                WHERE {$ownerWhere}
                ORDER BY ia.applied_date DESC, ia.application_id DESC
                LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Could not prepare recent company applications query.');
        $stmt->bind_param('si', $ownerValue, $limit);
        if (!$stmt->execute()) throw new RuntimeException('Could not load recent company applications.');
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function updateCompanyApplicationDecision($applicationId, $companyName, $decision, $details = [], $companyEmail = null)
    {
        $applicationId = (int) $applicationId;
        $decision = ucfirst(strtolower(trim((string) $decision)));
        if ($applicationId < 1 || !in_array($decision, ['Accepted', 'Disqualified'], true)) return false;
        $details = is_array($details) ? $details : [];
        $interviewDate = trim((string) ($details['interview_date'] ?? ''));
        $interviewTime = trim((string) ($details['interview_time'] ?? ''));
        $interviewType = trim((string) ($details['interview_type'] ?? ''));
        $interviewLink = trim((string) ($details['interview_link'] ?? ''));
        $interviewNotes = trim((string) ($details['interview_notes'] ?? ''));
        $reasonType = trim((string) ($details['disqualification_reason'] ?? ''));
        $reasonNotes = trim((string) ($details['disqualification_notes'] ?? ''));

        if ($decision === 'Accepted') {
            $date = DateTime::createFromFormat('!Y-m-d', $interviewDate);
            $dateErrors = DateTime::getLastErrors();
            $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
            if (!$date || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $date->format('Y-m-d') !== $interviewDate
                || $interviewDate < $today->format('Y-m-d') || $interviewDate > $today->modify('+1 year')->format('Y-m-d')) return false;
            if (!preg_match('/^(?:0?[1-9]|1[0-2]):[0-5][0-9]\s?(?:AM|PM)(?:\s*-\s*(?:0?[1-9]|1[0-2]):[0-5][0-9]\s?(?:AM|PM))?$/i', $interviewTime)) return false;
            if (!in_array($interviewType, ['Video Interview (Google Meet / Zoom)', 'In-Person Interview'], true)) return false;
            if (strlen($interviewLink) > 255 || strlen($interviewNotes) > 1000) return false;
            if ($interviewType === 'Video Interview (Google Meet / Zoom)') {
                if ($interviewLink === '' || !preg_match('/^(https?:\/\/)?[A-Za-z0-9][A-Za-z0-9.\-]*\.[A-Za-z]{2,}(\/\S*)?$/', $interviewLink)) return false;
            } elseif (strlen($interviewLink) < 3 || !preg_match('/\p{L}/u', $interviewLink)) {
                return false;
            }
        } else {
            $allowedReasons = ['Technical skills insufficient', 'Qualifications / GPA mismatch', 'Schedule / Availability mismatch', 'Position already filled', 'Interview performance', 'Other'];
            if (!in_array($reasonType, $allowedReasons, true) || strlen($reasonNotes) > 500 || ($reasonType === 'Other' && mb_strlen($reasonNotes) < 5)) return false;
        }

        $normalized = $this->internshipUsesNormalizedSchema();
        $hasInterviewTable = $this->tableExists('internship_interviews');
        $hasHireDate = $hasInterviewTable && $this->columnExists('internship_interviews', 'hire_start_date');
        $hasInterviewUpdatedAt = $hasInterviewTable && $this->columnExists('internship_interviews', 'updated_at');
        $hasDisqualificationReason = $this->columnExists('internship_applications', 'disqualification_reason');
        $hasLegacyInterviewDate = $this->columnExists('internship_applications', 'interview_date');
        $hasLegacyInterviewTime = $this->columnExists('internship_applications', 'interview_time');
        $hasLegacyInterviewType = $this->columnExists('internship_applications', 'interview_type');
        $hasLegacyInterviewLink = $this->columnExists('internship_applications', 'interview_link');
        $hasLegacyInterviewNotes = $this->columnExists('internship_applications', 'interview_notes');
        $companyEmail = trim((string) $companyEmail);
        $ownerValue = $normalized && $companyEmail !== '' ? $companyEmail : trim((string) $companyName);

        try {
            $this->conn->begin_transaction();
            $interviewJoin = $hasInterviewTable ? ' LEFT JOIN internship_interviews iv ON iv.application_id = ia.application_id ' : '';
            $hireSelect = $hasHireDate ? 'iv.hire_start_date' : "''";
            $legacyDateSelect = !$hasInterviewTable && $hasLegacyInterviewDate ? 'ia.interview_date' : "''";
            $legacyTimeSelect = !$hasInterviewTable && $hasLegacyInterviewTime ? 'ia.interview_time' : "''";
            $existingInterviewDateSelect = $hasInterviewTable ? 'iv.interview_date' : "''";
            $existingInterviewTimeSelect = $hasInterviewTable ? 'iv.interview_time' : "''";
            $existingInterviewTypeSelect = $hasInterviewTable ? 'iv.interview_type' : "''";
            $existingInterviewLinkSelect = $hasInterviewTable ? 'iv.interview_link' : "''";
            $ownerWhere = $normalized && $companyEmail !== '' ? 'TRIM(i.company_email) = TRIM(?)' : ($normalized ? "TRIM(COALESCE(c.Name, '')) = TRIM(?)" : 'TRIM(i.company) = TRIM(?)');
            $companyJoin = $normalized
                ? ' LEFT JOIN company c ON c.Email = i.company_email '
                : ' LEFT JOIN company c ON TRIM(c.Name) = TRIM(i.company) ';
            $interviewIdSelect = $hasInterviewTable ? 'iv.interview_id' : 'NULL';
            $disqualificationSelect = $hasDisqualificationReason ? 'ia.disqualification_reason' : 'NULL';
            $companyNameSelect = $normalized ? 'COALESCE(c.Name, i.company_email, ?)' : 'COALESCE(i.company, ?)';
            $sql = "SELECT ia.application_id, ia.Email, ia.status, {$disqualificationSelect} AS disqualification_reason, i.title AS internship_title,
                           s.Name AS student_name,
                           {$companyNameSelect} AS company_name,
                           COALESCE(c.contactNumber, '') AS company_contact_number,
                           {$hireSelect} AS hire_start_date, {$interviewIdSelect} AS interview_id, {$legacyDateSelect} AS legacy_interview_date,
                           {$legacyTimeSelect} AS legacy_interview_time,
                           {$existingInterviewDateSelect} AS existing_interview_date,
                           {$existingInterviewTimeSelect} AS existing_interview_time,
                           {$existingInterviewTypeSelect} AS existing_interview_type,
                           {$existingInterviewLinkSelect} AS existing_interview_link
                    FROM internship_applications ia INNER JOIN internships i ON i.id = ia.internship_id
                    {$companyJoin}{$interviewJoin}
                    INNER JOIN student s ON s.Email = ia.Email
                    WHERE ia.application_id = ? AND {$ownerWhere} LIMIT 1 FOR UPDATE";
            $currentStmt = $this->conn->prepare($sql);
            if (!$currentStmt) throw new RuntimeException('Could not verify application ownership.');
            $fallbackCompanyName = trim((string) $companyName);
            $currentStmt->bind_param('sis', $fallbackCompanyName, $applicationId, $ownerValue);
            if (!$currentStmt->execute()) throw new RuntimeException('Could not load application status.');
            $current = $currentStmt->get_result()->fetch_assoc();
            $currentStmt->close();
            if (!$current) throw new RuntimeException('Application not found for this company.');

            $rawStatus = strtolower(trim((string) ($current['status'] ?? '')));
            $eligibleStatuses = ['pending', 'applied', 'under review', 'under_review', 'shortlisted'];
            $schedulableStatuses = array_merge($eligibleStatuses, ['disqualified', 'rejected']);
            // Scheduled applications are stored as Accepted and may still be disqualified here.
            $disqualifiableStatuses = array_merge($eligibleStatuses, ['accepted', 'interviewing']);
            $hasInterview = !empty($current['interview_id']);
            $hasLegacyInterview = trim((string) ($current['legacy_interview_date'] ?? '')) !== '' || trim((string) ($current['legacy_interview_time'] ?? '')) !== '';
            $allowedCurrentStatuses = $decision === 'Accepted' ? $schedulableStatuses : $disqualifiableStatuses;
            if (!in_array($rawStatus, $allowedCurrentStatuses, true) || !empty($current['hire_start_date']) || (!$hasInterviewTable && $hasLegacyInterview && $decision !== 'Accepted')) {
                throw new RuntimeException('This application must be managed from Interview Management.');
            }

            if ($decision === 'Accepted') {
                if ($hasInterviewTable) {
                    if ($hasInterview) {
                        $existingInterviewId = (int) $current['interview_id'];
                        $updatedAt = $hasInterviewUpdatedAt ? ', updated_at = NOW()' : '';
                        $stmt = $this->conn->prepare("UPDATE internship_interviews SET interview_date = ?, interview_time = ?, interview_type = ?, interview_link = ?, interview_notes = ?{$updatedAt} WHERE interview_id = ? AND application_id = ?");
                        if (!$stmt) throw new RuntimeException('Could not prepare interview rescheduling.');
                        $stmt->bind_param('sssssii', $interviewDate, $interviewTime, $interviewType, $interviewLink, $interviewNotes, $existingInterviewId, $applicationId);
                        if (!$stmt->execute()) throw new RuntimeException('Could not reschedule the existing interview.');
                        $stmt->close();
                    } else {
                        $stmt = $this->conn->prepare('INSERT INTO internship_interviews (application_id, interview_date, interview_time, interview_type, interview_link, interview_notes) VALUES (?, ?, ?, ?, ?, ?)');
                        if (!$stmt) throw new RuntimeException('Could not prepare interview schedule.');
                        $stmt->bind_param('isssss', $applicationId, $interviewDate, $interviewTime, $interviewType, $interviewLink, $interviewNotes);
                        if (!$stmt->execute()) throw new RuntimeException('Could not save interview schedule.');
                        $stmt->close();
                    }
                    $clearReason = $hasDisqualificationReason ? ', disqualification_reason = NULL' : '';
                    $stmt = $this->conn->prepare("UPDATE internship_applications SET status = 'Accepted'{$clearReason} WHERE application_id = ? AND LOWER(TRIM(status)) IN ('pending', 'applied', 'under review', 'under_review', 'shortlisted', 'disqualified', 'rejected')");
                } elseif ($hasLegacyInterviewDate && $hasLegacyInterviewTime && $hasLegacyInterviewType && $hasLegacyInterviewLink && $hasLegacyInterviewNotes) {
                    $legacyClearReason = $hasDisqualificationReason ? ', disqualification_reason = NULL' : '';
                    $stmt = $this->conn->prepare("UPDATE internship_applications SET status = 'Accepted', interview_date = ?, interview_time = ?, interview_type = ?, interview_link = ?, interview_notes = ?{$legacyClearReason} WHERE application_id = ? AND LOWER(TRIM(status)) IN ('pending', 'applied', 'under review', 'under_review', 'shortlisted', 'disqualified', 'rejected')");
                    if (!$stmt) throw new RuntimeException('Could not prepare application status update.');
                    $stmt->bind_param('sssssi', $interviewDate, $interviewTime, $interviewType, $interviewLink, $interviewNotes, $applicationId);
                    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Could not update application status.');
                    $stmt->close();
                    $stmt = null;
                } else {
                    throw new RuntimeException('Interview scheduling is not available in this database schema.');
                }
                if (isset($stmt)) {
                    if (!$stmt) throw new RuntimeException('Could not prepare application status update.');
                    $stmt->bind_param('i', $applicationId);
                    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Could not update application status.');
                    $stmt->close();
                }
                $studentEmail = $current['Email'];
                $isReversal = in_array($rawStatus, ['disqualified', 'rejected'], true);
                $previousSchedule = [
                    'interview_date' => $current['existing_interview_date'] ?? '',
                    'interview_time' => $current['existing_interview_time'] ?? '',
                    'interview_type' => $current['existing_interview_type'] ?? '',
                    'interview_link' => $current['existing_interview_link'] ?? '',
                ];
                $hasExistingSchedule = $hasInterview && (
                    trim((string) $previousSchedule['interview_date']) !== ''
                    || trim((string) $previousSchedule['interview_time']) !== ''
                    || trim((string) $previousSchedule['interview_type']) !== ''
                    || trim((string) $previousSchedule['interview_link']) !== ''
                );
                $scheduleChanged = $hasExistingSchedule && (
                    trim((string) $previousSchedule['interview_date']) !== $interviewDate
                    || trim((string) $previousSchedule['interview_time']) !== $interviewTime
                    || trim((string) $previousSchedule['interview_type']) !== $interviewType
                    || trim((string) $previousSchedule['interview_link']) !== $interviewLink
                );
                $communicationEvent = $isReversal
                    ? 'decision_reversal'
                    : ($hasExistingSchedule ? ($scheduleChanged ? 'interview_rescheduled' : null) : 'interview_scheduled');
                $locationLabel = $interviewType === 'Video Interview (Google Meet / Zoom)' ? 'Meeting link' : 'Location';
                $locationDetails = $interviewLink !== '' ? $locationLabel . ': ' . $interviewLink : 'Meeting link will be shared later.';
                if ($isReversal) {
                    $title = 'Application Update: ' . $current['internship_title'];
                    $message = 'Dear ' . $current['student_name'] . ', a previous decision for your application to ' . $current['internship_title'] . ' has been corrected. Your application is back under review and an interview has been scheduled for ' . $interviewDate . ' at ' . $interviewTime . '. Method: ' . $interviewType . '. ' . $locationDetails;
                } elseif ($scheduleChanged) {
                    $title = 'Interview Rescheduled: ' . $current['internship_title'];
                    $message = 'Dear ' . $current['student_name'] . ', your interview for ' . $current['internship_title'] . ' has been rescheduled to ' . $interviewDate . ' at ' . $interviewTime . '. Method: ' . $interviewType . '. ' . $locationDetails;
                } else {
                    $title = 'Interview Scheduled: ' . $current['internship_title'];
                    $message = 'Dear ' . $current['student_name'] . ', your application for ' . $current['internship_title'] . ' at ' . $current['company_name'] . ' has been accepted for an interview. Interview date: ' . $interviewDate . ' at ' . $interviewTime . '. Method: ' . $interviewType . '. ' . $locationDetails;
                }
                $communicationContext = [
                    'student_email' => $studentEmail,
                    'company_name' => $current['company_name'],
                    'company_contact_number' => $current['company_contact_number'] ?? '',
                    'internship_title' => $current['internship_title'],
                    'interview_date' => $interviewDate,
                    'interview_time' => $interviewTime,
                    'interview_type' => $interviewType,
                    'interview_link' => $interviewLink,
                ];
                if ($isReversal) {
                    $communicationContext['previous_decision'] = 'Disqualified';
                    $communicationContext['current_decision'] = 'Interview scheduled';
                    if ($scheduleChanged) $communicationContext['previous_schedule'] = $previousSchedule;
                } elseif ($scheduleChanged) {
                    $communicationContext['previous_schedule'] = $previousSchedule;
                }
            } else {
                $reason = $reasonType . ($reasonNotes !== '' ? ' - ' . $reasonNotes : '');
                $decisionSql = $hasDisqualificationReason
                    ? "UPDATE internship_applications SET status = 'Disqualified', disqualification_reason = ? WHERE application_id = ? AND LOWER(TRIM(status)) IN ('pending', 'applied', 'under review', 'under_review', 'shortlisted', 'accepted', 'interviewing')"
                    : "UPDATE internship_applications SET status = 'Disqualified' WHERE application_id = ? AND LOWER(TRIM(status)) IN ('pending', 'applied', 'under review', 'under_review', 'shortlisted', 'accepted', 'interviewing')";
                $stmt = $this->conn->prepare($decisionSql);
                if (!$stmt) throw new RuntimeException('Could not prepare application decision.');
                if ($hasDisqualificationReason) $stmt->bind_param('si', $reason, $applicationId);
                else $stmt->bind_param('i', $applicationId);
                if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Could not update application decision.');
                $stmt->close();
                $studentEmail = $current['Email'];
                $communicationEvent = 'disqualified';
                $title = 'Application Update: ' . $current['internship_title'];
                $message = 'Your application for ' . $current['internship_title'] . ' at ' . $current['company_name'] . ' was not selected at this time.';
                $communicationContext = [
                    'student_email' => $studentEmail,
                    'company_name' => $current['company_name'],
                    'internship_title' => $current['internship_title'],
                ];
            }

            if ($communicationEvent !== null) {
                $notify = $this->conn->prepare("INSERT INTO notifications (Email, title, message, type, status, created_at) VALUES (?, ?, ?, 'application', 'Unread', NOW())");
                if (!$notify) throw new RuntimeException('Could not prepare student notification.');
                $notify->bind_param('sss', $studentEmail, $title, $message);
                if (!$notify->execute()) throw new RuntimeException('Could not save student notification.');
                $notify->close();
            }
            $this->conn->commit();
            if ($communicationEvent !== null) {
                $this->sendRecruitmentCommunication($communicationEvent, $communicationContext);
            }
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    public function resetCompanyApplication($applicationId, $companyName, $companyEmail = null)
    {
        $applicationId = (int) $applicationId;
        if ($applicationId < 1) return false;
        $normalized = $this->internshipUsesNormalizedSchema();
        $hasInterviewTable = $this->tableExists('internship_interviews');
        $hasDisqualificationReason = $this->columnExists('internship_applications', 'disqualification_reason');
        $companyEmail = trim((string) $companyEmail);
        $ownerValue = $normalized && $companyEmail !== '' ? $companyEmail : trim((string) $companyName);
        $ownerWhere = $normalized && $companyEmail !== '' ? 'TRIM(i.company_email) = TRIM(?)' : ($normalized ? "TRIM(COALESCE(c.Name, '')) = TRIM(?)" : 'TRIM(i.company) = TRIM(?)');
        $companyJoin = $normalized ? ' LEFT JOIN company c ON c.Email = i.company_email ' : '';
        $interviewJoin = $hasInterviewTable ? ' LEFT JOIN internship_interviews iv ON iv.application_id = ia.application_id ' : '';
        $interviewId = $hasInterviewTable ? 'iv.interview_id' : 'NULL';
        $hireDate = $hasInterviewTable && $this->columnExists('internship_interviews', 'hire_start_date') ? 'iv.hire_start_date' : "''";
        $companyNameSelect = $normalized ? 'COALESCE(c.Name, i.company_email)' : 'i.company';
        $legacyDate = !$hasInterviewTable && $this->columnExists('internship_applications', 'interview_date') ? 'ia.interview_date' : "''";
        $legacyTime = !$hasInterviewTable && $this->columnExists('internship_applications', 'interview_time') ? 'ia.interview_time' : "''";
        try {
            $this->conn->begin_transaction();
            $sql = "SELECT ia.Email, ia.status, i.title AS internship_title, {$companyNameSelect} AS company_name, {$interviewId} AS interview_id,
                           {$hireDate} AS hire_start_date, {$legacyDate} AS legacy_interview_date, {$legacyTime} AS legacy_interview_time
                    FROM internship_applications ia INNER JOIN internships i ON i.id = ia.internship_id
                    {$companyJoin}{$interviewJoin}
                    WHERE ia.application_id = ? AND {$ownerWhere} LIMIT 1 FOR UPDATE";
            $check = $this->conn->prepare($sql);
            if (!$check) throw new RuntimeException('Could not verify the application.');
            $check->bind_param('is', $applicationId, $ownerValue);
            if (!$check->execute()) throw new RuntimeException('Could not load the application.');
            $current = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$current || !in_array(strtolower(trim((string) $current['status'])), ['disqualified', 'rejected'], true)
                || !empty($current['hire_start_date'])) {
                throw new RuntimeException('This decision cannot be reversed from Applications.');
            }
            $clearReason = $hasDisqualificationReason ? ', disqualification_reason = NULL' : '';
            $update = $this->conn->prepare("UPDATE internship_applications SET status = 'Applied'{$clearReason} WHERE application_id = ? AND LOWER(TRIM(status)) IN ('disqualified', 'rejected')");
            if (!$update) throw new RuntimeException('Could not prepare the application reset.');
            $update->bind_param('i', $applicationId);
            if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('Could not reset the application.');
            $update->close();
            if ($hasInterviewTable && !empty($current['interview_id'])) {
                $interviewColumnsToClear = [
                    'interview_date', 'interview_time', 'interview_type', 'interview_link', 'interview_notes',
                    'hire_start_date', 'hire_stipend', 'hire_note', 'disqualification_category', 'disqualification_feedback',
                ];
                $clearAssignments = [];
                foreach ($interviewColumnsToClear as $column) {
                    if ($this->columnExists('internship_interviews', $column)) {
                        $clearAssignments[] = '`' . $column . '` = NULL';
                    }
                }
                if ($clearAssignments) {
                    $interviewId = (int) $current['interview_id'];
                    $clearInterview = $this->conn->prepare(
                        'UPDATE internship_interviews SET ' . implode(', ', $clearAssignments) . ' WHERE interview_id = ?'
                    );
                    if (!$clearInterview) throw new RuntimeException('Could not prepare the interview reset.');
                    $clearInterview->bind_param('i', $interviewId);
                    if (!$clearInterview->execute()) throw new RuntimeException('Could not clear the previous interview details.');
                    $clearInterview->close();
                }
            }
            $title = 'Application Decision Corrected: ' . $current['internship_title'];
            $message = 'A previous decision for your application to ' . $current['internship_title'] . ' has been corrected. Your application is back under review.';
            $studentEmail = (string) $current['Email'];
            $notify = $this->conn->prepare("INSERT INTO notifications (Email, title, message, type, status, created_at) VALUES (?, ?, ?, 'application', 'Unread', NOW())");
            if (!$notify) throw new RuntimeException('Could not prepare the student notification.');
            $notify->bind_param('sss', $studentEmail, $title, $message);
            if (!$notify->execute()) throw new RuntimeException('Could not save the student notification.');
            $notify->close();
            $this->conn->commit();
            $this->sendRecruitmentCommunication('decision_reversal', [
                'student_email' => $studentEmail,
                'company_name' => $current['company_name'],
                'internship_title' => $current['internship_title'],
                'previous_decision' => 'Disqualified',
                'current_decision' => 'Applied',
            ]);
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    public function getRecentInternships($companyEmail, $companyName = '', $limit = 3)
    {
        $limit = max(1, min(12, (int) $limit));
        $normalized = $this->columnExists('internships', 'company_email');
        $statusSelect = $this->columnExists('internships', 'status') ? 'i.status' : "''";
        $deadlineColumn = $this->columnExists('internships', 'deadline_date') ? 'deadline_date' : ($this->columnExists('internships', 'deadline') ? 'deadline' : '');
        $deadlineSelect = $deadlineColumn === '' ? 'NULL' : 'i.' . $deadlineColumn;
        $moderation = $this->internshipModerationQueryParts();
        $ownerJoin = $normalized ? '' : ' INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company) ';
        $ownerWhere = $normalized ? 'TRIM(i.company_email) = TRIM(?)' : 'TRIM(c.Email) = TRIM(?)';
        $ownerValue = $normalized ? trim((string) $companyEmail) : trim((string) $companyName);
        $sql = "SELECT i.id, i.title, i.description, {$deadlineSelect} AS deadline_date, {$statusSelect} AS stored_status,
                       {$moderation['moderation_status']} AS moderation_status,
                       COUNT(DISTINCT ia.application_id) AS applicant_count
                FROM internships i {$ownerJoin} {$moderation['join']}
                LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                WHERE {$ownerWhere}
                GROUP BY i.id, i.title, i.description, {$deadlineSelect}, {$statusSelect}{$moderation['group']}
                ORDER BY i.id DESC LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Could not prepare recent company internships query.');
        $stmt->bind_param('si', $ownerValue, $limit);
        if (!$stmt->execute()) throw new RuntimeException('Could not load recent company internships.');
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getUpcomingDashboardInterviews($companyEmail, $companyName = '', $limit = 4)
    {
        $limit = max(1, min(12, (int) $limit));
        if (!$this->tableExists('internship_interviews')
            || !$this->columnExists('internship_interviews', 'application_id')
            || !$this->columnExists('internship_interviews', 'interview_id')
            || !$this->columnExists('internship_interviews', 'interview_date')
            || !$this->columnExists('internship_interviews', 'interview_time')
            || !$this->columnExists('internship_interviews', 'interview_type')) return [];

        $normalized = $this->columnExists('internships', 'company_email');
        $hasHireDate = $this->columnExists('internship_interviews', 'hire_start_date');
        $hasInterviewStatus = $this->columnExists('internship_interviews', 'status');
        $hireCondition = $hasHireDate ? "(iv.hire_start_date IS NOT NULL AND CAST(iv.hire_start_date AS CHAR) NOT IN ('', '0000-00-00'))" : '0 = 1';
        $interviewCancellationCondition = $hasInterviewStatus
            ? "LOWER(TRIM(COALESCE(iv.status, ''))) NOT IN ('cancelled', 'canceled')"
            : '1 = 1';
        $ownerJoin = $normalized ? '' : ' INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company) ';
        $ownerWhere = $normalized ? 'TRIM(i.company_email) = TRIM(?)' : 'TRIM(c.Email) = TRIM(?)';
        $ownerValue = $normalized ? trim((string) $companyEmail) : trim((string) $companyName);
        $sql = "SELECT iv.interview_id, iv.interview_date, iv.interview_time, iv.interview_type,
                       ia.application_id, ia.Email AS student_email, ia.status AS application_status,
                       s.Name AS student_name, i.title AS internship_title
                FROM internship_interviews iv
                INNER JOIN internship_applications ia ON ia.application_id = iv.application_id
                INNER JOIN internships i ON i.id = ia.internship_id
                {$ownerJoin}
                INNER JOIN student s ON s.Email = ia.Email
                WHERE {$ownerWhere}
                  AND iv.interview_date IS NOT NULL AND CAST(iv.interview_date AS CHAR) <> '0000-00-00' AND iv.interview_date >= ?
                  AND TRIM(COALESCE(iv.interview_time, '')) <> ''
                  AND TRIM(COALESCE(iv.interview_type, '')) <> ''
                  AND {$interviewCancellationCondition}
                  AND LOWER(TRIM(COALESCE(ia.status, ''))) IN ('accepted', 'shortlisted', 'interviewing', 'interview scheduled')
                  AND LOWER(TRIM(COALESCE(ia.status, ''))) NOT IN ('hired', 'selected', 'disqualified', 'rejected', 'cancelled', 'canceled')
                  AND NOT ({$hireCondition})
                ORDER BY iv.interview_date ASC, iv.interview_time ASC, iv.interview_id ASC
                LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Could not prepare upcoming company interviews query.');
        $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
        $stmt->bind_param('ssi', $ownerValue, $today, $limit);
        if (!$stmt->execute()) throw new RuntimeException('Could not load upcoming company interviews.');
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /* =====================================================
       INTERVIEW MANAGEMENT
    ===================================================== */

    public function getCompanyInterviews($companyEmail)
    {
        $companyEmail = trim((string) $companyEmail);
        if ($companyEmail === '') {
            return [];
        }

        $sql = "SELECT
                    iv.*,
                    ia.status AS application_status,
                    ia.Email AS student_email,
                    ia.disqualification_reason AS disqualification_reason,
                    s.Name AS student_name,
                    s.degree AS student_degree,
                    s.University AS student_university,
                    s.profile_image,
                    i.title AS internship_title
                FROM internship_interviews iv
                INNER JOIN internship_applications ia
                    ON iv.application_id = ia.application_id
                INNER JOIN internships i
                    ON ia.internship_id = i.id
                INNER JOIN student s
                    ON ia.Email = s.Email
                WHERE i.company_email = ?
                ORDER BY iv.interview_date ASC,
                         iv.interview_id ASC";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Could not prepare interview query.');
        }
        $stmt->bind_param('s', $companyEmail);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Could not retrieve company interviews.');
        }
        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            throw new RuntimeException('Could not read company interviews.');
        }
        $interviews = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $interviews;
    }

    private function lockCompanyInterview($companyEmail, $interviewId)
    {
        $sql = "SELECT iv.interview_id, iv.application_id, iv.interview_date, iv.interview_time,
                       iv.interview_type, iv.interview_link, iv.interview_notes,
                       iv.hire_start_date, ia.status AS application_status, ia.Email AS student_email,
                       s.Name AS student_name,
                       i.title AS internship_title, COALESCE(c.Name, i.company_email) AS company_name,
                       COALESCE(c.contactNumber, '') AS company_contact_number
                FROM internship_interviews iv
                INNER JOIN internship_applications ia ON ia.application_id = iv.application_id
                INNER JOIN student s ON s.Email = ia.Email
                INNER JOIN internships i ON i.id = ia.internship_id
                LEFT JOIN company c ON c.Email = i.company_email
                WHERE iv.interview_id = ? AND i.company_email = ?
                LIMIT 1 FOR UPDATE";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Could not prepare interview ownership check.');
        $stmt->bind_param('is', $interviewId, $companyEmail);
        if (!$stmt->execute()) throw new RuntimeException('Could not verify interview ownership.');
        $record = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $record;
    }

    private function createInterviewNotification($email, $title, $message)
    {
        $title = function_exists('mb_substr') ? mb_substr($title, 0, 100, 'UTF-8') : substr($title, 0, 100);
        $stmt = $this->conn->prepare("INSERT INTO notifications (Email, title, message, type, status, created_at) VALUES (?, ?, ?, 'application', 'Unread', NOW())");
        if (!$stmt) throw new RuntimeException('Could not prepare student notification.');
        $stmt->bind_param('sss', $email, $title, $message);
        if (!$stmt->execute()) throw new RuntimeException('Could not save student notification.');
        $stmt->close();
    }

    public function rescheduleCompanyInterview($companyEmail, $interviewId, array $details)
    {
        $companyEmail = trim((string) $companyEmail);
        $interviewId = (int) $interviewId;
        if ($companyEmail === '' || $interviewId < 1) return false;
        $requiredFields = ['interview_date', 'interview_time', 'interview_type', 'interview_link', 'interview_notes'];
        foreach ($requiredFields as $field) if (!isset($details[$field])) return false;
        if (!in_array($details['interview_type'], ['Video Interview (Google Meet / Zoom)', 'In-Person Interview', 'Phone Interview'], true)) return false;
        if (strlen($details['interview_link']) < 3 || strlen($details['interview_link']) > 255 || strlen($details['interview_notes']) > 5000) return false;
        $interviewDate = DateTime::createFromFormat('!Y-m-d', $details['interview_date']);
        $dateErrors = DateTime::getLastErrors();
        if (!$interviewDate || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $interviewDate->format('Y-m-d') !== $details['interview_date']) return false;
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
        if ($details['interview_date'] < $today->format('Y-m-d') || $details['interview_date'] > $today->modify('+1 year')->format('Y-m-d')) return false;
        if (!self::isValidInterviewTimeRange($details['interview_time'])) return false;
        if ($details['interview_type'] === 'Video Interview (Google Meet / Zoom)') {
            if (!preg_match('/^(https?:\/\/)?[A-Za-z0-9][A-Za-z0-9.\-]*\.[A-Za-z]{2,}(\/\S*)?$/', $details['interview_link'])) return false;
        } elseif (!preg_match('/\p{L}/u', $details['interview_link'])) {
            return false;
        }

        try {
            $this->conn->begin_transaction();
            $record = $this->lockCompanyInterview($companyEmail, $interviewId);
            if (!$record || !in_array(strtolower(trim($record['application_status'])), ['accepted', 'interviewing'], true) || !empty($record['hire_start_date'])) {
                throw new RuntimeException('Interview is not active for this company.');
            }

            $scheduleFields = ['interview_date', 'interview_time', 'interview_type', 'interview_link'];
            $scheduleChanged = false;
            foreach ($scheduleFields as $field) {
                if (trim((string) ($record[$field] ?? '')) !== trim((string) $details[$field])) {
                    $scheduleChanged = true;
                    break;
                }
            }
            $previousSchedule = [
                'interview_date' => $record['interview_date'] ?? '',
                'interview_time' => $record['interview_time'] ?? '',
                'interview_type' => $record['interview_type'] ?? '',
                'interview_link' => $record['interview_link'] ?? '',
            ];

            $sql = "UPDATE internship_interviews
                    SET interview_date = ?, interview_time = ?, interview_type = ?,
                        interview_link = ?, interview_notes = ?, updated_at = NOW()
                    WHERE interview_id = ?";
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) throw new RuntimeException('Could not prepare interview reschedule.');
            $stmt->bind_param('sssssi', $details['interview_date'], $details['interview_time'], $details['interview_type'], $details['interview_link'], $details['interview_notes'], $interviewId);
            if (!$stmt->execute()) throw new RuntimeException('Could not reschedule interview.');
            $stmt->close();

            if ($scheduleChanged) {
                $locationLabel = $details['interview_type'] === 'Video Interview (Google Meet / Zoom)' ? 'Meeting link' : 'Location';
                $message = 'Dear ' . $record['student_name'] . ', your interview for ' . $record['internship_title'] . ' has been rescheduled to ' . $details['interview_date'] . ' at ' . $details['interview_time'] . '. Method: ' . $details['interview_type'] . '. ' . $locationLabel . ': ' . $details['interview_link'];
                $this->createInterviewNotification($record['student_email'], 'Interview Rescheduled: ' . $record['internship_title'], $message);
            }
            $this->conn->commit();
            if ($scheduleChanged) {
                $this->sendRecruitmentCommunication('interview_rescheduled', [
                    'student_email' => $record['student_email'],
                    'company_name' => $record['company_name'],
                    'company_contact_number' => $record['company_contact_number'] ?? '',
                    'internship_title' => $record['internship_title'],
                    'interview_date' => $details['interview_date'],
                    'interview_time' => $details['interview_time'],
                    'interview_type' => $details['interview_type'],
                    'interview_link' => $details['interview_link'],
                    'previous_schedule' => $previousSchedule,
                ]);
            }
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            if ($exception instanceof RuntimeException && $exception->getMessage() === 'Interview is not active for this company.') return false;
            throw $exception;
        }
    }

    public function decideCompanyInterview($companyEmail, $interviewId, $decision, array $details)
    {
        $companyEmail = trim((string) $companyEmail);
        $interviewId = (int) $interviewId;
        if ($companyEmail === '' || $interviewId < 1 || !in_array($decision, ['Hired', 'Disqualified'], true)) return false;
        if ($decision === 'Hired') {
            if (!isset($details['hire_start_date'], $details['hire_stipend'], $details['hire_note']) || strlen($details['hire_stipend']) > 100 || strlen($details['hire_note']) > 5000) return false;
            $startDate = DateTime::createFromFormat('!Y-m-d', $details['hire_start_date']);
            $dateErrors = DateTime::getLastErrors();
            if (!$startDate || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $startDate->format('Y-m-d') !== $details['hire_start_date']) return false;
            $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
            if ($details['hire_start_date'] < $today->format('Y-m-d')) return false;
        }
        if ($decision === 'Disqualified') {
            $categories = ['Technical skills insufficient', 'Qualifications / GPA mismatch', 'Schedule / Availability mismatch', 'Position already filled', 'Interview performance', 'Not suitable for role requirements', 'Other'];
            if (empty($details['disqualification_category']) || !in_array($details['disqualification_category'], $categories, true) || empty($details['disqualification_feedback']) || strlen($details['disqualification_feedback']) > 2000) return false;
        }

        try {
            $this->conn->begin_transaction();
            $record = $this->lockCompanyInterview($companyEmail, $interviewId);
            $currentStatus = $record ? strtolower(trim($record['application_status'])) : '';
            $isActive = in_array($currentStatus, ['accepted', 'interviewing'], true) && empty($record['hire_start_date']);
            $isTerminal = !empty($record['hire_start_date']) || in_array($currentStatus, ['hired', 'selected', 'disqualified', 'rejected'], true);
            if (!$record || (!$isActive && !$isTerminal)) {
                throw new RuntimeException('Interview is not available for editing by this company.');
            }

            $previousDecision = null;
            if (!empty($record['hire_start_date']) || in_array($currentStatus, ['hired', 'selected'], true)) {
                $previousDecision = 'Hired';
            } elseif (in_array($currentStatus, ['disqualified', 'rejected'], true)) {
                $previousDecision = 'Disqualified';
            }
            $communicationEvent = $previousDecision === $decision
                ? null
                : ($previousDecision !== null ? 'decision_reversal' : strtolower($decision));
            $communicationContext = [
                'student_email' => $record['student_email'],
                'company_name' => $record['company_name'],
                'company_contact_number' => $record['company_contact_number'] ?? '',
                'internship_title' => $record['internship_title'],
                'previous_decision' => $previousDecision,
                'current_decision' => $decision,
            ];

            $applicationId = (int) $record['application_id'];
            if ($decision === 'Hired') {
                if (empty($details['hire_start_date'])) throw new RuntimeException('A proposed start date is required.');
                $statusStmt = $this->conn->prepare("UPDATE internship_applications SET status = 'Accepted', disqualification_reason = NULL WHERE application_id = ? AND LOWER(TRIM(status)) IN ('accepted', 'interviewing', 'hired', 'selected', 'disqualified', 'rejected')");
                if (!$statusStmt) throw new RuntimeException('Could not prepare application status update.');
                $statusStmt->bind_param('i', $applicationId);
                if (!$statusStmt->execute()) throw new RuntimeException('Application status could not be updated.');
                $statusStmt->close();

                $interviewStmt = $this->conn->prepare('UPDATE internship_interviews SET hire_start_date = ?, hire_stipend = ?, hire_note = ?, disqualification_category = NULL, disqualification_feedback = NULL, updated_at = NOW() WHERE interview_id = ?');
                if (!$interviewStmt) throw new RuntimeException('Could not prepare interview offer update.');
                $interviewStmt->bind_param('sssi', $details['hire_start_date'], $details['hire_stipend'], $details['hire_note'], $interviewId);
                if (!$interviewStmt->execute()) throw new RuntimeException('Interview offer could not be saved.');
                $interviewStmt->close();

                $communicationContext['hire_start_date'] = $details['hire_start_date'];
                $communicationContext['hire_stipend'] = $details['hire_stipend'];
                if ($communicationEvent !== null) {
                    $title = $communicationEvent === 'decision_reversal'
                        ? 'Application Decision Corrected: ' . $record['internship_title']
                        : 'Offer: ' . $record['internship_title'];
                    $message = $communicationEvent === 'decision_reversal'
                        ? 'A previous decision for your application to ' . $record['internship_title'] . ' has been corrected. You have been selected. Proposed start date: ' . $details['hire_start_date'] . '.'
                        : 'Congratulations! You have been selected for ' . $record['internship_title'] . '. Proposed start date: ' . $details['hire_start_date'] . '.';
                    $this->createInterviewNotification($record['student_email'], $title, $message);
                }
            } else {
                if (empty($details['disqualification_category']) || empty($details['disqualification_feedback'])) {
                    throw new RuntimeException('Rejection category and feedback are required.');
                }
                $reason = $details['disqualification_category'] . ': ' . $details['disqualification_feedback'];
                $statusStmt = $this->conn->prepare("UPDATE internship_applications SET status = 'Disqualified', disqualification_reason = ? WHERE application_id = ? AND LOWER(TRIM(status)) IN ('accepted', 'interviewing', 'hired', 'selected', 'disqualified', 'rejected')");
                if (!$statusStmt) throw new RuntimeException('Could not prepare application status update.');
                $statusStmt->bind_param('si', $reason, $applicationId);
                if (!$statusStmt->execute()) throw new RuntimeException('Application status could not be updated.');
                $statusStmt->close();

                $interviewStmt = $this->conn->prepare('UPDATE internship_interviews SET hire_start_date = NULL, hire_stipend = NULL, hire_note = NULL, disqualification_category = ?, disqualification_feedback = ?, updated_at = NOW() WHERE interview_id = ?');
                if (!$interviewStmt) throw new RuntimeException('Could not prepare interview rejection update.');
                $interviewStmt->bind_param('ssi', $details['disqualification_category'], $details['disqualification_feedback'], $interviewId);
                if (!$interviewStmt->execute()) throw new RuntimeException('Interview rejection details could not be saved.');
                $interviewStmt->close();

                if ($communicationEvent !== null) {
                    $title = $communicationEvent === 'decision_reversal'
                        ? 'Application Decision Corrected: ' . $record['internship_title']
                        : 'Application Update: ' . $record['internship_title'];
                    $message = $communicationEvent === 'decision_reversal'
                        ? 'A previous decision for your application to ' . $record['internship_title'] . ' has been corrected. The company will not be moving forward with your application.'
                        : 'Your application for ' . $record['internship_title'] . ' was not selected at this time.';
                    $this->createInterviewNotification($record['student_email'], $title, $message);
                }
            }

            $this->conn->commit();
            if ($communicationEvent !== null) {
                $this->sendRecruitmentCommunication($communicationEvent, $communicationContext);
            }
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            if ($exception instanceof RuntimeException && $exception->getMessage() === 'Interview is not available for editing by this company.') return false;
            throw $exception;
        }
    }

    public function reopenCompanyInterview($companyEmail, $interviewId)
    {
        $companyEmail = trim((string) $companyEmail);
        $interviewId = (int) $interviewId;
        if ($companyEmail === '' || $interviewId < 1) return false;

        try {
            $this->conn->begin_transaction();
            $record = $this->lockCompanyInterview($companyEmail, $interviewId);
            $currentStatus = $record ? strtolower(trim($record['application_status'])) : '';
            $isTerminal = !empty($record['hire_start_date']) || in_array($currentStatus, ['hired', 'selected', 'disqualified', 'rejected'], true);
            if (!$record || !$isTerminal) throw new RuntimeException('Interview is not closed for this company.');

            $previousDecision = !empty($record['hire_start_date']) || in_array($currentStatus, ['hired', 'selected'], true)
                ? 'Hired'
                : 'Disqualified';
            $applicationId = (int) $record['application_id'];
            $statusStmt = $this->conn->prepare("UPDATE internship_applications SET status = 'Accepted', disqualification_reason = NULL WHERE application_id = ? AND LOWER(TRIM(status)) IN ('accepted', 'interviewing', 'hired', 'selected', 'disqualified', 'rejected')");
            if (!$statusStmt) throw new RuntimeException('Could not prepare application reopen.');
            $statusStmt->bind_param('i', $applicationId);
            if (!$statusStmt->execute()) throw new RuntimeException('Could not reopen application.');
            $statusStmt->close();

            $interviewStmt = $this->conn->prepare('UPDATE internship_interviews SET hire_start_date = NULL, hire_stipend = NULL, hire_note = NULL, disqualification_category = NULL, disqualification_feedback = NULL, updated_at = NOW() WHERE interview_id = ?');
            if (!$interviewStmt) throw new RuntimeException('Could not prepare interview reopen.');
            $interviewStmt->bind_param('i', $interviewId);
            if (!$interviewStmt->execute()) throw new RuntimeException('Could not reopen interview.');
            $interviewStmt->close();

            $message = 'A previous ' . strtolower($previousDecision) . ' decision for your application to ' . $record['internship_title'] . ' has been corrected. Your interview is active again.';
            $this->createInterviewNotification($record['student_email'], 'Application Decision Corrected: ' . $record['internship_title'], $message);
            $this->conn->commit();
            $this->sendRecruitmentCommunication('decision_reversal', [
                'student_email' => $record['student_email'],
                'company_name' => $record['company_name'],
                'company_contact_number' => $record['company_contact_number'] ?? '',
                'internship_title' => $record['internship_title'],
                'previous_decision' => $previousDecision,
                'current_decision' => 'Interview scheduled',
                'interview_date' => $record['interview_date'],
                'interview_time' => $record['interview_time'],
                'interview_type' => $record['interview_type'],
                'interview_link' => $record['interview_link'],
            ]);
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            if ($exception instanceof RuntimeException && $exception->getMessage() === 'Interview is not closed for this company.') return false;
            throw $exception;
        }
    }

    public function getInterviewQueue($companyName, $limit = 3)
    {
        $limit = max(1, (int) $limit);

        if ($this->internshipUsesNormalizedSchema()) {
            $sql = "SELECT
                        ia.application_id,
                        ia.applied_date,
                        i.title,
                        s.Name AS student_name
                    FROM internship_applications ia
                    INNER JOIN internships i ON i.id = ia.internship_id
                    LEFT JOIN company c ON c.Email = i.company_email
                    INNER JOIN student s ON s.Email = ia.Email
                    WHERE TRIM(COALESCE(c.Name, '')) = TRIM(?)
                      AND LOWER(TRIM(ia.status)) LIKE '%interview%'
                    ORDER BY ia.applied_date ASC, ia.application_id ASC
                    LIMIT {$limit}";
        } else {
            $sql = "SELECT
                        ia.application_id,
                        ia.applied_date,
                        i.title,
                        s.Name AS student_name
                    FROM internship_applications ia
                    INNER JOIN internships i ON i.id = ia.internship_id
                    INNER JOIN student s ON s.Email = ia.Email
                    WHERE TRIM(i.company) = TRIM(?)
                      AND LOWER(TRIM(ia.status)) LIKE '%interview%'
                    ORDER BY ia.applied_date ASC, ia.application_id ASC
                    LIMIT {$limit}";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $companyName);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /* =====================================================
       INTERNSHIP CRUD
    ===================================================== */

    /** Builds optional moderation joins/fields for installations where admin
     * decisions live in internship_moderation_logs and older installs where
     * the same fields still live on internships. */
    private function internshipModerationQueryParts()
    {
        $hasLogTable = $this->tableExists('internship_moderation_logs');
        $hasCompanyStatus = $this->columnExists('internships', 'status');
        $hasCompanyReason = $this->columnExists('internships', 'admin_reason');
        $hasCompanyReactivation = $this->columnExists('internships', 'reactivation_status');
        $hasLogReason = $hasLogTable && $this->columnExists('internship_moderation_logs', 'admin_reason');
        $hasLogReactivation = $hasLogTable && $this->columnExists('internship_moderation_logs', 'reactivation_status');
        $hasLogStatus = $hasLogTable && $this->columnExists('internship_moderation_logs', 'status');
        $hasLogCreated = $hasLogTable && $this->columnExists('internship_moderation_logs', 'created_at');
        $hasLogId = $hasLogTable && $this->columnExists('internship_moderation_logs', 'id');
        $hasLogInternshipId = $hasLogTable && $this->columnExists('internship_moderation_logs', 'internship_id');
        $hasSuspensionRecord = $hasLogTable && $hasLogStatus && $hasLogId && $hasLogInternshipId;
        $moderationGroup = [];
        if ($hasCompanyStatus) $moderationGroup[] = 'i.status';
        if ($hasCompanyReason) $moderationGroup[] = 'i.admin_reason';
        if ($hasCompanyReactivation) $moderationGroup[] = 'i.reactivation_status';
        if ($hasLogStatus) $moderationGroup[] = 'im.status';
        if ($hasLogReason) $moderationGroup[] = 'im.admin_reason';
        if ($hasLogReactivation) $moderationGroup[] = 'im.reactivation_status';
        if ($hasLogCreated) $moderationGroup[] = 'im.created_at';
        if ($hasSuspensionRecord && $hasLogReason) $moderationGroup[] = 'ims.admin_reason';
        if ($hasSuspensionRecord && $hasLogCreated) $moderationGroup[] = 'ims.created_at';

        $join = '';
        if ($hasLogTable) {
            $join = " LEFT JOIN (SELECT internship_id, MAX(id) AS latest_id
                                 FROM internship_moderation_logs GROUP BY internship_id) latest_im
                         ON latest_im.internship_id = i.id
                       LEFT JOIN internship_moderation_logs im ON im.id = latest_im.latest_id ";
            if ($hasSuspensionRecord) {
                $join .= " LEFT JOIN (SELECT internship_id, MAX(id) AS latest_suspension_id
                                       FROM internship_moderation_logs
                                       WHERE LOWER(status) = 'suspended'
                                       GROUP BY internship_id) latest_suspension
                              ON latest_suspension.internship_id = i.id
                            LEFT JOIN internship_moderation_logs ims
                              ON ims.id = latest_suspension.latest_suspension_id ";
            }
        }

        $companyStatus = $hasCompanyStatus ? 'i.status' : "''";
        $moderationStatus = $hasLogStatus ? "COALESCE(im.status, '')" : "''";
        $reasonParts = [];
        if ($hasSuspensionRecord && $hasLogReason) $reasonParts[] = "NULLIF(ims.admin_reason, '')";
        elseif ($hasLogReason) $reasonParts[] = "NULLIF(im.admin_reason, '')";
        if ($hasCompanyReason) $reasonParts[] = 'i.admin_reason';
        $reason = count($reasonParts) ? 'COALESCE(' . implode(', ', $reasonParts) . ", '')" : "''";

        $reactivationParts = [];
        if ($hasLogReactivation) $reactivationParts[] = "NULLIF(im.reactivation_status, '')";
        if ($hasCompanyReactivation) $reactivationParts[] = 'i.reactivation_status';
        $reactivation = count($reactivationParts) ? 'COALESCE(' . implode(', ', $reactivationParts) . ", '')" : "''";
        $suspendedAt = $hasSuspensionRecord && $hasLogCreated ? 'ims.created_at' : 'NULL';

        return [
            'join' => $join,
            'group' => count($moderationGroup) ? ', ' . implode(', ', $moderationGroup) : '',
            'select' => $companyStatus . ' AS status, ' . $companyStatus . ' AS company_status, ' . $moderationStatus . ' AS moderation_status, ' .
                $reason . ' AS admin_reason, ' . $reactivation . ' AS reactivation_status, ' . $suspendedAt . ' AS suspended_at',
            'moderation_status' => $moderationStatus
        ];
    }

    /* =========================
       READ ALL COMPANY INTERNSHIPS
    ========================== */

    public function getCompanyInternships($companyName, $companyEmail = null)
    {
        $moderation = $this->internshipModerationQueryParts();
        $normalized = $this->internshipUsesNormalizedSchema();
        if ($normalized) {
            $ownerWhere = !empty($companyEmail) ? 'TRIM(i.company_email) = TRIM(?)' : "TRIM(COALESCE(c.Name, '')) = TRIM(?)";
            $sql = "SELECT i.id, i.title, c.Name AS company, ii.industry_name AS industry,
                           i.logo_text, i.logo_style, i.description, i.cover_image, i.academic_year,
                           i.experience_level, i.vacancies, i.internship_type, i.work_mode, i.location,
                           i.start_date, i.paid_status, i.stipend, i.responsibilities, i.benefits,
                           i.supporting_document, {$moderation['select']},
                           (SELECT GROUP_CONCAT(DISTINCT t.tag_name ORDER BY t.tag_name SEPARATOR ', ')
                            FROM internship_tech_tag_map tm JOIN internship_tech_tags t ON t.tag_id = tm.tag_id
                            WHERE tm.internship_id = i.id) AS tech_tags,
                           CASE WHEN i.duration_value IS NULL THEN NULL
                                WHEN i.duration_unit IS NULL THEN CAST(i.duration_value AS CHAR)
                                ELSE CONCAT(i.duration_value, ' ', i.duration_unit) END AS duration,
                           DATE_FORMAT(i.deadline_date, '%b %d, %Y') AS deadline,
                           COUNT(ia.application_id) AS applicant_count
                    FROM internships i
                    LEFT JOIN company c ON c.Email = i.company_email
                    LEFT JOIN internship_industries ii ON ii.industry_id = i.industry_id
                    {$moderation['join']}
                    LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                    WHERE {$ownerWhere}
                    GROUP BY i.id, i.title, c.Name, ii.industry_name, i.logo_text, i.logo_style, i.description, i.cover_image,
                             i.academic_year, i.experience_level, i.vacancies, i.internship_type, i.work_mode, i.location,
                             i.start_date, i.paid_status, i.stipend, i.responsibilities, i.benefits, i.supporting_document,
                             i.duration_value, i.duration_unit, i.deadline_date{$moderation['group']}
                    ORDER BY i.id DESC";
        } else {
            $legacyCompanyJoin = !empty($companyEmail) ? 'LEFT JOIN company c ON TRIM(c.Name) = TRIM(i.company)' : '';
            $ownerWhere = !empty($companyEmail) ? 'TRIM(c.Email) = TRIM(?)' : 'TRIM(i.company) = TRIM(?)';
            $sql = "SELECT i.*, {$moderation['select']}, COUNT(ia.application_id) AS applicant_count
                    FROM internships i {$legacyCompanyJoin}
                    {$moderation['join']}
                    LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                    WHERE {$ownerWhere}
                    GROUP BY i.id{$moderation['group']}
                    ORDER BY i.id DESC";
        }

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $owner = !empty($companyEmail) ? $companyEmail : $companyName;
        $stmt->bind_param('s', $owner);
        if (!$stmt->execute()) return [];
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /* =========================
       READ ONE INTERNSHIP
    ========================== */

    public function getInternshipById($id, $companyName = null)
    {
        $id = (int) $id;

        if ($this->internshipUsesNormalizedSchema()) {
            $reactivationSelect = $this->columnExists('internships', 'reactivation_status')
                ? 'i.reactivation_status'
                : ($this->tableExists('internship_moderation_logs') && $this->columnExists('internship_moderation_logs', 'reactivation_status')
                    ? '(SELECT im.reactivation_status FROM internship_moderation_logs im WHERE im.internship_id = i.id ORDER BY im.id DESC LIMIT 1)'
                    : 'NULL');
            if (!empty($companyName)) {
                $sql = "SELECT
                            i.id,
                            i.title,
                            c.Name AS company,
                            ii.industry_name AS industry,
                            i.company_email,
                            i.industry_id,
                            i.description,
                            i.cover_image,
                            i.logo_text,
                            i.logo_style,
                            i.academic_year,
                            i.experience_level,
                            i.vacancies,
                            i.internship_type,
                            i.work_mode,
                            i.location,
                            i.start_date,
                            i.paid_status,
                            i.stipend,
                            i.responsibilities,
                            i.benefits,
                            i.supporting_document,
                            i.status,
                            {$reactivationSelect} AS reactivation_status,
                            (SELECT GROUP_CONCAT(DISTINCT t.tag_name ORDER BY t.tag_name SEPARATOR ', ')
                             FROM internship_tech_tag_map tm
                             JOIN internship_tech_tags t ON t.tag_id = tm.tag_id
                             WHERE tm.internship_id = i.id) AS tech_tags,
                            CASE
                                WHEN i.duration_value IS NULL THEN NULL
                                WHEN i.duration_unit IS NULL THEN CAST(i.duration_value AS CHAR)
                                ELSE CONCAT(i.duration_value, ' ', i.duration_unit)
                            END AS duration,
                            DATE_FORMAT(i.deadline_date, '%b %d, %Y') AS deadline,
                            COUNT(ia.application_id) AS applicant_count
                        FROM internships i
                        LEFT JOIN company c ON c.Email = i.company_email
                        LEFT JOIN internship_industries ii ON ii.industry_id = i.industry_id
                        LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                        WHERE i.id = ?
                          AND TRIM(COALESCE(c.Name, '')) = TRIM(?)
                        GROUP BY i.id
                        LIMIT 1";
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) return false;
                $stmt->bind_param("is", $id, $companyName);
            } else {
                $sql = "SELECT
                            i.id,
                            i.title,
                            c.Name AS company,
                            ii.industry_name AS industry,
                            i.company_email,
                            i.industry_id,
                            i.description,
                            i.cover_image,
                            i.logo_text,
                            i.logo_style,
                            i.academic_year,
                            i.experience_level,
                            i.vacancies,
                            i.internship_type,
                            i.work_mode,
                            i.location,
                            i.start_date,
                            i.paid_status,
                            i.stipend,
                            i.responsibilities,
                            i.benefits,
                            i.supporting_document,
                            i.status,
                            {$reactivationSelect} AS reactivation_status,
                            (SELECT GROUP_CONCAT(DISTINCT t.tag_name ORDER BY t.tag_name SEPARATOR ', ')
                             FROM internship_tech_tag_map tm
                             JOIN internship_tech_tags t ON t.tag_id = tm.tag_id
                             WHERE tm.internship_id = i.id) AS tech_tags,
                            CASE
                                WHEN i.duration_value IS NULL THEN NULL
                                WHEN i.duration_unit IS NULL THEN CAST(i.duration_value AS CHAR)
                                ELSE CONCAT(i.duration_value, ' ', i.duration_unit)
                            END AS duration,
                            DATE_FORMAT(i.deadline_date, '%b %d, %Y') AS deadline,
                            COUNT(ia.application_id) AS applicant_count
                        FROM internships i
                        LEFT JOIN company c ON c.Email = i.company_email
                        LEFT JOIN internship_industries ii ON ii.industry_id = i.industry_id
                        LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                        WHERE i.id = ?
                        GROUP BY i.id
                        LIMIT 1";
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) return false;
                $stmt->bind_param("i", $id);
            }
        } else {
            if (!empty($companyName)) {
                $sql = "SELECT i.*, COUNT(ia.application_id) AS applicant_count
                        FROM internships i
                        LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                        WHERE i.id = ? AND TRIM(i.company) = TRIM(?)
                        GROUP BY i.id
                        LIMIT 1";
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) return false;
                $stmt->bind_param("is", $id, $companyName);
            } else {
                $sql = "SELECT i.*, COUNT(ia.application_id) AS applicant_count
                        FROM internships i
                        LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                        WHERE i.id = ?
                        GROUP BY i.id
                        LIMIT 1";
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) return false;
                $stmt->bind_param("i", $id);
            }
        }
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    /** Company-owned single-record read. Uses the signed-in company email. */
    public function getCompanyInternshipById($id, $companyEmail)
    {
        $id = (int) $id;
        $companyEmail = trim((string) $companyEmail);
        if ($id < 1 || $companyEmail === '') return false;
        $moderation = $this->internshipModerationQueryParts();

        if ($this->internshipUsesNormalizedSchema()) {
            $sql = "SELECT i.*, c.Name AS company, ii.industry_name AS industry,
                           {$moderation['select']},
                           (SELECT GROUP_CONCAT(DISTINCT t.tag_name ORDER BY t.tag_name SEPARATOR ', ')
                            FROM internship_tech_tag_map tm JOIN internship_tech_tags t ON t.tag_id = tm.tag_id
                            WHERE tm.internship_id = i.id) AS tech_tags,
                           CASE WHEN i.duration_value IS NULL THEN NULL
                                WHEN i.duration_unit IS NULL THEN CAST(i.duration_value AS CHAR)
                                ELSE CONCAT(i.duration_value, ' ', i.duration_unit) END AS duration,
                           DATE_FORMAT(i.deadline_date, '%b %d, %Y') AS deadline,
                           COUNT(ia.application_id) AS applicant_count
                    FROM internships i
                    LEFT JOIN company c ON c.Email = i.company_email
                    LEFT JOIN internship_industries ii ON ii.industry_id = i.industry_id
                    {$moderation['join']}
                    LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                    WHERE i.id = ? AND TRIM(i.company_email) = TRIM(?)
                    GROUP BY i.id{$moderation['group']}
                    LIMIT 1";
        } else {
            $sql = "SELECT i.*, {$moderation['select']}, COUNT(ia.application_id) AS applicant_count
                    FROM internships i
                    INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company)
                    {$moderation['join']}
                    LEFT JOIN internship_applications ia ON ia.internship_id = i.id
                    WHERE i.id = ? AND TRIM(c.Email) = TRIM(?)
                    GROUP BY i.id{$moderation['group']}
                    LIMIT 1";
        }
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param('is', $id, $companyEmail);
        if (!$stmt->execute()) return false;
        return $stmt->get_result()->fetch_assoc();
    }

    /* =========================
       CREATE INTERNSHIP
    ========================== */

    public function createInternship(
        $title,
        $companyName,
        $industry,
        $description,
        $coverImage,
        $techTags,
        $academicYear,
        $experienceLevel,
        $vacancies,
        $duration,
        $internshipType,
        $workMode,
        $location,
        $startDate,
        $deadline,
        $paidStatus,
        $stipend,
        $responsibilities,
        $benefits,
        $supportingDocument
    ) {
        $companyEmail = $this->resolveCompanyEmailByName($companyName);
        if ($companyEmail === null && $this->internshipUsesNormalizedSchema()) {
            return false;
        }

        $this->conn->begin_transaction();

        try {
            if ($this->internshipUsesNormalizedSchema()) {
                $industryId = $this->upsertIndustryId($industry);
                [$durationValue, $durationUnit] = $this->parseDurationParts($duration);
                $deadlineDate = $this->parseDeadlineDate($deadline);

                $sql = "INSERT INTO internships (
                            title,
                            company_email,
                            industry_id,
                            description,
                            cover_image,
                            academic_year,
                            experience_level,
                            vacancies,
                            duration_value,
                            duration_unit,
                            internship_type,
                            work_mode,
                            location,
                            start_date,
                            deadline_date,
                            paid_status,
                            stipend,
                            responsibilities,
                            benefits,
                            supporting_document,
                            status
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')";

                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to prepare internship insert.');
                }

                $stmt->bind_param(
                    "ssissssiisssssssdsss",
                    $title,
                    $companyEmail,
                    $industryId,
                    $description,
                    $coverImage,
                    $academicYear,
                    $experienceLevel,
                    $vacancies,
                    $durationValue,
                    $durationUnit,
                    $internshipType,
                    $workMode,
                    $location,
                    $startDate,
                    $deadlineDate,
                    $paidStatus,
                    $stipend,
                    $responsibilities,
                    $benefits,
                    $supportingDocument
                );
                if (!$stmt->execute()) {
                    throw new Exception('Unable to create internship.');
                }

                $internshipId = $this->conn->insert_id;
                $this->persistInternshipTechTags($internshipId, $techTags);
            } else {
                $sql = "INSERT INTO internships (
                            title, company, industry, description, cover_image,
                            tech_tags, academic_year, experience_level, vacancies,
                            duration, internship_type, work_mode, location, start_date,
                            deadline, paid_status, stipend, responsibilities, benefits,
                            supporting_document
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to prepare internship insert.');
                }

                $stmt->bind_param(
                    "ssssssssisssssssdsss",
                    $title,
                    $companyName,
                    $industry,
                    $description,
                    $coverImage,
                    $techTags,
                    $academicYear,
                    $experienceLevel,
                    $vacancies,
                    $duration,
                    $internshipType,
                    $workMode,
                    $location,
                    $startDate,
                    $deadline,
                    $paidStatus,
                    $stipend,
                    $responsibilities,
                    $benefits,
                    $supportingDocument
                );
                if (!$stmt->execute()) {
                    throw new Exception('Unable to create internship.');
                }
            }

            $this->conn->commit();
            return true;
        } catch (Exception $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    public function updateInternship(
        $id,
        $companyName,
        $title,
        $industry,
        $description,
        $coverImage,
        $techTags,
        $academicYear,
        $experienceLevel,
        $vacancies,
        $duration,
        $internshipType,
        $workMode,
        $location,
        $startDate,
        $deadline,
        $paidStatus,
        $stipend,
        $responsibilities,
        $benefits,
        $supportingDocument,
        $ownerEmail = null
    ) {
        $this->conn->begin_transaction();

        try {
            $updateOwnerEmail = trim((string) ($ownerEmail ?: $this->resolveCompanyEmailByName($companyName)));
            $existingInternship = $this->getCompanyInternshipById($id, $updateOwnerEmail);
            $existingStatus = strtolower(trim((string) (($existingInternship['moderation_status'] ?? '') ?: ($existingInternship['status'] ?? ''))));
            $reactivationPending = strtolower(trim((string) ($existingInternship['reactivation_status'] ?? ''))) === 'requested';

            if ($this->internshipUsesNormalizedSchema()) {
                $companyEmail = $updateOwnerEmail;
                if ($companyEmail === '') {
                    throw new Exception('Company not found.');
                }

                $industryId = $this->upsertIndustryId($industry);
                [$durationValue, $durationUnit] = $this->parseDurationParts($duration);
                $deadlineDate = $this->parseDeadlineDate($deadline);

                $sql = "UPDATE internships
                        SET title = ?,
                            industry_id = ?,
                            description = ?,
                            cover_image = ?,
                            academic_year = ?,
                            experience_level = ?,
                            vacancies = ?,
                            duration_value = ?,
                            duration_unit = ?,
                            internship_type = ?,
                            work_mode = ?,
                            location = ?,
                            start_date = ?,
                            deadline_date = ?,
                            paid_status = ?,
                            stipend = ?,
                            responsibilities = ?,
                            benefits = ?,
                            supporting_document = ?
                        WHERE id = ?
                          AND company_email = ?";

                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to prepare internship update.');
                }

                $stmt->bind_param(
                    "sissssiisssssssdsssis",
                    $title,
                    $industryId,
                    $description,
                    $coverImage,
                    $academicYear,
                    $experienceLevel,
                    $vacancies,
                    $durationValue,
                    $durationUnit,
                    $internshipType,
                    $workMode,
                    $location,
                    $startDate,
                    $deadlineDate,
                    $paidStatus,
                    $stipend,
                    $responsibilities,
                    $benefits,
                    $supportingDocument,
                    $id,
                    $companyEmail
                );
                if (!$stmt->execute()) {
                    throw new Exception('Unable to update internship.');
                }

                $this->persistInternshipTechTags((int) $id, $techTags);
            } else {
                $sql = "UPDATE internships
                        SET
                            title = ?,
                            industry = ?,
                            description = ?,
                            cover_image = ?,
                            tech_tags = ?,
                            academic_year = ?,
                            experience_level = ?,
                            vacancies = ?,
                            duration = ?,
                            internship_type = ?,
                            work_mode = ?,
                            location = ?,
                            start_date = ?,
                            deadline = ?,
                            paid_status = ?,
                            stipend = ?,
                            responsibilities = ?,
                            benefits = ?,
                            supporting_document = ?
                        WHERE id = ?
                          AND TRIM(company) = TRIM(?)";

                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to prepare internship update.');
                }

                $stmt->bind_param(
                    "sssssssisssssssdsssis",
                    $title,
                    $industry,
                    $description,
                    $coverImage,
                    $techTags,
                    $academicYear,
                    $experienceLevel,
                    $vacancies,
                    $duration,
                    $internshipType,
                    $workMode,
                    $location,
                    $startDate,
                    $deadline,
                    $paidStatus,
                    $stipend,
                    $responsibilities,
                    $benefits,
                    $supportingDocument,
                    $id,
                    $companyName
                );
                if (!$stmt->execute()) {
                    throw new Exception('Unable to update internship.');
                }
            }

            if ($existingStatus === 'suspended' && !$reactivationPending
                && !$this->markInternshipCorrectionsSaved($id, $companyName, $updateOwnerEmail)) {
                throw new Exception('Unable to save the internship correction state.');
            }

            $this->conn->commit();
            return true;
        } catch (Exception $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    private function markInternshipCorrectionsSaved($id, $companyName, $companyEmail)
    {
        $hasLogTable = $this->tableExists('internship_moderation_logs');
        $hasLogRequest = $hasLogTable && $this->columnExists('internship_moderation_logs', 'reactivation_status');
        $hasCompanyRequest = $this->columnExists('internships', 'reactivation_status');
        if (!$hasLogRequest && !$hasCompanyRequest) return false;

        $isNormalized = $this->internshipUsesNormalizedSchema();
        $requestOwner = $isNormalized ? $companyEmail : $companyName;

        if ($hasLogRequest) {
            if (!$this->columnExists('internship_moderation_logs', 'status')
                || !$this->columnExists('internship_moderation_logs', 'id')
                || !$this->columnExists('internship_moderation_logs', 'internship_id')) {
                return false;
            }

            $ownerCheck = $isNormalized
                ? 'EXISTS (SELECT 1 FROM internships i WHERE i.id = ? AND TRIM(i.company_email) = TRIM(?))'
                : 'EXISTS (SELECT 1 FROM internships i WHERE i.id = ? AND TRIM(i.company) = TRIM(?))';
            $stmt = $this->conn->prepare("UPDATE internship_moderation_logs
                                          SET reactivation_status = 'Corrections Saved'
                                          WHERE id = (
                                              SELECT latest_id FROM (
                                                  SELECT MAX(id) AS latest_id
                                                  FROM internship_moderation_logs
                                                  WHERE internship_id = ? AND LOWER(status) = 'suspended'
                                              ) latest_suspension
                                          )
                                            AND LOWER(status) = 'suspended'
                                            AND LOWER(TRIM(COALESCE(reactivation_status, ''))) <> 'requested'
                                            AND {$ownerCheck}");
            if (!$stmt) return false;
            $stmt->bind_param('iis', $id, $id, $requestOwner);
            if (!$stmt->execute()) return false;
        }

        if ($hasCompanyRequest) {
            $ownerWhere = $isNormalized ? 'company_email = ?' : 'TRIM(company) = TRIM(?)';
            $stmt = $this->conn->prepare("UPDATE internships
                                          SET reactivation_status = 'Corrections Saved'
                                          WHERE id = ?
                                            AND {$ownerWhere}
                                            AND LOWER(TRIM(COALESCE(reactivation_status, ''))) <> 'requested'");
            if (!$stmt) return false;
            $stmt->bind_param('is', $id, $requestOwner);
            if (!$stmt->execute()) return false;
        }

        $saved = $this->getCompanyInternshipById($id, $companyEmail);
        return strtolower(trim((string) ($saved['reactivation_status'] ?? ''))) === 'corrections saved';
    }

    public function deleteInternship(
        $id,
        $companyName,
        $ownerEmail = null
    ) {
        $this->conn->begin_transaction();

        try {
            if ($this->internshipUsesNormalizedSchema()) {
                $companyEmail = trim((string) ($ownerEmail ?: $this->resolveCompanyEmailByName($companyName)));
                $sql = "DELETE FROM internships
                        WHERE id = ?
                          AND company_email = ?
                          AND (
                              LOWER(COALESCE(status, '')) = 'terminated'
                              OR (
                                  LOWER(COALESCE(status, '')) <> 'suspended'
                                  AND NOT EXISTS (
                                      SELECT 1
                                      FROM internship_applications ia
                                      WHERE ia.internship_id = internships.id
                                  )
                              )
                          )";
                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to delete internship.');
                }
                $stmt->bind_param("is", $id, $companyEmail);
                if (!$stmt->execute()) {
                    throw new Exception('Unable to delete internship.');
                }
            } else {
                $sql = "DELETE FROM internships
                        WHERE
                            id = ?
                            AND TRIM(company) = TRIM(?)
                            AND (
                                LOWER(COALESCE(internships.status, '')) = 'terminated'
                                OR (
                                    LOWER(COALESCE(internships.status, '')) <> 'suspended'
                                    AND NOT EXISTS (
                                        SELECT 1
                                        FROM internship_applications ia
                                        WHERE ia.internship_id = internships.id
                                    )
                                )
                            )";

                $stmt = $this->conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Unable to delete internship.');
                }
                $stmt->bind_param("is", $id, $companyName);
                if (!$stmt->execute()) {
                    throw new Exception('Unable to delete internship.');
                }
            }

            $this->conn->commit();
            return true;
        } catch (Exception $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    public function setCompanyInternshipStatus($id, $companyName, $newStatus, $ownerEmail = null)
    {
        $newStatus = ucfirst(strtolower(trim((string) $newStatus)));
        if (!in_array($newStatus, ['Active', 'Closed'], true)) {
            return false;
        }

        $internship = $ownerEmail ? $this->getCompanyInternshipById($id, $ownerEmail) : $this->getInternshipById($id, $companyName);
        $effectiveStatus = strtolower(trim((string) (($internship['moderation_status'] ?? '') ?: ($internship['status'] ?? ''))));
        if (!$internship || in_array($effectiveStatus, ['suspended', 'terminated'], true)) {
            return false;
        }

        $deadlineValue = $internship['deadline_date'] ?? $internship['deadline'] ?? null;
        $deadline = $deadlineValue !== null && $deadlineValue !== '' ? strtotime($deadlineValue) : false;
        if ($newStatus === 'Active' && ($deadline === false || $deadline < strtotime('today'))) {
            return false;
        }
        $currentStatus = ucfirst(strtolower(trim($internship['status'] ?? '')));
        if ($currentStatus === $newStatus) return true;

        if ($this->internshipUsesNormalizedSchema()) {
            $companyEmail = trim((string) ($ownerEmail ?: $this->resolveCompanyEmailByName($companyName)));
            $stmt = $this->conn->prepare("UPDATE internships SET status = ? WHERE id = ? AND company_email = ? AND LOWER(status) IN ('active', 'closed')");
            if (!$stmt) return false;
            $stmt->bind_param("sis", $newStatus, $id, $companyEmail);
        } else {
            $stmt = $this->conn->prepare("UPDATE internships SET status = ? WHERE id = ? AND TRIM(company) = TRIM(?) AND LOWER(status) IN ('active', 'closed')");
            if (!$stmt) return false;
            $stmt->bind_param("sis", $newStatus, $id, $companyName);
        }

        return $stmt->execute() && $stmt->affected_rows === 1;
    }

    public function requestInternshipReactivation($id, $companyName, $ownerEmail = null)
    {
        $id = (int) $id;
        $companyEmail = trim((string) ($ownerEmail ?: $this->resolveCompanyEmailByName($companyName)));
        if ($id < 1 || $companyEmail === '') return false;

        $hasLogTable = $this->tableExists('internship_moderation_logs');
        $hasCompanyStatus = $this->columnExists('internships', 'status');
        $hasCompanyRequest = $this->columnExists('internships', 'reactivation_status');
        $hasLogRequest = $hasLogTable && $this->columnExists('internship_moderation_logs', 'reactivation_status');
        if (!$hasCompanyRequest && !$hasLogRequest) return false;

        $this->conn->begin_transaction();
        try {
            $read = $this->getCompanyInternshipById($id, $companyEmail);
            if (!$read) throw new Exception('Internship not found.');
            $status = strtolower(trim((string) (($read['moderation_status'] ?? '') ?: ($read['status'] ?? ''))));
            $reactivationStatus = strtolower(trim((string) ($read['reactivation_status'] ?? '')));
            if ($status !== 'suspended' || $reactivationStatus !== 'corrections saved') {
                throw new Exception('Reactivation request is unavailable.');
            }

            if ($hasLogRequest) {
                if (!$this->columnExists('internship_moderation_logs', 'status')) throw new Exception('Moderation status is unavailable.');
                $ownerCheck = $this->internshipUsesNormalizedSchema()
                    ? 'EXISTS (SELECT 1 FROM internships i WHERE i.id = ? AND TRIM(i.company_email) = TRIM(?))'
                    : 'EXISTS (SELECT 1 FROM internships i INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company) WHERE i.id = ? AND TRIM(c.Email) = TRIM(?))';
                $stmt = $this->conn->prepare("UPDATE internship_moderation_logs SET reactivation_status = 'Requested' WHERE id = (SELECT latest_id FROM (SELECT MAX(id) AS latest_id FROM internship_moderation_logs WHERE internship_id = ? AND LOWER(status) = 'suspended') latest_row) AND LOWER(status) = 'suspended' AND LOWER(TRIM(COALESCE(reactivation_status, ''))) = 'corrections saved' AND {$ownerCheck}");
                if (!$stmt) throw new Exception('Unable to save reactivation request.');
                $stmt->bind_param('iis', $id, $id, $companyEmail);
                if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new Exception('Reactivation request is unavailable.');
            }
            if ($hasCompanyRequest) {
                $isNormalized = $this->internshipUsesNormalizedSchema();
                $ownerWhere = $isNormalized ? 'company_email = ?' : 'TRIM(company) = TRIM(?)';
                $companyStatusGuard = (!$hasLogRequest && $hasCompanyStatus) ? " AND LOWER(status) = 'suspended'" : '';
                $stmt = $this->conn->prepare("UPDATE internships SET reactivation_status = 'Requested' WHERE id = ? AND {$ownerWhere} AND LOWER(TRIM(COALESCE(reactivation_status, ''))) = 'corrections saved'{$companyStatusGuard}");
                if (!$stmt) throw new Exception('Unable to save reactivation request.');
                $requestOwner = $isNormalized ? $companyEmail : $companyName;
                $stmt->bind_param('is', $id, $requestOwner);
                if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new Exception('Unable to save reactivation request.');
            }
            $this->conn->commit();
            return true;
        } catch (Exception $exception) {
            $this->conn->rollback();
            return false;
        }
    }

    /** Recruitment analytics for the signed-in company. Application metrics
     * use applied_date as the cohort date; hire dates are not inferred. */
    public function getCompanyRecruitmentReport($companyEmail, $period = '30', $customStart = '', $customEnd = '')
    {
        $companyEmail = trim((string) $companyEmail);
        if ($companyEmail === '') {
            throw new RuntimeException('A company account is required to load this report.');
        }

        $timezone = new DateTimeZone('Asia/Colombo');
        $today = new DateTime('today', $timezone);
        $startDate = '';
        $endDate = $today->format('Y-m-d');
        $periodLabel = 'All Time';

        if ($period === '30' || $period === '90') {
            $days = (int) $period;
            $start = clone $today;
            $start->modify('-' . ($days - 1) . ' days');
            $startDate = $start->format('Y-m-d');
            $periodLabel = 'Last ' . $days . ' Days';
        } elseif ($period === 'year') {
            $startDate = $today->format('Y') . '-01-01';
            $periodLabel = 'This Year';
        } elseif ($period === 'custom') {
            $start = DateTime::createFromFormat('!Y-m-d', (string) $customStart, $timezone);
            $end = DateTime::createFromFormat('!Y-m-d', (string) $customEnd, $timezone);
            if (!$start || !$end || $start->format('Y-m-d') !== $customStart || $end->format('Y-m-d') !== $customEnd || $start > $end || $end > $today) {
                throw new InvalidArgumentException('Choose a valid custom date range ending today or earlier.');
            }
            $startDate = $start->format('Y-m-d');
            $endDate = $end->format('Y-m-d');
            $periodLabel = $startDate . ' to ' . $endDate;
        } else {
            $period = 'all';
        }

        $normalized = $this->columnExists('internships', 'company_email');
        $statusColumn = $this->columnExists('internships', 'status');
        $vacanciesColumn = $this->columnExists('internships', 'vacancies');
        $deadlineColumn = $this->columnExists('internships', 'deadline_date') ? 'deadline_date' : ($this->columnExists('internships', 'deadline') ? 'deadline' : '');
        $hasInterviewTable = $this->tableExists('internship_interviews');
        $hireDateColumn = $hasInterviewTable && $this->columnExists('internship_interviews', 'hire_start_date');
        $ownerJoin = $normalized ? '' : ' INNER JOIN company c ON TRIM(c.Name) = TRIM(i.company) ';
        $ownerWhere = $normalized ? 'TRIM(i.company_email) = TRIM(?)' : 'TRIM(c.Email) = TRIM(?)';
        $statusSelect = $statusColumn ? "COALESCE(i.status, '')" : "''";
        $vacanciesSelect = $vacanciesColumn ? 'COALESCE(i.vacancies, 0)' : '0';
        $interviewJoin = $hasInterviewTable ? ' LEFT JOIN internship_interviews iv ON iv.application_id = ia.application_id ' : '';
        $hireSelect = $hireDateColumn ? 'iv.hire_start_date' : "''";
        $interviewIdSelect = $hasInterviewTable ? 'iv.interview_id' : 'NULL';

        $deadlineSelect = $deadlineColumn !== '' ? 'i.' . $deadlineColumn : 'NULL';
        $internshipSql = "SELECT i.id, i.title, {$statusSelect} AS internship_status,
                                 {$vacanciesSelect} AS vacancies, {$deadlineSelect} AS internship_deadline
                          FROM internships i {$ownerJoin}
                          WHERE {$ownerWhere}
                          ORDER BY i.title ASC";
        $internshipStmt = $this->conn->prepare($internshipSql);
        if (!$internshipStmt) {
            throw new RuntimeException('Could not prepare internship report data.');
        }
        $internshipStmt->bind_param('s', $companyEmail);
        if (!$internshipStmt->execute()) {
            throw new RuntimeException('Could not load internship report data.');
        }
        $internships = $internshipStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $internshipStmt->close();

        $reportRows = [];
        $byInternship = [];
        $activeInternships = 0;
        foreach ($internships as $internship) {
            $storedStatus = strtolower(trim((string) $internship['internship_status']));
            $deadline = trim((string) $internship['internship_deadline']);
            $deadlineTimestamp = $deadline !== '' ? strtotime($deadline) : false;
            $deadlineActive = $deadlineTimestamp !== false && date('Y-m-d', $deadlineTimestamp) >= $today->format('Y-m-d');
            $isActive = in_array($storedStatus, ['active', 'closed', 'suspended', 'terminated'], true)
                ? ($storedStatus === 'active' && $deadlineActive)
                : $deadlineActive;
            if ($isActive) {
                $activeInternships++;
            }
            $id = (int) $internship['id'];
            $byInternship[$id] = [
                'internship_id' => $id,
                'title' => $internship['title'],
                'status' => $isActive ? 'Active' : (in_array($storedStatus, ['suspended', 'terminated'], true) ? ucfirst($storedStatus) : 'Closed'),
                'vacancies' => (int) $internship['vacancies'],
                'total' => 0,
                'pending' => 0,
                'interviewing' => 0,
                'hired' => 0,
                'disqualified' => 0,
                'unmatched' => 0
            ];
        }

        $whereDate = $startDate === '' ? '' : ' AND ia.applied_date BETWEEN ? AND ?';
        $reportBase = "FROM internships i {$ownerJoin}
                       INNER JOIN internship_applications ia ON ia.internship_id = i.id
                       {$interviewJoin}";
        $reportWhere = "WHERE {$ownerWhere}{$whereDate}";
        $loadReportRows = function ($sql) use ($companyEmail, $startDate, $endDate) {
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) throw new RuntimeException('Could not prepare recruitment report query.');
            if ($startDate === '') $stmt->bind_param('s', $companyEmail);
            else $stmt->bind_param('sss', $companyEmail, $startDate, $endDate);
            if (!$stmt->execute()) throw new RuntimeException('Could not load recruitment report data.');
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        };

        $appStatus = "LOWER(TRIM(COALESCE(ia.status, '')))";
        $rejectedCondition = "{$appStatus} IN ('disqualified', 'rejected')";
        $hireCondition = $hireDateColumn
            ? "((iv.hire_start_date IS NOT NULL AND CAST(iv.hire_start_date AS CHAR) NOT IN ('', '0000-00-00')) OR {$appStatus} IN ('hired', 'selected'))"
            : "{$appStatus} IN ('hired', 'selected')";
        $hiredCondition = "({$hireCondition} AND NOT ({$rejectedCondition}))";
        $interviewStatusCondition = $hasInterviewTable
            ? "(iv.interview_id IS NOT NULL AND iv.interview_date IS NOT NULL AND CAST(iv.interview_date AS CHAR) <> '0000-00-00' AND TRIM(COALESCE(iv.interview_time, '')) <> '' AND TRIM(COALESCE(iv.interview_type, '')) <> '' AND {$appStatus} IN ('accepted', 'shortlisted', 'interviewing', 'interview scheduled'))"
            : '0 = 1';
        $interviewingCondition = "({$interviewStatusCondition} AND NOT {$hiredCondition} AND NOT {$rejectedCondition})";
        $pendingStatusCondition = "{$appStatus} IN ('pending', 'applied', 'shortlisted', 'under review', 'under_review', 'accepted', 'interviewing', 'interview scheduled')";
        $pendingCondition = "({$pendingStatusCondition} AND NOT {$hiredCondition} AND NOT {$rejectedCondition} AND NOT {$interviewingCondition})";
        $categorySelect = "COUNT(ia.application_id) AS total_count,
                           SUM(CASE WHEN {$pendingCondition} THEN 1 ELSE 0 END) AS pending_count,
                           SUM(CASE WHEN {$interviewingCondition} THEN 1 ELSE 0 END) AS interviewing_count,
                           SUM(CASE WHEN {$hiredCondition} THEN 1 ELSE 0 END) AS hired_count,
                           SUM(CASE WHEN ({$rejectedCondition} AND NOT {$hiredCondition}) THEN 1 ELSE 0 END) AS disqualified_count";
        $groupedSql = "SELECT ia.internship_id, {$categorySelect} {$reportBase} {$reportWhere} GROUP BY ia.internship_id";
        $groupedRows = $loadReportRows($groupedSql);
        $summary = ['total' => 0, 'pending' => 0, 'interviewing' => 0, 'hired' => 0, 'disqualified' => 0, 'unmatched' => 0];
        foreach ($groupedRows as $row) {
            $internshipId = (int) $row['internship_id'];
            $total = (int) $row['total_count'];
            $pending = (int) $row['pending_count'];
            $interviewing = (int) $row['interviewing_count'];
            $hired = (int) $row['hired_count'];
            $disqualified = (int) $row['disqualified_count'];
            $unmatched = max(0, $total - $pending - $interviewing - $hired - $disqualified);
            $summary['total'] += $total;
            $summary['pending'] += $pending;
            $summary['interviewing'] += $interviewing;
            $summary['hired'] += $hired;
            $summary['disqualified'] += $disqualified;
            $summary['unmatched'] += $unmatched;
            if (isset($byInternship[$internshipId])) {
                $byInternship[$internshipId]['total'] = $total;
                $byInternship[$internshipId]['pending'] = $pending;
                $byInternship[$internshipId]['interviewing'] = $interviewing;
                $byInternship[$internshipId]['hired'] = $hired;
                $byInternship[$internshipId]['disqualified'] = $disqualified;
                $byInternship[$internshipId]['unmatched'] = $unmatched;
            }
        }

        $universitySql = "SELECT TRIM(s.University) AS university, COUNT(ia.application_id) AS applications
                          {$reportBase} LEFT JOIN student s ON s.Email = ia.Email
                          {$reportWhere} AND s.University IS NOT NULL AND TRIM(s.University) <> ''
                          GROUP BY TRIM(s.University) ORDER BY applications DESC, university ASC LIMIT 8";
        $universityRows = $loadReportRows($universitySql);
        $universities = [];
        foreach ($universityRows as $universityRow) {
            $universities[] = ['name' => $universityRow['university'], 'applications' => (int) $universityRow['applications']];
        }

        $dateSql = "SELECT ia.applied_date, COUNT(ia.application_id) AS applications
                    FROM internships i {$ownerJoin}
                    INNER JOIN internship_applications ia ON ia.internship_id = i.id
                    WHERE {$ownerWhere}{$whereDate}
                    GROUP BY ia.applied_date ORDER BY ia.applied_date ASC";
        $dateRows = $loadReportRows($dateSql);
        $dates = [];
        foreach ($dateRows as $dateRow) {
            $appliedDate = trim((string) $dateRow['applied_date']);
            if ($appliedDate !== '') $dates[$appliedDate] = (int) $dateRow['applications'];
        }

        $conversion = $summary['total'] > 0 ? round(($summary['hired'] / $summary['total']) * 100, 1) : 0;
        $chart = [];
        $chartStart = $startDate;
        if ($chartStart === '') {
            $chartStart = count($dates) ? min(array_keys($dates)) : $today->format('Y-m-d');
        }
        $first = new DateTime($chartStart, $timezone);
        $last = new DateTime($endDate, $timezone);
        $span = (int) $first->diff($last)->format('%a');
        if ($period === '30' || ($period === 'custom' && $span <= 30)) {
            $cursor = clone $first;
            while ($cursor <= $last) {
                $key = $cursor->format('Y-m-d');
                $chart[] = ['label' => $cursor->format('M j'), 'count' => isset($dates[$key]) ? $dates[$key] : 0];
                $cursor->modify('+1 day');
            }
        } elseif ($period === '90' || ($period === 'custom' && $span <= 120)) {
            $cursor = clone $first;
            $cursor->modify('monday this week');
            while ($cursor <= $last) {
                $key = $cursor->format('Y-m-d');
                $chart[] = ['label' => $cursor->format('M j'), 'count' => 0, 'week_start' => $key];
                $cursor->modify('+1 week');
            }
            foreach ($dates as $date => $count) {
                $week = new DateTime($date, $timezone);
                $week->modify('monday this week');
                foreach ($chart as &$point) {
                    if ($point['week_start'] === $week->format('Y-m-d')) {
                        $point['count'] += $count;
                        break;
                    }
                }
                unset($point);
            }
            foreach ($chart as &$point) unset($point['week_start']);
            unset($point);
        } else {
            $cursor = new DateTime($first->format('Y-m-01'), $timezone);
            $monthEnd = new DateTime($last->format('Y-m-01'), $timezone);
            while ($cursor <= $monthEnd) {
                $chart[] = ['label' => $cursor->format('M Y'), 'count' => 0, 'month' => $cursor->format('Y-m')];
                $cursor->modify('+1 month');
            }
            foreach ($dates as $date => $count) {
                $month = substr($date, 0, 7);
                foreach ($chart as &$point) {
                    if ($point['month'] === $month) {
                        $point['count'] += $count;
                        break;
                    }
                }
                unset($point);
            }
            foreach ($chart as &$point) unset($point['month']);
            unset($point);
        }

        $internshipRows = array_values($byInternship);
        foreach ($internshipRows as &$internshipRow) {
            $internshipRow['conversion'] = $internshipRow['total'] > 0 ? round(($internshipRow['hired'] / $internshipRow['total']) * 100, 1) : 0;
        }
        unset($internshipRow);

        return [
            'period' => $period,
            'period_label' => $periodLabel,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'generated_at' => $today->format('Y-m-d'),
            'active_internships' => $activeInternships,
            'summary' => $summary,
            'conversion' => $conversion,
            'chart' => $chart,
            'universities' => $universities,
            'internships' => $internshipRows
        ];
    }

    private function bindCompanyNotificationParams($stmt, $types, array &$params)
    {
        if ($types === '') return;
        $bind = [$types];
        foreach ($params as $index => &$value) $bind[] = &$value;
        call_user_func_array([$stmt, 'bind_param'], $bind);
        unset($value);
    }

    private function companyNotificationWhere($companyEmail, $category, $state, $search)
    {
        $where = 'Email = ?';
        $params = [trim((string) $companyEmail)];
        $types = 's';
        $category = strtolower(trim((string) $category));
        $categorySql = [
            'applications' => "LOWER(COALESCE(type, '')) IN ('candidate', 'application', 'applications')",
            'interviews' => "LOWER(COALESCE(type, '')) IN ('interview', 'interviews')",
            'internships' => "LOWER(COALESCE(type, '')) IN ('internship', 'internships')",
            'admin' => "LOWER(COALESCE(type, '')) IN ('admin', 'system')",
        ];
        if (isset($categorySql[$category])) $where .= ' AND ' . $categorySql[$category];

        $state = strtolower(trim((string) $state));
        if ($state === 'unread') $where .= " AND LOWER(TRIM(COALESCE(status, ''))) = 'unread'";
        elseif ($state === 'read') $where .= " AND LOWER(TRIM(COALESCE(status, ''))) = 'read'";

        $search = trim((string) $search);
        if ($search !== '') {
            $where .= ' AND (title LIKE ? OR message LIKE ?)';
            $wildcardSearch = '%' . $search . '%';
            $params[] = $wildcardSearch;
            $params[] = $wildcardSearch;
            $types .= 'ss';
        }
        return [$where, $types, $params];
    }

    public function getCompanyNotificationCounts($companyEmail)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total,
                COALESCE(SUM(LOWER(TRIM(COALESCE(status, ''))) = 'unread'), 0) AS unread,
                COALESCE(SUM(LOWER(TRIM(COALESCE(status, ''))) = 'read'), 0) AS read_count
            FROM notifications WHERE Email = ?");
        if (!$stmt) throw new RuntimeException('Unable to load company notification counts.');
        $stmt->bind_param('s', $companyEmail);
        if (!$stmt->execute()) throw new RuntimeException('Unable to load company notification counts.');
        $counts = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
        return [
            'total' => (int) ($counts['total'] ?? 0),
            'unread' => (int) ($counts['unread'] ?? 0),
            'read' => (int) ($counts['read_count'] ?? 0),
        ];
    }

    public function getCompanyNotificationsPage($companyEmail, $category = 'all', $state = 'all', $search = '', $limit = 10, $offset = 0)
    {
        $companyEmail = trim((string) $companyEmail);
        if ($companyEmail === '') throw new RuntimeException('A company account is required to load notifications.');
        $limit = max(1, min(50, (int) $limit));
        $offset = max(0, (int) $offset);
        list($where, $types, $params) = $this->companyNotificationWhere($companyEmail, $category, $state, $search);

        $count = $this->conn->prepare('SELECT COUNT(*) AS total FROM notifications WHERE ' . $where);
        if (!$count) throw new RuntimeException('Unable to count company notifications.');
        $countParams = $params;
        $this->bindCompanyNotificationParams($count, $types, $countParams);
        if (!$count->execute()) throw new RuntimeException('Unable to count company notifications.');
        $total = (int) (($count->get_result()->fetch_assoc()['total'] ?? 0));
        $count->close();

        $sql = 'SELECT notification_id, title, message, type, status, created_at
                FROM notifications WHERE ' . $where . '
                ORDER BY created_at DESC, notification_id DESC LIMIT ? OFFSET ?';
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Unable to load company notifications.');
        $params[] = $limit;
        $params[] = $offset;
        $this->bindCompanyNotificationParams($stmt, $types . 'ii', $params);
        if (!$stmt->execute()) throw new RuntimeException('Unable to load company notifications.');
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return ['items' => $rows, 'total' => $total];
    }

    public function setCompanyNotificationStatus($companyEmail, $notificationId, $status)
    {
        $companyEmail = trim((string) $companyEmail);
        $notificationId = (int) $notificationId;
        if ($companyEmail === '' || $notificationId < 1 || !in_array($status, ['Read', 'Unread'], true)) return false;
        $stmt = $this->conn->prepare('UPDATE notifications SET status = ? WHERE notification_id = ? AND Email = ? AND LOWER(TRIM(COALESCE(status, \'\'))) <> LOWER(?)');
        if (!$stmt) return false;
        $stmt->bind_param('siss', $status, $notificationId, $companyEmail, $status);
        $ok = $stmt->execute();
        $changed = $ok && $stmt->affected_rows === 1;
        $stmt->close();
        if ($changed) return true;

        $check = $this->conn->prepare('SELECT 1 FROM notifications WHERE notification_id = ? AND Email = ? AND LOWER(TRIM(COALESCE(status, \'\'))) = LOWER(?) LIMIT 1');
        if (!$check) return false;
        $check->bind_param('iss', $notificationId, $companyEmail, $status);
        $check->execute();
        $exists = $check->get_result()->num_rows === 1;
        $check->close();
        return $ok && $exists;
    }

    public function markAllCompanyNotificationsRead($companyEmail)
    {
        $companyEmail = trim((string) $companyEmail);
        if ($companyEmail === '') return false;
        $stmt = $this->conn->prepare("UPDATE notifications SET status = 'Read' WHERE Email = ? AND LOWER(TRIM(COALESCE(status, ''))) = 'unread'");
        if (!$stmt) return false;
        $stmt->bind_param('s', $companyEmail);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getCompanyNotificationReminders($companyEmail)
    {
        $companyEmail = trim((string) $companyEmail);
        if ($companyEmail === '') return ['interviews' => [], 'deadlines' => []];
        $interviewSql = "SELECT iv.interview_id, iv.interview_date, iv.interview_time, iv.interview_type,
                                iv.interview_link, i.title AS internship_title
                         FROM internship_interviews iv
                         INNER JOIN internship_applications ia ON ia.application_id = iv.application_id
                         INNER JOIN internships i ON i.id = ia.internship_id
                         WHERE i.company_email = ? AND iv.interview_date >= CURDATE()
                           AND iv.interview_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
                           AND LOWER(TRIM(COALESCE(ia.status, ''))) IN ('accepted', 'interviewing')
                         ORDER BY iv.interview_date ASC, iv.interview_time ASC, iv.interview_id ASC";
        $interviewStmt = $this->conn->prepare($interviewSql);
        if (!$interviewStmt) throw new RuntimeException('Unable to load upcoming company interviews.');
        $interviewStmt->bind_param('s', $companyEmail);
        if (!$interviewStmt->execute()) throw new RuntimeException('Unable to load upcoming company interviews.');
        $interviews = $interviewStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $interviewStmt->close();

        $deadlineSql = "SELECT id, title, deadline_date,
                               CASE WHEN deadline_date < CURDATE() THEN 'expired' ELSE 'upcoming' END AS reminder_kind
                        FROM internships
                        WHERE company_email = ? AND deadline_date IS NOT NULL
                          AND deadline_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                          AND deadline_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                        ORDER BY deadline_date ASC, id ASC";
        $deadlineStmt = $this->conn->prepare($deadlineSql);
        if (!$deadlineStmt) throw new RuntimeException('Unable to load company internship deadlines.');
        $deadlineStmt->bind_param('s', $companyEmail);
        if (!$deadlineStmt->execute()) throw new RuntimeException('Unable to load company internship deadlines.');
        $deadlines = $deadlineStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $deadlineStmt->close();
        return ['interviews' => $interviews, 'deadlines' => $deadlines];
    }
}
