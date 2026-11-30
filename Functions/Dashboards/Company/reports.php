<?php

include "../../../Config/db.php";
include "../../../Session/Session.php";
require_once "../../../Backend/CompanyBackend.php";

require_role('company');
$user = current_user();
$companyEmail = isset($user['email']) ? $user['email'] : (isset($user['Email']) ? $user['Email'] : '');
$companyManager = new CompanyManager($conn);
$company = $companyManager->getCompany($companyEmail);
if (!$company) {
    die('Company profile not found.');
}

function reportEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function reportCsvCell($value)
{
    $value = (string) $value;
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        $value = "'" . $value;
    }
    return '"' . str_replace('"', '""', $value) . '"';
}

$period = isset($_GET['period']) ? (string) $_GET['period'] : 'all';
$customStart = isset($_GET['start_date']) ? trim((string) $_GET['start_date']) : '';
$customEnd = isset($_GET['end_date']) ? trim((string) $_GET['end_date']) : '';
$report = null;
$reportError = '';
try {
    $report = $companyManager->getCompanyRecruitmentReport($companyEmail, $period, $customStart, $customEnd);
} catch (InvalidArgumentException $exception) {
    $reportError = $exception->getMessage();
} catch (Exception $exception) {
    $reportError = 'Report data is temporarily unavailable. Please try again later.';
    error_log('Company report load failed: ' . $exception->getMessage());
}

if ($report && isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'skillbridge-recruitment-report-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    $writeRow = function ($row) use ($output) {
        $safe = [];
        foreach ($row as $cell) $safe[] = reportCsvCell($cell);
        fwrite($output, implode(',', $safe) . "\r\n");
    };
    $writeRow(['Company', $company['Name']]);
    $writeRow(['Reporting period', $report['period_label']]);
    $writeRow(['Generated', $report['generated_at']]);
    $writeRow([]);
    $writeRow(['Summary metric', 'Value']);
    $writeRow(['Total applications', $report['summary']['total']]);
    $writeRow(['Active internships (current snapshot)', $report['active_internships']]);
    $writeRow(['Interviewing', $report['summary']['interviewing']]);
    $writeRow(['Hired', $report['summary']['hired']]);
    $writeRow(['Disqualified / Rejected', $report['summary']['disqualified']]);
    $writeRow(['Other / unmatched statuses', $report['summary']['unmatched']]);
    $writeRow(['Hiring conversion', $report['conversion'] . '%']);
    $writeRow([]);
    $writeRow(['Internship title', 'Status', 'Total applications', 'Pending / Applied', 'Interviewing', 'Hired', 'Disqualified', 'Vacancies', 'Hiring conversion']);
    foreach ($report['internships'] as $item) {
        $writeRow([$item['title'], $item['status'], $item['total'], $item['pending'], $item['interviewing'], $item['hired'], $item['disqualified'], $item['vacancies'], $item['conversion'] . '%']);
    }
    $writeRow([]);
    $writeRow(['Applications over time', 'Applications']);
    foreach ($report['chart'] as $point) $writeRow([$point['label'], $point['count']]);
    $writeRow([]);
    $writeRow(['Applicant university', 'Applications']);
    foreach ($report['universities'] as $university) $writeRow([$university['name'], $university['applications']]);
    fclose($output);
    exit;
}

$emptySummary = ['total' => 0, 'pending' => 0, 'interviewing' => 0, 'hired' => 0, 'disqualified' => 0, 'unmatched' => 0];
if (!$report) {
    $report = ['period' => $period, 'period_label' => 'Selected period', 'start_date' => '', 'end_date' => '', 'generated_at' => date('Y-m-d'), 'active_internships' => 0, 'summary' => $emptySummary, 'conversion' => 0, 'chart' => [], 'universities' => [], 'internships' => []];
}
$extra_css = '<link rel="stylesheet" href="../../../Assets/CSS/Company/reports.css?v=' . filemtime(__DIR__ . '/../../../Assets/CSS/Company/reports.css') . '">';
include "../../../Includes/company_sidebar.php";
include "../../../Includes/dash_header.php";

