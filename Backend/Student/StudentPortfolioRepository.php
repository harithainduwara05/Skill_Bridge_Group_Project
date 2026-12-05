<?php
declare(strict_types=1);

final class StudentPortfolioRepository
{
    private mysqli $db;
    private bool $hasExpirationDate = false;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
        $checkCol = $this->db->query("SHOW COLUMNS FROM certificates LIKE 'expiration_date'");
        if ($checkCol && $checkCol->num_rows > 0) {
            $this->hasExpirationDate = true;
        }
    }

    /* Text field is non-empty, within length limits, and contains at least one letter.*/
    private function validateMeaningfulText(string $value, string $label, int $minLen = 2, int $maxLen = 150): string
    {
        $trimmed = trim($value);
        $len = function_exists('mb_strlen') ? mb_strlen($trimmed) : strlen($trimmed);

        if ($trimmed === '') {
            throw new InvalidArgumentException("{$label} is required.");
        }
        if ($len < $minLen || $len > $maxLen) {
            throw new InvalidArgumentException("{$label} must be between {$minLen} and {$maxLen} characters.");
        }
        if (!preg_match('/[A-Za-z]/u', $trimmed)) {
            throw new InvalidArgumentException("{$label} cannot contain only numbers or symbols; please include letters.");
        }

        return $trimmed;
    }

    /**
     * Ensures an individual skill or technology tag is not numbers-only or symbol-only.
     */
    private function validateSkillOrTechnologyTag(string $value, string $label = 'Skill / Technology'): string
    {
        $trimmed = trim($value);
        $len = function_exists('mb_strlen') ? mb_strlen($trimmed) : strlen($trimmed);

        if ($trimmed === '' || $len < 2 || $len > 100) {
            throw new InvalidArgumentException("{$label} \"{$trimmed}\" must be between 2 and 100 characters.");
        }
        if (!preg_match('/[A-Za-z]/u', $trimmed)) {
            throw new InvalidArgumentException("{$label} \"{$trimmed}\" cannot be numbers or symbols only.");
        }

        return $trimmed;
    }

    public function summary(string $email): array
    {
        $projects = $this->scalar('SELECT COUNT(*) FROM student_portfolio_projects WHERE student_email = ?', $email);
        $certificates = $this->scalar('SELECT COUNT(*) FROM certificates WHERE Email = ?', $email);
        $views = $this->scalar('SELECT COUNT(*) FROM student_profile_views WHERE student_email = ?', $email);
        return ['projects' => $projects, 'certificates' => $certificates, 'views' => $views];
    }

    private function scalar(string $query, string $email): int
    {
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $value = $stmt->get_result()->fetch_row()[0] ?? 0;
        $stmt->close();
        return (int) $value;
    }

    public function countProjects(string $email): int
    {
        return $this->scalar('SELECT COUNT(*) FROM student_portfolio_projects WHERE student_email = ?', $email);
    }

    public function projects(string $email, int $page = 1, int $perPage = 6): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare('SELECT portfolio_project_id, title, description, repository_url, project_image,
                 project_status, start_date, end_date, created_at
                 FROM student_portfolio_projects WHERE student_email = ?
                 ORDER BY created_at DESC, portfolio_project_id DESC LIMIT ? OFFSET ?');
        $stmt->bind_param('sii', $email, $perPage, $offset);
        $stmt->execute();
        $projects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        foreach ($projects as &$project) {
            $project['technologies'] = $this->technologies((int) $project['portfolio_project_id']);
        }
        unset($project);
        return $projects;
    }

    private function technologies(int $projectId): array
    {
        $stmt = $this->db->prepare('SELECT t.technology_name FROM student_technologies t
             JOIN student_portfolio_project_technologies pt ON pt.technology_id = t.technology_id
             WHERE pt.portfolio_project_id = ? ORDER BY t.technology_name');
        $stmt->bind_param('i', $projectId);
        $stmt->execute();
        $names = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'technology_name');
        $stmt->close();
        return $names;
    }

    private function replaceTechnologies(int $projectId, array $technologies): void
    {
        $delete = $this->db->prepare('DELETE FROM student_portfolio_project_technologies WHERE portfolio_project_id = ?');
        $delete->bind_param('i', $projectId);
        $delete->execute();
        $delete->close();

        $insert = $this->db->prepare('INSERT IGNORE INTO student_technologies (technology_name) VALUES (?)');
        $lookup = $this->db->prepare('SELECT technology_id FROM student_technologies WHERE technology_name = ? LIMIT 1');
        $link = $this->db->prepare('INSERT INTO student_portfolio_project_technologies (portfolio_project_id, technology_id) VALUES (?, ?)');
        $seen = [];

        try {
            foreach ($technologies as $technology) {
                if (!is_string($technology)) {
                    continue;
                }
                $name = trim($technology);
                if ($name === '') {
                    continue;
                }
                $name = $this->validateSkillOrTechnologyTag($name, 'Skill / Technology');
                $key = strtolower($name);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $insert->bind_param('s', $name);
                $insert->execute();
                $lookup->bind_param('s', $name);
                $lookup->execute();
                $technologyId = $lookup->get_result()->fetch_column();
                if (!$technologyId) {
                    throw new RuntimeException('Could not resolve portfolio technology.');
                }
                $technologyId = (int) $technologyId;
                $link->bind_param('ii', $projectId, $technologyId);
                $link->execute();
            }
        } finally {
            $insert->close();
            $lookup->close();
            $link->close();
        }
    }

    public function saveProject(string $email, array $data, ?int $id = null): int
    {
        $title = $this->validateMeaningfulText((string) ($data['title'] ?? ''), 'Project Name', 2, 150);
        $description = $this->validateMeaningfulText((string) ($data['description'] ?? ''), 'Description', 10, 10000);
        $url = trim((string) ($data['repository_url'] ?? ''));
        $status = trim((string) ($data['project_status'] ?? 'Currently Working'));
        $start = trim((string) ($data['start_date'] ?? '')) ?: null;
        $end = trim((string) ($data['end_date'] ?? '')) ?: null;
        $image = trim((string) ($data['project_image'] ?? '')) ?: null;
        $technologyNames = $data['technologies'] ?? [];

        if (!is_array($technologyNames) || count($technologyNames) > 40) {
            throw new InvalidArgumentException('Invalid skills/technologies list.');
        }

        $validatedTechs = [];
        foreach ($technologyNames as $tech) {
            if (!is_string($tech)) {
                continue;
            }
            $t = trim($tech);
            if ($t === '') {
                continue;
            }
            $validatedTechs[] = $this->validateSkillOrTechnologyTag($t, 'Skill');
        }
        if (empty($validatedTechs)) {
            throw new InvalidArgumentException('Please enter at least one valid skill or technology.');
        }

        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true))) {
            throw new InvalidArgumentException('Project URL must be a valid HTTP(S) URL.');
        }
        if (strlen($url) > 500 || !in_array($status, ['Completed', 'Currently Working'], true)) {
            throw new InvalidArgumentException('Invalid project URL or status.');
        }
        if ($start === null) {
            throw new InvalidArgumentException('Start Date is required.');
        }
        foreach ([$start, $end] as $date) {
            if ($date !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || DateTimeImmutable::createFromFormat('!Y-m-d', $date)?->format('Y-m-d') !== $date)) {
                throw new InvalidArgumentException('Invalid project date.');
            }
        }
        if ($status === 'Completed' && $end === null) {
            throw new InvalidArgumentException('End Date is required when project status is Completed.');
        }
        if ($start !== null && $end !== null && $end < $start) {
            throw new InvalidArgumentException('Project end date must be on or after the start date.');
        }

        if ($id !== null && !$this->ownsProject($email, $id)) {
            throw new RuntimeException('Project not found or access denied.');
        }

        $this->db->begin_transaction();
        try {
            if ($id === null) {
                $stmt = $this->db->prepare('INSERT INTO student_portfolio_projects
                    (student_email, title, description, repository_url, project_image, project_status, start_date, end_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ssssssss', $email, $title, $description, $url, $image, $status, $start, $end);
                $stmt->execute();
                $id = (int) $this->db->insert_id;
            } else {
                if (!empty($image)) {
                    $stmtOld = $this->db->prepare('SELECT project_image FROM student_portfolio_projects WHERE portfolio_project_id = ?');
                    $stmtOld->bind_param('i', $id);
                    $stmtOld->execute();
                    $oldImage = $stmtOld->get_result()->fetch_column();
                    $stmtOld->close();

                    if (!empty($oldImage) && $oldImage !== $image) {
                        $oldPath = __DIR__ . '/../../' . $oldImage;
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                }

                $stmt = $this->db->prepare('UPDATE student_portfolio_projects SET title = ?, description = ?,
                    repository_url = ?, project_image = COALESCE(?, project_image), project_status = ?, start_date = ?, end_date = ?
                    WHERE portfolio_project_id = ? AND student_email = ?');
                $stmt->bind_param('sssssssis', $title, $description, $url, $image, $status, $start, $end, $id, $email);
                $stmt->execute();
                if ($stmt->affected_rows === 0 && !$this->ownsProject($email, $id)) {
                    throw new RuntimeException('Project not found.');
                }
            }
            $stmt->close();
            $this->replaceTechnologies($id, $validatedTechs);
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
    }

    public function ownsProject(string $email, int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM student_portfolio_projects WHERE portfolio_project_id = ? AND student_email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $found = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $found;
    }

    public function deleteProject(string $email, int $id): bool
    {
        $stmt = $this->db->prepare('SELECT project_image FROM student_portfolio_projects WHERE portfolio_project_id = ? AND student_email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM student_portfolio_projects WHERE portfolio_project_id = ? AND student_email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        if ($deleted && !empty($row['project_image'])) {
            $filePath = __DIR__ . '/../../' . $row['project_image'];
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }

        return $deleted;
    }

    public function internalProjects(string $email): array
    {
        $sql = "SELECT sp.student_project_id, p.id AS organization_project_id,
                       p.title AS original_title, p.description AS original_description,
                       p.status AS original_status, org.Name AS company,
                       COALESCE((SELECT GROUP_CONCAT(ps.skill_name ORDER BY ps.skill_name SEPARATOR ', ')
                           FROM project_skills ps WHERE ps.project_id = p.id), '') AS tech_stack,
                       sp.role, sp.progress, sp.status AS student_status,
                       ov.display_title, ov.display_description, ov.hidden
                FROM student_projects sp
                INNER JOIN projects p ON p.id = sp.project_id
                LEFT JOIN organization org ON org.Email = p.organization_email
                LEFT JOIN student_internal_portfolio_overrides ov
                    ON ov.student_project_id = sp.student_project_id AND ov.student_email = sp.Email
                WHERE sp.Email = ? 
                  AND (ov.hidden IS NULL OR ov.hidden = 0)
                  AND (LOWER(sp.status) = 'completed' OR LOWER(p.status) = 'completed')
                ORDER BY sp.student_project_id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        foreach ($rows as &$row) {
            $row['source'] = 'internal';
            $row['id'] = (int) $row['student_project_id'];
            $row['title'] = $row['display_title'] ?: $row['original_title'];
            $row['description'] = $row['display_description'] ?? $row['original_description'];
            $row['technologies'] = array_values(array_filter(array_map('trim', explode(',', (string) $row['tech_stack']))));
            $row['project_status'] = $row['student_status'] ?: $row['original_status'];
            $row['repository_url'] = null;
            $row['project_image'] = null;
        }
        unset($row);
        return $rows;
    }

    public function editInternalPresentation(string $email, int $id, string $title, string $description): void
    {
        $title = $this->validateMeaningfulText($title, 'Portfolio title', 2, 150);
        $description = $this->validateMeaningfulText($description, 'Portfolio description', 10, 10000);

        $stmt = $this->db->prepare('SELECT 1 FROM student_projects WHERE student_project_id = ? AND Email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        if (!$exists) {
            throw new InvalidArgumentException('This project is not assigned to your account.');
        }
        $stmt = $this->db->prepare('INSERT INTO student_internal_portfolio_overrides
            (student_project_id, student_email, display_title, display_description, hidden)
            VALUES (?, ?, ?, ?, 0)
            ON DUPLICATE KEY UPDATE display_title = VALUES(display_title),
                display_description = VALUES(display_description), hidden = 0');
        $stmt->bind_param('isss', $id, $email, $title, $description);
        $stmt->execute();
        $stmt->close();
    }

    public function hideInternalProject(string $email, int $id): void
    {
        $stmt = $this->db->prepare('INSERT INTO student_internal_portfolio_overrides
            (student_project_id, student_email, hidden)
            SELECT student_project_id, Email, 1 FROM student_projects
            WHERE student_project_id = ? AND Email = ?
            ON DUPLICATE KEY UPDATE hidden = 1');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            $stmt->close();
            throw new RuntimeException('Assigned project not found.');
        }
        $stmt->close();
    }

    public function certificates(string $email): array
    {
        $expCol = $this->hasExpirationDate ? "expiration_date," : "NULL AS expiration_date,";
        $stmt = $this->db->prepare("SELECT certificate_id, certificate_name, issuer, certificate_file,
            issue_date, {$expCol} credential_id, credential_url
            FROM certificates WHERE Email = ? ORDER BY certificate_id DESC");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $skillsTableCheck = $this->db->query("SHOW TABLES LIKE 'student_certificate_skills'");
        $hasSkillsTable = $skillsTableCheck && $skillsTableCheck->num_rows > 0;

        if ($hasSkillsTable) {
            $skillsStmt = $this->db->prepare('SELECT skill_name FROM student_certificate_skills
                WHERE certificate_id = ? ORDER BY skill_name');
            foreach ($rows as &$row) {
                $id = (int) $row['certificate_id'];
                $skillsStmt->bind_param('i', $id);
                $skillsStmt->execute();
                $row['skills'] = array_column($skillsStmt->get_result()->fetch_all(MYSQLI_ASSOC), 'skill_name');
            }
            unset($row);
            $skillsStmt->close();
        } else {
            foreach ($rows as &$row) {
                $row['skills'] = [];
            }
            unset($row);
        }

        return $rows;
    }

    public function saveCertificate(string $email, array $data, ?int $id = null): int
    {
        $name = $this->validateMeaningfulText((string) ($data['certificate_name'] ?? ''), 'Certificate Name', 2, 150);
        $issuer = $this->validateMeaningfulText((string) ($data['issuer'] ?? ''), 'Issuing Organization', 2, 150);
        $issue = trim((string) ($data['issue_date'] ?? '')) ?: null;
        $expiration = trim((string) ($data['expiration_date'] ?? '')) ?: null;
        $credentialId = trim((string) ($data['credential_id'] ?? ''));
        $url = trim((string) ($data['credential_url'] ?? ''));
        $file = trim((string) ($data['certificate_file'] ?? '')) ?: null;
        $skillsText = trim((string) ($data['skills'] ?? ''));

        if ($credentialId !== '') {
            if (strlen($credentialId) < 2 || strlen($credentialId) > 150) {
                throw new InvalidArgumentException('Credential ID must be between 2 and 150 characters.');
            }
            if (!preg_match('/[A-Za-z]/u', $credentialId)) {
                throw new InvalidArgumentException('Credential ID cannot contain only numbers or symbols.');
            }
        }

        if ($issue === null) {
            throw new InvalidArgumentException('Issue Date is required.');
        }

        foreach ([$issue, $expiration] as $date) {
            if ($date !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || DateTimeImmutable::createFromFormat('!Y-m-d', $date)?->format('Y-m-d') !== $date)) {
                throw new InvalidArgumentException('Invalid certificate date.');
            }
        }
        if ($issue !== null && $expiration !== null && $expiration < $issue) {
            throw new InvalidArgumentException('Expiration date cannot be before issue date.');
        }
        if (strlen($url) > 500 || ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)))) {
            throw new InvalidArgumentException('Credential URL must be a valid HTTP(S) URL.');
        }
        if (strlen($skillsText) > 1500) {
            throw new InvalidArgumentException('Skills field is too long.');
        }

        $skills = [];
        foreach (explode(',', $skillsText) as $skill) {
            $skill = trim($skill);
            if ($skill === '') {
                continue;
            }
            $skill = $this->validateSkillOrTechnologyTag($skill, 'Skill');
            $skills[strtolower($skill)] = $skill;
        }

        if ($id !== null && !$this->ownsCertificate($email, $id)) {
            throw new RuntimeException('Certificate not found or access denied.');
        }

        $this->db->begin_transaction();
        try {
            if ($id === null) {
                if ($this->hasExpirationDate) {
                    $stmt = $this->db->prepare('INSERT INTO certificates
                        (Email, certificate_name, issuer, certificate_file, issue_date, expiration_date, credential_id, credential_url)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('ssssssss', $email, $name, $issuer, $file, $issue, $expiration, $credentialId, $url);
                } else {
                    $stmt = $this->db->prepare('INSERT INTO certificates
                        (Email, certificate_name, issuer, certificate_file, issue_date, credential_id, credential_url)
                        VALUES (?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssss', $email, $name, $issuer, $file, $issue, $credentialId, $url);
                }
                $stmt->execute();
                $id = (int) $this->db->insert_id;
            } else {
                if (!empty($file)) {
                    $stmtOld = $this->db->prepare('SELECT certificate_file FROM certificates WHERE certificate_id = ?');
                    $stmtOld->bind_param('i', $id);
                    $stmtOld->execute();
                    $oldFile = $stmtOld->get_result()->fetch_column();
                    $stmtOld->close();

                    if (!empty($oldFile) && $oldFile !== $file) {
                        $oldPath = __DIR__ . '/../../' . $oldFile;
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                }

                if ($this->hasExpirationDate) {
                    $stmt = $this->db->prepare('UPDATE certificates SET certificate_name = ?, issuer = ?,
                        certificate_file = COALESCE(?, certificate_file), issue_date = ?, expiration_date = ?,
                        credential_id = ?, credential_url = ? WHERE certificate_id = ? AND Email = ?');
                    $stmt->bind_param('sssssssis', $name, $issuer, $file, $issue, $expiration, $credentialId, $url, $id, $email);
                } else {
                    $stmt = $this->db->prepare('UPDATE certificates SET certificate_name = ?, issuer = ?,
                        certificate_file = COALESCE(?, certificate_file), issue_date = ?,
                        credential_id = ?, credential_url = ? WHERE certificate_id = ? AND Email = ?');
                    $stmt->bind_param('ssssssis', $name, $issuer, $file, $issue, $credentialId, $url, $id, $email);
                }
                $stmt->execute();
            }
            $stmt->close();

            $skillsTableCheck = $this->db->query("SHOW TABLES LIKE 'student_certificate_skills'");
            if ($skillsTableCheck && $skillsTableCheck->num_rows > 0) {
                $clear = $this->db->prepare('DELETE FROM student_certificate_skills WHERE certificate_id = ?');
                $clear->bind_param('i', $id);
                $clear->execute();
                $clear->close();
                if ($skills) {
                    $insert = $this->db->prepare('INSERT INTO student_certificate_skills (certificate_id, skill_name) VALUES (?, ?)');
                    foreach ($skills as $skill) {
                        $insert->bind_param('is', $id, $skill);
                        $insert->execute();
                    }
                    $insert->close();
                }
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
    }

    public function ownsCertificate(string $email, int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM certificates WHERE certificate_id = ? AND Email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $found = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $found;
    }

    public function deleteCertificate(string $email, int $id): bool
    {
        $stmt = $this->db->prepare('SELECT certificate_file FROM certificates WHERE certificate_id = ? AND Email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM certificates WHERE certificate_id = ? AND Email = ?');
        $stmt->bind_param('is', $id, $email);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        if ($deleted && !empty($row['certificate_file'])) {
            $filePath = __DIR__ . '/../../' . $row['certificate_file'];
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }

        return $deleted;
    }

    public function feedbacks(string $email): array
    {
        $tableCheck = $this->db->query("SHOW TABLES LIKE 'project_feedback'");
        if (!$tableCheck || $tableCheck->num_rows === 0) {
            return [];
        }

        $sql = "SELECT pf.id, pf.rating, pf.summary AS feedback_text, pf.created_at,
                       p.title AS project_title, org.Name AS company, org.logo AS company_logo,
                       COALESCE(otm.role, sp.role, 'Team Member') AS role
                FROM project_feedback pf
                INNER JOIN org_teams ot ON ot.id = pf.team_id
                INNER JOIN projects p ON p.id = ot.project_id
                LEFT JOIN organization org ON org.Email = p.organization_email
                LEFT JOIN org_team_members otm ON otm.team_id = ot.id AND LOWER(TRIM(otm.Email)) = LOWER(TRIM(?))
                LEFT JOIN student_projects sp ON sp.project_id = p.id AND LOWER(TRIM(sp.Email)) = LOWER(TRIM(?))
                WHERE otm.Email IS NOT NULL OR sp.Email IS NOT NULL
                ORDER BY pf.created_at DESC, pf.id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('ss', $email, $email);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}