<?php
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

const RESUME_SECRET = 'change-this-resume-secret-text';

function reply($ok, $extra = [], $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['ok' => $ok] + $extra);
    exit;
}

function make_slug($db, $title, $id)
{
    $base = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
    $base = ltrim($base, '0123456789-');
    $base = rtrim(substr($base, 0, 200), '-') ?: 'job';
    $slug = $base;
    $n = 2;
    $q = $db->prepare('SELECT id FROM jobs WHERE slug = ? AND id <> ?');

    while (true) {
        $q->bind_param('si', $slug, $id);
        $q->execute();

        if (!$q->get_result()->fetch_row()) {
            return $slug;
        }

        $slug = $base . '-' . $n++;
    }
}

if (isset($_GET['applicants'])) {
    $jobId = (int) $_GET['applicants'];
    $q = $db->prepare('SELECT * FROM job_applications WHERE job_id = ? AND status = 1 AND active = 1 ORDER BY id DESC');
    $q->bind_param('i', $jobId);
    $q->execute();
    $people = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $labels = [0 => 'Pending', 1 => 'Accepted', 2 => 'Rejected'];

    if (!$people) {
        exit('<p class="text-center text-muted py-3 mb-0">No one has applied yet</p>');
    }

    echo '<div class="table-responsive"><table class="table align-middle mb-0 small">';
    echo '<tr><th>#</th><th>Name</th><th>Mobile</th><th>Email</th><th>Qualification</th><th>Status</th><th>Resume</th></tr>';

    foreach ($people as $i => $a) {
        $key = substr(hash('sha256', $a['id'] . RESUME_SECRET), 0, 16);
        $resume = $a['resume'] ? '<a class="link-danger" href="job-applications.php?resume=' . $key . '" target="_blank">View</a>' : '-';

        echo '<tr>';
        echo '<td>' . ($i + 1) . '</td>';
        echo '<td>' . e($a['applicant_name']) . '</td>';
        echo '<td>' . e($a['mobile']) . '</td>';
        echo '<td>' . e($a['email'] ?: '-') . '</td>';
        echo '<td>' . e($a['qualification'] ?: '-') . '</td>';
        echo '<td>' . ($labels[(int) $a['application_status']] ?? 'Pending') . '</td>';
        echo '<td>' . $resume . '</td>';
        echo '</tr>';
    }

    echo '</table></div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') {
        reply(false, ['error' => 'Invalid request'], 403);
    }

    $p = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $action = $p('action');
    $id = (int) $p('id');

    try {
        if ($action === 'delete') {
            $q = $db->prepare('UPDATE jobs SET status = 1, active = 0 WHERE id = ?');
            $q->bind_param('i', $id);

            if (!$q->execute()) {
                throw new RuntimeException($q->error);
            }

            reply(true, ['msg' => 'Job deleted successfully']);
        }

        if ($action !== 'save') {
            reply(false, ['error' => 'Invalid action'], 400);
        }

        $title = $p('job_title');
        $vac = (int) $p('vacancies');

        [$type, $loc, $from, $to, $exp, $qual, $desc, $last] = array_map(
            fn($k) => $p($k) !== '' ? $p($k) : null,
            ['job_type', 'location', 'salary_from', 'salary_to', 'experience', 'qualification', 'description', 'last_date']
        );

        if ($title === '' || mb_strlen($title) > 200) {
            reply(false, ['error' => 'Job title is required (max 200).'], 422);
        }

        if ($vac < 1) {
            reply(false, ['error' => 'Vacancies must be at least 1.'], 422);
        }

        foreach ([$from, $to] as $s) {
            if ($s !== null && (!is_numeric($s) || $s < 0)) {
                reply(false, ['error' => 'Enter a valid salary.'], 422);
            }
        }

        if ($from !== null && $to !== null && (float) $from > (float) $to) {
            reply(false, ['error' => 'Salary From is greater than Salary To.'], 422);
        }

        $slug = make_slug($db, $title, $id);

        if ($id > 0) {
            $q = $db->prepare('UPDATE jobs SET job_title=?, slug=?, job_type=?, location=?, salary_from=?, salary_to=?, vacancies=?, experience=?, qualification=?, description=?, last_date=? WHERE id=? AND active=1');
            $q->bind_param('ssssssissssi', $title, $slug, $type, $loc, $from, $to, $vac, $exp, $qual, $desc, $last, $id);
            $msg = 'Job updated successfully';
        } else {
            $q = $db->prepare('INSERT INTO jobs (job_title, slug, job_type, location, salary_from, salary_to, vacancies, experience, qualification, description, last_date, status, active) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,1)');
            $q->bind_param('ssssssissss', $title, $slug, $type, $loc, $from, $to, $vac, $exp, $qual, $desc, $last);
            $msg = 'Job saved successfully';
        }

        if (!$q->execute()) {
            throw new RuntimeException($q->error);
        }

        reply(true, ['msg' => $msg]);
    } catch (Throwable $ex) {
        error_log('Job save failed: ' . $ex->getMessage());
        reply(false, ['error' => 'Could not save. Please try again.'], 500);
    }
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$where = 'status = 1 AND active = 1';
$types = '';
$params = [];

