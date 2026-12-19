
<?php
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$errors = [];

function logError(array &$errors, string $label, Throwable $ex): void
{
    error_log('Dashboard ' . $label . ': ' . $ex->getMessage());
    $errors[] = $label . ' could not be loaded.';
}

function periodCounts(mysqli $db, string $table, bool $distinctVisitors = false): array
{
    if ($distinctVisitors) {
        $sql = "SELECT
            COUNT(DISTINCT CASE WHEN DATE(created_date) = CURDATE() THEN visitor_hash END) AS daily,
            COUNT(DISTINCT CASE WHEN YEARWEEK(created_date, 1) = YEARWEEK(CURDATE(), 1) THEN visitor_hash END) AS weekly,
            COUNT(DISTINCT CASE WHEN YEAR(created_date) = YEAR(CURDATE()) AND MONTH(created_date) = MONTH(CURDATE()) THEN visitor_hash END) AS monthly,
            COUNT(DISTINCT CASE WHEN YEAR(created_date) = YEAR(CURDATE()) THEN visitor_hash END) AS yearly
            FROM $table
            WHERE active = 1";
    } else {
        $sql = "SELECT
            COALESCE(SUM(DATE(created_date) = CURDATE()), 0) AS daily,
            COALESCE(SUM(YEARWEEK(created_date, 1) = YEARWEEK(CURDATE(), 1)), 0) AS weekly,
            COALESCE(SUM(YEAR(created_date) = YEAR(CURDATE()) AND MONTH(created_date) = MONTH(CURDATE())), 0) AS monthly,
            COALESCE(SUM(YEAR(created_date) = YEAR(CURDATE())), 0) AS yearly
            FROM $table
            WHERE active = 1";
    }

    return $db->query($sql)->fetch_assoc();
}

function renderCards(array $cards): void
{
    echo '<section class="row g-3 mt-1">';

    foreach ($cards as [$title, $count, $icon, $sub]) {
        echo '<div class="col-6 col-lg-3">'
           . '<div class="stat-card h-100 p-2 p-xl-3 d-flex flex-column flex-xl-row align-items-xl-center gap-2 gap-xl-3">'
           . '<div class="d-flex align-items-center gap-2">'
           . '<div class="stat-icon d-flex align-items-center justify-content-center flex-shrink-0"><i class="bi ' . $icon . '"></i></div>'
           . '<div class="stat-value d-xl-none">' . (int) $count . '</div>'
           . '</div>'
           . '<div>'
           . '<div class="stat-value d-none d-xl-block">' . (int) $count . '</div>'
           . '<div class="small fw-semibold text-dark text-nowrap mt-xl-1">' . htmlspecialchars($title) . '</div>'
           . '<div class="text-muted" style="font-size:11px;">' . htmlspecialchars($sub) . '</div>'
           . '</div>'
           . '</div></div>';
    }

    echo '</section>';
}

// Page Views Pagination Button
function pvButton(int $number, string $label, bool $active = false, bool $disabled = false): void
{
    echo '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '">'
       . '<button type="button" class="page-link" data-page="' . $number . '">' . $label . '</button></li>';
}

// Page Views Table
function showPageViews(array $rows, int $total, int $page, int $pages, int $offset): void
{
    ?>
    <div class="table-responsive">
        <table class="table table-hover data-table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Visitor</th>
                    <th>Page URL</th>
                    <th>Page Title</th>
                    <th>Visit Count</th>
                    <th>Visited At</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars((string) $row['visitor_hash']) ?></td>
                        <td class="text-break"><?= htmlspecialchars((string) $row['page_url']) ?></td>
                        <td><?= htmlspecialchars((string) $row['page_title']) ?></td>
                        <td><?= (int) $row['visit_count'] ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars((string) $row['visited_at']) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">
                            No page views found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">

        <span class="text-muted">
            Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($rows) ?> of <?= $total ?> entries
        </span>

        <ul class="pagination pagination-sm mb-0 ms-auto">
            <?php
            pvButton(max(1, $page - 1), '&lsaquo;', false, $page <= 1);

            for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++) {
                pvButton($n, (string) $n, $n === $page);
            }

            pvButton(min($pages, $page + 1), '&rsaquo;', false, $page >= $pages);
            ?>
        </ul>

    </div>
    <?php
}

// Empty Values
$empty = [
    'daily' => 0,
    'weekly' => 0,
    'monthly' => 0,
    'yearly' => 0
];

// Visitors
try {
    $visitors = periodCounts($db, 'visitor_daily', true);
} catch (Throwable $ex) {
    $visitors = $empty;
    logError($errors, 'Visitors', $ex);
}

