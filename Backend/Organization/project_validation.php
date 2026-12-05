<?php
/*
| Organization backend - Project form validation (shared)
| Used by: Backend/Organization/post.php and Backend/Organization/edit_project.php
|
| Rules:
|   Save Draft -> only the Title is required (the rest can be finished later),
|                 but anything that IS filled must still be correct.
|   Publish    -> every field marked * on the form is required:
|                 Title, Category, Required Skills, Description,
|                 Duration, Students Required, Application Deadline.
|   Learning Objectives, Expected Outcomes and attachments are optional.
|   Text (title, description, objectives, outcomes) must look like real English text:
|     - start with an English letter
|     - mostly letters (not numbers / symbols): "s1s23", "123ff" are not accepted
|     - at least one real word (3+ letters) and enough words (title 1, objectives/outcomes 3, description 5)
|     - no letter 3 times in a row ("aaa")
|   Skills: start with an English letter; a real name (has a vowel: React, Python)
|           or capitals (SQL, AWS, C#, MySQL); "ss", "xyz" are not accepted.
|   Title: one project title only once per organization.
|   Students required: 2 to 10 (a project is done by a team, not by one student).
|
| The same rules are checked in the browser by Assets/JS/Organization/project-validation.js,
| but the server always checks again (the browser check can be skipped).
*/

// (the categories come from the project_categories table, see orgCategories() in org_db.php)
const PROJECT_DIFFICULTIES = ['Beginner', 'Intermediate', 'Advanced'];
const PROJECT_YEARS        = ['Any Year', 'Year 1', 'Year 2', 'Year 3', 'Year 4'];
const PROJECT_VISIBILITY   = ['Public', 'Private'];

const TITLE_MIN = 5;      const TITLE_MAX = 80;    // like job / project titles on other sites
const DESC_MIN  = 30;     const DESC_MAX  = 3000;
const TEXT_MIN  = 10;     const TEXT_MAX  = 1500;  // Learning Objectives / Expected Outcomes
const SKILLS_MAX = 10;    const SKILL_MAX_LEN = 30;
const WEEKS_MAX = 52;     // 1 year
const STUDENTS_MIN = 2;   const STUDENTS_MAX = 10;  // team size: a project is done by a group

/**
 * Checks that a text looks like real English text. Returns '' when it is fine, else the problem.
 * $label = 'Title', 'Description', ...   $minWords = words needed (a word = 2 or more letters)
 *   "AI Chatbot for Students" -> ''        "s1s23", "123ff" -> mostly numbers / doesn't start with a letter
 */
function textProblem(string $text, string $label, int $minWords): string
{
    if (!preg_match('/^[A-Za-z]/', $text)) {
        return $label . ' must start with an English letter.';
    }
    $letters  = preg_match_all('/[A-Za-z]/', $text);
    $nonSpace = preg_match_all('/\S/', $text);
    if ($letters * 2 < $nonSpace || !preg_match('/[A-Za-z]{3,}/', $text)) {
        return $label . ' must be in English words, not mostly numbers or symbols.';
    }
    if (preg_match('/([A-Za-z])\1\1/i', $text)) {
        return $label . ' has the same letter 3 times in a row. Please check the spelling.';
    }
    if (preg_match_all('/[A-Za-z]{2,}/', $text) < $minWords) {
        return $label . ' must have at least ' . $minWords . ' words.';
    }
    return '';
}

/**
 * One skill: '' when it is fine, else the problem.
 *   React, Node.js, C++, C#, SQL, AWS, ESP32 -> ''      "ss", "xyz", "123" -> problem
 */
