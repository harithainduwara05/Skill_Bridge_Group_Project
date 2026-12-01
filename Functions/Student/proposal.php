<?php
require_once __DIR__ . '/project_bootstrap.php';
$id = projectValidId($_GET['project_id'] ?? null);
$project = $id ? $projectRepo->find($id) : null;
if (!$project) {
    http_response_code(404);
    exit('Project not found or unavailable.');
}
$applied = $projectRepo->alreadyApplied($projectEmail, $id);
$tags = array_filter(array_map('trim', explode(',', (string) ($project['technology_tags'] ?? ''))));
$pageTitle = 'Submit Proposal | SkillBridge';
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Student/dashboard.css">'
    . '<link rel="stylesheet" href="../../Assets/CSS/Student/projects.css">'
    . '<link rel="stylesheet" href="../../Assets/CSS/Student/proposal.css">';
include __DIR__ . '/../../Includes/actor_sidebar/student_sidebar.php';
include __DIR__ . '/../../Includes/actor_layout/actor_header.php';
?>
<main class="content proposal-page">
    <?php projectRenderToast(projectToast()); ?>
    <div class="proposal-header">
        <div class="breadcrumb"><a href="projects.php">Projects</a><span>&gt;</span><a href="view_project.php?id=<?= $id ?>">View Project</a><span>&gt;</span><strong>Submit Proposal</strong></div>
        <h1>New Proposal Submission</h1>
        <p>Detailed approach and optional supporting attachment for this project opportunity.</p>
    </div>
    <?php if ($applied): ?>
        <p class="project-alert">You have already submitted an application for this project.</p>
        <a class="btn-secondary" href="view_project.php?id=<?= $id ?>">Back to Project</a>
    <?php else: ?>
        <form action="project_action.php" method="post" enctype="multipart/form-data" id="studentProposalForm">
            <input type="hidden" name="csrf" value="<?= projectEsc($projectCsrf) ?>">
            <input type="hidden" name="action" value="apply">
            <input type="hidden" name="project_id" value="<?= $id ?>">
            <div class="proposal-layout">
                <div class="proposal-left">
                    <div class="proposal-card">
                        <label for="proposalTitle">Proposal Title</label>
                        <input id="proposalTitle" name="title" type="text" minlength="3" maxlength="255" placeholder="e.g. Building an AI Dashboard System" required>
                        <label for="proposalIntro">Description</label>
                        <textarea id="proposalIntro" name="introduction" rows="5" minlength="15" maxlength="2500" placeholder="Introduce yourself and explain why you are a good fit..." required></textarea>
                        <label for="proposalApproach">Solution Approach</label>
                        <textarea id="proposalApproach" name="approach" rows="6" minlength="15" maxlength="4000" placeholder="Explain your workflow, tools, and methodology..." required></textarea>
                    </div>
                    <div class="bottom-grid">
                        <div class="mini-card proposal-skills-card">
                            <h3>Technologies Used</h3>
                            <div class="skill-tags"><?php foreach ($tags as $tag): ?><span><?= projectEsc($tag) ?></span><?php endforeach; ?></div>
                            <label for="proposalSkills">Your Relevant Skills (comma-separated)</label>
                            <input id="proposalSkills" class="proposal-skills-input" type="text" name="skills" maxlength="600" placeholder="PHP, MySQL, React" aria-label="Relevant skills separated by commas">
                            <div class="skill-tags" id="proposalSkillPreview" style="margin-top:10px;" aria-label="Your relevant skills tags"></div>
                        </div>
                        <div class="mini-card">
                            <h3>Role Interested In</h3>
                            <select name="role" class="role-select" required>
                                <option value="">Select project role...</option>
                                <?php foreach (['Frontend Developer', 'Backend Engineer', 'UI/UX Designer', 'Data Analyst', 'AI Engineer', 'Project Manager', 'QA Engineer', 'Other Contributor'] as $role): ?>
                                    <option value="<?= projectEsc($role) ?>"><?= projectEsc($role) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="proposal-right">
                    <div class="upload-card">
                        <h2><i class="fa-solid fa-paperclip"></i> Attachments (Optional)</h2>
                        <p>Optional: Attach a resume, portfolio, or supporting document (PDF, JPG, PNG, or WebP, up to 5 MB).</p>
                        <label class="upload-box" for="proposalAttachment">
                            <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                            <strong>Choose an optional attachment</strong>
                            <small id="proposalFileLabel">No file required — click to select a PDF or image</small>
                            <input id="proposalAttachment" name="portfolio_attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                        </label>
                        <button class="proposal-clear-file" id="proposalClearFile" type="button" hidden>Remove selected file</button>
                    </div>
                    <div class="summary-card">
                        <h3>Submission Summary</h3>
                        <p><?= projectEsc($project['title']) ?></p>
                        <button type="submit" class="submit-btn">Submit Proposal <i class="fa-solid fa-paper-plane"></i></button>
                        <small>By submitting, you agree to our Student Professional Standards.</small>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</main>
