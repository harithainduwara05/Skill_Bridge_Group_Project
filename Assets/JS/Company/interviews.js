document.addEventListener("DOMContentLoaded", function () {
    const rows = Array.from(document.querySelectorAll(".interview-row"));
    const viewModal = document.getElementById("viewInterviewModal");
    const decisionModal = document.getElementById("interviewDecisionModal");
    const decisionForm = document.getElementById("interviewDecisionForm");
    const editModal = document.getElementById("editInterviewModal");
    const editForm = document.getElementById("editInterviewForm");
    const editInterviewId = document.getElementById("rescheduleInterviewId");
    const decisionInterviewId = document.getElementById("decisionInterviewId");
    const decisionSubmitButton = document.getElementById("btnSubmitDecision");
    const reopenModal = document.getElementById("reopenInterviewModal");
    const reopenCandidateName = document.getElementById("reopenCandidateName");
    const reopenCurrentStatus = document.getElementById("reopenCurrentStatus");
    const confirmReopenButton = document.getElementById("confirmReopenInterviewBtn");
    const cancelReopenButton = document.getElementById("cancelReopenInterviewBtn");

    const radioHire = document.getElementById("choiceHired");
    const radioDisqualify = document.getElementById("choiceDisqualified");
    const cardHire = document.getElementById("cardHireChoice");
    const cardDisqualify = document.getElementById("cardDisqualifyChoice");
    const hireSection = document.getElementById("hireFieldsSection");
    const disqualifySection = document.getElementById("disqualifyFieldsSection");
    const categorySelect = document.getElementById("disqualificationCategory");
    const feedbackText = document.getElementById("disqualificationFeedback");
    const hireStartDate = document.getElementById("hireStartDate");
    const submitBtn = document.getElementById("btnSubmitDecision");
    const submitText = document.getElementById("decisionSubmitText");
    const modalCandidateTitle = document.getElementById("decisionModalCandidate");
    const modalInternshipSubtitle = document.getElementById("decisionModalInternship");

    // Search and filter controls
    const searchInput = document.getElementById("interviewSearchInput");
    const clearSearchBtn = document.getElementById("clearSearchBtn");
    const statusFilter = document.getElementById("interviewStatusFilter");
    const typeFilter = document.getElementById("interviewTypeFilter");
    const roleFilter = document.getElementById("interviewRoleFilter");
    const visibleCountSpan = document.getElementById("visibleInterviewCount");
    const totalCountSpan = document.getElementById("totalInterviewCount");
    const noResultsRow = document.getElementById("noInterviewResultsRow");
    const resetFiltersBtn = document.getElementById("resetInterviewFiltersBtn");
    const resetToolbarBtn = document.getElementById("resetInterviewToolbarBtn");

    let activeDecisionRow = null;
    let pendingReopenRow = null;
    let reopenOpener = null;
    let reopenSubmitting = false;
    let currentPage = 1;
    const pageSize = 10;

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add("active");
        document.body.style.overflow = "hidden";
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove("active");
        if (!document.querySelector(".interview-modal-overlay.active")) document.body.style.overflow = "";
    }

    function dismissReopenModal() {
        pendingReopenRow = null;
        reopenSubmitting = false;
        if (confirmReopenButton) confirmReopenButton.disabled = false;
        if (reopenOpener && document.contains(reopenOpener)) reopenOpener.focus();
        reopenOpener = null;
    }

    function showInterviewToast(message, type) {
        const toast = document.createElement("div");
        toast.className = "interview-flash-message " + (type === "error" ? "error" : "success");
        toast.setAttribute("role", type === "error" ? "alert" : "status");
        toast.setAttribute("aria-live", type === "error" ? "assertive" : "polite");
        const text = document.createElement("span");
        text.textContent = message;
        const close = document.createElement("button");
        close.type = "button";
        close.className = "interview-toast-close";
        close.setAttribute("aria-label", "Dismiss message");
        close.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">close</span>';
        close.addEventListener("click", () => toast.remove());
        toast.append(text, close);
        document.body.appendChild(toast);
        window.setTimeout(() => toast.remove(), type === "error" ? 8000 : 5000);
    }

    function openReopenConfirmation(row, opener) {
        if (!row || !reopenModal || reopenSubmitting) return;
        pendingReopenRow = row;
        reopenOpener = opener;
        if (reopenCandidateName) reopenCandidateName.textContent = row.dataset.student || "Candidate";
        if (reopenCurrentStatus) reopenCurrentStatus.textContent = row.dataset.status || "Closed";
        openModal(reopenModal);
        if (cancelReopenButton) cancelReopenButton.focus();
    }

    function submitReopenRequest() {
        if (!pendingReopenRow || reopenSubmitting) return;
        const csrfField = decisionForm && decisionForm.querySelector('input[name="csrf_token"]');
        if (!csrfField) {
            showInterviewToast("Your session token is unavailable. Refresh the page and try again.", "error");
            return;
        }

        reopenSubmitting = true;
        if (confirmReopenButton) {
            confirmReopenButton.disabled = true;
            const label = confirmReopenButton.querySelector("span:last-child");
            if (label) label.textContent = "Reopening...";
        }

        const form = document.createElement("form");
        form.method = "post";
        form.action = window.location.pathname;
        [["interview_action", "reopen"], ["interview_id", pendingReopenRow.dataset.interviewId || ""], ["csrf_token", csrfField.value]].forEach(([name, value]) => {
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    }

    function refreshSummaryCounts() {
        const hiredCount = document.getElementById("hiredInterviewCount");
        const interviewingCount = document.getElementById("totalInterviewingCount");
        const rejectedCount = document.getElementById("rejectedInterviewCount");

        if (hiredCount) {
            hiredCount.textContent = String(rows.filter(row => row.dataset.status === "Hired").length);
        }
        if (interviewingCount) {
            interviewingCount.textContent = String(rows.filter(row => row.dataset.status === "Interviewing").length);
        }
        if (rejectedCount) {
            rejectedCount.textContent = String(rows.filter(row => row.dataset.status === "Disqualified").length);
        }
    }

    function setDecisionMode(mode) {
        if (mode === "Hired") {
            if (radioHire) radioHire.checked = true;
            if (cardHire) {
                cardHire.style.borderColor = "#16a34a";
                cardHire.style.background = "#f0fdf4";
            }
            if (cardDisqualify) {
                cardDisqualify.style.borderColor = "#e2e8f0";
                cardDisqualify.style.background = "#ffffff";
            }
            if (hireSection) {
                hireSection.hidden = false;
                hireSection.style.display = "flex";
            }
            if (disqualifySection) {
                disqualifySection.hidden = true;
                disqualifySection.style.display = "none";
            }
            if (categorySelect) categorySelect.required = false;
            if (feedbackText) feedbackText.required = false;
            if (hireStartDate) hireStartDate.required = true;
            if (submitBtn) {
                submitBtn.style.background = "#16854a";
                submitBtn.style.borderColor = "#16854a";
            }
            if (submitText) submitText.textContent = "Confirm Hire";
        } else {
            if (radioDisqualify) radioDisqualify.checked = true;
            if (cardHire) {
                cardHire.style.borderColor = "#e2e8f0";
                cardHire.style.background = "#ffffff";
            }
            if (cardDisqualify) {
                cardDisqualify.style.borderColor = "#dc2626";
                cardDisqualify.style.background = "#fff5f5";
            }
            if (hireSection) {
                hireSection.hidden = true;
                hireSection.style.display = "none";
            }
            if (disqualifySection) {
                disqualifySection.hidden = false;
                disqualifySection.style.display = "flex";
            }
            if (categorySelect) categorySelect.required = true;
            if (feedbackText) feedbackText.required = true;
            if (hireStartDate) hireStartDate.required = false;
            if (submitBtn) {
                submitBtn.style.background = "#dc2626";
                submitBtn.style.borderColor = "#dc2626";
            }
            if (submitText) submitText.textContent = "Confirm Disqualification";
        }
    }

    function openInterviewDecisionModal(row, editExisting) {
        activeDecisionRow = row;
        if (modalCandidateTitle) modalCandidateTitle.textContent = row.dataset.student || "Candidate";
        if (modalInternshipSubtitle) {
            const action = editExisting ? "Edit the recorded decision for " : "Record or change the decision for ";
            modalInternshipSubtitle.textContent = action + (row.dataset.internship || "this interview");
        }
        if (decisionForm) decisionForm.reset();
        if (decisionInterviewId) decisionInterviewId.value = row.dataset.interviewId || "";
        if (row.dataset.status === "Disqualified") {
            setDecisionMode("Disqualified");
            const category = document.getElementById("disqualificationCategory");
            const feedback = document.getElementById("disqualificationFeedback");
            if (category) category.value = row.dataset.disqualificationCategory || "";
            if (feedback) feedback.value = row.dataset.disqualificationFeedback || "";
        } else {
            setDecisionMode("Hired");
            const startDate = document.getElementById("hireStartDate");
            const stipend = document.getElementById("hireStipend");
            const note = document.getElementById("hireNote");
            if (startDate) startDate.value = row.dataset.hireStartDate || "";
            if (stipend) stipend.value = row.dataset.hireStipend || "";
            if (note) note.value = row.dataset.hireNote || "";
        }
        openModal(decisionModal);
    }

    function openRescheduleModal(row) {
        if (!row || !editForm) return;
        editForm.reset();
        if (editInterviewId) editInterviewId.value = row.dataset.interviewId || "";
        const values = {
            editCandidate: row.dataset.student,
            editInternship: row.dataset.internship,
            editTime: row.dataset.time,
            editType: row.dataset.type,
            editLink: row.dataset.link,
            editNotes: row.dataset.notes
        };
        Object.entries(values).forEach(([id, value]) => {
            const field = document.getElementById(id);
            if (field) field.value = value || "";
        });
        const dateField = document.getElementById("editDate");
        if (dateField) dateField.value = row.dataset.dateIso || "";
        openModal(editModal);
    }

    function refreshRowActions(row) {
        const actions = row.querySelector(".interview-actions");
        if (!actions) return;

        actions.querySelectorAll(".interview-outcome-btn, .edit-interview-btn, .reschedule-interview-btn, .reopen-interview-btn").forEach(button => button.remove());
        const isInterviewing = row.dataset.status === "Interviewing";
        const isTerminal = row.dataset.status === "Hired" || row.dataset.status === "Disqualified";

        if (isInterviewing) {
            const rescheduleButton = document.createElement("button");
            rescheduleButton.type = "button";
            rescheduleButton.className = "interview-action-btn reschedule-interview-btn";
            rescheduleButton.title = "Reschedule Interview";
            rescheduleButton.setAttribute("aria-label", "Reschedule interview");
            rescheduleButton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">edit_calendar</span>';
            rescheduleButton.addEventListener("click", function () { openRescheduleModal(row); });
            actions.appendChild(rescheduleButton);

        } else if (isTerminal) {
            const editButton = document.createElement("button");
            editButton.type = "button";
            editButton.className = "interview-action-btn edit-interview-btn";
            editButton.title = "Edit Decision";
            editButton.setAttribute("aria-label", "Edit decision");
            editButton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">edit</span>';
            editButton.addEventListener("click", function () { openInterviewDecisionModal(row, true); });
            actions.appendChild(editButton);
        }

        const decisionButton = document.createElement("button");
        decisionButton.type = "button";
        decisionButton.className = "interview-action-btn interview-outcome-btn interview-decision-btn";
        decisionButton.title = isInterviewing ? "Record Interview Decision (Hire / Disqualify)" : "Change Interview Decision";
        decisionButton.setAttribute("aria-label", isInterviewing ? "Interview Decision" : "Change interview decision");
        decisionButton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">fact_check</span>';
        decisionButton.addEventListener("click", function () { openInterviewDecisionModal(row, false); });
        actions.appendChild(decisionButton);

        if (isTerminal) {
            const reopenButton = document.createElement("button");
            reopenButton.type = "button";
            reopenButton.className = "interview-action-btn reopen-interview-btn";
            reopenButton.title = "Undo Decision / Reopen Interview";
            reopenButton.setAttribute("aria-label", "Undo decision and reopen interview");
            reopenButton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>';
            reopenButton.addEventListener("click", function () {
                openReopenConfirmation(row, reopenButton);
            });
            actions.appendChild(reopenButton);
        }
    }

    function showView(row) {
        const fields = {
            viewStudentName: row.dataset.student,
            viewInternship: row.dataset.internship,
            viewDegree: row.dataset.course,
            viewUniversity: row.dataset.university || row.dataset.team,
            viewDate: row.dataset.date,
            viewTime: row.dataset.time,
            viewStatus: row.dataset.status,
            viewInterviewType: row.dataset.type,
            viewInterviewLink: row.dataset.link,
            viewInterviewNotes: row.dataset.notes
        };
        Object.entries(fields).forEach(([id, value]) => {
            const field = document.getElementById(id);
            if (field) field.textContent = value || "-";
        });
        const reasonItem = document.getElementById("viewDisqualificationReasonItem");
        const reasonField = document.getElementById("viewDisqualificationReason");
        if (reasonItem && reasonField) {
            reasonItem.hidden = row.dataset.status !== "Disqualified";
            reasonField.textContent = [row.dataset.disqualificationCategory, row.dataset.disqualificationFeedback]
                .filter(Boolean).join(": ") || row.dataset.disqualificationReason || "Reason not recorded";
        }
        const offerItem = document.getElementById("viewOfferDetails");
        const offerText = document.getElementById("viewOfferText");
        if (offerItem && offerText) {
            offerItem.hidden = row.dataset.status !== "Hired";
            const offerDetails = [];
            if (row.dataset.hireStartDate) offerDetails.push(`Start date: ${row.dataset.hireStartDate}`);
            if (row.dataset.hireStipend) offerDetails.push(`Stipend: ${row.dataset.hireStipend}`);
            if (row.dataset.hireNote) offerDetails.push(row.dataset.hireNote);
            offerText.textContent = offerDetails.join(" | ") || "Offer recorded";
        }
        openModal(viewModal);
    }

    // Filter and search application function
    function applyTableFilters() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : "";
        const selectedStatus = statusFilter ? statusFilter.value : "all";
        const selectedType = typeFilter ? typeFilter.value : "all";
        const selectedRole = roleFilter ? roleFilter.value : "all";

        if (clearSearchBtn) {
            clearSearchBtn.hidden = !query;
        }

        let visibleCount = 0;
        const matchedRows = [];

        rows.forEach(row => {
            const student = (row.dataset.student || "").toLowerCase();
            const course = (row.dataset.course || "").toLowerCase();
            const internship = (row.dataset.internship || "").toLowerCase();
            const team = (row.dataset.team || "").toLowerCase();
            const status = (row.dataset.status || "").toLowerCase();
            const type = (row.dataset.type || "").toLowerCase();
            const rowText = row.innerText.toLowerCase();

            const textMatch = !query || student.includes(query) || course.includes(query) || internship.includes(query) || team.includes(query);
            const statusMatch = selectedStatus === "all" || status === selectedStatus.toLowerCase();
            const typeMatch = selectedType === "all" || type.includes(selectedType);
            const roleMatch = selectedRole === "all" || (row.dataset.internship || "") === selectedRole;

            if (textMatch && statusMatch && typeMatch && roleMatch) {
                matchedRows.push(row);
            } else {
                row.hidden = true;
            }
        });

        const pageCount = Math.max(1, Math.ceil(matchedRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const firstIndex = (currentPage - 1) * pageSize;
        const pageRows = matchedRows.slice(firstIndex, firstIndex + pageSize);
        pageRows.forEach(row => { row.hidden = false; });
        visibleCount = pageRows.length;

        if (visibleCountSpan) visibleCountSpan.textContent = matchedRows.length ? String(firstIndex + 1) + (visibleCount > 1 ? "-" + String(firstIndex + visibleCount) : "") : "0";
        if (totalCountSpan) totalCountSpan.textContent = String(matchedRows.length);

        if (noResultsRow) {
            noResultsRow.hidden = rows.length === 0 || matchedRows.length > 0;
        }
        const previousPageButton = document.getElementById("previousInterviewPage");
        const nextPageButton = document.getElementById("nextInterviewPage");
        if (previousPageButton) previousPageButton.disabled = currentPage <= 1 || matchedRows.length === 0;
        if (nextPageButton) nextPageButton.disabled = currentPage >= pageCount || matchedRows.length === 0;
    }

    // Initialize all table rows
    rows.forEach(row => {
        refreshRowActions(row);
        const viewButton = row.querySelector(".view-interview-btn");
        if (viewButton) {
            viewButton.addEventListener("click", () => showView(row));
        }
    });
    refreshSummaryCounts();
    applyTableFilters();

    // Search and filter listeners
    if (searchInput) {
        searchInput.addEventListener("input", function () { currentPage = 1; applyTableFilters(); });
    }
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener("click", function () {
            if (searchInput) {
                searchInput.value = "";
                searchInput.focus();
            }
            applyTableFilters();
        });
    }
    if (statusFilter) {
        statusFilter.addEventListener("change", function () { currentPage = 1; applyTableFilters(); });
    }
    if (typeFilter) {
        typeFilter.addEventListener("change", function () { currentPage = 1; applyTableFilters(); });
    }
    if (roleFilter) {
        roleFilter.addEventListener("change", applyTableFilters);
    }
    const handleResetInterviewFilters = function () {
        if (searchInput) searchInput.value = "";
        if (statusFilter) statusFilter.value = "all";
        if (typeFilter) typeFilter.value = "all";
        if (roleFilter) roleFilter.value = "all";
        currentPage = 1;
        applyTableFilters();
    };
    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener("click", handleResetInterviewFilters);
    }
    if (resetToolbarBtn) {
        resetToolbarBtn.addEventListener("click", handleResetInterviewFilters);
    }

    const previousPageButton = document.getElementById("previousInterviewPage");
    const nextPageButton = document.getElementById("nextInterviewPage");
    if (previousPageButton) previousPageButton.addEventListener("click", function () {
        currentPage = Math.max(1, currentPage - 1);
        applyTableFilters();
    });
    if (nextPageButton) nextPageButton.addEventListener("click", function () {
        currentPage++;
        applyTableFilters();
    });

    // Toggle choice listeners
    if (radioHire) {
        radioHire.addEventListener("change", function () {
            if (this.checked) setDecisionMode("Hired");
        });
    }
    if (radioDisqualify) {
        radioDisqualify.addEventListener("change", function () {
            if (this.checked) setDecisionMode("Disqualified");
        });
    }
    if (cardHire) {
        cardHire.addEventListener("click", function () {
            setDecisionMode("Hired");
        });
    }
    if (cardDisqualify) {
        cardDisqualify.addEventListener("click", function () {
            setDecisionMode("Disqualified");
        });
    }

    // Submit decision form
    if (decisionForm) {
        decisionForm.addEventListener("submit", function () {
            if (!activeDecisionRow) return;
            if (decisionInterviewId) decisionInterviewId.value = activeDecisionRow.dataset.interviewId || "";
            if (decisionSubmitButton) {
                decisionSubmitButton.disabled = true;
                if (submitText) submitText.textContent = "Saving...";
            }
        });
    }

    function interviewTimeRangeError(value) {
        const match = value.match(/^(0?[1-9]|1[0-2]):([0-5][0-9])\s?(AM|PM)(?:\s*-\s*(0?[1-9]|1[0-2]):([0-5][0-9])\s?(AM|PM))?$/i);
        if (!match) return "Enter a time such as 10:30 AM - 11:30 AM.";
        if (!match[4]) return "";

        const toMinutes = (hour, minute, period) => {
            hour = Number(hour) % 12;
            if (period.toUpperCase() === "PM") hour += 12;
            return hour * 60 + Number(minute);
        };
        const startMinutes = toMinutes(match[1], match[2], match[3]);
        const endMinutes = toMinutes(match[4], match[5], match[6]);
        return endMinutes > startMinutes ? "" : "The interview end time must be after its start time.";
    }

    if (editForm) {
        editForm.addEventListener("submit", function (event) {
            const timeField = document.getElementById("editTime");
            const timeValue = timeField ? timeField.value.trim() : "";
            const timeError = interviewTimeRangeError(timeValue);
            if (timeError) {
                event.preventDefault();
                if (timeField) {
                    timeField.setCustomValidity(timeError);
                    timeField.reportValidity();
                    timeField.addEventListener("input", () => timeField.setCustomValidity(""), { once: true });
                }
                return;
            }
            const submit = editForm.querySelector('button[type="submit"]');
            if (submit) { submit.disabled = true; submit.textContent = "Saving..."; }
        });
    }

    if (confirmReopenButton) confirmReopenButton.addEventListener("click", submitReopenRequest);

    const serverToast = document.querySelector(".interview-flash-message");
    if (serverToast) {
        const dismissButton = serverToast.querySelector(".interview-toast-close");
        if (dismissButton) dismissButton.addEventListener("click", () => serverToast.remove());
        window.setTimeout(() => serverToast.remove(), serverToast.classList.contains("error") ? 8000 : 5000);
    }

    // Modal close listeners
    document.querySelectorAll("[data-close-modal]").forEach(button => {
        button.addEventListener("click", function () {
            const modal = button.closest(".interview-modal-overlay");
            closeModal(modal);
            if (modal === reopenModal) dismissReopenModal();
            if (modal === decisionModal) {
                activeDecisionRow = null;
                if (decisionForm) decisionForm.reset();
            }
        });
    });

    document.querySelectorAll(".interview-modal-overlay").forEach(overlay => {
        overlay.addEventListener("click", function (event) {
            if (event.target !== overlay) return;
            closeModal(overlay);
            if (overlay === reopenModal) dismissReopenModal();
            if (overlay === decisionModal) {
                activeDecisionRow = null;
                if (decisionForm) decisionForm.reset();
            }
        });
    });

    document.addEventListener("keydown", event => {
        if (reopenModal && reopenModal.classList.contains("active") && event.key === "Tab") {
            const focusable = Array.from(reopenModal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
            if (focusable.length) {
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
            return;
        }
        if (event.key === "Escape") {
            document.querySelectorAll(".interview-modal-overlay.active").forEach(closeModal);
            if (reopenModal && reopenOpener) dismissReopenModal();
            activeDecisionRow = null;
        }
    });

    const filterButton = document.getElementById("filterInterviewsBtn");
    if (filterButton) {
        filterButton.addEventListener("click", () => {
            if (searchInput) searchInput.focus();
        });
    }
});