function skillProblem(string $skill): string
{
    if (mb_strlen($skill) > SKILL_MAX_LEN) {
        return 'Each skill can have up to ' . SKILL_MAX_LEN . ' characters.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9 .+#\/\-]*$/', $skill)) {
        return '"' . $skill . '": a skill must start with an English letter and use only letters, numbers, spaces and . + # / -';
    }
    // SQL, AWS, C#, ESP32 (all capitals) or MySQL, GraphQL (2 or more capitals)
    $isAbbreviation = preg_match('/^[A-Z][A-Z0-9 .+#\/\-]*$/', $skill) || preg_match_all('/[A-Z]/', $skill) >= 2;
    if ((mb_strlen($skill) < 2 && !$isAbbreviation)
        || preg_match('/^([A-Za-z])\1+$/i', $skill)                                     // "ss", "aaa"
        || (!$isAbbreviation && !preg_match('/[aeiou]/i', $skill))) {                   // "xyz", "bcd"
        return '"' . $skill . '" is not a skill name. Use a real skill (e.g. React, Python) or an abbreviation in capitals (e.g. SQL, AWS).';
    }
    return '';
}

/**
 * "React, , python ,React" -> ['React', 'python']  (trimmed, no empty, no duplicates)
 */
function cleanSkills(string $keywords): array
{
    $skills = [];
    foreach (explode(',', $keywords) as $skill) {
        $skill = trim($skill);
        if ($skill === '') continue;
        // same skill typed twice (any case) is kept once
        if (!in_array(strtolower($skill), array_map('strtolower', $skills), true)) {
            $skills[] = $skill;
        }
    }
    return $skills;
}

/**
 * Checks the project form.
 * $d       = the posted values (title, category, keywords, description, ...)
 * $isDraft = true for "Save Draft" (only the title is required)
 * $extra   = 'categories'   => the category names from project_categories (orgCategories())
 *            'taken_titles' => this organization's other project titles, lower case (orgTakenTitles())
 *            only for Edit Project / Hold:
 *            'old_deadline' => deadline saved before (Y-m-d); if it is not changed it is not checked again
 *            'min_students' => students already in the team
 * Returns  ['field name' => 'error message'] (empty array = no errors)
 */
