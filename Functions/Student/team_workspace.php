<?php
require_once __DIR__ . '/team_bootstrap.php';

/*
| Team Workspace (student side)
| The same workspace the organization sees (Kanban board, task details, shared files, team chat, final report),
| saved on the server by Backend/TeamWorkspace.php. Only the buttons follow the student's rules:
|   the organization gives the tasks; each student moves only their own task:
|   Start (To Do -> In Progress), Send for Review (note + link + files), Take Back, To Do.
|   The organization approves tasks (Done) and asks for the final report; then the team leader sends it.
*/

$workspaceEmail = trim((string) ($user['Email'] ?? $user['email'] ?? ''));
if ($workspaceEmail === '') {
    http_response_code(403);
    exit('Student email not found in session.');
}

// Enforce membership and completed-project lock on mutating POST/AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reqTeamId = (int) ($_POST['team_id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
    $reqAction = strtolower(trim((string) ($_POST['action'] ?? '')));
    $readOnlyActions = ['load', 'view_report'];

    if ($reqTeamId > 0 && !in_array($reqAction, $readOnlyActions, true)) {
        $checkTeam = $teamRepository->team($workspaceEmail, $reqTeamId);
        if (!$checkTeam) {
            http_response_code(403);
            exit('You are not a member of this team.');
        }

        $checkReport = function_exists('twReport') ? twReport($conn, $reqTeamId) : [];
        $teamCompleted = strtolower((string) ($checkTeam['status'] ?? '')) === 'completed'
            || strtolower((string) ($checkReport['status'] ?? '')) === 'accepted';
        if ($teamCompleted) {
            http_response_code(409);
            exit('Project is completed. Workspace changes are locked.');
        }
    }
}

// AJAX actions (load, send_message, move_task, task_detail, upload_file, delete_file, submit_report)
twHandleRequest($conn, $user);

$id = (int) ($_GET['id'] ?? $_GET['team_id'] ?? 0);
$team = $id > 0 ? $teamRepository->team($workspaceEmail, $id) : null;
if (!$team) {
    http_response_code(404);
    exit('Team not found or you are not a member.');
}
$members = $teamRepository->members($workspaceEmail, $id);
$isLeader = !empty($team['is_leader']);
$report = function_exists('twReport') ? twReport($conn, $id) : [];
$isCompleted = strtolower((string) ($team['status'] ?? '')) === 'completed'
    || strtolower((string) ($report['status'] ?? '')) === 'accepted';

// data for Assets/JS/Student/team_workspace.js (the same shape the organization's workspace uses)
$wsData = [
    'id'         => $id,
    'name'       => $team['name'],
    'project'    => $team['project_title'],
    'status'     => $isCompleted ? 'completed' : strtolower((string) $team['status']),
    'deadline'   => (string) ($team['deadline'] ?? ''),
    'me'         => strtolower($workspaceEmail),
    'isLeader'   => $isLeader,
    'leaderName' => $team['leader_name'],
    'members'    => array_map(fn($m) => [
        'name'   => $m['name'],
        'email'  => strtolower((string) $m['Email']),
        'leader' => strtolower((string) $m['Email']) === strtolower((string) $team['leader_email']),
    ], $members),
    'tasks'      => twTasks($conn, $id),
];

$orgCss = __DIR__ . '/../../Assets/CSS/Organization/teams.css';
$stuCss = __DIR__ . '/../../Assets/CSS/Student/team_workspace.css';
$stuJs  = __DIR__ . '/../../Assets/JS/Student/team_workspace.js';

$pageTitle = 'Team Workspace | SkillBridge';
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Organization/teams.css?v=' . (is_file($orgCss) ? filemtime($orgCss) : time()) . '">'
           . '<link rel="stylesheet" href="../../Assets/CSS/flash-toast.css">'
           . '<link rel="stylesheet" href="../../Assets/CSS/Student/team_workspace.css?v=' . (is_file($stuCss) ? filemtime($stuCss) : time()) . '">';
