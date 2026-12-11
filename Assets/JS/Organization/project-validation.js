/*
| Post Project / Edit Project - checks the form in the browser before it is sent.
| The same rules are checked again on the server (Backend/Organization/project_validation.php).
|
|   Save Draft -> only the Title is required
|   Publish    -> every field marked * is required
|
| Error messages are written into the <div class="field-error" data-for="..."> under each field.
*/
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('postProjectForm') || document.getElementById('editProjectForm');
    if (!form) return;

    // value of a field by its name ('' if the field is not on the page)
    function val(name) {
        const el = form.querySelector('[name="' + name + '"]');
        return el ? el.value.trim() : '';
    }

    // 'YYYY-MM-DD' of a date (local time), to compare with the date input value
    function ymd(date) {
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return date.getFullYear() + '-' + m + '-' + d;
    }

    function isWholeNumber(text) {
        return /^\d+$/.test(text);
    }

    // the same rules as textProblem() / skillProblem() in project_validation.php
    const count = (text, re) => (text.match(re) || []).length;
    function textProblem(text, label, minWords) {
        if (!/^[A-Za-z]/.test(text)) return label + ' must start with an English letter.';
        if (count(text, /[A-Za-z]/g) * 2 < count(text, /\S/g) || !/[A-Za-z]{3,}/.test(text))
            return label + ' must be in English words, not mostly numbers or symbols.';
        if (/([A-Za-z])\1\1/i.test(text)) return label + ' has the same letter 3 times in a row. Please check the spelling.';
        if (count(text, /[A-Za-z]{2,}/g) < minWords) return label + ' must have at least ' + minWords + ' words.';
        return '';
    }
    function skillProblem(skill) {
        if (skill.length > 30) return 'Each skill can have up to 30 characters.';
        if (!/^[A-Za-z][A-Za-z0-9 .+#\/\-]*$/.test(skill))
            return '"' + skill + '": a skill must start with an English letter and use only letters, numbers, spaces and . + # / -';
        // SQL, AWS, C#, ESP32 (all capitals) or MySQL, GraphQL (2 or more capitals)
        const abbreviation = /^[A-Z][A-Z0-9 .+#\/\-]*$/.test(skill) || count(skill, /[A-Z]/g) >= 2;
        if ((skill.length < 2 && !abbreviation) || /^([A-Za-z])\1+$/i.test(skill) || (!abbreviation && !/[aeiou]/i.test(skill)))
            return '"' + skill + '" is not a skill name. Use a real skill (e.g. React, Python) or an abbreviation in capitals (e.g. SQL, AWS).';
        return '';
    }

    // Draft = "Save Draft" button on Post Project, or status "Draft" on Edit Project
    function isDraft(submitter) {
        if (submitter && submitter.value === 'draft') return true;
        const status = form.querySelector('[name="status"]');
        return !!status && status.value === 'draft';
    }

    function validate(draft) {
        const errors = {};

        // ---- Title (required also for a draft) ----
        const title = val('title');
        if (title === '') errors.title = 'Project title is required.';
        else if (textProblem(title, 'Title', 1)) errors.title = textProblem(title, 'Title', 1);
        else if (title.length < 5 || title.length > 80) errors.title = 'Title must be 5 to 80 characters.';

        // ---- Category ----
        if (val('category') === '' && !draft) errors.category = 'Please select a category.';

        // ---- Required Skills ----
        const skills = val('keywords').split(',').map(s => s.trim()).filter(Boolean);
        if (skills.length === 0) {
            if (!draft) errors.keywords = 'Add at least one required skill.';
        } else if (skills.length > 10) {
            errors.keywords = 'You can add up to 10 skills.';
        } else if (skills.some(s => skillProblem(s))) {
            errors.keywords = skillProblem(skills.find(s => skillProblem(s)));
        } else if (skills.join(', ').length > 255) {
            errors.keywords = 'The skills list is too long. Remove a few skills.';
        }

        // ---- Description ----
        const desc = val('description');
        if (desc === '') {
            if (!draft) errors.description = 'Project description is required.';
        } else if (desc.length < 30) {
            errors.description = 'Description must have at least 30 characters (now ' + desc.length + ').';
        } else if (desc.length > 3000) {
            errors.description = 'Description can have up to 3000 characters.';
        } else if (textProblem(desc, 'Description', 5)) {
            errors.description = textProblem(desc, 'Description', 5);
        }

        // ---- Optional long texts ----
        // (optional: checked only when filled)
        [['learning_objectives', 'Learning objectives'], ['expected_outcomes', 'Expected outcomes']].forEach(function ([field, label]) {
            const text = val(field);
            if (text === '') return;
            if (text.length < 10 || text.length > 1500) errors[field] = label + ' must be 10 to 1500 characters.';
            else if (textProblem(text, label, 3)) errors[field] = textProblem(text, label, 3);
        });

        // ---- Duration: 1 - 52 weeks ----
        const weeks = val('duration_weeks');
        if (weeks === '') {
            if (!draft) errors.duration_weeks = 'Project duration is required.';
        } else if (!isWholeNumber(weeks) || +weeks < 1 || +weeks > 52) {
            errors.duration_weeks = 'Enter a whole number of weeks from 1 to 52.';
        }

        // ---- Students Required: 2 - 10, a team (Edit: not less than the current team) ----
        const studentsInput = form.querySelector('[name="students_required"]');
        const minStudents = Math.max(2, parseInt(studentsInput && studentsInput.dataset.min, 10) || 0);
        const students = val('students_required');
        if (students === '') {
            if (!draft) errors.students_required = 'Number of students is required.';
        } else if (!isWholeNumber(students) || +students < 2 || +students > 10) {
            errors.students_required = 'A project needs a team: enter a whole number from 2 to 10.';
        } else if (+students < minStudents) {
            errors.students_required = minStudents + " students are already in the team, so it can't be less than " + minStudents + '.';
        }

        // ---- Application Deadline: after today, within 1 year ----
        const deadlineInput = form.querySelector('[name="deadline"]');
        const deadline = val('deadline');
        if (deadline === '') {
            if (!draft) errors.deadline = 'Application deadline is required.';
        } else if (!/^\d{4}-\d{2}-\d{2}$/.test(deadline)) {
            errors.deadline = 'Please choose a valid date.';
        } else if (!deadlineInput.dataset.original || deadline !== deadlineInput.dataset.original) {
            // (Edit Project: a deadline that was not changed is not checked again)
            const today = new Date();
            const nextYear = new Date();
            nextYear.setFullYear(today.getFullYear() + 1);
            if (deadline <= ymd(today)) errors.deadline = 'The deadline must be after today.';
            else if (deadline > ymd(nextYear)) errors.deadline = 'The deadline can be at most 1 year from today.';
            // (Edit Project, Published: students already see the deadline, so only a later date)
            else if (deadlineInput.dataset.extendOnly && deadlineInput.dataset.original && deadline < deadlineInput.dataset.original) {
                errors.deadline = 'Students already see this deadline, so it can only be moved later (extended), not earlier.';
            }
        }

        return errors;
    }

    // write each message under its field (and clear the fields that are OK now)
    function showErrors(errors) {
        form.querySelectorAll('.field-error').forEach(function (box) {
            box.textContent = errors[box.dataset.for] || '';
        });
    }

    let checkedAsDraft = null;   // after the first failed try, fields are re-checked while typing

    // the server already found errors (page came back) -> also re-check while typing
    if (form.querySelector('.field-error:not(:empty)')) {
        checkedAsDraft = form.dataset.draft === '1' || isDraft(null);
    }

    form.addEventListener('submit', function (e) {
        const draft = isDraft(e.submitter);
        const errors = validate(draft);
        showErrors(errors);

        if (Object.keys(errors).length > 0) {
            e.preventDefault();
            checkedAsDraft = draft;
            // scroll to the first field with a problem
            const first = form.querySelector('.field-error:not(:empty)');
            if (first) first.closest('.form-group').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // ---- checks while filling the form (like other sites) ----
    // A field is checked when the user leaves it, and then again on every key press,
    // so a mistake shows at once and goes away as soon as it is fixed.
    const touched = new Set();
    function showField(name) {
        const box = form.querySelector('.field-error[data-for="' + name + '"]');
        if (box) box.textContent = validate(checkedAsDraft !== null ? checkedAsDraft : isDraft(null))[name] || '';
    }
    form.addEventListener('focusout', function (e) {
        const name = e.target.name || (e.target.id === 'chipInput' ? 'keywords' : '');
        if (!name || !form.querySelector('.field-error[data-for="' + name + '"]')) return;
        if (e.target.value.trim() === '' && !touched.has(name) && name !== 'keywords') return;  // only passed through
        touched.add(name);
        showField(name);
    });
    form.addEventListener('input', function (e) {
        if (touched.has(e.target.name)) showField(e.target.name);
    });
    form.addEventListener('click', function (e) {               // a skill chip removed (x)
        if (e.target.closest('.chip-remove') && touched.has('keywords')) setTimeout(function () { showField('keywords'); });
    });

    // characters typed / allowed, under the long texts ("23 / 3000 · at least 30")
    [['title', 5, 80], ['description', 30, 3000], ['learning_objectives', 10, 1500], ['expected_outcomes', 10, 1500]].forEach(function ([name, min, max]) {
        const input = form.querySelector('[name="' + name + '"]');
        if (!input) return;
        const counter = document.createElement('div');
        counter.className = 'form-hint char-count';
        counter.style.textAlign = 'right';
        const update = function () {
            const n = input.value.trim().length;
            counter.textContent = n + ' / ' + max + (n > 0 && n < min ? ' · at least ' + min : '');
            counter.style.color = n > 0 && n < min ? '#b45309' : '';
        };
        input.insertAdjacentElement('afterend', counter);
        input.addEventListener('input', update);
        update();
    });

    // ---- Required Skills ----
    // While typing, up to 6 matching skill names are shown under the box (like other job sites);
    // a suggestion is picked with a click or the arrow keys + Enter.
    // The list's spelling is used ("java" -> "Java") and the skill is checked as soon as it is added.
    const chipInput = document.getElementById('chipInput');
    if (chipInput) {
        const known = Array.from(document.querySelectorAll('#skillSuggestions option')).map(o => o.value);
        const added = () => val('keywords').toLowerCase().split(',').map(s => s.trim());
        const list = document.createElement('ul');
        list.className = 'skill-suggest';
        list.hidden = true;
        chipInput.closest('.chip-input-box').insertAdjacentElement('afterend', list);
        let active = -1;

        function showSuggestions() {
            const typed = chipInput.value.trim().toLowerCase();
            const taken = added();
            const matches = typed === '' ? [] : known
                .filter(k => k.toLowerCase().includes(typed) && !taken.includes(k.toLowerCase()))
                .sort((a, b) => b.toLowerCase().startsWith(typed) - a.toLowerCase().startsWith(typed))   // "Re..." first
                .slice(0, 6);
            active = -1;
            list.innerHTML = matches.map(m => '<li></li>').join('');
            list.querySelectorAll('li').forEach((li, i) => { li.textContent = matches[i]; });
            list.hidden = matches.length === 0;
        }
        function pick(name) {                                      // put the name in the box and "press Enter"
            chipInput.value = name;
            list.hidden = true;
            chipInput.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
            chipInput.focus();
        }
        function mark(i) {
            const items = list.querySelectorAll('li');
            if (!items.length) return;
            active = (i + items.length) % items.length;
            items.forEach((li, n) => li.classList.toggle('active', n === active));
        }

        chipInput.addEventListener('input', showSuggestions);
        chipInput.addEventListener('blur', function () { setTimeout(function () { list.hidden = true; }, 150); });
        list.addEventListener('mousedown', function (e) {          // mousedown: before the box loses focus
            const li = e.target.closest('li');
            if (li) { e.preventDefault(); pick(li.textContent); }
        });

        form.addEventListener('keydown', function (e) {           // capture: runs before the chip is made
            if (e.target !== chipInput) return;
            if (!list.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                e.preventDefault();
                mark(active + (e.key === 'ArrowDown' ? 1 : -1));
                return;
            }
            if (e.key === 'Escape') { list.hidden = true; return; }
            if (e.key !== 'Enter' && e.key !== ',') return;
            if (!list.hidden && active >= 0) chipInput.value = list.querySelectorAll('li')[active].textContent;
            const typed = chipInput.value.trim().toLowerCase();
            const match = known.find(k => k.toLowerCase() === typed);
            if (match) chipInput.value = match;                  // "PYTHON" / "python" -> "Python"
            // the same skill in any capitals is added only once ("PYTHON" when Python is there)
            const already = typed !== '' && added().includes(typed) ? chipInput.value.trim() : '';
            list.hidden = true;
            setTimeout(function () {
                touched.add('keywords');
                showField('keywords');
                const box = form.querySelector('.field-error[data-for="keywords"]');
                if (already && box && !box.textContent) box.textContent = '"' + already + '" is already added.';
            });
        }, true);
    }

    // live re-check (typing, choosing, adding / removing a skill chip)
    ['input', 'change', 'click', 'keyup'].forEach(function (evt) {
        form.addEventListener(evt, function () {
            if (checkedAsDraft !== null) showErrors(validate(checkedAsDraft));
        });
    });
});
/*
| "+ Add a new category" (Post Project / Edit Project)
| Opens a small popup, the name is saved in project_categories by the same page
| (Backend/Organization/org_db.php -> orgHandleAddCategory) and then chosen in the dropdown.
| Same rules as the server: 2-40 characters, letters needed, no odd symbols.
*/
document.addEventListener('DOMContentLoaded', function () {
    const btn    = document.getElementById('addCategoryBtn');
    const select = document.querySelector('select[name="category"]');
    const done   = document.getElementById('addCategoryDone');
    if (!btn || !select) return;

    const modal = document.createElement('div');
    modal.className = 'add-cat-modal';
    modal.innerHTML =
        '<div class="add-cat-box" role="dialog" aria-modal="true" aria-labelledby="addCatTitle">' +
            '<h3 id="addCatTitle">Add a new category</h3>' +
            '<p class="add-cat-hint">Can\'t find a category that fits your project? Add it here. ' +
            'It will be in the category list from now on.</p>' +
            '<input type="text" class="form-input" id="addCatName" maxlength="40" placeholder="e.g. Game Development" autocomplete="off">' +
            '<div class="add-cat-row"><small class="add-cat-err" id="addCatErr"></small><small class="add-cat-count" id="addCatCount">0 / 40</small></div>' +
            '<div class="add-cat-actions">' + '<button type="button" class="add-cat-cancel">Cancel</button>' +
                '<button type="button" class="add-cat-save">Add Category</button>' + '</div>' + '</div>';
    document.body.appendChild(modal);

    const input = modal.querySelector('#addCatName');
    const err   = modal.querySelector('#addCatErr');
    const count = modal.querySelector('#addCatCount');
    const save  = modal.querySelector('.add-cat-save');

    function open() {
        input.value = ''; err.textContent = ''; count.textContent = '0 / 40';
        input.classList.remove('invalid');
        modal.classList.add('open');
        setTimeout(function () { input.focus(); }, 50);
    }
    function close() { modal.classList.remove('open'); btn.focus(); }

    function check(name) {
        if (name.length < 2)  return 'Please enter at least 2 characters.';
        if (name.length > 40) return 'Please keep it to 40 characters or less.';
        // (the same rule as orgHandleAddCategory() in org_db.php)
        const letters = (name.match(/[A-Za-z]/g) || []).length;
        if (!/^[A-Za-z]/.test(name) || letters < 2 || letters * 2 < (name.match(/\S/g) || []).length
            || /^([A-Za-z])\1+$/i.test(name) || (!/[aeiou]/i.test(name) && !/^[A-Z][A-Z0-9 &\/+.,()\-]*$/.test(name)))
            return 'Please enter a real category name in English (e.g. Game Development, AI / ML).';
        if (!/^[\p{L}\p{N}][\p{L}\p{N} &\/+.,()\-]*$/u.test(name)) return 'Use only letters, numbers, spaces and & / + . , ( ) -';
        return '';
    }

    // put the new name in the dropdown A-Z, with "Other" kept last
    function addOption(name) {
        const opts = Array.from(select.options).filter(o => o.value !== '');
        const exists = opts.find(o => o.value.toLowerCase() === name.toLowerCase());
        if (exists) return exists;
        const opt = new Option(name, name);
        const before = opts.find(o => o.value === 'Other' || o.value.localeCompare(name, undefined, { sensitivity: 'base' }) > 0);
        select.insertBefore(opt, before || null);
        return opt;
    }

    function submit() {
        const name = input.value.replace(/\s+/g, ' ').trim();
        const problem = check(name);
        if (problem) { err.textContent = problem; input.classList.add('invalid'); return; }

        save.disabled = true;
        const fd = new FormData();
        fd.append('action', 'add_category');
        fd.append('name', name);
        fetch(location.href, { method: 'POST', body: fd }).then(r => r.json()).then(function (res) {
                save.disabled = false;
                if (!res.ok) {
                    err.textContent = res.message;
                    input.classList.add('invalid');
                    return;
                }
                const opt = addOption(res.name);
                select.value = opt.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                if (done) done.textContent = res.exists
                    ? '"' + res.name + '" is already in the list, so it is selected.'
                    : '"' + res.name + '" was added and selected.';
                close();
            }).catch(function () {
                save.disabled = false;
                err.textContent = 'Something went wrong. Please try again.';
            });
    }

    btn.addEventListener('click', open);
    save.addEventListener('click', submit);
    modal.querySelector('.add-cat-cancel').addEventListener('click', close);
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    input.addEventListener('input', function () {
        count.textContent = input.value.length + ' / 40';
        err.textContent = ''; input.classList.remove('invalid');
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter')  { e.preventDefault(); submit(); }
        if (e.key === 'Escape') { e.preventDefault(); close(); }
    });
    select.addEventListener('change', function () { if (done && !select.value) done.textContent = ''; });
});