// Page Views
$perPage = 10;

$pvSearch = is_string($_GET['pv_q'] ?? null) ? trim($_GET['pv_q']) : '';

$pvRows = [];
$pvTotal = 0;
$pvPages = 1;
$pvPage = 1;
$pvOffset = 0;

try {
    $where = 'active = 1';
    $types = '';
    $params = [];

    if ($pvSearch !== '') {
        $where .= " AND CONCAT_WS(' ', id, visitor_hash, page_url, page_title, visited_at) LIKE ?";
        $types = 's';
        $params[] = '%' . addcslashes($pvSearch, '%_\\') . '%';
    }

    $stmt = $db->prepare("SELECT COUNT(*) FROM visitor_page_views WHERE $where");

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $pvTotal = (int) $stmt->get_result()->fetch_row()[0];

    $stmt->close();

    $pvPages = max(1, (int) ceil($pvTotal / $perPage));

    $pvPage = min($pvPages, max(1, (int) ($_GET['pv_page'] ?? 1)));

    $pvOffset = ($pvPage - 1) * $perPage;

    $stmt = $db->prepare(
        "SELECT id, visitor_hash, page_url, page_title, visit_count, visited_at
         FROM visitor_page_views
         WHERE $where
         ORDER BY id DESC
         LIMIT $perPage OFFSET $pvOffset"
    );

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $pvRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} catch (Throwable $ex) {
    logError($errors, 'Page views', $ex);
}

// AJAX Response
if (isset($_GET['pv_ajax'])) {

    if ($errors) {
        http_response_code(500);
        exit;
    }

    showPageViews($pvRows, $pvTotal, $pvPage, $pvPages, $pvOffset);
    exit;
}

// Enquiries
try {
    $enquiries = periodCounts($db, 'contact_enquiries');
} catch (Throwable $ex) {
    $enquiries = $empty;
    logError($errors, 'Enquiries', $ex);
}

// Jobs
$jobs = [
    'total' => 0,
    'active_jobs' => 0,
    'inactive_jobs' => 0
];

try {
    $jobs = $db->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(active = 1), 0) AS active_jobs,
            COALESCE(SUM(active = 0), 0) AS inactive_jobs
         FROM jobs"
    )->fetch_assoc();

} catch (Throwable $ex) {
    logError($errors, 'Jobs', $ex);
}

// Job Applications
$applications = [
    'total' => 0,
    'today' => 0
];

try {
    $applications = $db->query(
        "SELECT
            COUNT(a.id) AS total,
            COALESCE(SUM(DATE(a.created_date) = CURDATE()), 0) AS today
         FROM job_applications a
         JOIN jobs j ON j.id = a.job_id AND j.active = 1
         WHERE a.active = 1"
    )->fetch_assoc();

} catch (Throwable $ex) {
    logError($errors, 'Job applications', $ex);
}

// Visitor Cards
$visitorCards = [
    ['Daily Visitors', $visitors['daily'], 'bi-calendar-day', 'Today'],
    ['Weekly Visitors', $visitors['weekly'], 'bi-calendar-week', 'This week'],
    ['Monthly Visitors', $visitors['monthly'], 'bi-calendar-month', date('F Y')],
    ['Yearly Visitors', $visitors['yearly'], 'bi-calendar3', date('Y')],
];

// Enquiry Cards
$enquiryCards = [
    ['Daily Enquiries', $enquiries['daily'], 'bi-chat-left-text', 'Today'],
    ['Weekly Enquiries', $enquiries['weekly'], 'bi-chat-left-text', 'This week'],
    ['Monthly Enquiries', $enquiries['monthly'], 'bi-chat-left-text', date('F Y')],
    ['Yearly Enquiries', $enquiries['yearly'], 'bi-chat-left-text', date('Y')],
];

// Job Cards
$jobCards = [
    ['Total Jobs', $jobs['total'], 'bi-briefcase', 'All jobs'],
    ['Active Jobs', $jobs['active_jobs'], 'bi-check-circle', 'Currently active'],
    ['Inactive Jobs', $jobs['inactive_jobs'], 'bi-x-circle', 'Not active'],
];