if ($search !== '') {
    $where .= " AND CONCAT_WS(' ', job_title, job_type, location, salary_from, salary_to, vacancies, experience, qualification, DATE_FORMAT(last_date, '%d-%m-%Y')) LIKE ?";
    $types = 's';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*) FROM jobs WHERE $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();

$total = (int) $count->get_result()->fetch_row()[0];
$pages = max(1, (int) ceil($total / 10));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * 10;

$list = $db->prepare("SELECT *, (SELECT COUNT(*) FROM job_applications a WHERE a.job_id = jobs.id AND a.status = 1 AND a.active = 1) AS applied FROM jobs WHERE $where ORDER BY id DESC LIMIT 10 OFFSET $offset");

if ($params) {
    $list->bind_param($types, ...$params);
}

$list->execute();

$jobs = $list->get_result()->fetch_all(MYSQLI_ASSOC);

function pageButton($number, $label, $active = false, $disabled = false)
{
    echo '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '"><button type="button" class="page-link" data-page="' . $number . '">' . $label . '</button></li>';
}

function showResults($jobs, $total, $page, $pages, $offset)
{
    ?>
    <div class="data-card p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr><th>#</th><th>Job Title</th><th>Type</th><th>Location</th><th>Salary</th><th>Vacancies</th><th>Last Date</th><th>Applicants</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $i => $j): ?>
                        <?php $salary = implode(' - ', array_filter([$j['salary_from'], $j['salary_to']], fn($v) => $v !== null)); ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= e($j['job_title']) ?></td>
                            <td><?= e($j['job_type'] ?? '-') ?></td>
                            <td><?= e($j['location'] ?? '-') ?></td>
                            <td class="text-nowrap"><?= e($salary ?: '-') ?></td>
                            <td><?= (int) $j['vacancies'] ?></td>
                            <td><?= $j['last_date'] ? date('d-m-Y', strtotime($j['last_date'])) : '-' ?></td>
                            <td><button class="btn btn-outline-dark btn-sm view-btn" data-id="<?= (int) $j['id'] ?>" data-title="<?= e($j['job_title']) ?>"><i class="bi bi-eye"></i> View (<?= (int) $j['applied'] ?>)</button></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-outline-dark btn-sm edit-btn" data-job="<?= e(json_encode($j)) ?>" aria-label="Edit"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-outline-danger btn-sm delete-btn" data-id="<?= (int) $j['id'] ?>" data-title="<?= e($j['job_title']) ?>" aria-label="Delete"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$jobs): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No jobs found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="text-muted">Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($jobs) ?> of <?= $total ?> entries</span>
        <ul class="pagination pagination-sm mb-0 ms-auto">
            <?php
            pageButton(max(1, $page - 1), '&lsaquo;', false, $page <= 1);

            for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++) {
                pageButton($n, $n, $n === $page);
            }

            pageButton(min($pages, $page + 1), '&rsaquo;', false, $page >= $pages);
            ?>
        </ul>
    </div>
    <?php
}

if (isset($_GET['ajax'])) {
    showResults($jobs, $total, $page, $pages, $offset);
    exit;
}

