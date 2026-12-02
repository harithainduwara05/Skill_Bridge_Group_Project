document.addEventListener("DOMContentLoaded", function () {
    const statusFilter = document.getElementById("statusFilter");
    const universityFilter = document.getElementById("universityFilter");
    const internshipFilter = document.getElementById("internshipFilter");
    const searchInput = document.getElementById("applicationSearch");
    const clearFiltersBtn = document.getElementById("clearFiltersBtn");
    const noMatchRow = document.getElementById("noMatchRow");
    const rows = Array.from(document.querySelectorAll("#applicationsTable tbody .application-row"));
    const visibleCount = document.getElementById("visibleApplicationCount");
    const previousButton = document.getElementById("applicationsPrevious");
    const nextButton = document.getElementById("applicationsNext");
    const pageLabel = document.getElementById("applicationsPageLabel");
    const pageSize = 10;
    let currentPage = 1;
    let matchingRows = [];

    function renderPage() {
        const pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        rows.forEach(function (row) { row.hidden = true; });
        matchingRows.slice((currentPage - 1) * pageSize, currentPage * pageSize).forEach(function (row) { row.hidden = false; });
        if (visibleCount) visibleCount.textContent = String(matchingRows.length);
        if (noMatchRow) noMatchRow.hidden = !(rows.length > 0 && matchingRows.length === 0);
        if (previousButton) previousButton.disabled = currentPage <= 1 || matchingRows.length === 0;
        if (nextButton) nextButton.disabled = currentPage >= pageCount || matchingRows.length === 0;
        if (pageLabel) pageLabel.textContent = "Page " + currentPage + " of " + pageCount;
    }

    function filterApplications() {
        const status = statusFilter ? statusFilter.value : "all";
        const university = universityFilter ? universityFilter.value : "all";
        const internship = internshipFilter ? internshipFilter.value : "all";
        const query = searchInput ? searchInput.value.trim().toLowerCase() : "";
        matchingRows = rows.filter(function (row) {
            const visible =
                (status === "all" || row.dataset.status === status) &&
                (university === "all" || (row.dataset.university || "").replace(/\s+/g, " ").trim().toLocaleLowerCase() === university.replace(/\s+/g, " ").trim().toLocaleLowerCase()) &&
                (internship === "all" || row.dataset.internship === internship) &&
                (query === "" || (row.dataset.search || "").indexOf(query) !== -1);
            return visible;
        });
        currentPage = 1;
        renderPage();
    }

    [statusFilter, universityFilter, internshipFilter].forEach(function (el) {
        if (el) el.addEventListener("change", filterApplications);
    });
    if (searchInput) searchInput.addEventListener("input", filterApplications);
    if (previousButton) previousButton.addEventListener("click", function () { currentPage--; renderPage(); });
    if (nextButton) nextButton.addEventListener("click", function () { currentPage++; renderPage(); });
    filterApplications();
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener("click", function () {
            if (statusFilter) statusFilter.value = "all";
            if (universityFilter) universityFilter.value = "all";
            if (internshipFilter) internshipFilter.value = "all";
            if (searchInput) searchInput.value = "";
            filterApplications();
        });
    }

    const exportButton = document.getElementById("exportCsvBtn");
    if (exportButton) {
        exportButton.addEventListener("click", function () {
            const lines = [["Student", "Internship", "University", "Skills", "Applied Date", "Application Deadline", "Status"]];
            matchingRows.forEach(function (row) {
                const cells = row.querySelectorAll("td");
                const deadline = row.dataset.deadline || "Not specified";
                lines.push([
                    cells[0].querySelector("strong")?.textContent.trim() || "",
                    row.dataset.internship || "",
                    cells[1].textContent.trim(),
                    row.dataset.skills || "",
                    cells[3].textContent.trim(),
                    row.dataset.deadlineExpired === "1" ? deadline + " (Expired)" : deadline,
                    row.dataset.status || ""
                ]);
            });

            if (lines.length === 1) {
                showToast("There are no matching applications to export.", "error");
                return;
            }

            const csv = lines.map(function (line) {
                return line.map(function (value) {
                    let text = String(value);
                    if (/^[\s\u0000-\u001f]*[=+\-@]/.test(text)) text = "'" + text; // stop spreadsheet formula injection, including leading whitespace
                    return '"' + text.replace(/"/g, '""') + '"';
                }).join(",");
            }).join("\r\n");
            const url = URL.createObjectURL(new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" }));
            const link = document.createElement("a");
            link.href = url;
            link.download = "skillbridge-applications.csv";
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
            showToast("Filtered applications exported.", "success");
        });
    }

    function showToast(message, kind) {
        let toast = document.getElementById("applicationsToast");
        if (!toast) {
            toast = document.createElement("div");
            toast.id = "applicationsToast";
            toast.className = "applications-toast";
            toast.setAttribute("role", "status");
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.toggle("error", kind === "error");
        toast.classList.add("visible");
        window.clearTimeout(toast._hideTimer);
        toast._hideTimer = window.setTimeout(function () { toast.classList.remove("visible"); }, 3000);
    }

    // =========================================================
    // DECISION & INTERVIEW SCHEDULING MODAL
    // =========================================================
    const decisionModal = document.getElementById("decisionModal");
    const decisionForm = document.getElementById("decisionModalForm");
    const closeBtn = document.getElementById("closeDecisionModalBtn");
    const cancelBtn = document.getElementById("cancelDecisionModalBtn");

    const modalAppId = document.getElementById("modalApplicationId");
    const candidateTitle = document.getElementById("modalCandidateTitle");
    const internshipSubtitle = document.getElementById("modalInternshipSubtitle");

    const radioInterviewing = document.getElementById("radioDecisionInterviewing");
    const radioDisqualified = document.getElementById("radioDecisionDisqualified");
    const cardOptInterviewing = document.getElementById("cardOptInterviewing");
    const cardOptDisqualified = document.getElementById("cardOptDisqualified");
    const radioApplied = document.getElementById("radioDecisionApplied");
    const cardOptApplied = document.getElementById("cardOptApplied");

    const acceptSection = document.getElementById("acceptInterviewSection");
    const disqualifySection = document.getElementById("disqualifySection");

    const inputDate = document.getElementById("modalInterviewDate");
    const inputStartTime = document.getElementById("modalInterviewStartTime");
    const inputEndTime = document.getElementById("modalInterviewEndTime");
    const selectType = document.getElementById("modalInterviewType");
    const inputLink = document.getElementById("modalInterviewLink");
    const inputLinkLabel = document.getElementById("modalInterviewLinkLabel");
    const inputLinkHint = document.getElementById("modalInterviewLinkHint");
    const inputNotes = document.getElementById("modalInterviewNotes");

    const selectReason = document.getElementById("modalDisqualificationReason");
    const inputDisqualifyNotes = document.getElementById("modalDisqualificationNotes");
    const undoConfirmationModal = document.getElementById("undoConfirmationModal");
    const undoConfirmationMessage = document.getElementById("undoConfirmationMessage");
    const cancelUndoConfirmation = document.getElementById("cancelUndoConfirmation");
    const confirmUndoApplication = document.getElementById("confirmUndoApplication");
    const confirmApplicationReset = document.getElementById("confirmApplicationReset");
    let canUndoCurrentApplication = false;

    function setDecisionMode(mode) {
        const interviewing = mode === "Interviewing";
        const disqualified = mode === "Disqualified";
        const applied = mode === "Applied";

        if (radioInterviewing) radioInterviewing.checked = interviewing;
        if (radioDisqualified) radioDisqualified.checked = disqualified;
        if (radioApplied) radioApplied.checked = applied;
        if (cardOptInterviewing) cardOptInterviewing.classList.toggle("active", interviewing);
        if (cardOptDisqualified) cardOptDisqualified.classList.toggle("active", disqualified);
        if (cardOptApplied) cardOptApplied.classList.toggle("active", applied);

        if (acceptSection) acceptSection.hidden = !interviewing;
        if (disqualifySection) disqualifySection.hidden = !disqualified;
        [acceptSection, disqualifySection].forEach(function (section) {
            if (section) section.querySelectorAll("input, select, textarea").forEach(function (control) { control.disabled = section.hidden; });
        });
        if (inputDate) inputDate.required = interviewing;
        if (inputStartTime) inputStartTime.required = interviewing;
        if (inputEndTime) inputEndTime.required = interviewing;
        if (selectType) selectType.required = interviewing;
        if (selectReason) selectReason.required = disqualified;
        updateInterviewLinkField();
        validateInterviewDate();
        validateInterviewTimeRange();
        validateNoteLengths();
        validateReasonNotes();
    }

    // Same rules as the server (applications.php validateApplicationDecision)
    function validateInterviewLink() {
        if (!inputLink || !selectType) return;
        inputLink.setCustomValidity("");
        let message = "";
        const value = inputLink.value.trim();
        const video = selectType.value.indexOf("Video") === 0;
        if (radioInterviewing && radioInterviewing.checked) {
            if (value.length > 255) {
                message = "The meeting link / location is too long (maximum 255 characters).";
            } else if (video && value !== "" && !/^(https?:\/\/)?[A-Za-z0-9][A-Za-z0-9.\-]*\.[A-Za-z]{2,}(\/\S*)?$/.test(value)) {
                message = "Please enter a valid meeting link, e.g. https://meet.google.com/abc-defg-hij.";
            } else if (!video && (value.length < 3 || !/\p{L}/u.test(value))) {
                message = "Please enter the interview location, e.g. Room 302, Head Office.";
            }
        }
        inputLink.setCustomValidity(message);
    }

    function updateInterviewLinkField() {
        if (!inputLink || !selectType) return;
        const video = selectType.value.indexOf("Video") === 0;
        const interviewing = !!(radioInterviewing && radioInterviewing.checked);
        inputLink.required = interviewing && !video;
        if (inputLinkLabel) inputLinkLabel.textContent = video ? "Meeting Link (Optional)" : "Interview Location (Required)";
        inputLink.placeholder = video ? "e.g. meet.google.com/xyz" : "e.g. Room 302, Head Office";
        if (inputLinkHint) {
            inputLinkHint.textContent = video && inputLink.value.trim() === "" ? "Meeting link will be shared later" : "";
            inputLinkHint.hidden = !(video && inputLink.value.trim() === "");
        }
        validateInterviewLink();
    }

    function validateInterviewDate() {
        if (!inputDate) return;
        const now = new Date();
        const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, "0"), String(now.getDate()).padStart(2, "0")].join("-");
        const latest = new Date(now.getFullYear() + 1, now.getMonth(), now.getDate());
        const max = [latest.getFullYear(), String(latest.getMonth() + 1).padStart(2, "0"), String(latest.getDate()).padStart(2, "0")].join("-");
        inputDate.min = today;
        inputDate.max = max;
        inputDate.setCustomValidity(inputDate.value && (inputDate.value < today || inputDate.value > max)
            ? (inputDate.value < today ? "The interview date cannot be in the past." : "The interview date must be within the next year.") : "");
    }

    function validateInterviewTimeRange() {
        if (!inputStartTime || !inputEndTime) return;
        inputStartTime.setCustomValidity("");
        inputEndTime.setCustomValidity("");
        if (radioInterviewing && radioInterviewing.checked && inputStartTime.value && inputEndTime.value
            && inputEndTime.value <= inputStartTime.value) {
            inputEndTime.setCustomValidity("The interview end time must be after its start time.");
        }
    }

    function timeToInputValue(value) {
        const match = String(value || "").match(/^\s*(\d{1,2}):(\d{2})\s*(AM|PM)\s*$/i);
        if (!match) return "";
        let hour = Number(match[1]) % 12;
        if (match[3].toUpperCase() === "PM") hour += 12;
        return String(hour).padStart(2, "0") + ":" + match[2];
    }

    function validateNoteLengths() {
        if (inputNotes) inputNotes.setCustomValidity(inputNotes.value.length > 1000 ? "Interview notes must be under 1000 characters." : "");
        if (inputDisqualifyNotes) inputDisqualifyNotes.setCustomValidity(inputDisqualifyNotes.value.length > 500 ? "Additional feedback must be under 500 characters." : "");
    }

    function validateReasonNotes() {
        if (!selectReason || !inputDisqualifyNotes) return;
        const needsNote = radioDisqualified && radioDisqualified.checked && selectReason.value === "Other";
        inputDisqualifyNotes.setCustomValidity(
            needsNote && inputDisqualifyNotes.value.trim().length < 5
                ? 'Please add a short explanation when the reason is "Other".' : ""
        );
    }

    if (inputLink) inputLink.addEventListener("input", updateInterviewLinkField);
    if (inputDate) inputDate.addEventListener("change", validateInterviewDate);
    if (inputNotes) inputNotes.addEventListener("input", validateNoteLengths);
    if (inputDisqualifyNotes) inputDisqualifyNotes.addEventListener("input", validateNoteLengths);
    if (selectType) selectType.addEventListener("change", updateInterviewLinkField);
    if (selectReason) selectReason.addEventListener("change", validateReasonNotes);
    if (inputDisqualifyNotes) inputDisqualifyNotes.addEventListener("input", validateReasonNotes);

    if (inputStartTime) {
        inputStartTime.addEventListener("input", validateInterviewTimeRange);
        inputStartTime.addEventListener("change", validateInterviewTimeRange);
    }
    if (inputEndTime) {
        inputEndTime.addEventListener("input", validateInterviewTimeRange);
        inputEndTime.addEventListener("change", validateInterviewTimeRange);
    }

    if (decisionForm) {
        const syncModeFromSelectedRadio = function () {
            if (radioInterviewing && radioInterviewing.checked) setDecisionMode("Interviewing");
            else if (radioDisqualified && radioDisqualified.checked) setDecisionMode("Disqualified");
            else if (radioApplied && radioApplied.checked) setDecisionMode("Applied");
        };
        decisionForm.addEventListener("change", syncModeFromSelectedRadio);
        decisionForm.addEventListener("click", function (event) {
            if (event.target.closest(".status-toggle-card")) window.setTimeout(syncModeFromSelectedRadio, 0);
        });
    }

    function openUndoConfirmation() {
        if (!undoConfirmationModal || !canUndoCurrentApplication) return;
        if (confirmApplicationReset) confirmApplicationReset.value = "0";
        if (undoConfirmationMessage && candidateTitle) {
            undoConfirmationMessage.textContent = "Return " + candidateTitle.textContent + "'s application to Applied so you can reconsider the candidate and schedule another interview.";
        }
        undoConfirmationModal.hidden = false;
        if (confirmUndoApplication) confirmUndoApplication.focus();
    }

    function cancelUndoConfirmationFlow() {
        if (undoConfirmationModal) undoConfirmationModal.hidden = true;
        if (confirmApplicationReset) confirmApplicationReset.value = "0";
        if (radioDisqualified && canUndoCurrentApplication) {
            setDecisionMode("Disqualified");
            radioDisqualified.focus();
        }
    }

    function openDecisionModal(triggerBtn) {
        if (!decisionModal) return;
        const row = triggerBtn.closest("tr.application-row");
        if (!row) return;

        const appId = row.dataset.id || "0";
        const candidate = row.dataset.candidate || "Student";
        const internship = row.dataset.internship || "";
        const currentStatus = row.dataset.status || "Applied";
        const interviewDate = row.dataset.interviewDate || "";
        const interviewTime = row.dataset.interviewTime || "";
        const interviewType = row.dataset.interviewType || "Video Interview (Google Meet / Zoom)";
        const interviewLink = row.dataset.interviewLink || "";
        const interviewNotes = row.dataset.interviewNotes || "";
        const disqReason = row.dataset.disqualificationReason || "";

        const mode = triggerBtn.dataset.mode || "switch";

        if (modalAppId) modalAppId.value = appId;
        if (candidateTitle) candidateTitle.textContent = candidate;
        if (internshipSubtitle) {
            internshipSubtitle.textContent = internship ? "Position: " + internship : "Manage candidate recruitment decision";
        }

        // Pre-fill interview values
        if (inputDate) {
            if (interviewDate) {
                inputDate.value = interviewDate;
            } else {
                // Default to tomorrow
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                inputDate.value = [tomorrow.getFullYear(), String(tomorrow.getMonth() + 1).padStart(2, "0"), String(tomorrow.getDate()).padStart(2, "0")].join("-");
            }
        }
        const timeParts = interviewTime.split(/\s+-\s+/);
        if (inputStartTime) inputStartTime.value = timeToInputValue(timeParts[0]);
        if (inputEndTime) inputEndTime.value = timeToInputValue(timeParts[1]);
        if (selectType) {
            selectType.value = Array.from(selectType.options).some(function (o) { return o.value === interviewType; })
                ? interviewType : "Video Interview (Google Meet / Zoom)";
        }
        if (inputLink) inputLink.value = interviewLink;
        if (inputNotes) inputNotes.value = interviewNotes;

        // Pre-fill disqualify values
        let matchedOption = "";
        if (selectReason) {
            // The saved text is "Reason - extra notes"
            Array.from(selectReason.options).forEach(opt => {
                if (opt.value && disqReason.startsWith(opt.value)) matchedOption = opt.value;
            });
            selectReason.value = matchedOption || (disqReason ? "Other" : "");
        }
        if (inputDisqualifyNotes) {
            inputDisqualifyNotes.value = matchedOption
                ? disqReason.slice(matchedOption.length).replace(/^\s*-\s*/, "")
                : disqReason;
        }

        // "Undo decision" only makes sense once a decision exists
        const canUndo = currentStatus === "Disqualified" && triggerBtn.dataset.canUndo === "1";
        canUndoCurrentApplication = canUndo;
        if (confirmApplicationReset) confirmApplicationReset.value = "0";
        if (cardOptApplied) cardOptApplied.hidden = !canUndo;

        // Determine which mode to show
        if (mode === "accept") {
            setDecisionMode("Interviewing");
        } else if (mode === "disqualify") {
            setDecisionMode("Disqualified");
        } else {
            // Default to current status so user sees existing details and can switch freely
            if (canUndo) {
                setDecisionMode("Disqualified");
            } else {
                setDecisionMode("Interviewing");
            }
        }

        decisionModal.hidden = false;
        document.body.style.overflow = "hidden";
    }

    function closeDecisionModal() {
        if (!decisionModal) return;
        decisionModal.hidden = true;
        document.body.style.overflow = "";
    }

    document.querySelectorAll("[data-trigger-modal]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            openDecisionModal(this);
        });
    });

    if (decisionForm) {
        decisionForm.addEventListener("submit", function (event) {
            if (radioApplied && radioApplied.checked && (!canUndoCurrentApplication || !confirmApplicationReset || confirmApplicationReset.value !== "1")) {
                event.preventDefault();
                openUndoConfirmation();
                return;
            }
            const saveBtn = document.getElementById("saveDecisionModalBtn");
            if (saveBtn) saveBtn.disabled = true;
        });
    }

    if (cancelUndoConfirmation) cancelUndoConfirmation.addEventListener("click", cancelUndoConfirmationFlow);
    if (confirmUndoApplication) {
        confirmUndoApplication.addEventListener("click", function () {
            if (!canUndoCurrentApplication || !decisionForm || !confirmApplicationReset) return;
            confirmApplicationReset.value = "1";
            if (undoConfirmationModal) undoConfirmationModal.hidden = true;
            if (decisionForm.requestSubmit) decisionForm.requestSubmit();
            else decisionForm.submit();
        });
    }

    if (closeBtn) closeBtn.addEventListener("click", closeDecisionModal);
    if (cancelBtn) cancelBtn.addEventListener("click", closeDecisionModal);

    if (decisionModal) {
        decisionModal.addEventListener("click", function (e) {
            if (e.target === decisionModal) closeDecisionModal();
        });
    }

    if (undoConfirmationModal) {
        undoConfirmationModal.addEventListener("click", function (event) {
            if (event.target === undoConfirmationModal) cancelUndoConfirmationFlow();
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && undoConfirmationModal && !undoConfirmationModal.hidden) {
            cancelUndoConfirmationFlow();
        } else if (e.key === "Escape" && decisionModal && !decisionModal.hidden) {
            closeDecisionModal();
        }
    });
});
