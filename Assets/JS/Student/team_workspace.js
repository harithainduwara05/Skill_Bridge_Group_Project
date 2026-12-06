/* =================================================================
   TEAM WORKSPACE (student side) – Functions/Student/team_workspace.php
   The same workspace as the organization (Assets/JS/Organization/teams.js):
   Kanban board, task details, shared files, team chat and the final report.
   Everything is saved on the server (Backend/TeamWorkspace.php).

   What a student can do (the same rules as TW_MOVES on the server):
     To Do -> In Progress ("Start")         In Progress -> Review ("Send for Review": note + link + files)
     In Progress -> To Do                   Review -> In Progress ("Take Back")
   Only the student who has the task (or the team leader) moves it.
   The organization approves tasks (Done), and asks for the final report; then the leader sends it.
================================================================= */
(function () {
    const D = WS_DATA;
    const URL_API = 'team_workspace.php?id=' + D.id;

    // ---------- small helpers ----------
    const COLORS = ['#1e3a5f', '#0f766e', '#7c3aed', '#b45309', '#be185d', '#2563eb', '#475569'];
    const esc = t => { const d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
    const initials = n => String(n || '').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0).toUpperCase()).join('');
    const colorFor = n => { let h = 0; for (const c of String(n)) h = (h * 31 + c.charCodeAt(0)) >>> 0; return COLORS[h % COLORS.length]; };
    const av = n => `<span class="tm-av" title="${esc(n)}" style="background:${colorFor(n)};">${esc(initials(n))}</span>`;
    const linkify = url => /^https?:\/\//i.test(url) ? `<a href="${esc(url)}" target="_blank" rel="noopener">${esc(url)}</a>` : esc(url);

    function toast(msg) {
        const el = document.createElement('div');
        el.className = 'flash-toast flash-success';
        el.innerHTML = '<div class="flash-icon-wrap"><span class="material-symbols-outlined">check_circle</span></div>' +
                       '<div class="flash-content"><div class="flash-title" style="font-weight:700;font-size:14px;"></div></div>';
        el.querySelector('.flash-title').textContent = msg;
        document.body.appendChild(el);
        setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 2500);
    }

    // POST to this page -> Backend/TeamWorkspace.php answers with JSON
    function api(action, data) {
        const fd = new FormData();
        fd.append('ws_action', action);
        fd.append('team_id', D.id);
        Object.keys(data || {}).forEach(k => fd.append(k, data[k]));
        return fetch(URL_API, { method: 'POST', body: fd }).then(r => r.json())
            .catch(() => ({ ok: false, message: 'Could not reach the server. Check your connection.' }));
    }

    // popups are moved to <body> so they cover the whole page
    document.querySelectorAll('.tm-overlay').forEach(o => document.body.appendChild(o));

    // ---------- page state ----------
    const COLS = [
        { key: 'todo',     label: 'To Do',       dot: '#6b7280' },
        { key: 'progress', label: 'In Progress', dot: '#ea580c' },
        { key: 'review',   label: 'Review',      dot: '#2563eb' },
        { key: 'done',     label: 'Done',        dot: '#16a34a' }];
    const COL_LABEL = { todo: 'To Do', progress: 'In Progress', review: 'Review', done: 'Done' };
    const STATUS_LABEL = { ontrack: 'On Track', behind: 'Behind Schedule', completed: 'Completed' };

    const fromServer = t => ({ id: String(t.id), title: t.title, description: t.description || '', col: t.col,
                               who: t.who || '', assignee: (t.assignee || '').toLowerCase(), due: t.due || '',
                               progress: t.progress, files: Number(t.files) || 0 });
    let tasks = D.tasks.map(fromServer);
    let files = [], messages = [], lastMsgId = 0, lastDate = '';
    let status = D.status;                   // ontrack | behind | completed
    let report = null;                       // the final report (or null)
    let reportRequested = false;             // the organization asked for the final report
    let loaded = false;                      // the first "load" came back
    let taskFilesOn = false;                 // team_files.task_id is in the database
    const completed = () => status === 'completed';

    // can I move this task? (my own task, or an open task: the one who starts it takes it)
    const canAct = t => !completed() && (!t.assignee || t.assignee === D.me);

    const board = document.getElementById('twBoard');
    const msgs  = document.getElementById('twMsgs');
    const input = document.getElementById('twInput');
    const memberFilter = document.getElementById('twMemberFilter');

    document.getElementById('twAvatars').innerHTML = D.members.slice(0, 5).map(m => av(m.name)).join('');
    memberFilter.innerHTML = '<option value="all">All members</option><option value="me">My tasks</option>' +
        D.members.map(m => `<option value="${esc(m.email)}">${esc(m.name)}</option>`).join('');

    // ---------------- Team Chat on / off ----------------
    const layout = document.getElementById('twLayout');
    const chat = document.getElementById('twChat');
    const chatToggle = document.getElementById('twChatToggle');
    function setChat(on) {
        layout.classList.toggle('tasks-only', !on);
        chatToggle.classList.toggle('on', on);
        chatToggle.querySelector('span:last-child').textContent = on ? 'Hide Chat' : 'Team Chat';
        if (on) { msgs.scrollTop = msgs.scrollHeight; if (input) setTimeout(() => input.focus({ preventScroll: true }), 300); }
    }
    chatToggle.addEventListener('click', () => {
        const on = layout.classList.contains('tasks-only');
        setChat(on);
        if (on && window.innerWidth <= 1150) chat.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // ---------------- Kanban ----------------
    function dueLabel(t) {
        if (!t.due) return '';
        const days = Math.round((new Date(t.due + 'T00:00:00') - new Date(new Date().toDateString())) / 86400000);
        if (t.col === 'done') return new Date(t.due + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        if (days < 0)  return `<span class="late">${Math.abs(days)}d overdue</span>`;
        if (days === 0) return '<span class="late">Due today</span>';
        if (days === 1) return 'Due tomorrow';
        return 'Due in ' + days + 'd';
    }

    // the buttons a student sees on a card (and in the task details)
    function actionButtons(t) {
        if (!canAct(t)) return '';
        if (t.col === 'todo')     return `<button type="button" class="tw-act-go" data-move="${esc(t.id)}" data-col="progress"><span class="material-symbols-outlined">play_arrow</span>Start</button>`;
        if (t.col === 'progress') return `<button type="button" class="tw-act-plain" data-move="${esc(t.id)}" data-col="todo"><span class="material-symbols-outlined">undo</span>To Do</button>
                                          <button type="button" class="tw-open-review" data-move="${esc(t.id)}" data-col="review"><span class="material-symbols-outlined">send</span>Send for Review</button>`;
        if (t.col === 'review')   return `<button type="button" class="tw-act-plain" data-move="${esc(t.id)}" data-col="progress"><span class="material-symbols-outlined">undo</span>Take Back</button>`;
        return '';
    }

    function renderBoard() {
        renderReportBar();
        renderReport();
        const f = memberFilter.value;
        const show = t => f === 'all' || (f === 'me' ? t.assignee === D.me : t.assignee === f);
        board.innerHTML = COLS.map(c => {
            const items = tasks.filter(t => t.col === c.key && show(t));
            return `
            <div class="tw-col" data-col="${c.key}">
                <div class="tw-col-head">
                    <span><span class="dot" style="background:${c.dot}"></span>${c.label}</span>
                    <span class="tw-col-count">${items.length}</span>
                </div>
                ${items.length ? items.map(t => `
                    <div class="tw-card ${t.col}${t.assignee === D.me ? ' mine' : ''}" draggable="false" data-id="${esc(t.id)}">
                        ${t.assignee === D.me ? '<span class="tw-mine">Your task</span>' : (!t.assignee && canAct(t) ? '<span class="tw-mine open">Open task</span>' : '')}
                        <div class="tw-card-title">${esc(t.title)}</div>
                        ${t.description ? `<div class="tw-card-desc">${esc(t.description)}</div>` : ''}
                        ${t.col === 'progress' ? `<div class="tw-card-bar"><span style="width:${Number(t.progress) || 0}%"></span></div>` : ''}
                        <div class="tw-card-foot">
                            <span class="left">${t.due ? '<span class="material-symbols-outlined">event</span>' + dueLabel(t) : ''}
                                ${t.files ? `<span class="tw-card-clip" title="${t.files} attachment${t.files === 1 ? '' : 's'}"><span class="material-symbols-outlined">attach_file</span>${t.files}</span>` : ''}</span>
                            ${t.who ? av(t.who) : ''}
                        </div>
                        ${actionButtons(t) ? `<div class="tw-card-actions">${actionButtons(t)}</div>` : ''}
                    </div>`).join('') : '<div class="tw-col-empty">No tasks</div>'}
            </div>`;
        }).join('');

        const done = tasks.filter(t => t.col === 'done').length;
        const pct = completed() ? 100 : (tasks.length ? Math.round(done / tasks.length * 100) : 0);
        document.getElementById('twPct').textContent = pct + '%';
        document.getElementById('twBar').style.width = pct + '%';
        document.getElementById('twDone').textContent = done + ' tasks done';
        document.getElementById('twPending').textContent = (tasks.length - done) + ' pending';
        document.getElementById('twPhase').textContent = STATUS_LABEL[status] || 'On Track';
    }
    memberFilter.addEventListener('change', renderBoard);

    // move a task (In Progress -> Review asks what was done first)
    function moveTask(id, col) {
        const t = tasks.find(x => x.id === String(id));
        if (!t || t.col === col) return;
        if (col === 'review') { openReview(t); return; }
        sendMove(t, col, {});
    }
    function sendMove(t, col, extra) {
        const err = document.getElementById('twBoardErr');
        err.textContent = '';
        return api('move_task', Object.assign({ task_id: t.id, col: col }, extra)).then(res => {
            if (!res.ok) { err.textContent = res.message; return res; }
            tasks = res.tasks.map(fromServer);
            renderBoard();
            toast(col === 'progress' && t.col === 'todo' ? 'Task started' : col === 'review' ? 'Sent to the organization for review'
                  : col === 'todo' ? 'Moved back to To Do' : 'Taken back from Review');
            refreshFromServer();
            return res;
        });
    }

    // click a button on a card -> move; click the card -> task details
    board.addEventListener('click', e => {
        const mv = e.target.closest('[data-move]');
        if (mv) { e.stopPropagation(); moveTask(mv.dataset.move, mv.dataset.col); return; }
        const card = e.target.closest('.tw-card');
        if (card) openTaskDetail(card.dataset.id);
    });

    // ---------------- Task details ----------------
    const detailModal = document.getElementById('twDetailModal');
    let detailId = null;
    function fileFrom(f) {
        if (f.org) return 'From the organization';
        return (f.email || '').toLowerCase() === D.me ? 'From you' : 'From ' + f.who;
    }

    function openTaskDetail(id) {
        const t = tasks.find(x => x.id === String(id));
        if (!t) return;
        detailId = t.id;
        document.getElementById('twDetailTitle').textContent = t.title;
        document.getElementById('twDetailSub').textContent = COL_LABEL[t.col] + (t.who ? ' · ' + t.who : ' · Not given to anyone yet');
        document.getElementById('twDetailBody').innerHTML = '<div class="tw-d-empty">Loading…</div>';
        document.getElementById('twDetailFoot').innerHTML = '';
        detailModal.classList.add('open');

        api('task_detail', { task_id: t.id }).then(res => {
            if (!res.ok) { document.getElementById('twDetailBody').innerHTML = `<div class="tm-err">${esc(res.message)}</div>`; return; }
            const tk = Object.assign({}, t, res.task ? fromServer(res.task) : {}), sub = res.submission;
            const due = tk.due ? new Date(tk.due + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : 'No due date';
            const canAttach = res.task_files && canAct(tk) && (tk.col === 'todo' || tk.col === 'progress');
            document.getElementById('twDetailBody').innerHTML = `
                <div class="tw-d-grid">
                    <div><span>Status</span><b>${esc(COL_LABEL[tk.col])}</b></div>
                    <div><span>Assigned to</span><b>${esc(tk.who || '—')}</b></div>
                    <div><span>Due date</span><b>${esc(due)}</b></div>
                </div>
                ${tk.description ? `<div class="tw-d-sec"><h4>Task</h4><p>${esc(tk.description)}</p></div>` : ''}
                <div class="tw-d-sec">
                    <h4>Sent for review</h4>
                    ${sub ? `<div class="tw-d-sub">
                                <p>${esc(sub.note)}</p>
                                ${sub.link ? `<div class="tw-d-link"><span class="material-symbols-outlined">link</span>${linkify(sub.link)}</div>` : ''}
                                <small>Sent by ${esc(sub.who)} · ${esc(sub.when)}</small>
                             </div>`
                          : '<div class="tw-d-empty">Not sent for review yet.</div>'}
                </div>
                <div class="tw-d-sec">
                    <h4>Attachments</h4>
                    ${res.files.length ? res.files.map(f => `<a class="tw-d-file" href="../../${esc(f.path)}" target="_blank" rel="noopener">
                            <span class="material-symbols-outlined">${f.org ? 'assignment' : 'description'}</span>
                            <span class="tw-d-file-name">${esc(f.name)}<em>${esc(fileFrom(f))}</em></span>
                            <small>${esc(f.when)}</small></a>`).join('')
                        : '<div class="tw-d-empty">No files attached to this task yet.</div>'}
                    ${canAttach ? `<label class="tw-d-attach">
                            <input type="file" multiple data-d-attach hidden>
                            <span class="material-symbols-outlined">attach_file</span>Attach a file
                        </label><div class="tm-err" id="twDetailFileErr"></div>` : ''}
                </div>
                <div class="tw-d-sec">
                    <h4>History</h4>
                    ${res.history.length ? '<ul class="tw-d-hist">' + res.history.map(h => `<li><b>${esc(h.who)}</b> ${esc(h.text).replace(/\n/g, '<br>')}<small>${esc(h.when)}</small></li>`).join('') + '</ul>'
                        : '<div class="tw-d-empty">Nothing yet.</div>'}
                </div>`;
            const acts = actionButtons(tk);
            document.getElementById('twDetailFoot').innerHTML = (acts ? `<div class="tw-card-actions tw-d-acts">${acts}</div>` : '') +
                '<button type="button" class="tm-btn" data-close-detail>Close</button>';
        });
    }
    detailModal.addEventListener('change', e => {
        const inp = e.target.closest('[data-d-attach]');
        if (!inp || !inp.files.length || !detailId) return;
        const errEl = document.getElementById('twDetailFileErr');
        errEl.textContent = 'Uploading…';
        uploadToTask(detailId, inp.files).then(errors => {
            errEl.textContent = errors.join(' ');
            if (!errors.length) openTaskDetail(detailId);   // show the new file in the list
        });
    });
    detailModal.addEventListener('click', e => {
        if (e.target === detailModal || e.target.closest('[data-close-detail]')) { detailModal.classList.remove('open'); return; }
        const mv = e.target.closest('[data-move]');
        if (mv) { detailModal.classList.remove('open'); moveTask(mv.dataset.move, mv.dataset.col); }
    });

    // ---------------- Send for Review ----------------
    const reviewModal = document.getElementById('twReviewModal');
    const reviewForm  = document.getElementById('twReviewForm');
    let reviewTask = null;
    function openReview(t) {
        reviewTask = t;
        reviewForm.reset();
        document.getElementById('twReviewTitle').textContent = 'Task: ' + t.title;
        document.getElementById('twReviewErr').textContent = '';
        document.getElementById('twReviewFile').closest('.tm-field').hidden = !taskFilesOn;   // needs team_files.task_id
        reviewModal.classList.add('open');
        setTimeout(() => document.getElementById('twReviewNote').focus(), 50);
    }
    reviewModal.querySelectorAll('[data-close-review]').forEach(b => b.addEventListener('click', () => reviewModal.classList.remove('open')));
    reviewModal.addEventListener('click', e => { if (e.target === reviewModal) reviewModal.classList.remove('open'); });
    reviewForm.addEventListener('submit', e => {
        e.preventDefault();
        const note = document.getElementById('twReviewNote').value.trim();
        const link = document.getElementById('twReviewLink').value.trim();
        const errEl = document.getElementById('twReviewErr');
        // the same checks as the server
        if (note.length < 5) { errEl.textContent = 'Please write what you did (at least 5 characters).'; return; }
        if (link && !/^https?:\/\/\S+$/i.test(link)) { errEl.textContent = 'Please enter a full link that starts with http:// or https://'; return; }
        const picked = taskFilesOn ? Array.from(document.getElementById('twReviewFile').files) : [];
        const big = picked.find(f => f.size > 10 * 1024 * 1024);
        if (big) { errEl.textContent = `"${big.name}" is larger than 10MB.`; return; }

        const btn = reviewForm.querySelector('button[type="submit"]');
        btn.disabled = true;
        const send = () => sendMove(reviewTask, 'review', { note: note, link: link }).then(res => {
            btn.disabled = false;
            if (res && res.ok) reviewModal.classList.remove('open'); else if (res) errEl.textContent = res.message;
        });
        if (!picked.length) { send(); return; }
        // the files first (saved with this task), then the task goes to Review
        errEl.textContent = 'Uploading…';
        uploadToTask(reviewTask.id, picked).then(errors => {
            if (errors.length) { btn.disabled = false; errEl.textContent = errors.join(' '); return; }
            errEl.textContent = '';
            send();
        });
    });

    // ---------------- Final report ----------------
    // bar at the top: what happens next with the final report
    const reportBar = document.getElementById('twReportBar');
    function renderReportBar() {
        const allDone = tasks.length > 0 && tasks.every(t => t.col === 'done');
        const st = report ? report.status : '';
        let html = '', cls = 'tw-report-bar';
        if (!loaded) { reportBar.hidden = true; return; }
        if (completed()) {
            html = `<span class="material-symbols-outlined">verified</span><div><b>Project completed</b>
                    <p>The organization accepted the final report. The workspace is now view-only.</p></div>`;
        } else if (st === 'submitted') {
            cls += ' sent';
            html = `<span class="material-symbols-outlined">hourglass_top</span><div><b>Final report sent</b>
                    <p>Waiting for the organization to review it.</p></div>`;
        } else if (st === 'changes_requested') {
            cls += ' back';
            html = `<span class="material-symbols-outlined">undo</span><div><b>Final report sent back for changes</b>
                    <p>${esc(report.note || '')}</p></div>` +
                   (D.isLeader ? `<button type="button" class="tm-btn solid" data-open-report><span class="material-symbols-outlined">upload</span>Send a New Version</button>` : '');
        } else if (allDone && reportRequested) {
            html = `<span class="material-symbols-outlined">task_alt</span><div><b>The organization asked for the final report</b>
                    <p>${D.isLeader ? 'All tasks are approved. Please send the final report.' : 'All tasks are approved. ' + esc(D.leaderName) + ' (team leader) will send the final report.'}</p></div>` +
                   (D.isLeader ? `<button type="button" class="tm-btn solid" data-open-report><span class="material-symbols-outlined">upload</span>Submit Final Report</button>` : '');
        } else if (allDone) {
            cls += ' sent';
            html = `<span class="material-symbols-outlined">schedule</span><div><b>All tasks are done</b>
                    <p>The organization may still add tasks. When the work is finished, it will ask for the final report.</p></div>`;
        }
        reportBar.className = cls;
        reportBar.innerHTML = html;
        reportBar.hidden = !html;
    }

    // "Final Report" section: one card with the state, the leader's button, the 3 steps
    // (organization asks -> leader sends -> organization accepts) and the report that was sent
    function reportState() {
        const allDone = tasks.length > 0 && tasks.every(t => t.col === 'done');
        const st = report ? report.status : '';
        const leader = esc(D.leaderName) + ' (team leader)';
        if (st === 'accepted' || completed()) return { cls: 'ok', icon: 'verified', pill: 'Accepted', title: 'Project completed',
            text: 'The organization accepted the final report.' };
        if (st === 'submitted') return { cls: 'wait', icon: 'hourglass_top', pill: 'Waiting for review', title: 'Final report sent',
            text: 'Waiting for the organization to review it.' };
        if (st === 'changes_requested') return { cls: 'changes', icon: 'undo', pill: 'Sent back for changes', title: 'Changes requested',
            text: D.isLeader ? 'Read the organization’s note, fix the report and send a new version below.' : leader + ' will send a new version.',
            btn: 'Send a New Version' };
        if (allDone && reportRequested) return { cls: 'asked', icon: 'mark_email_unread', pill: 'Requested', title: 'The organization asked for the final report',
            text: D.isLeader ? 'Upload the report file with a short summary of the project below.' : leader + ' will send the final report.',
            btn: 'Submit Final Report' };
        return { cls: 'idle', icon: 'description', pill: 'Not requested yet', title: 'Not sent yet',
            text: 'When every task is Done and the organization asks for it, ' + (D.isLeader ? 'you send it here.' : leader + ' sends it here.'),
            btn: 'Submit Final Report', off: true,
            lock: allDone ? 'Available after the organization asks for the final report.'
                          : 'Available when every task is Done and the organization asks for the final report.' };
    }
    function reportSteps() {
        const st = report ? report.status : '';
        const asked = reportRequested || !!report;
        const sent  = st === 'submitted' || st === 'accepted';
        const steps = [
            ['Organization asks', asked, !asked],
            ['Team leader sends', sent, asked && !sent],
            ['Organization accepts', st === 'accepted', st === 'submitted']
        ];
        return `<ol class="tw-rsteps">${steps.map(([label, done, now], i) =>
            `<li class="${done ? 'done' : (now ? 'now' : '')}"><span>${done ? '<span class="material-symbols-outlined">check</span>' : i + 1}</span><em>${esc(label)}</em></li>`).join('')}</ol>`;
    }
    function renderReport() {
        const box = document.getElementById('twReport');
        const s = reportState();
        document.getElementById('twRepCard').className = 'tw-rep-card ' + s.cls;
        renderReportForm(s);
        let body = '';
        if (report) {
            const ext = (report.name.split('.').pop() || '').toLowerCase();
            const fic = ext === 'pdf' ? 'picture_as_pdf' : (ext === 'zip' ? 'folder_zip' : 'article');
            body = `<div class="tw-rep-body">
                <div class="tw-rep-file-row">
                    <span class="tw-rep-fic"><span class="material-symbols-outlined">${fic}</span></span>
                    <div><b>${esc(report.name)}</b><small>Sent by ${esc(report.by)} on ${esc(report.submitted)}</small></div>
                    <a class="tm-btn" href="../../${esc(report.path)}" target="_blank" rel="noopener" download="${esc(report.name)}"><span class="material-symbols-outlined">download</span>Download</a>
                </div>
                <p class="tw-rep-sum">${esc(report.summary)}</p>
                ${report.status === 'changes_requested' ? `<div class="tv-rep-note"><strong>The organization sent it back${report.reviewed ? ' on ' + esc(report.reviewed) : ''}:</strong> ${esc(report.note)}</div>` : ''}
                ${report.status === 'accepted' && report.reviewed ? `<div class="tv-rep-done"><span class="material-symbols-outlined">verified</span>Accepted on ${esc(report.reviewed)}</div>` : ''}
            </div>`;
        }
        box.innerHTML = `
            <div class="tw-rep-head">
                <span class="tw-rep-ic"><span class="material-symbols-outlined">${s.icon}</span></span>
                <div class="tw-rep-txt">
                    <div class="tw-rep-t"><b>${s.title}</b><span class="tw-rep-pill">${s.pill}</span></div>
                    <p>${s.text}</p>
                </div>
            </div>
            ${reportSteps()}
            ${body}`;
    }

    // The form under the card: always there until the report is sent, locked until the organization asks for it.
    // The members see it too, but always locked (only the team leader sends the report).
    // It is not redrawn on refresh, so a chosen file stays.
    const repForm = document.getElementById('twRepForm');
    let repFormState = '';
    function renderReportForm(s) {
        if (!repForm) return;                                  // completed team
        repForm.hidden = !s.btn;                               // hidden while in review / accepted
        if (!s.btn) return;
        const off = !!s.off || !D.isLeader;
        repForm.classList.toggle('locked', off);
        document.getElementById('twRepLock').hidden = !off;
        document.getElementById('twRepLockText').textContent = D.isLeader ? (s.lock || '')
            : 'Only ' + D.leaderName + ' (team leader) can send the final report.';
        repForm.querySelectorAll('input, textarea, button').forEach(el => { el.disabled = off; });
        document.getElementById('twRepSend').lastElementChild.textContent = s.btn;
        if (repFormState !== s.cls) {                          // the state changed: start the form again
            repFormState = s.cls;
            repForm.reset();
            repForm.classList.remove('has-file');
            document.getElementById('twRepFileName').textContent = 'Choose the report file';
            document.getElementById('twRepErr').textContent = '';
            if (report && report.summary) document.getElementById('twRepSummary').value = report.summary;   // a new version: keep the old summary
            document.getElementById('twRepCount').textContent = document.getElementById('twRepSummary').value.length;
        }
    }
    // "Submit Final Report" in the bar at the top: go to the form
    document.addEventListener('click', e => {
        if (!e.target.closest('[data-open-report]') || !repForm) return;
        repForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => document.getElementById('twRepSummary').focus({ preventScroll: true }), 400);
    });
    if (repForm) {
        const fileIn = document.getElementById('twRepFile');
        const sumIn  = document.getElementById('twRepSummary');
        const errEl  = document.getElementById('twRepErr');
        fileIn.addEventListener('change', () => {
            const f = fileIn.files[0];
            document.getElementById('twRepFileName').textContent = f ? f.name : 'Choose the report file';
            repForm.classList.toggle('has-file', !!f);
        });
        sumIn.addEventListener('input', () => { document.getElementById('twRepCount').textContent = sumIn.value.length; });
        repForm.addEventListener('submit', e => {
            e.preventDefault();
            const file = fileIn.files[0];
            const summary = sumIn.value.trim();
            if (!file) { errEl.textContent = 'Please choose the report file.'; return; }
            if (!/\.(pdf|docx?|zip)$/i.test(file.name)) { errEl.textContent = 'The report must be a PDF, DOC, DOCX or ZIP file.'; return; }
            if (file.size > 10 * 1024 * 1024) { errEl.textContent = 'The report file can be up to 10MB.'; return; }
            if (summary.length < 20 || summary.length > 2000) { errEl.textContent = 'The summary must be 20 to 2000 characters.'; return; }

            const btn = document.getElementById('twRepSend');
            btn.disabled = true;
            errEl.textContent = 'Uploading…';
            const fd = new FormData();
            fd.append('ws_action', 'submit_report');
            fd.append('team_id', D.id);
            fd.append('summary', summary);
            fd.append('report', file);
            fetch(URL_API, { method: 'POST', body: fd }).then(r => r.json())
                .catch(() => ({ ok: false, message: 'Could not upload the report. Please try again.' }))
                .then(res => {
                    btn.disabled = false;
                    if (!res.ok) { errEl.textContent = res.message; return; }
                    errEl.textContent = '';
                    if (res.report) report = res.report;
                    renderBoard();
                    toast('Final report sent to the organization');
                    refreshFromServer();
                });
        });
    }

    // ---------------- Shared Assets ----------------
    function fileType(name) {
        const ext = (name.split('.').pop() || '').toLowerCase();
        if (ext === 'pdf') return ['pdf', 'picture_as_pdf'];
        if (['png', 'jpg', 'jpeg', 'gif', 'webp', 'fig'].includes(ext)) return ['img', 'image'];
        if (['doc', 'docx', 'txt', 'ppt', 'pptx', 'xls', 'xlsx', 'csv'].includes(ext)) return ['doc', 'description'];
        if (ext === 'mp4') return ['vid', 'movie'];
        if (ext === 'zip') return ['zip', 'folder_zip'];
        return ['other', 'draft'];
    }
    const sizeText = b => b < 1024 * 1024 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1024 / 1024).toFixed(1) + ' MB';

    function renderFiles() {
        const box = document.getElementById('twFiles');
        document.getElementById('twFilesCount').textContent = files.length + ' file' + (files.length === 1 ? '' : 's');
        box.innerHTML = files.length ? files.map(f => {
            const [cls, icon] = fileType(f.name);
            return `
            <div class="tw-file">
                <div class="tw-file-icon ${cls}"><span class="material-symbols-outlined">${icon}</span></div>
                <div class="tw-file-info">
                    <div class="tw-file-name" title="${esc(f.name)}">${esc(f.name)}</div>
                    <div class="tw-file-meta">${sizeText(f.size)} · ${esc(f.by)} · ${esc(f.when)}</div>
                    ${f.task ? `<div class="tw-file-task"><span class="material-symbols-outlined">attach_file</span>Task: ${esc(f.task)}</div>` : ''}
                </div>
                <a class="tw-file-btn" href="../../${esc(f.path)}" target="_blank" rel="noopener" title="Open / download"><span class="material-symbols-outlined">download</span></a>
                ${f.can_delete && !completed() ? `<button type="button" class="tw-file-btn danger" data-del-file="${esc(f.id)}" title="Remove"><span class="material-symbols-outlined">delete</span></button>` : ''}
            </div>`;
        }).join('') : '<div class="tw-files-empty">No files shared yet.</div>';
    }

    // one file per request (never over the server's upload limit); taskId = '' for a shared file
    function upload(list, taskId) {
        const errors = [];
        let chain = Promise.resolve();
        Array.from(list).forEach(file => {
            chain = chain.then(() => {
                if (file.size > 10 * 1024 * 1024) { errors.push(`"${file.name}" is larger than 10MB.`); return; }
                const fd = new FormData();
                fd.append('ws_action', 'upload_file');
                fd.append('team_id', D.id);
                if (taskId) fd.append('task_id', taskId);
                fd.append('files[]', file);
                return fetch(URL_API, { method: 'POST', body: fd }).then(r => r.json())
                    .catch(() => ({ ok: false, message: `"${file.name}" could not be uploaded.` }))
                    .then(res => {
                        if (!res.ok) { errors.push(res.message); return; }
                        errors.push(...(res.errors || []));
                        files = res.files; renderFiles();
                        if (res.tasks) { tasks = res.tasks.map(fromServer); renderBoard(); }
                    });
            });
        });
        return chain.then(() => errors);
    }
    const uploadToTask = (taskId, list) => upload(list, taskId);

    const drop = document.getElementById('twDrop');
    const fileInput = document.getElementById('twFileInput');
    if (drop) {
        const shared = list => {
            const errEl = document.getElementById('twUploadErr');
            errEl.textContent = 'Uploading…';
            upload(list, '').then(errors => { errEl.textContent = errors.join(' '); if (!errors.length) toast('File shared with the team'); });
        };
        fileInput.addEventListener('change', () => { shared(fileInput.files); fileInput.value = ''; });
        ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
        ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
        drop.addEventListener('drop', e => shared(e.dataTransfer.files));
    }

    // "Remove this file?" popup (no browser popup)
    const fileDelModal = document.getElementById('twFileDelModal');
    let delFileId = null;
    const closeFileDel = () => { fileDelModal.classList.remove('open'); delFileId = null; };
    document.getElementById('twFiles').addEventListener('click', e => {
        const d = e.target.closest('[data-del-file]');
        if (!d) return;
        const f = files.find(x => String(x.id) === String(d.dataset.delFile));
        delFileId = d.dataset.delFile;
        document.getElementById('twFileDelName').textContent = f ? f.name : '';
        document.getElementById('twFileDelErr').textContent = '';
        document.getElementById('twFileDelOk').disabled = false;
        fileDelModal.classList.add('open');
    });
    fileDelModal.querySelectorAll('[data-close-filedel]').forEach(b => b.addEventListener('click', closeFileDel));
    fileDelModal.addEventListener('click', e => { if (e.target === fileDelModal) closeFileDel(); });
    document.getElementById('twFileDelOk').addEventListener('click', function () {
        if (!delFileId) return;
        this.disabled = true;
        api('delete_file', { file_id: delFileId }).then(res => {
            if (res.ok) { files = res.files; renderFiles(); closeFileDel(); toast('File removed'); }
            else { document.getElementById('twFileDelErr').textContent = res.message; this.disabled = false; }
        });
    });

    // ---------------- Chat ----------------
    function addServerMessages(list) {
        const today = new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
        list.forEach(mg => {
            if (mg.date !== lastDate) { messages.push({ sys: true, text: mg.date === today ? 'Today' : mg.date }); lastDate = mg.date; }
            messages.push({ me: mg.me, who: mg.who, text: mg.text, time: mg.time, tag: mg.role === 'organization' ? 'Organization' : '' });
            lastMsgId = Math.max(lastMsgId, mg.id);
        });
    }
    function renderChat() {
        if (!messages.length) { msgs.innerHTML = '<div class="tw-sys">No messages yet. Say hello to the team!</div>'; return; }
        msgs.innerHTML = messages.map(mg => {
            if (mg.sys) return `<div class="tw-sys">${esc(mg.text)}</div>`;
            return `
            <div class="tw-msg ${mg.me ? 'me' : ''}">
                <div class="tw-msg-meta">
                    ${mg.me ? `<span>${esc(mg.time)}</span><strong>You</strong>` : `${av(mg.who)}<strong>${esc(mg.who)}</strong>${mg.tag ? `<em>${esc(mg.tag)}</em>` : ''}<span>${esc(mg.time)}</span>`}
                </div>
                <div class="tw-bubble">${esc(mg.text)}</div>
            </div>`;
        }).join('');
        msgs.scrollTop = msgs.scrollHeight;
    }
    const sendForm = document.getElementById('twSend');
    if (sendForm) sendForm.addEventListener('submit', e => {
        e.preventDefault();
        const text = input.value.trim();
        const errEl = document.getElementById('twChatErr');
        errEl.textContent = '';
        if (!text) return;
        if (text.length > 500) { errEl.textContent = 'A message can have up to 500 characters.'; return; }
        const btn = sendForm.querySelector('button');
        btn.disabled = true;
        api('send_message', { message: text }).then(res => {
            btn.disabled = false;
            if (!res.ok) { errEl.textContent = res.message; return; }
            input.value = '';
            refreshFromServer();
        });
    });

    // ---------------- keep in step with the organization (every 4 seconds) ----------------
    function refreshFromServer() {
        return api('load', { after_id: lastMsgId }).then(res => {
            if (!res.ok) return;
            const wasCompleted = completed();
            taskFilesOn = !!res.task_files;
            reportRequested = !!res.report_requested;
            report = res.report || null;
            status = res.status || status;
            if (!wasCompleted && completed()) { location.reload(); return; }   // accepted -> the page becomes view-only
            if (res.messages.length) { addServerMessages(res.messages); renderChat(); }
            else if (!loaded) renderChat();
            if (JSON.stringify(res.files) !== JSON.stringify(files)) { files = res.files; renderFiles(); }
            loaded = true;
            tasks = res.tasks.map(fromServer);
            renderBoard();
        });
    }

    renderBoard();
    renderFiles();
    msgs.innerHTML = '<div class="tw-sys">Loading messages…</div>';
    refreshFromServer();
    setInterval(() => {
        // don't redraw while a popup is open (the student may be typing)
        if (!document.hidden && !document.querySelector('.tm-overlay.open')) refreshFromServer();
    }, 4000);
    if (location.hash === '#chat') setChat(true);
})();