// Application Cards
$applicationCards = [
    ['Total Applications', $applications['total'], 'bi-people', 'Active jobs'],
    ["Today's Applications", $applications['today'], 'bi-person-plus', 'Today'],
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">

<title>MarkeBran - Admin Dashboard</title>

<link rel="icon" type="image/png" href="../assets/images/favicon.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

<link href="../assets/css/admin.style.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.style.css') ?>" rel="stylesheet">

</head>

<body class="sidebar-collapsed app-body">

<?php include __DIR__ . '/../includes/topnav.php'; ?>

<div class="layout d-flex">

    <?php include __DIR__ . '/../includes/sidenav.php'; ?>

    <main class="main-scroll p-3">

        <!-- Dashboard Heading -->
        <section class="d-flex justify-content-between align-items-start flex-wrap gap-2">

            <div>
                <h2 class="fw-bold text-dark mb-0 fs-5">Admin Dashboard</h2>

                <p class="text-muted mb-1">Website overview &amp; key metrics</p>

                <div class="page-accent"></div>
            </div>

            <div class="text-end">
                <b class="small"><?= date('l, d M Y') ?></b>
            </div>

        </section>

        <!-- Hero Section -->
        <section class="dash-hero p-3 mt-2 rounded-4 position-relative overflow-hidden">

            <span class="badge hero-badge px-2 py-1 fw-bold">
                ADMIN DASHBOARD
            </span>

            <h1 class="fw-bold mt-2 fs-4">
                Track Every Lead.
                <span class="hero-accent">Grow Faster.</span>
            </h1>

            <p class="text-white-50 mb-2">
                Enquiries, job applications and website activity, all in one place.
            </p>

            <div class="d-flex gap-2 flex-wrap">
                <a href="enquries.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    View Enquiries
                </a>
            </div>

            <p class="mt-2 mb-0 small">
                <i class="bi bi-check-circle-fill hero-check"></i>
                Clear overview &nbsp;

                <i class="bi bi-check-circle-fill hero-check"></i>
                Quick follow-ups &nbsp;

                <i class="bi bi-check-circle-fill hero-check"></i>
                Easy management
            </p>

            <i class="bi bi-graph-up-arrow hero-icon position-absolute end-0 top-50 translate-middle-y me-3 d-none d-sm-block"></i>

        </section>

        <!-- Error Messages -->
        <?php foreach ($errors as $err): ?>

            <div class="alert alert-danger mt-2 py-2 small">
                <?= htmlspecialchars($err) ?>
            </div>

        <?php endforeach; ?>

        <!-- Visitors -->
        <div class="section-title mt-3">
            Visitors
        </div>

        <?php renderCards($visitorCards); ?>

        <!-- Enquiries -->
        <div class="section-title mt-3">
            Enquiries
        </div>

        <?php renderCards($enquiryCards); ?>

        <!-- Jobs -->
        <div class="section-title mt-3">
            Jobs
        </div>

        <?php renderCards($jobCards); ?>

        <!-- Job Applications -->
        <div class="section-title mt-3">
            Job Applications
        </div>

        <?php renderCards($applicationCards); ?>

        <!-- Page Views -->
        <div class="section-title mt-3">
            Page Views
        </div>

        <section class="data-card p-3 mt-1 mb-3">

            <input
                type="search"
                id="pvSearch"
                value="<?= htmlspecialchars($pvSearch) ?>"
                class="form-control form-control-sm rounded-pill search-box w-100 mb-3"
                placeholder="Search"
            >

            <div id="pvResults">
                <?php showPageViews($pvRows, $pvTotal, $pvPage, $pvPages, $pvOffset); ?>
            </div>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const pvSearch = document.getElementById('pvSearch');
const pvResults = document.getElementById('pvResults');

let pvCurrentPage = new URLSearchParams(location.search).get('pv_page') || 1;

let pvTimer;
let pvController;

async function loadPageViews(page = pvCurrentPage) {

    pvController?.abort();

    pvController = new AbortController();

    pvCurrentPage = page;

    const params = new URLSearchParams({
        pv_q: pvSearch.value.trim(),
        pv_page: page
    });

    history.replaceState(null, '', '?' + params);

    params.set('pv_ajax', '1');

    try {

        const res = await fetch('?' + params, {
            signal: pvController.signal
        });

        if (res.redirected) {
            location.href = res.url;
            return;
        }

        if (!res.ok) {
            throw new Error('Request failed');
        }

        pvResults.innerHTML = await res.text();

    } catch (err) {

        if (err.name !== 'AbortError') {

            pvResults.innerHTML =
                '<div class="text-danger small py-3">Could not load the list.</div>';

        }

    }
}

// Search
pvSearch.addEventListener('input', () => {

    clearTimeout(pvTimer);

    pvTimer = setTimeout(() => loadPageViews(1), 300);

});

// Pagination
pvResults.addEventListener('click', (ev) => {

    const btn = ev.target.closest('[data-page]');

    if (btn) {
        loadPageViews(btn.dataset.page);
    }

});

</script>

</body>
</html>