<script>
const proposalForm = document.getElementById('studentProposalForm');
const proposalFileInput = document.getElementById('proposalAttachment');
const proposalFileLabel = document.getElementById('proposalFileLabel');
const proposalClearFile = document.getElementById('proposalClearFile');
const proposalSkillsInput = document.getElementById('proposalSkills');
const proposalSkillPreview = document.getElementById('proposalSkillPreview');
const proposalHasLetters = /[A-Za-z]/;
const proposalAllowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
const proposalMaxBytes = 5 * 1024 * 1024;
const defaultProposalFilePrompt = 'No file required — click to select a PDF or image';

function failProposalField(el, message) {
    if (!el) return false;
    el.setCustomValidity(message);
    el.reportValidity();
    el.focus();
    return false;
}

function parseProposalSkills(rawValue) {
    const seen = new Set();
    const result = [];
    (rawValue || '').split(',').forEach(part => {
        const clean = part.trim();
        if (!clean) return;
        const key = clean.toLowerCase();
        if (!seen.has(key)) {
            seen.add(key);
            result.push(clean);
        }
    });
    return result;
}

function renderProposalSkillPreview() {
    if (!proposalSkillPreview || !proposalSkillsInput) return;
    const skills = parseProposalSkills(proposalSkillsInput.value);
    proposalSkillPreview.replaceChildren();
    skills.forEach(skill => {
        const badge = document.createElement('span');
        badge.textContent = skill;
        proposalSkillPreview.appendChild(badge);
    });
}

function validateProposalText(el, label, minLen, maxLen) {
    if (!el) return true;
    const val = (el.value || '').trim();
    if (val.length < minLen || val.length > maxLen) {
        return failProposalField(el, `${label} must be between ${minLen} and ${maxLen} characters.`);
    }
    if (!proposalHasLetters.test(val)) {
        return failProposalField(el, `${label} cannot contain only numbers or symbols; please include letters.`);
    }
    el.setCustomValidity('');
    return true;
}

function validateProposalSkills(el) {
    if (!el) return true;
    const raw = (el.value || '').trim();
    if (!raw) {
        el.setCustomValidity('');
        return true;
    }
    const items = raw.split(',').map(s => s.trim()).filter(Boolean);
    for (const item of items) {
        if (item.length < 2 || item.length > 100 || !proposalHasLetters.test(item)) {
            return failProposalField(el, `Skill "${item}" must be 2–100 characters and include letters (not numbers only).`);
        }
    }
    el.setCustomValidity('');
    return true;
}

function validateProposalAttachmentFile(file) {
    if (!file) return true;
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!proposalAllowedExts.includes(ext)) {
        return failProposalField(proposalFileInput, 'Select a PDF, JPG, PNG, or WebP file.');
    }
    if (file.size < 1 || file.size > proposalMaxBytes) {
        return failProposalField(proposalFileInput, 'File must be greater than 0 bytes and 5 MB or smaller.');
    }
    proposalFileInput.setCustomValidity('');
    return true;
}

if (proposalSkillsInput) {
    proposalSkillsInput.addEventListener('input', renderProposalSkillPreview);
    proposalSkillsInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            renderProposalSkillPreview();
        }
    });
    renderProposalSkillPreview();
}

if (proposalForm) {
    proposalForm.querySelectorAll('input, textarea, select').forEach(el => {
        el.addEventListener('input', () => el.setCustomValidity(''));
        el.addEventListener('change', () => el.setCustomValidity(''));
    });

    proposalForm.addEventListener('submit', event => {
        const titleEl = document.getElementById('proposalTitle');
        const introEl = document.getElementById('proposalIntro');
        const approachEl = document.getElementById('proposalApproach');
        const roleEl = proposalForm.querySelector('select[name="role"]');

        if (!validateProposalText(titleEl, 'Proposal Title', 3, 255) ||
            !validateProposalText(introEl, 'Description', 15, 2500) ||
            !validateProposalText(approachEl, 'Solution Approach', 15, 4000) ||
            !validateProposalSkills(proposalSkillsInput)) {
            event.preventDefault();
            return;
        }

        if (roleEl && !roleEl.value.trim()) {
            failProposalField(roleEl, 'Please select a project role.');
            event.preventDefault();
            return;
        }

        if (proposalFileInput && proposalFileInput.files && proposalFileInput.files[0]) {
            if (!validateProposalAttachmentFile(proposalFileInput.files[0])) {
                event.preventDefault();
            }
        }
    });
}

if (proposalFileInput) {
    proposalFileInput.addEventListener('change', () => {
        const file = proposalFileInput.files[0];
        if (!file) {
            proposalFileLabel.textContent = defaultProposalFilePrompt;
            proposalClearFile.hidden = true;
            proposalFileInput.setCustomValidity('');
            return;
        }
        if (!validateProposalAttachmentFile(file)) {
            proposalFileInput.value = '';
            proposalFileLabel.textContent = defaultProposalFilePrompt;
            proposalClearFile.hidden = true;
            return;
        }
        proposalFileLabel.textContent = file.name;
        proposalClearFile.hidden = false;
    });
    proposalClearFile.addEventListener('click', () => {
        proposalFileInput.value = '';
        proposalFileInput.setCustomValidity('');
        proposalFileLabel.textContent = defaultProposalFilePrompt;
        proposalClearFile.hidden = true;
    });
}
</script>
<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>