?>
<main class="content company-reports-page">
    <section class="reports-page-header">
        <div class="reports-title-area">
            <h1>Reports &amp; Analytics</h1>
            <p>Recruitment performance for <?= reportEscape($company['Name']) ?>.</p>
        </div>
    </section>
    <section class="reports-toolbar" aria-label="Report filters and exports">
        <div class="reports-header-actions">
            <nav class="period-selector" aria-label="Reporting period">
                <?php foreach (['30' => 'Last 30 Days', '90' => 'Last 90 Days', 'year' => 'This Year', 'all' => 'All Time'] as $periodValue => $periodTitle): ?>
                    <a class="period-btn <?= $report['period'] === $periodValue ? 'active' : '' ?>" href="?period=<?= reportEscape($periodValue) ?>" <?= $report['period'] === $periodValue ? 'aria-current="true"' : '' ?>><?= reportEscape($periodTitle) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="custom-period-form <?= $report['period'] === 'custom' ? 'active' : '' ?>" method="get" aria-label="Custom reporting period">
                <input type="hidden" name="period" value="custom">
                <label><span>From</span><input type="date" name="start_date" value="<?= reportEscape($customStart) ?>" max="<?= reportEscape(date('Y-m-d')) ?>" required></label>
                <label><span>To</span><input type="date" name="end_date" value="<?= reportEscape($customEnd) ?>" max="<?= reportEscape(date('Y-m-d')) ?>" required></label>
                <button type="submit" class="period-apply-btn">Apply</button>
            </form>
            <a class="csv-btn" href="?period=<?= rawurlencode($report['period']) ?><?= $report['period'] === 'custom' ? '&amp;start_date=' . rawurlencode($report['start_date']) . '&amp;end_date=' . rawurlencode($report['end_date']) : '' ?>&amp;export=csv" id="exportCsvBtn"><span class="material-symbols-outlined" aria-hidden="true">table_view</span>Export CSV</a>
            <button type="button" class="export-btn" id="exportPdfBtn"><span class="material-symbols-outlined" aria-hidden="true">print</span>Save as PDF</button>
        </div>
    </section>

    <?php if ($reportError !== ''): ?>
        <div class="report-message report-error" role="alert">Reports could not be loaded: <?= reportEscape($reportError) ?></div>
    <?php endif; ?>
    <p class="report-scope-note">Application metrics use applications submitted during <strong><?= reportEscape($report['period_label']) ?></strong>. Active internships is a current snapshot. Hiring conversion uses hired applications divided by all applications in the same reporting cohort.</p>

    <section class="metrics-grid" aria-label="Recruitment summary">
        <article class="metric-card report-stat-card applications-stat"><span class="report-stat-icon material-symbols-outlined" aria-hidden="true">description</span><div class="report-stat-copy"><span class="metric-label">TOTAL APPLICATIONS</span><strong class="metric-value"><?= (int) $report['summary']['total'] ?></strong><p class="metric-caption">Submitted in this period</p></div></article>
        <article class="metric-card report-stat-card internships-stat"><span class="report-stat-icon material-symbols-outlined" aria-hidden="true">work_outline</span><div class="report-stat-copy"><span class="metric-label">ACTIVE INTERNSHIPS</span><strong class="metric-value"><?= (int) $report['active_internships'] ?></strong><p class="metric-caption">Current active postings</p></div></article>
        <article class="metric-card report-stat-card interviewing-stat"><span class="report-stat-icon material-symbols-outlined" aria-hidden="true">event_available</span><div class="report-stat-copy"><span class="metric-label">SCHEDULED / INTERVIEWING</span><strong class="metric-value"><?= (int) $report['summary']['interviewing'] ?></strong><p class="metric-caption">In an interview stage</p></div></article>
        <article class="metric-card report-stat-card hired-stat"><span class="report-stat-icon material-symbols-outlined" aria-hidden="true">task_alt</span><div class="report-stat-copy"><span class="metric-label">HIRED CANDIDATES</span><strong class="metric-value"><?= (int) $report['summary']['hired'] ?></strong><p class="metric-caption"><?= reportEscape(number_format($report['conversion'], 1)) ?>% hiring conversion</p></div></article>
    </section>

    <section class="report-overview-grid">
        <article class="analytics-card applications-chart-card">
            <div class="analytics-card-header"><div><h2>Applications Over Time</h2><p>Application submissions grouped by <?= $report['period'] === '30' ? 'day' : (($report['period'] === '90' || ($report['period'] === 'custom' && count($report['chart']) > 30)) ? 'week' : 'month') ?>.</p></div></div>
            <?php if (empty($report['summary']['total']) && !in_array($report['period'], ['30', '90'], true)): ?><div class="report-empty compact-empty"><span class="material-symbols-outlined" aria-hidden="true">bar_chart</span><strong>No applications in this period</strong><span>Try another reporting period.</span></div><?php else: ?><?php if (empty($report['summary']['total'])): ?><p class="chart-empty-note">No applications in this period. Each date is shown with a value of zero.</p><?php endif; ?><div class="chart-area"><svg id="applicationsChart" class="chart-svg" role="img" aria-label="Application counts over time"></svg><div id="chartTooltip" class="chart-tooltip" role="status" aria-live="polite"></div><div id="chartLabels" class="chart-labels" aria-hidden="true"></div></div><?php endif; ?>
        </article>
        <article class="analytics-card pipeline-card">
            <div class="analytics-card-header"><div><h2>Recruitment Pipeline</h2><p>Application status in the selected cohort</p></div></div>
            <div class="pipeline-list">
                <?php foreach ([['Pending / Applied', 'pending', 'pipeline-pending'], ['Interviewing', 'interviewing', 'pipeline-interviewing'], ['Hired', 'hired', 'pipeline-hired'], ['Disqualified / Rejected', 'disqualified', 'pipeline-rejected']] as $pipelineItem): ?>
                    <?php $pipelineCount = (int) $report['summary'][$pipelineItem[1]]; $totalForBar = max(1, (int) $report['summary']['total']); ?>
                    <div class="pipeline-row"><div><span><?= reportEscape($pipelineItem[0]) ?></span><strong><?= $pipelineCount ?> <small><?= reportEscape(number_format($pipelineCount / $totalForBar * 100, 1)) ?>%</small></strong></div><span class="pipeline-track"><i class="<?= reportEscape($pipelineItem[2]) ?>" style="width:<?= min(100, round($pipelineCount / $totalForBar * 100, 1)) ?>%"></i></span></div>
                <?php endforeach; ?>
                <?php $otherCount = (int) $report['summary']['unmatched']; ?>
                <div class="pipeline-row other-status-row"><div><span>Other statuses</span><strong><?= $otherCount ?> <small><?= reportEscape(number_format($otherCount / max(1, (int) $report['summary']['total']) * 100, 1)) ?>%</small></strong></div><span class="pipeline-track"><i class="pipeline-other" style="width:<?= min(100, round($otherCount / max(1, (int) $report['summary']['total']) * 100, 1)) ?>%"></i></span></div>
            </div>
            <p class="pipeline-note">Accepted applications without a matching interview record remain under Other statuses.</p>
        </article>
    </section>

    <section class="report-lower-grid">
        <article class="analytics-card university-card">
            <div class="analytics-card-header"><div><h2>Top Applicant Universities</h2><p>Ranked by applications from the selected period</p></div></div>
            <?php if (empty($report['universities'])): ?><div class="report-empty compact-empty"><span class="material-symbols-outlined" aria-hidden="true">school</span><strong>No university data available</strong><span>University details will appear when applicants provide them.</span></div><?php else: ?><ol class="university-list"><?php foreach ($report['universities'] as $university): ?><li><span><?= reportEscape($university['name']) ?></span><strong><?= (int) $university['applications'] ?></strong></li><?php endforeach; ?></ol><?php endif; ?>
        </article>
        <article class="analytics-card conversion-card"><span class="metric-label">HIRING CONVERSION</span><strong><?= reportEscape(number_format($report['conversion'], 1)) ?>%</strong><p><?= (int) $report['summary']['hired'] ?> hired out of <?= (int) $report['summary']['total'] ?> applications in the same cohort.</p><small>No hire date is inferred; applications are grouped by their recorded submission date.</small></article>
    </section>

    <section class="hiring-card internship-performance-card">
        <div class="hiring-card-header"><div><h2>Internship Performance</h2><p>Application outcomes for each company posting, scoped to <?= reportEscape($report['period_label']) ?>.</p></div><label class="report-search"><span class="material-symbols-outlined" aria-hidden="true">search</span><input type="search" id="internshipSearch" placeholder="Search internships" aria-label="Search internships"></label></div>
        <div class="hiring-table-wrapper"><table class="hiring-table" id="internshipPerformanceTable"><thead><tr>
            <?php foreach ([['title','INTERNSHIP TITLE'],['status','STATUS'],['total','APPLICATIONS'],['pending','PENDING'],['interviewing','INTERVIEWING'],['hired','HIRED'],['disqualified','DISQUALIFIED'],['vacancies','VACANCIES'],['conversion','CONVERSION']] as $column): ?><th scope="col" data-sort="<?= reportEscape($column[0]) ?>" tabindex="0" aria-sort="none"><?= reportEscape($column[1]) ?><span class="material-symbols-outlined sort-indicator" aria-hidden="true">unfold_more</span></th><?php endforeach; ?>
        </tr></thead><tbody id="internshipPerformanceBody">
            <?php foreach ($report['internships'] as $internship): ?><tr data-title="<?= reportEscape(strtolower($internship['title'])) ?>" data-status="<?= reportEscape(strtolower($internship['status'])) ?>" data-total="<?= (int) $internship['total'] ?>" data-pending="<?= (int) $internship['pending'] ?>" data-interviewing="<?= (int) $internship['interviewing'] ?>" data-hired="<?= (int) $internship['hired'] ?>" data-disqualified="<?= (int) $internship['disqualified'] ?>" data-vacancies="<?= (int) $internship['vacancies'] ?>" data-conversion="<?= (float) $internship['conversion'] ?>">
                <td class="internship-title-cell"><?= reportEscape($internship['title']) ?></td><td><span class="internship-status status-<?= reportEscape(strtolower($internship['status'])) ?>"><?= reportEscape($internship['status']) ?></span></td><td><?= (int) $internship['total'] ?></td><td><?= (int) $internship['pending'] ?></td><td><?= (int) $internship['interviewing'] ?></td><td><?= (int) $internship['hired'] ?></td><td><?= (int) $internship['disqualified'] ?></td><td><?= (int) $internship['vacancies'] ?></td><td><?= reportEscape(number_format($internship['conversion'], 1)) ?>%</td>
            </tr><?php endforeach; ?>
        </tbody></table>
        <div class="report-empty table-empty" id="tableEmptyState" <?= empty($report['internships']) ? '' : 'hidden' ?>><span class="material-symbols-outlined" aria-hidden="true">work_off</span><strong><?= empty($report['internships']) ? 'No internships to report' : 'No matching internships' ?></strong><span><?= empty($report['internships']) ? 'Your company postings will appear here.' : 'Try a different search.' ?></span></div>
        </div>
        <div class="report-pagination"><span id="paginationSummary">Showing 0 internships</span><div><button type="button" id="previousPage" disabled>Previous</button><button type="button" id="nextPage" disabled>Next</button></div></div>
    </section>
    <p class="report-generated">Report generated <?= reportEscape($report['generated_at']) ?> · Company data is limited to this signed-in account.</p>
    <?php include "../../../Includes/company_dashboard_footer.php"; ?>
</main>
<script>window.companyReportChart = <?= json_encode($report['chart'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
<script src="../../../Assets/JS/Company/reports.js?v=<?= filemtime(__DIR__ . '/../../../Assets/JS/Company/reports.js') ?>"></script>
<?php include "../../../Includes/dash_footer.php"; ?>