include __DIR__ . '/../../Includes/actor_sidebar/student_sidebar.php';
include __DIR__ . '/../../Includes/actor_layout/actor_header.php';
?>
<main class="content">
    <section class="tw-page" id="twPage">

        <div class="tw-topbar">
            <a class="tw-back" href="teams.php"><span class="material-symbols-outlined">arrow_back</span> Back to Teams</a>
            <div class="tw-crumbs">
                <a href="teams.php">Teams</a><span class="material-symbols-outlined">chevron_right</span>
                <a href="view_team.php?id=<?= $id ?>"><?= teamEsc($team['name']) ?></a><span class="material-symbols-outlined">chevron_right</span>
                <strong>Workspace</strong>
            </div>
        </div>

        <div class="tw-hero">
            <div>
                <div class="tw-kicker"><span class="material-symbols-outlined">rocket_launch</span><span id="twPhase"></span></div>
                <h2><?= teamEsc($team['project_title']) ?></h2>
                <div class="tw-team-line">
                    <div class="tw-avs" id="twAvatars"></div>
                    <span><?= teamEsc($team['name']) ?> · <?= count($members) ?> members<?= $isLeader ? ' · You are the team leader' : '' ?></span>
                </div>
            </div>
            <div class="tw-progress-card">
                <div class="tw-pc-row"><span>Overall Progress</span><strong id="twPct"><?= $isCompleted ? '100%' : '0%' ?></strong></div>
                <div class="tw-pc-bar"><span id="twBar"></span></div>
                <div class="tw-pc-row small"><span id="twDone"></span><span id="twPending"></span></div>
            </div>
        </div>

        <!-- final report: requested / sent / sent back / accepted (the leader sends it from here) -->
        <div class="tw-report-bar" id="twReportBar" hidden></div>

        <div class="tw-layout tasks-only" id="twLayout">
            <!-- Kanban -->
            <div class="tw-board-wrap">
                <div class="tw-board-head">
                    <h3><span class="material-symbols-outlined">view_kanban</span> Kanban Board</h3>
                    <div class="tw-board-actions">
                        <select class="tw-select" id="twMemberFilter" aria-label="Filter by member">
                            <option value="all">All members</option>
                            <option value="me">My tasks</option>
                        </select>
                        <button type="button" class="tm-btn" id="twChatToggle"><span class="material-symbols-outlined">chat_bubble</span><span>Team Chat</span></button>
                    </div>
                </div>
                <div class="tw-board" id="twBoard"></div>
                <div class="tw-chat-err" id="twBoardErr"></div>

                <!-- Shared Assets -->
                <div class="tw-assets">
                    <h3 class="tw-sec-title"><span class="material-symbols-outlined">folder_open</span> Shared Assets</h3>
                    <div class="tw-assets-grid<?= $isCompleted ? ' one' : '' ?>">
                        <div class="tw-files">
                            <div class="tw-files-head">
                                <span>Team Files</span>
                                <span class="tw-files-count" id="twFilesCount"></span>
                            </div>
                            <div id="twFiles"></div>
                        </div>
                        <?php if (!$isCompleted): ?>
                            <label class="tw-drop" id="twDrop">
                                <input type="file" id="twFileInput" multiple hidden
                                       accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.csv,.png,.jpg,.jpeg,.gif,.webp,.zip,.mp4,.fig">
                                <span class="material-symbols-outlined">cloud_upload</span>
                                <strong>Upload New Assets</strong>
                                <span>Drag and drop files here or click to browse (max 10MB each)</span>
                            </label>
                        <?php endif; ?>
                    </div>
                    <div class="tw-upload-err" id="twUploadErr"></div>
                </div>

                <!-- Final Report (filled by the script) -->
                <div class="tw-assets">
                    <h3 class="tw-sec-title"><span class="material-symbols-outlined">description</span> Final Report</h3>
                    <div class="tw-rep-card" id="twRepCard">
                        <div id="twReport"></div>
                        <?php if (!$isCompleted): ?>
                            <form class="tw-rep-form" id="twRepForm" novalidate hidden>
                                <div class="tw-rep-lock" id="twRepLock"><span class="material-symbols-outlined">lock</span><span id="twRepLockText"></span></div>
                                <div class="tw-rep-grid">
                                    <div class="tm-field">
                                        <label class="tm-f-label" for="twRepFile">Report file <span class="req">*</span></label>
                                        <label class="tw-rep-drop" for="twRepFile">
                                            <span class="material-symbols-outlined">upload_file</span>
                                            <b id="twRepFileName">Choose the report file</b>
                                            <small>PDF, DOC, DOCX or ZIP · up to 10MB</small>
                                        </label>
                                        <input type="file" id="twRepFile" accept=".pdf,.doc,.docx,.zip" hidden>
                                    </div>
                                    <div class="tm-field">
                                        <label class="tm-f-label" for="twRepSummary">Summary <span class="req">*</span></label>
                                        <textarea id="twRepSummary" class="tm-input" rows="4" maxlength="2000" placeholder="What the team built, the main results and links (20 to 2000 characters)."></textarea>
                                        <div class="tm-hint"><span id="twRepCount">0</span> / 2000</div>
                                    </div>
                                </div>
                                <div class="tw-rep-foot">
                                    <div class="tm-err" id="twRepErr"></div>
                                    <button type="submit" class="tm-btn solid" id="twRepSend"><span class="material-symbols-outlined">send</span><span>Submit Final Report</span></button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Chat -->
            <aside class="tw-chat" id="twChat">
                <div class="tw-chat-head"><h3>Team Discussion</h3></div>
                <div class="tw-msgs" id="twMsgs"></div>
                <?php if (!$isCompleted): ?>
                    <form class="tw-send" id="twSend">
                        <input type="text" id="twInput" placeholder="Type a message to the team…" autocomplete="off" maxlength="500">
                        <button type="submit" aria-label="Send"><span class="material-symbols-outlined">send</span></button>
                    </form>
                <?php else: ?>
                    <div class="tw-chat-locked"><span class="material-symbols-outlined">lock</span>The project is completed, so the chat is closed.</div>
                <?php endif; ?>
                <div class="tw-chat-err" id="twChatErr"></div>
            </aside>
        </div>
    </section>
