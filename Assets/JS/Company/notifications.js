(function () {
    "use strict";

    document.addEventListener("DOMContentLoaded", function () {
        const list = document.getElementById("notificationList");
        const empty = document.getElementById("notificationEmpty");
        const filters = Array.from(document.querySelectorAll(".notification-filter"));
        const search = document.getElementById("notificationSearch");
        const markAll = document.getElementById("markAllNotifications");
        const loadMore = document.getElementById("loadMoreNotifications");
        const toast = document.getElementById("notificationToast");
        const csrf = document.querySelector('meta[name="company-notifications-csrf"]')?.content || "";
        const endpoint = document.querySelector('meta[name="company-notifications-endpoint"]')?.content || "notifications.php";
        const state = { category: "all", status: "all", search: "", offset: Number(list?.dataset.initialCount || 0), total: Number(list?.dataset.total || 0), busy: false, loading: false, request: null, requestId: 0, toastTimer: null };
        const categoryInfo = {
            applications: { label: "Applications", icon: "person_add", action: "Applications", href: "applications.php" },
            interviews: { label: "Interviews", icon: "event", action: "View Interviews", href: "interviews.php" },
            internships: { label: "Internships", icon: "work_history", action: "Manage Internships", href: "internships.php" },
            admin: { label: "Admin / System", icon: "admin_panel_settings" },
            other: { label: "Other", icon: "notifications" }
        };

        function showToast(message, isError) {
            if (!toast) return;
            window.clearTimeout(state.toastTimer);
            toast.textContent = message;
            toast.classList.toggle("is-error", Boolean(isError));
            toast.hidden = false;
            requestAnimationFrame(function () { toast.classList.add("is-visible"); });
            state.toastTimer = window.setTimeout(function () {
                toast.classList.remove("is-visible");
                window.setTimeout(function () { toast.hidden = true; }, 180);
            }, 3200);
        }

        function updateCounts(counts) {
            if (!counts) return;
            const total = document.getElementById("totalNotificationCount");
            const unread = document.getElementById("unreadNotificationCount");
            const read = document.getElementById("readNotificationCount");
            if (total) total.textContent = counts.total;
            if (unread) unread.textContent = counts.unread;
            if (read) read.textContent = counts.read;
            if (markAll) markAll.disabled = Number(counts.unread) === 0;
        }

        function makeIcon(name, className) {
            const icon = document.createElement("span");
            icon.className = className || "material-symbols-outlined";
            icon.setAttribute("aria-hidden", "true");
            icon.textContent = name;
            return icon;
        }

        function createCard(item) {
            const category = categoryInfo[item.category] ? item.category : "other";
            const info = categoryInfo[category];
            const isUnread = String(item.status || "").toLowerCase() === "unread";
            const card = document.createElement("article");
            card.className = "company-notification-card " + (isUnread ? "is-unread" : "is-read") + " category-" + category;
            card.dataset.notificationId = item.notification_id;
            card.dataset.category = category;
            card.dataset.status = isUnread ? "unread" : "read";

            const dot = document.createElement("span");
            dot.className = "notification-unread-dot";
            dot.setAttribute("aria-hidden", "true");
            const iconWrap = document.createElement("div");
            iconWrap.className = "notification-category-icon";
            iconWrap.appendChild(makeIcon(info.icon));
            const body = document.createElement("div");
            body.className = "notification-card-body";
            const heading = document.createElement("div");
            heading.className = "notification-card-heading";
            const titleWrap = document.createElement("div");
            const label = document.createElement("span");
            label.className = "notification-category-label";
            label.textContent = info.label;
            const title = document.createElement("h2");
            title.textContent = item.title || "Notification";
            titleWrap.append(label, title);
            const time = document.createElement("time");
            time.dateTime = item.created_at || "";
            time.textContent = item.created_at_display || "";
            heading.append(titleWrap, time);
            const message = document.createElement("p");
            message.className = "notification-message";
            message.textContent = item.message || "";
            const actions = document.createElement("div");
            actions.className = "notification-card-actions";
            if (info.href) {
                const link = document.createElement("a");
                link.className = "notification-action-link";
                link.href = info.href;
                link.append(document.createTextNode(info.action), makeIcon("arrow_forward"));
                actions.appendChild(link);
            }
            const statusButton = document.createElement("button");
            statusButton.type = "button";
            statusButton.className = "notification-status-action";
            statusButton.dataset.statusAction = isUnread ? "read" : "unread";
            statusButton.setAttribute("aria-label", "Mark notification as " + (isUnread ? "read" : "unread"));
            statusButton.textContent = isUnread ? "Mark as read" : "Mark as unread";
            actions.appendChild(statusButton);
            body.append(heading, message, actions);
            card.append(dot, iconWrap, body);
            return card;
        }

        function updateEmptyState() {
            if (!empty) return;
            const visibleCards = list ? list.querySelectorAll(".company-notification-card:not([hidden])").length : 0;
            empty.hidden = visibleCards > 0;
        }

        async function loadNotifications(append) {
            if (!list || (append && state.loading)) return;
            if (!append && state.request) state.request.abort();
            const request = new AbortController();
            state.request = request;
            const requestId = ++state.requestId;
            state.loading = true;
            if (loadMore) {
                loadMore.disabled = true;
                loadMore.classList.add("is-loading");
                loadMore.textContent = "Loading...";
            }
            list.setAttribute("aria-busy", "true");
            const params = new URLSearchParams({
                ajax: "list", category: state.category, state: state.status,
                search: state.search, offset: append ? String(state.offset) : "0"
            });
            try {
                const requestUrl = new URL(endpoint, window.location.href);
                requestUrl.search = params.toString();
                const response = await fetch(requestUrl.toString(), {
                    headers: { "Accept": "application/json" },
                    credentials: "same-origin",
                    signal: request.signal
                });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.message || "Notifications could not be loaded.");
                if (requestId !== state.requestId) return;
                if (!append) {
                    list.querySelectorAll(".company-notification-card").forEach(function (card) { card.remove(); });
                    state.offset = 0;
                }
                result.items.forEach(function (item) { list.insertBefore(createCard(item), empty); });
                state.offset += result.items.length;
                state.total = Number(result.total) || 0;
                if (loadMore) loadMore.hidden = state.offset >= state.total;
                if (empty) {
                    const title = empty.querySelector("h3");
                    const detail = empty.querySelector("p");
                    const noNotifications = state.total === 0 && state.category === "all" && state.status === "all" && !state.search;
                    if (title) title.textContent = noNotifications ? "No notifications yet" : "No notifications found";
                    if (detail) detail.textContent = noNotifications ? "New company updates will appear here when they happen." : "There are no notifications matching your search and filters.";
                }
                updateEmptyState();
                updateCounts(result.counts);
            } catch (error) {
                if (error.name !== "AbortError" && requestId === state.requestId) showToast(error.message || "Notifications could not be loaded.", true);
            } finally {
                if (requestId === state.requestId) {
                    state.loading = false;
                    list.removeAttribute("aria-busy");
                }
                if (loadMore && requestId === state.requestId) {
                    loadMore.disabled = false;
                    loadMore.classList.remove("is-loading");
                    loadMore.textContent = "Load more notifications";
                }
            }
        }

        async function postAction(values) {
            const body = new URLSearchParams({ ...values, csrf_token: csrf });
            const response = await fetch(endpoint, {
                method: "POST", body: body,
                headers: { "Accept": "application/json", "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                credentials: "same-origin"
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || "Your notification change could not be saved.");
            return result;
        }

        async function setNotificationStatus(card, button) {
            if (state.busy || button.disabled) return;
            state.busy = true;
            button.disabled = true;
            card.setAttribute("aria-busy", "true");
            button.classList.add("is-loading");
            try {
                const result = await postAction({ action: "set_status", notification_id: card.dataset.notificationId, status: button.dataset.statusAction });
                updateCounts(result.counts);
                showToast("Notification status saved.", false);
                state.busy = false;
                await loadNotifications(false);
            } catch (error) {
                showToast(error.message, true);
            } finally {
                state.busy = false;
                card.removeAttribute("aria-busy");
                button.classList.remove("is-loading");
                button.disabled = false;
            }
        }

        if (list) {
            list.addEventListener("click", function (event) {
                const target = event.target instanceof Element ? event.target : null;
                const button = target ? target.closest(".notification-status-action") : null;
                if (button) setNotificationStatus(button.closest(".company-notification-card"), button);
            });
        }

        filters.forEach(function (filter) {
            filter.addEventListener("click", function () {
                filters.forEach(function (item) {
                    const active = item === filter;
                    item.classList.toggle("is-active", active);
                    item.setAttribute("aria-pressed", active ? "true" : "false");
                });
                state.category = filter.dataset.category || "all";
                state.status = filter.dataset.state || "all";
                loadNotifications(false);
            });
        });

        if (search) {
            let searchTimer;
            search.addEventListener("input", function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    state.search = search.value.trim();
                    loadNotifications(false);
                }, 220);
            });
        }

        if (loadMore) loadMore.addEventListener("click", function () { loadNotifications(true); });
        if (markAll) {
            markAll.addEventListener("click", async function () {
                if (state.busy || markAll.disabled) return;
                state.busy = true;
                markAll.disabled = true;
                markAll.classList.add("is-loading");
                try {
                    const result = await postAction({ action: "mark_all_read" });
                    updateCounts(result.counts);
                    showToast("All notifications marked as read.", false);
                    state.busy = false;
                    await loadNotifications(false);
                } catch (error) {
                    showToast(error.message, true);
                } finally {
                    state.busy = false;
                    markAll.classList.remove("is-loading");
                    markAll.disabled = Number(document.getElementById("unreadNotificationCount")?.textContent || 0) === 0;
                }
            });
        }

        updateEmptyState();
    });
})();
