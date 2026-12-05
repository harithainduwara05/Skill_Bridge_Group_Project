<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Config/db.php';
require_once __DIR__ . '/../../Session/Session.php';
require_once __DIR__ . '/../../Backend/TeamWorkspace.php';
require_once __DIR__ . '/../../Backend/Student/StudentTeamRepository.php';

require_role('student');
$user = current_user();
$email = $user['Email'] ?? $user['email'] ?? null;
if (!is_string($email) || $email === '') {
    http_response_code(403);
    exit('Student session is unavailable.');
}
$teamRepository = new StudentTeamRepository($conn);

function teamEsc(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function teamInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(substr($parts[0] ?? 'T', 0, 1) . substr($parts[1] ?? '', 0, 1));
}

// the same names the organization sees (org_teams.status: ontrack / behind / completed)
function teamStatus(string $value): string
{
    $labels = ['ontrack' => 'On Track', 'behind' => 'Behind Schedule', 'completed' => 'Completed'];
    $key = strtolower(trim($value));
    return $labels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $value));
}

// what is happening with the team now (the same steps the organization's Teams page shows)
function teamStage(mysqli $conn, array $team): string
{
    $id = (int) $team['id'];
    $status = strtolower((string) $team['status']);
    if ($status === 'completed') return 'Final report accepted – project completed';
    $report = twReport($conn, $id);
    if ($report && $report['status'] === 'submitted')         return 'Final report sent – waiting for review';
    if ($report && $report['status'] === 'changes_requested') return 'Final report sent back for changes';
    $tasks = twTasks($conn, $id);
    $done = count(array_filter($tasks, fn($t) => $t['col'] === 'done'));
    if ($tasks && $done === count($tasks)) {
        return twReportRequested($conn, $id) ? 'Final report requested' : 'All tasks done – waiting for the organization';
    }
    if (!empty($team['deadline']) && strtotime((string) $team['deadline']) < strtotime('today')) {
        $days = (int) floor((strtotime('today') - strtotime((string) $team['deadline'])) / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' past the deadline';
    }
    return '';
}

function teamDate(?string $value): string
{
    return $value ? date('d M Y', strtotime($value)) : 'Not set';
}