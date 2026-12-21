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

<main class="proposal-page">
    <?php projectRenderToast(projectToast()); ?>

    <div class="proposal-header">
        <a href="view_project.php?id=<?= (int) $id ?>" class="back-link">&larr; Back to Project</a>
        <h1>Submit Proposal</h1>
        <p><?= projectEsc($project['title'] ?? 'Project') ?></p>
    </div>

    <?php if (!empty($tags)): ?>
        <section class="proposal-project-tags">
            <h3>Required / Project Technologies (from organization)</h3>
            <div class="tag-list">
                <?php foreach ($tags as $tag): ?>
                    <span class="tag-pill"><?= projectEsc($tag) ?></span>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($applied): ?>
        <div class="proposal-notice">
            <p>You have already submitted a proposal for this project.</p>
            <a href="view_project.php?id=<?= (int) $id ?>" class="btn-secondary">View Project</a>
        </div>
    <?php else: ?>
        <form id="proposalForm" class="proposal-form" action="project_action.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= projectEsc($projectCsrf) ?>">
            <input type="hidden" name="action" value="submit_proposal">
            <input type="hidden" name="project_id" value="<?= (int) $id ?>">

            <div class="form-group">
                <label for="proposalTitle">Proposal Title <span class="req">*</span></label>
                <input type="text" id="proposalTitle" name="title" maxlength="255" required placeholder="e.g., Responsive Redesign & API Integration Plan">
            </div>

            <div class="form-group">
                <label for="proposalRole">Preferred Role <span class="req">*</span></label>
                <select id="proposalRole" name="role" required>
                    <option value="">Select a role</option>
                    <option value="Frontend Developer">Frontend Developer</option>
                    <option value="Backend Developer">Backend Developer</option>
                    <option value="Full-Stack Developer">Full-Stack Developer</option>
                    <option value="UI/UX Designer">UI/UX Designer</option>
                    <option value="QA Tester">QA Tester</option>
                    <option value="Project Lead">Project Lead</option>
                </select>
            </div>

            <div class="form-group">
                <label for="proposalIntro">Description / Introduction <span class="req">*</span></label>
                <textarea id="proposalIntro" name="introduction" rows="4" maxlength="2500" required placeholder="Briefly introduce yourself and why you are a good fit (15-2500 characters)."></textarea>
            </div>

            <div class="form-group">
                <label for="proposalApproach">Solution Approach <span class="req">*</span></label>
                <textarea id="proposalApproach" name="approach" rows="6" maxlength="4000" required placeholder="Explain how you plan to solve the project requirements (15-4000 characters)."></textarea>
            </div>

            <div class="form-group">
                <label for="proposalSkills">Your Relevant Skills (Optional)</label>
                <input type="text" id="proposalSkills" name="skills" placeholder="Separate multiple skills with commas (e.g., PHP, MySQL, React)">
                <small class="field-hint">Type skills separated by commas. Live tags will appear below.</small>
                <div id="proposalSkillPreview" class="skill-preview-tags"></div>
            </div>

            <?php if ($projectRepo->supportsProposalAttachment()): ?>
                <div class="form-group">
                    <label for="proposalFile">Supporting Document / Portfolio (PDF, JPG, PNG, WebP, up to 5 MB)</label>
                    <div class="file-upload-row">
                        <input type="file" id="proposalFile" name="portfolio_attachment" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        <span id="proposalFileLabel">Click to select a PDF or image</span>
                        <button type="button" id="proposalClearFile" class="btn-clear-file" hidden>Remove</button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a href="view_project.php?id=<?= (int) $id ?>" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Submit Proposal</button>
            </div>
        </form>
    <?php endif; ?>
</main>

<script>
const proposalForm = document.getElementById('proposalForm');
const proposalSkillsInput = document.getElementById('proposalSkills');
const proposalSkillPreview = document.getElementById('proposalSkillPreview');
const proposalFileInput = document.getElementById('proposalFile');
const proposalFileLabel = document.getElementById('proposalFileLabel');
const proposalClearFile = document.getElementById('proposalClearFile');

const proposalHasLetters = /[A-Za-z]/;
const proposalAllowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
const proposalMaxBytes = 5 * 1024 * 1024;
const defaultFilePrompt = 'Click to select a PDF or image';