</main>

<!-- Task details -->
<div class="tm-overlay" id="twDetailModal">
    <div class="tm-modal" role="dialog" aria-modal="true" style="width:min(560px,100%);">
        <div class="tm-modal-head">
            <div class="tm-modal-icon"><span class="material-symbols-outlined">task_alt</span></div>
            <div><h3 id="twDetailTitle"></h3><p id="twDetailSub"></p></div>
            <button type="button" class="tm-x" data-close-detail aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div class="tm-modal-body" id="twDetailBody"></div>
        <div class="tm-modal-foot" id="twDetailFoot"></div>
    </div>
</div>

<!-- Send for Review -->
<div class="tm-overlay" id="twReviewModal">
    <form class="tm-modal" id="twReviewForm" style="width:min(480px,100%);" novalidate>
        <div class="tm-modal-head">
            <div class="tm-modal-icon" style="background:#dbeafe;color:#1d4ed8;"><span class="material-symbols-outlined">send</span></div>
            <div><h3>Send for Review</h3><p id="twReviewTitle"></p></div>
            <button type="button" class="tm-x" data-close-review aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div class="tm-modal-body">
            <div class="tm-field">
                <label class="tm-f-label" for="twReviewNote">What did you do? <span class="req">*</span></label>
                <textarea id="twReviewNote" class="tm-input" rows="3" maxlength="500" placeholder="e.g. Made the login page with the error messages."></textarea>
            </div>
            <div class="tm-field">
                <label class="tm-f-label" for="twReviewLink">Link <span class="tm-opt">(optional)</span></label>
                <input type="url" id="twReviewLink" class="tm-input" maxlength="300" placeholder="https://github.com/… or a Google Drive / Figma link">
            </div>
            <div class="tm-field">
                <label class="tm-f-label" for="twReviewFile">Attach files <span class="tm-opt">(optional)</span></label>
                <input type="file" id="twReviewFile" class="tm-input tw-t-file" multiple
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg,.gif,.webp,.zip,.fig,.mp4">
                <div class="tm-hint">Screenshots, documents or a zip of your work. Up to 10MB each. The organization sees them in the task.</div>
            </div>
            <div class="tm-err" id="twReviewErr"></div>
        </div>
        <div class="tm-modal-foot">
            <button type="button" class="tm-btn" data-close-review>Cancel</button>
            <button type="submit" class="tm-btn solid"><span class="material-symbols-outlined">send</span>Send for Review</button>
        </div>
    </form>
</div>

<!-- Remove a shared file? -->
<div class="tm-overlay" id="twFileDelModal">
    <div class="tm-modal" role="dialog" aria-modal="true" style="width:min(420px,100%);">
        <div class="tm-modal-head">
            <div class="tm-modal-icon" style="background:#fee2e2;color:#dc2626;"><span class="material-symbols-outlined">delete</span></div>
            <div><h3>Remove this file?</h3><p id="twFileDelName"></p></div>
        </div>
        <div class="tm-modal-body">
            <p style="margin:0;font-size:14px;color:#334155;">The file is removed for the whole team. This can’t be undone.</p>
            <div class="tm-err" id="twFileDelErr"></div>
        </div>
        <div class="tm-modal-foot">
            <button type="button" class="tm-btn" data-close-filedel>Cancel</button>
            <button type="button" class="tm-btn solid" id="twFileDelOk" style="background:#dc2626;border-color:#dc2626;"><span class="material-symbols-outlined">delete</span>Remove</button>
        </div>
    </div>
</div>

<script>
    const WS_DATA = <?= json_encode($wsData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="../../Assets/JS/Student/team_workspace.js?v=<?= is_file($stuJs) ? filemtime($stuJs) : time() ?>"></script>
<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>