$fields = [
    'job_title'     => ['Job Title *', 'text', 12, 'required maxlength="200"'],
    'location'      => ['Location', 'text', 6, 'maxlength="200"'],
    'vacancies'     => ['Vacancies *', 'number', 6, 'required min="1" value="1"'],
    'salary_from'   => ['Salary From', 'number', 6, 'min="0" step="0.01"'],
    'salary_to'     => ['Salary To', 'number', 6, 'min="0" step="0.01"'],
    'experience'    => ['Experience', 'text', 6, 'maxlength="100"'],
    'qualification' => ['Qualification', 'text', 6, 'maxlength="255"'],
    'last_date'     => ['Last Date', 'date', 6, ''],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Jobs | MarkeBran Admin</title>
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
        <div class="toast-container position-fixed top-0 end-0 p-3 mt-5">
            <div id="appToast" class="toast border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body fw-semibold" id="appToastMsg"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h5 fw-bold mb-0">Job Posts</h1>
            <button class="btn btn-primary-theme btn-sm px-3" id="addBtn"><i class="bi bi-plus-lg"></i> Add Job</button>
        </div>

        <input type="search" id="search" value="<?= e($search) ?>" class="form-control form-control-sm rounded-pill search-box w-100 mb-3" placeholder="Search">

        <div id="results"><?php showResults($jobs, $total, $page, $pages, $offset); ?></div>
    </main>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="jobCanvas" style="--bs-offcanvas-width:500px;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="canvasTitle">Add Job</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form id="jobForm">
            <input type="hidden" name="id">
            <div class="row g-3">
                <?php foreach ($fields as $name => [$label, $type, $col, $extra]): ?>
                    <div class="col-md-<?= $col ?>">
                        <label class="form-label small fw-semibold"><?= $label ?></label>
                        <input type="<?= $type ?>" name="<?= $name ?>" class="form-control form-control-sm" <?= $extra ?>>
                    </div>
                <?php endforeach; ?>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Job Type</label>
                    <select name="job_type" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option>Full Time</option>
                        <option>Part Time</option>
                        <option>Contract</option>
                        <option>Internship</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" class="form-control form-control-sm" rows="4"></textarea>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary-theme w-100 py-2">Save</button></div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="viewTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewBody"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 text-center p-3">
            <h5 class="fw-bold mt-2">Are you sure?</h5>
            <p class="text-secondary small mb-3">Do you want to delete <b id="deleteTitle"></b>?</p>
            <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const jobForm = document.getElementById('jobForm');
const searchBox = document.getElementById('search');
const results = document.getElementById('results');
const canvas = new bootstrap.Offcanvas('#jobCanvas');
const viewModal = new bootstrap.Modal('#viewModal');
const deleteModal = new bootstrap.Modal('#deleteModal');
const confirmBtn = document.getElementById('confirmDelete');
const toastEl = document.getElementById('appToast');
const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
let currentPage = new URLSearchParams(location.search).get('page') || 1;
let deleteId = null;
let timer;
let controller;

function showToast(message, ok) {
    document.getElementById('appToastMsg').textContent = message;
    toastEl.classList.toggle('text-bg-success', ok);
    toastEl.classList.toggle('text-bg-danger', !ok);
    toast.show();
}

async function loadList(page = currentPage) {
    controller?.abort();
    controller = new AbortController();
    currentPage = page;

    const params = new URLSearchParams({ q: searchBox.value.trim(), page });
    history.replaceState(null, '', '?' + params);
    params.set('ajax', '1');

    try {
        const res = await fetch('?' + params, { signal: controller.signal });

        if (res.redirected) {
            location.href = res.url;
            return;
        }

        results.innerHTML = await res.text();
    } catch (err) {
        if (err.name !== 'AbortError') {
            showToast('Could not load the list.', false);
        }
    }
}

function openCanvas(job) {
    jobForm.reset();
    jobForm.elements.id.value = '';
    document.getElementById('canvasTitle').textContent = job ? 'Edit Job' : 'Add Job';
    jobForm.querySelector('[type="submit"]').textContent = job ? 'Update' : 'Save';

    if (job) {
        [...jobForm.elements].forEach((el) => {
            if (el.name) {
                el.value = job[el.name] ?? '';
            }
        });
    }

    canvas.show();
}

async function send(data, button) {
    button.disabled = true;

    try {
        const res = await fetch(location.pathname, { method: 'POST', headers: { 'X-Requested-With': 'fetch' }, body: data });
        const out = await res.json();
        showToast(out.ok ? out.msg : out.error, out.ok);

        if (out.ok) {
            canvas.hide();
            deleteModal.hide();
            loadList();
        }
    } catch {
        showToast('Could not reach the server.', false);
    }

    button.disabled = false;
}

async function showApplicants(id, title) {
    const body = document.getElementById('viewBody');
    document.getElementById('viewTitle').textContent = title + ' - Applicants';
    body.textContent = 'Loading...';
    viewModal.show();

    try {
        const res = await fetch('?applicants=' + id);
        body.innerHTML = res.ok ? await res.text() : 'Could not load.';
    } catch {
        body.textContent = 'Could not load.';
    }
}

document.getElementById('addBtn').onclick = () => openCanvas();

searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadList(1), 300);
});

results.addEventListener('click', (ev) => {
    const btn = ev.target.closest('button');

    if (!btn) {
        return;
    }

    if (btn.dataset.page) {
        loadList(btn.dataset.page);
    } else if (btn.classList.contains('edit-btn')) {
        openCanvas(JSON.parse(btn.dataset.job));
    } else if (btn.classList.contains('view-btn')) {
        showApplicants(btn.dataset.id, btn.dataset.title);
    } else if (btn.classList.contains('delete-btn')) {
        deleteId = btn.dataset.id;
        document.getElementById('deleteTitle').textContent = btn.dataset.title;
        deleteModal.show();
    }
});

confirmBtn.onclick = () => {
    const data = new FormData();
    data.append('action', 'delete');
    data.append('id', deleteId);
    send(data, confirmBtn);
};

jobForm.onsubmit = (ev) => {
    ev.preventDefault();
    const data = new FormData(jobForm);
    data.append('action', 'save');
    send(data, jobForm.querySelector('[type="submit"]'));
};
</script>
</body>
</html>