function failField(el, message) {
    if (!el) return false;
    el.setCustomValidity(message);
    el.reportValidity();
    el.focus();
    return false;
}

function checkTextField(el, label, minLen, maxLen) {
    if (!el) return true;
    const val = (el.value || '').trim();
    if (val.length < minLen || val.length > maxLen) {
        return failField(el, `${label} must be between ${minLen} and ${maxLen} characters.`);
    }
    if (!proposalHasLetters.test(val)) {
        return failField(el, `${label} must include letters (not only numbers or symbols).`);
    }
    el.setCustomValidity('');
    return true;
}

function parseSkills(raw) {
    const seen = new Set();
    const list = [];
    (raw || '').split(',').forEach(part => {
        const clean = part.trim();
        if (!clean) return;
        const key = clean.toLowerCase();
        if (!seen.has(key)) {
            seen.add(key);
            list.push(clean);
        }
    });
    return list;
}

function renderSkillPreview() {
    if (!proposalSkillPreview || !proposalSkillsInput) return;
    proposalSkillPreview.replaceChildren();
    parseSkills(proposalSkillsInput.value).forEach(skill => {
        const badge = document.createElement('span');
        badge.className = 'tag-pill';
        badge.textContent = skill;
        proposalSkillPreview.appendChild(badge);
    });
}

function checkSkills(el) {
    if (!el) return true;
    const items = parseSkills(el.value);
    for (const item of items) {
        if (item.length < 2 || item.length > 100 || !proposalHasLetters.test(item)) {
            return failField(el, `Skill "${item}" must be 2–100 characters and include letters.`);
        }
    }
    el.setCustomValidity('');
    return true;
}

function checkFile(file) {
    if (!file || !proposalFileInput) return true;
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!proposalAllowedExts.includes(ext)) {
        return failField(proposalFileInput, 'Select a PDF, JPG, PNG, or WebP file.');
    }
    if (file.size < 1 || file.size > proposalMaxBytes) {
        return failField(proposalFileInput, 'File must be between 1 byte and 5 MB.');
    }
    proposalFileInput.setCustomValidity('');
    return true;
}

if (proposalSkillsInput) {
    proposalSkillsInput.addEventListener('input', renderSkillPreview);
    proposalSkillsInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            renderSkillPreview();
        }
    });
    renderSkillPreview();
}

if (proposalFileInput) {
    proposalFileInput.addEventListener('change', () => {
        const file = proposalFileInput.files[0];
        if (!file) {
            proposalFileLabel.textContent = defaultFilePrompt;
            proposalClearFile.hidden = true;
            proposalFileInput.setCustomValidity('');
            return;
        }
        if (!checkFile(file)) {
            proposalFileInput.value = '';
            proposalFileLabel.textContent = defaultFilePrompt;
            proposalClearFile.hidden = true;
            return;
        }
        proposalFileLabel.textContent = file.name;
        proposalClearFile.hidden = false;
    });

    if (proposalClearFile) {
        proposalClearFile.addEventListener('click', () => {
            proposalFileInput.value = '';
            proposalFileInput.setCustomValidity('');
            proposalFileLabel.textContent = defaultFilePrompt;
            proposalClearFile.hidden = true;
        });
    }
}

if (proposalForm) {
    proposalForm.querySelectorAll('input, textarea, select').forEach(el => {
        el.addEventListener('input', () => el.setCustomValidity(''));
        el.addEventListener('change', () => el.setCustomValidity(''));
    });

    proposalForm.addEventListener('submit', e => {
        const titleEl = document.getElementById('proposalTitle');
        const roleEl = document.getElementById('proposalRole');
        const introEl = document.getElementById('proposalIntro');
        const approachEl = document.getElementById('proposalApproach');

        if (!checkTextField(titleEl, 'Proposal Title', 3, 255) ||
            !checkTextField(introEl, 'Description', 15, 2500) ||
            !checkTextField(approachEl, 'Solution Approach', 15, 4000) ||
            !checkSkills(proposalSkillsInput)) {
            e.preventDefault();
            return;
        }

        if (roleEl && !roleEl.value.trim()) {
            failField(roleEl, 'Please select a preferred role.');
            e.preventDefault();
            return;
        }

        if (proposalFileInput && proposalFileInput.files[0] && !checkFile(proposalFileInput.files[0])) {
            e.preventDefault();
        }
    });
}
</script>

<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>