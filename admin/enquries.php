<?php

require_once __DIR__ . '/../config.php';

$isAjax = isset($_GET['ajax']);

if (empty($_SESSION['admin'])) {
    if ($isAjax) {
        http_response_code(401);
        exit;
    }

    header('Location: login.php');
    exit;
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$where = '';
$types = '';
$params = [];

if ($search !== '') {
    $where = "WHERE CONCAT_WS(' ', name, email, mobile, company, subject, message, DATE_FORMAT(created_date, '%d %b %Y, %h:%i %p')) LIKE ?";
    $types = 's';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*) FROM contact_enquiries $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();

$total = (int) $count->get_result()->fetch_row()[0];
$perPage = 10;
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$list = $db->prepare("SELECT id, name, email, mobile, company, subject, message, created_date FROM contact_enquiries $where ORDER BY id DESC LIMIT ? OFFSET ?");
$list->bind_param($types . 'ii', ...[...$params, $perPage, $offset]);
$list->execute();

$rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);

function pageLink($number, $label, $search, $disabled = false, $active = false)
{
    $class = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
    $url = '?' . http_build_query(['q' => $search, 'page' => $number]);

    echo '<li class="' . $class . '"><a class="page-link" href="' . e($url) . '" data-page="' . $number . '">' . $label . '</a></li>';
}

function showResults($rows, $total, $page, $pages, $offset, $search)
{
    ?>
    <div class="data-card p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Company</th>
                        <th>Service</th>
                        <th>Message</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="8" class="text-center text-secondary py-4">No enquiries found</td></tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= e($r['name']) ?></td>
                            <td>
                                <?php if (!empty($r['mobile'])): ?>
                                    <a class="link-danger text-decoration-none fw-semibold" href="tel:<?= e($r['mobile']) ?>"><?= e($r['mobile']) ?></a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($r['email'])): ?>
                                    <a class="link-danger text-decoration-none" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><?= !empty($r['company']) ? e($r['company']) : '-' ?></td>
                            <td><?= e($r['subject']) ?></td>
                            <td class="text-break" style="min-width:220px;max-width:340px;white-space:pre-line;"><?= e($r['message']) ?></td>
                            <td class="text-nowrap"><?= $r['created_date'] ? date('d M Y, h:i A', strtotime($r['created_date'])) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="text-muted">Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($rows) ?> of <?= $total ?> entries</span>

        <ul class="pagination pagination-sm mb-0 ms-auto">
            <?php
            pageLink(max(1, $page - 1), '&lsaquo;', $search, $page === 1);

            for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++) {
                pageLink($n, $n, $search, false, $n === $page);
            }

            pageLink(min($pages, $page + 1), '&rsaquo;', $search, $page === $pages);
            ?>
        </ul>
    </div>
    <?php
}

if ($isAjax) {
    showResults($rows, $total, $page, $pages, $offset, $search);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Enquiries | MarkeBran Admin</title>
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
        <h1 class="h5 fw-bold mb-3">Enquiries</h1>

        <input type="search" id="search" value="<?= e($search) ?>" class="form-control form-control-sm rounded-pill search-box w-100 mb-3" placeholder="Search">

        <div id="results">
            <?php showResults($rows, $total, $page, $pages, $offset, $search); ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const searchBox = document.getElementById('search');
const results = document.getElementById('results');
let timer;
let controller;

async function loadEnquiries(page) {
    controller?.abort();
    controller = new AbortController();

    const params = new URLSearchParams({ q: searchBox.value.trim(), page });
    history.replaceState(null, '', '?' + params);
    params.set('ajax', '1');

    try {
        const res = await fetch('?' + params, { signal: controller.signal });

        if (res.status === 401) {
            location.href = 'login.php';
            return;
        }

        if (!res.ok) {
            throw new Error('Request failed');
        }

        results.innerHTML = await res.text();
    } catch (err) {
        if (err.name !== 'AbortError') {
            results.innerHTML = '<div class="alert alert-danger">Could not load enquiries. Please try again.</div>';
        }
    }
}

searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadEnquiries(1), 300);
});

results.addEventListener('click', (ev) => {
    const link = ev.target.closest('[data-page]');

    if (!link) {
        return;
    }

    ev.preventDefault();
    clearTimeout(timer);
    loadEnquiries(link.dataset.page);
});
</script>
</body>
</html>