function validateProjectForm(array $d, bool $isDraft, array $extra = []): array
{
    $errors = [];

    // ---- Title (always required, also for a draft) ----
    $len = mb_strlen($d['title']);
    if ($len === 0) {
        $errors['title'] = 'Project title is required.';
    } elseif ($problem = textProblem($d['title'], 'Title', 1)) {
        $errors['title'] = $problem;
    } elseif ($len < TITLE_MIN || $len > TITLE_MAX) {
        $errors['title'] = 'Title must be ' . TITLE_MIN . ' to ' . TITLE_MAX . ' characters.';
    } elseif (in_array(mb_strtolower($d['title']), $extra['taken_titles'] ?? [], true)) {
        $errors['title'] = 'You already have a project with this title. Please use a different title.';
    }

    // ---- Category ----
    $allowedCategories = $extra['categories'] ?? [];

    if ($d['category'] === '') {
        if (!$isDraft) $errors['category'] = 'Please select a category.';
    } elseif (!in_array($d['category'], $allowedCategories, true)) {
        $errors['category'] = 'Please select a category from the list.';
    }

    // ---- Required Skills ----
    $skills = cleanSkills($d['keywords']);
    if (count($skills) === 0) {
        if (!$isDraft) $errors['keywords'] = 'Add at least one required skill.';
    } elseif (count($skills) > SKILLS_MAX) {
        $errors['keywords'] = 'You can add up to ' . SKILLS_MAX . ' skills.';
    } else {
        foreach ($skills as $skill) {
            if ($problem = skillProblem($skill)) {
                $errors['keywords'] = $problem;
                break;
            }
        }
        // keep the whole list short (it is shown on the project cards)
        if (!isset($errors['keywords']) && mb_strlen(implode(', ', $skills)) > 255) {
            $errors['keywords'] = 'The skills list is too long. Remove a few skills.';
        }
    }

    // ---- Description ----
    $len = mb_strlen($d['description']);
    if ($len === 0) {
        if (!$isDraft) $errors['description'] = 'Project description is required.';
    } elseif ($len < DESC_MIN) {
        $errors['description'] = 'Description must have at least ' . DESC_MIN . ' characters (now ' . $len . ').';
    } elseif ($len > DESC_MAX) {
        $errors['description'] = 'Description can have up to ' . DESC_MAX . ' characters.';
    } elseif ($problem = textProblem($d['description'], 'Description', 5)) {
        $errors['description'] = $problem;
    }

    // ---- Learning Objectives / Expected Outcomes (optional, checked only when filled) ----
    foreach (['learning_objectives' => 'Learning objectives', 'expected_outcomes' => 'Expected outcomes'] as $field => $label) {
        $len = mb_strlen($d[$field]);
        if ($len === 0) continue;
        if ($len < TEXT_MIN || $len > TEXT_MAX) {
            $errors[$field] = $label . ' must be ' . TEXT_MIN . ' to ' . TEXT_MAX . ' characters.';
        } elseif ($problem = textProblem($d[$field], $label, 3)) {
            $errors[$field] = $problem;
        }
    }

    // ---- Difficulty / Preferred Year / Visibility (always have a value on the form) ----
    if (!in_array($d['difficulty'], PROJECT_DIFFICULTIES, true)) {
        $errors['difficulty'] = 'Please choose a difficulty level.';
    }
    if (!in_array($d['preferred_year'], PROJECT_YEARS, true)) {
        $errors['preferred_year'] = 'Please choose an academic year from the list.';
    }
    if (!in_array($d['visibility'], PROJECT_VISIBILITY, true)) {
        $errors['visibility'] = 'Please choose Public or Private.';
    }

    // ---- Duration (weeks): whole number 1 - 52 ----
    if ($d['duration_weeks'] === '') {
        if (!$isDraft) $errors['duration_weeks'] = 'Project duration is required.';
    } elseif (!ctype_digit($d['duration_weeks']) || (int)$d['duration_weeks'] < 1 || (int)$d['duration_weeks'] > WEEKS_MAX) {
        $errors['duration_weeks'] = 'Enter a whole number of weeks from 1 to ' . WEEKS_MAX . '.';
    }

    // ---- Students Required: whole number 2 - 10 (a team, not one student) ----
    $minStudents = max(STUDENTS_MIN, (int)($extra['min_students'] ?? 0));
    if ($d['students_required'] === '') {
        if (!$isDraft) $errors['students_required'] = 'Number of students is required.';
    } elseif (!ctype_digit($d['students_required']) || (int)$d['students_required'] < STUDENTS_MIN || (int)$d['students_required'] > STUDENTS_MAX) {
        $errors['students_required'] = 'A project needs a team: enter a whole number from ' . STUDENTS_MIN . ' to ' . STUDENTS_MAX . '.';
    } elseif ((int)$d['students_required'] < $minStudents) {
        // Edit Project: can't ask for fewer students than are already in the team
        $errors['students_required'] = $minStudents . ' students are already in the team, so it can\'t be less than ' . $minStudents . '.';
    }

    // ---- Application Deadline: a real date, after today, within 1 year ----
    if ($d['deadline'] === '') {
        if (!$isDraft) $errors['deadline'] = 'Application deadline is required.';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $d['deadline']);
        if (!$date || $date->format('Y-m-d') !== $d['deadline']) {
            $errors['deadline'] = 'Please choose a valid date.';
        } elseif ($d['deadline'] !== ($extra['old_deadline'] ?? null)) {
            // a new / changed deadline must give students time to apply
            if ($d['deadline'] <= date('Y-m-d')) {
                $errors['deadline'] = 'The deadline must be after today.';
            } elseif ($d['deadline'] > date('Y-m-d', strtotime('+1 year'))) {
                $errors['deadline'] = 'The deadline can be at most 1 year from today.';
            }
        }
    }

    return $errors;
}

/**
 * Error box under a field. It is always printed (empty when there is no error)
 * so the browser check (project-validation.js) can write into the same place.
 */
function fieldError(array $errors, string $field): string
{
    return '<div class="field-error" data-for="' . $field . '">'
         . htmlspecialchars($errors[$field] ?? '') . '</div>';
}