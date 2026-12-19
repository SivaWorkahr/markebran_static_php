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

function resume_key($id)
{
    return substr(hash('sha256', $id . RESUME_SECRET), 0, 16);
}

if (isset($_GET['resume'])) {
    $key = is_string($_GET['resume']) ? pathinfo($_GET['resume'], PATHINFO_FILENAME) : '';
    $secret = RESUME_SECRET;

    $q = $db->prepare('SELECT resume, applicant_name FROM job_applications WHERE LEFT(SHA2(CONCAT(id, ?), 256), 16) = ? AND active = 1');
    $q->bind_param('ss', $secret, $key);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();

    $file = basename($row['resume'] ?? '');
    $path = __DIR__ . '/../uploads/resumes/' . $file;

    if ($file === '' || !is_file($path)) {
        http_response_code(404);
        exit('Resume not found');
    }

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mimes = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    $safeName = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $row['applicant_name']), '_') ?: 'applicant';

    header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
    header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $safeName . '_resume.' . $ext . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') {
        reply(false, ['error' => 'Invalid request'], 403);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $status = (int) ($_POST['application_status'] ?? 0);

    if ($id < 1 || !in_array($status, [1, 2], true)) {
        reply(false, ['error' => 'Invalid data'], 422);
    }

    try {
        $q = $db->prepare('UPDATE job_applications SET application_status = ?, updated_date = NOW() WHERE id = ? AND active = 1');
        $q->bind_param('ii', $status, $id);

        if (!$q->execute()) {
            throw new RuntimeException($q->error);
        }

        reply(true, ['msg' => $status === 1 ? 'Application accepted' : 'Application rejected']);
    } catch (Throwable $ex) {
        error_log('Application update failed: ' . $ex->getMessage());
        reply(false, ['error' => 'Could not update. Please try again.'], 500);
    }
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$from = 'job_applications a LEFT JOIN jobs j ON j.id = a.job_id';
$where = 'a.status = 1 AND a.active = 1';
$types = '';
$params = [];

if ($search !== '') {
    $where .= " AND CONCAT_WS(' ', a.id, a.applicant_name, j.job_title, a.mobile, a.email, a.qualification, DATE_FORMAT(a.created_date, '%d-%m-%Y'), CASE a.application_status WHEN 1 THEN 'Accepted' WHEN 2 THEN 'Rejected' ELSE 'Pending' END) LIKE ?";
    $types = 's';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*) FROM $from WHERE $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();

$total = (int) $count->get_result()->fetch_row()[0];
$pages = max(1, (int) ceil($total / 10));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * 10;

$list = $db->prepare("SELECT a.*, j.job_title FROM $from WHERE $where ORDER BY a.id DESC LIMIT 10 OFFSET $offset");

if ($params) {
    $list->bind_param($types, ...$params);
}

$list->execute();

$rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);

function pageButton($number, $label, $active = false, $disabled = false)
{
    echo '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '"><button type="button" class="page-link" data-page="' . $number . '">' . $label . '</button></li>';
}

function showResults($rows, $total, $page, $pages, $offset)
{
    $badges = [0 => ['Pending', 'text-bg-warning'], 1 => ['Accepted', 'text-bg-success'], 2 => ['Rejected', 'text-bg-danger']];
    ?>
    <div class="data-card p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Job</th><th>Mobile</th><th>Email</th><th>Qualification</th><th>Applied On</th><th>Resume</th><th>Status</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $a): ?>
                        <?php [$label, $class] = $badges[(int) $a['application_status']] ?? $badges[0]; ?>
                        <tr>
                            <td><?= (int) $a['id'] ?></td>
                            <td><?= e($a['applicant_name']) ?></td>
                            <td><?= e($a['job_title'] ?? '-') ?></td>
                            <td><a class="link-danger text-decoration-none fw-semibold" href="tel:<?= e($a['mobile']) ?>"><?= e($a['mobile']) ?></a></td>
                            <td>
                                <?php if ($a['email']): ?>
                                    <a class="link-danger text-decoration-none" href="mailto:<?= e($a['email']) ?>"><?= e($a['email']) ?></a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><?= e($a['qualification'] ?? '-') ?></td>
                            <td class="text-nowrap"><?= date('d-m-Y', strtotime($a['created_date'])) ?></td>
                            <td class="text-nowrap">
                                <?php if ($a['resume']): ?>
                                    <?php $ext = strtolower(pathinfo($a['resume'], PATHINFO_EXTENSION)); ?>
                                    <a href="?resume=<?= resume_key($a['id']) ?>.<?= e($ext) ?>" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-eye"></i> View</a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
                            <td class="text-end text-nowrap">
                                <?php if ((int) $a['application_status'] === 0): ?>
                                    <button class="btn btn-success btn-sm status-btn" data-id="<?= (int) $a['id'] ?>" data-status="1" data-name="<?= e($a['applicant_name']) ?>">Accept</button>
                                    <button class="btn btn-danger btn-sm status-btn" data-id="<?= (int) $a['id'] ?>" data-status="2" data-name="<?= e($a['applicant_name']) ?>">Reject</button>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">No applications found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="text-muted">Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($rows) ?> of <?= $total ?> entries</span>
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
    showResults($rows, $total, $page, $pages, $offset);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Job Applications | MarkeBran Admin</title>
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

        <h1 class="h5 fw-bold mb-3">Job Applications</h1>

        <input type="search" id="search" value="<?= e($search) ?>" class="form-control form-control-sm rounded-pill search-box w-100 mb-3" placeholder="Search">

        <div id="results"><?php showResults($rows, $total, $page, $pages, $offset); ?></div>
    </main>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 text-center p-3">
            <h5 class="fw-bold mt-2">Are you sure?</h5>
            <p class="text-secondary small mb-3" id="confirmText"></p>
            <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn" id="confirmYes"></button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const searchBox = document.getElementById('search');
const results = document.getElementById('results');
const confirmModal = new bootstrap.Modal('#confirmModal');
const yesBtn = document.getElementById('confirmYes');
const toastEl = document.getElementById('appToast');
const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
let currentPage = new URLSearchParams(location.search).get('page') || 1;
let selected = null;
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

        if (!res.ok) {
            throw new Error();
        }

        results.innerHTML = await res.text();
    } catch (err) {
        if (err.name !== 'AbortError') {
            showToast('Could not load the list.', false);
        }
    }
}

searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadList(1), 300);
});

results.addEventListener('click', (ev) => {
    const link = ev.target.closest('[data-page]');

    if (link) {
        loadList(link.dataset.page);
        return;
    }

    const btn = ev.target.closest('.status-btn');

    if (!btn) {
        return;
    }

    selected = btn.dataset;
    const accept = selected.status === '1';
    document.getElementById('confirmText').textContent = (accept ? 'Accept ' : 'Reject ') + selected.name + "'s application?";
    yesBtn.textContent = accept ? 'Yes, Accept' : 'Yes, Reject';
    yesBtn.className = 'btn ' + (accept ? 'btn-success' : 'btn-danger');
    confirmModal.show();
});

yesBtn.onclick = async () => {
    const data = new FormData();
    data.append('id', selected.id);
    data.append('application_status', selected.status);
    yesBtn.disabled = true;

    try {
        const res = await fetch(location.pathname, { method: 'POST', headers: { 'X-Requested-With': 'fetch' }, body: data });
        const out = await res.json();
        showToast(out.ok ? out.msg : out.error, out.ok);

        if (out.ok) {
            loadList();
        }
    } catch {
        showToast('Could not reach the server.', false);
    }

    confirmModal.hide();
    yesBtn.disabled = false;
};
</script>
</body>
</html>