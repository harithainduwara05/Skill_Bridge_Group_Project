document.addEventListener("DOMContentLoaded", function () {
    var chart = Array.isArray(window.companyReportChart) ? window.companyReportChart : [];
    var svg = document.getElementById("applicationsChart");
    var labels = document.getElementById("chartLabels");
    var tooltip = document.getElementById("chartTooltip");

    if (svg && chart.length) {
        var width = 900;
        var height = 238;
        var left = 70;
        var right = 14;
        var top = 15;
        var bottom = 20;
        var max = Math.max(1, ...chart.map(function (point) { return Number(point.count) || 0; }));
        var tickStep = Math.max(1, Math.ceil(max / 4));
        var scaleMax = Math.ceil(max / tickStep) * tickStep;
        var plotWidth = width - left - right;
        var plotHeight = height - top - bottom;
        var slotWidth = plotWidth / chart.length;
        var barWidth = Math.max(3, Math.min(28, slotWidth * 0.68));
        svg.setAttribute("viewBox", "0 0 " + width + " " + height);
        svg.setAttribute("preserveAspectRatio", "none");
        var grid = document.createElementNS("http://www.w3.org/2000/svg", "g");
        grid.setAttribute("class", "chart-grid");
        for (var tick = 0; tick <= scaleMax; tick += tickStep) {
            var y = top + plotHeight - (tick / scaleMax * plotHeight);
            var line = document.createElementNS("http://www.w3.org/2000/svg", "line");
            line.setAttribute("x1", left);
            line.setAttribute("x2", width - right);
            line.setAttribute("y1", y);
            line.setAttribute("y2", y);
            grid.appendChild(line);
            var text = document.createElementNS("http://www.w3.org/2000/svg", "text");
            text.setAttribute("x", left - 10);
            text.setAttribute("y", y + 4);
            text.setAttribute("text-anchor", "end");
            text.textContent = String(tick);
            grid.appendChild(text);
        }
        svg.appendChild(grid);
        var axisTitle = document.createElementNS("http://www.w3.org/2000/svg", "text");
        axisTitle.setAttribute("class", "chart-axis-title");
        axisTitle.setAttribute("transform", "translate(17 " + (top + plotHeight / 2) + ") rotate(-90)");
        axisTitle.setAttribute("text-anchor", "middle");
        axisTitle.textContent = "Applications";
        svg.appendChild(axisTitle);
        chart.forEach(function (entry, index) {
            var count = Math.max(0, Number(entry.count) || 0);
            var barHeight = count / scaleMax * plotHeight;
            var barGroup = document.createElementNS("http://www.w3.org/2000/svg", "g");
            barGroup.setAttribute("class", "applications-bar-group");
            barGroup.setAttribute("tabindex", "0");
            barGroup.setAttribute("role", "img");
            barGroup.setAttribute("aria-label", entry.label + ": " + count + " applications");
            var bar = document.createElementNS("http://www.w3.org/2000/svg", "rect");
            bar.setAttribute("x", left + index * slotWidth + (slotWidth - barWidth) / 2);
            bar.setAttribute("y", top + plotHeight - barHeight);
            bar.setAttribute("width", barWidth);
            bar.setAttribute("height", barHeight);
            bar.setAttribute("class", "applications-bar");
            var point = { label: entry.label, count: count };
            var title = document.createElementNS("http://www.w3.org/2000/svg", "title");
            title.textContent = point.label + ": " + point.count + " applications";
            bar.appendChild(title);
            var hitArea = document.createElementNS("http://www.w3.org/2000/svg", "rect");
            hitArea.setAttribute("x", left + index * slotWidth + (slotWidth - Math.max(barWidth, 14)) / 2);
            hitArea.setAttribute("y", top + plotHeight - Math.max(barHeight, 14));
            hitArea.setAttribute("width", Math.max(barWidth, 14));
            hitArea.setAttribute("height", Math.max(barHeight, 14));
            hitArea.setAttribute("class", "applications-bar-hit-area");
            barGroup.appendChild(bar);
            barGroup.appendChild(hitArea);
            barGroup.addEventListener("mouseenter", function () { showTooltip(point); });
            barGroup.addEventListener("focus", function () { showTooltip(point); });
            barGroup.addEventListener("mouseleave", hideTooltip);
            barGroup.addEventListener("blur", hideTooltip);
            svg.appendChild(barGroup);
        });
        if (labels) {
            var visibleCount = Math.min(6, chart.length);
            for (var i = 0; i < visibleCount; i++) {
                var pointIndex = visibleCount === 1 ? 0 : Math.round(i * (chart.length - 1) / (visibleCount - 1));
                var label = document.createElement("span");
                label.textContent = chart[pointIndex].label;
                labels.appendChild(label);
            }
        }
    }

    function showTooltip(point) {
        if (!tooltip) return;
        tooltip.textContent = point.label + " - " + point.count + " applications";
        tooltip.classList.add("visible");
    }
    function hideTooltip() {
        if (tooltip) tooltip.classList.remove("visible");
    }

    Array.prototype.forEach.call(document.querySelectorAll(".pipeline-track i"), function (bar) {
        var targetWidth = bar.style.width;
        bar.style.width = "0%";
        window.requestAnimationFrame(function () { bar.style.width = targetWidth; });
    });

    var table = document.getElementById("internshipPerformanceTable");
    var body = document.getElementById("internshipPerformanceBody");
    if (!table || !body) return;

    var search = document.getElementById("internshipSearch");
    var previous = document.getElementById("previousPage");
    var next = document.getElementById("nextPage");
    var summary = document.getElementById("paginationSummary");
    var empty = document.getElementById("tableEmptyState");
    var rows = Array.prototype.slice.call(body.querySelectorAll("tr"));
    var pageSize = 10;
    var page = 0;
    var sortKey = "title";
    var sortDirection = 1;

    function visibleRows() {
        var query = search ? search.value.trim().toLowerCase() : "";
        return rows.filter(function (row) {
            return !query || row.dataset.title.indexOf(query) !== -1 || row.dataset.status.indexOf(query) !== -1;
        }).sort(function (a, b) {
            var first = a.dataset[sortKey] || "";
            var second = b.dataset[sortKey] || "";
            var firstNumber = Number(first);
            var secondNumber = Number(second);
            if (first !== "" && second !== "" && !isNaN(firstNumber) && !isNaN(secondNumber)) return (firstNumber - secondNumber) * sortDirection;
            return first.localeCompare(second, undefined, { numeric: true, sensitivity: "base" }) * sortDirection;
        });
    }

    function renderTable() {
        var filtered = visibleRows();
        var pageCount = Math.ceil(filtered.length / pageSize);
        if (page >= pageCount) page = Math.max(0, pageCount - 1);
        var shown = filtered.slice(page * pageSize, (page + 1) * pageSize);
        rows.forEach(function (row) { row.hidden = shown.indexOf(row) === -1; });
        if (empty) {
            empty.hidden = filtered.length > 0;
            var text = empty.querySelector("strong");
            if (text && rows.length && !filtered.length) text.textContent = "No matching internships";
            else if (text && !rows.length) text.textContent = "No internships to report";
        }
        if (summary) {
            var first = filtered.length ? page * pageSize + 1 : 0;
            var last = Math.min((page + 1) * pageSize, filtered.length);
            summary.textContent = "Showing " + first + " to " + last + " of " + filtered.length + " internships";
        }
        if (previous) previous.disabled = page <= 0 || filtered.length === 0;
        if (next) next.disabled = page >= pageCount - 1 || filtered.length === 0;
    }

    if (search) search.addEventListener("input", function () { page = 0; renderTable(); });
    if (previous) previous.addEventListener("click", function () { if (page > 0) { page--; renderTable(); } });
    if (next) next.addEventListener("click", function () { if ((page + 1) * pageSize < visibleRows().length) { page++; renderTable(); } });
    Array.prototype.forEach.call(table.querySelectorAll("th[data-sort]"), function (header) {
        function sort() {
            var key = header.dataset.sort;
            sortDirection = sortKey === key ? -sortDirection : 1;
            sortKey = key;
            page = 0;
            table.querySelectorAll("th[data-sort]").forEach(function (item) { item.setAttribute("aria-sort", "none"); });
            header.setAttribute("aria-sort", sortDirection === 1 ? "ascending" : "descending");
            renderTable();
        }
        header.addEventListener("click", sort);
        header.addEventListener("keydown", function (event) { if (event.key === "Enter" || event.key === " ") { event.preventDefault(); sort(); } });
    });
    renderTable();

    var pdfButton = document.getElementById("exportPdfBtn");
    if (pdfButton) {
        window.addEventListener("beforeprint", function () {
            var printableRows = visibleRows();
            rows.forEach(function (row) { row.hidden = printableRows.indexOf(row) === -1; });
        });
        window.addEventListener("afterprint", renderTable);
        pdfButton.addEventListener("click", function () { window.print(); });
    }
});
