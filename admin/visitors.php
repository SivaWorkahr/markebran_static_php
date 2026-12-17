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

$perPage = 10;
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$date = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : '';
$pageFilter = is_string($_GET['page_filter'] ?? null) ? trim($_GET['page_filter']) : '';
$page = max(1, (int) ($_GET['p'] ?? 1));

$sortColumns = [
    'id' => 'Id',
    'visitor_hash' => 'Visitor',
    'page_url' => 'Page URL',
    'page_title' => 'Page Title',
    'visit_count' => 'Visit Count',
    'visited_at' => 'Visited At',
];

$sort = isset($sortColumns[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'id';
$dir = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$pageOptions = [
    'home' => 'Home',
    'about' => 'About Us',
    'treatments' => 'Treatments',
    'doctors' => 'Our Doctors',
    'gallery' => 'Gallery',
    'contact' => 'Contact',
];

$where = 'active = 1';
$types = '';
$params = [];

if ($date !== '') {
    $where .= ' AND DATE(visited_at) = ?';
    $types .= 's';
    $params[] = $date;
}

if ($pageFilter === 'home') {
    $where .= " AND (page_url LIKE '%/' OR page_url LIKE '%/index' OR page_url LIKE '%/home')";
} elseif (isset($pageOptions[$pageFilter])) {
    $where .= ' AND page_url LIKE ?';
    $types .= 's';
    $params[] = '%/' . $pageFilter . '%';
}

if ($q !== '') {
    $where .= " AND CONCAT_WS(' ', visitor_hash, page_url, page_title, visited_at) LIKE ?";
    $types .= 's';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*), COALESCE(SUM(visit_count), 0) FROM visitor_page_views WHERE $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();
[$total, $totalVisit] = $count->get_result()->fetch_row();
$count->close();

$total = (int) $total;
$totalVisit = (int) $totalVisit;
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$list = $db->prepare("SELECT id, visitor_hash, page_url, page_title, visit_count, visited_at FROM visitor_page_views WHERE $where ORDER BY $sort $dir, id DESC LIMIT ? OFFSET ?");
$list->bind_param($types . 'ii', ...[...$params, $perPage, $offset]);
$list->execute();
$rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);
$list->close();

function showResults($rows, $total, $page, $pages, $offset, $sort, $dir, $sortColumns)
{
    ?>
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <?php foreach ($sortColumns as $col => $label): ?>
                            <th class="sortable" data-sort="<?= $col ?>" title="Click to sort">
                                <?= $label ?>
                                <?= $sort === $col ? ($dir === 'ASC' ? '▲' : '▼') : '<span class="sort-arrow">↕</span>' ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-4">No page views found</td></tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= (int) $r['id'] ?></td>
                            <td><?= e($r['visitor_hash']) ?></td>
                            <td class="text-break"><?= e($r['page_url']) ?></td>
                            <td><?= e($r['page_title']) ?></td>
                            <td><span class="badge rounded-pill visit-badge"><?= (int) $r['visit_count'] ?></span></td>
                            <td class="text-nowrap"><?= e($r['visited_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span>Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($rows) ?> of <?= $total ?> entries</span>

        <ul class="pagination pager mb-0 ms-auto">
            <li class="page-item <?= $page === 1 ? 'disabled' : '' ?>">
                <button type="button" class="page-link" data-page="<?= max(1, $page - 1) ?>">&lsaquo;</button>
            </li>

            <?php for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++): ?>
                <li class="page-item <?= $n === $page ? 'active' : '' ?>">
                    <button type="button" class="page-link" data-page="<?= $n ?>"><?= $n ?></button>
                </li>
            <?php endfor; ?>

            <li class="page-item <?= $page === $pages ? 'disabled' : '' ?>">
                <button type="button" class="page-link" data-page="<?= min($pages, $page + 1) ?>">&rsaquo;</button>
            </li>
        </ul>
    </div>
    <?php
}

if ($isAjax) {
    header('Content-Type: application/json');
    ob_start();
    showResults($rows, $total, $page, $pages, $offset, $sort, $dir, $sortColumns);
    echo json_encode([
        'html' => ob_get_clean(),
        'pageViews' => $total,
        'totalVisit' => $totalVisit,
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visitors | Insure With Siva</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .app-body {
            background: #EAF2FA;
            font-size: 13px;
            height: 100vh;
            overflow: hidden;
        }

        .layout {
            height: calc(100vh - 60px);
            overflow: hidden;
        }

        .main-scroll {
            flex-grow: 1;
            overflow: auto;
        }

        .filter-label {
            font-size: 12px;
            font-weight: 700;
            color: #003366;
            margin-bottom: 4px;
            white-space: nowrap;
        }

        .total-box {
            background: #003366;
            border-radius: 50rem;
            height: 31px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .total-box b {
            font-size: 20px;
            font-weight: 800;
            color: #FFC800;
            line-height: 1;
        }

        .visit-badge {
            background: #EAF2FA;
            color: #003366;
        }

        th.sortable {
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
        }

        th.sortable:hover {
            background: #EAF2FA;
        }

        .sort-arrow {
            color: #bbb;
            font-size: 10px;
        }

        .pager {
            gap: 4px;
        }

        .pager .page-item .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            height: 30px;
            margin: 0;
            padding: 0 8px;
            font-size: 13px;
            color: #333;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }

        .pager .page-item.active .page-link {
            color: #fff;
            background: #05509b;
            border-color: #05509b;
        }

        .pager .page-item.disabled .page-link {
            color: #bbb;
        }
    </style>
</head>
<body class="sidebar-collapsed app-body">

<?php include __DIR__ . '/../includes/topnav.php'; ?>

<div class="layout d-flex">
    <?php include __DIR__ . '/../includes/sidenav.php'; ?>

    <main class="main-scroll p-3">
        <h1 class="h5 fw-bold mb-1">Visitors</h1>
        <p class="text-secondary mb-3">Page views submitted through the Website</p>

        <div class="row g-3 align-items-end mb-3">
            <div class="col-6 col-md-2">
                <div class="filter-label">Date Filter</div>
                <input type="date" id="fDate" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>" class="form-control form-control-sm rounded-pill">
            </div>

            <div class="col-6 col-md-2">
                <div class="filter-label">Page Filter</div>
                <select id="fPage" class="form-select form-select-sm rounded-pill">
                    <option value="">All Pages</option>
                    <?php foreach ($pageOptions as $slug => $label): ?>
                        <option value="<?= $slug ?>" <?= $pageFilter === $slug ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-3">
                <div class="row g-2">
                    <div class="col-5">
                        <div class="filter-label">Page Views Count</div>
                        <div class="total-box"><b id="pageViews"><?= $total ?></b></div>
                    </div>
                    <div class="col-7">
                        <div class="filter-label">Total Visit Count</div>
                        <div class="total-box"><b id="totalVisit"><?= $totalVisit ?></b></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 ms-md-auto">
                <div class="filter-label">Search</div>
                <div class="position-relative">
                    <i class="bi bi-search position-absolute" style="left:12px;top:7px;color:#888"></i>
                    <input type="search" id="fSearch" value="<?= e($q) ?>" class="form-control form-control-sm rounded-pill ps-5" placeholder="Search by visitor, page, title..." autocomplete="off">
                </div>
            </div>

            <div class="col-auto">
                <button type="button" id="fClear" class="btn btn-sm btn-outline-secondary rounded-pill">Clear</button>
            </div>
        </div>

        <div id="results">
            <?php showResults($rows, $total, $page, $pages, $offset, $sort, $dir, $sortColumns); ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const fDate = document.getElementById('fDate');
const fPage = document.getElementById('fPage');
const fSearch = document.getElementById('fSearch');
const results = document.getElementById('results');
const pageViewsEl = document.getElementById('pageViews');
const totalVisitEl = document.getElementById('totalVisit');

let currentPage = <?= $page ?>;
let sortCol = 'id';
let sortDir = 'desc';
let timer;
let controller;

async function loadVisitors(page = currentPage) {
    currentPage = page;
    controller?.abort();
    controller = new AbortController();

    const params = new URLSearchParams({
        date: fDate.value,
        page_filter: fPage.value,
        q: fSearch.value.trim(),
        p: page,
        sort: sortCol,
        dir: sortDir
    });

    params.set('ajax', '1');

    try {
        const res = await fetch('?' + params, { signal: controller.signal });

        if (res.status === 401 || res.redirected) {
            location.href = 'login.php';
            return;
        }

        if (!res.ok) {
            throw new Error('Request failed');
        }

        const data = await res.json();
        results.innerHTML = data.html;
        pageViewsEl.textContent = data.pageViews;
        totalVisitEl.textContent = data.totalVisit;
    } catch (err) {
        if (err.name !== 'AbortError') {
            results.innerHTML = '<div class="alert alert-danger">Could not load visitors. Please try again.</div>';
        }
    }
}

fSearch.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadVisitors(1), 300);
});

fDate.addEventListener('change', () => loadVisitors(1));
fPage.addEventListener('change', () => loadVisitors(1));

document.getElementById('fClear').addEventListener('click', () => {
    fDate.value = '';
    fPage.value = '';
    fSearch.value = '';
    sortCol = 'id';
    sortDir = 'desc';
    loadVisitors(1);
    fSearch.focus();
});

results.addEventListener('click', (ev) => {
    const th = ev.target.closest('[data-sort]');

    if (th) {
        if (sortCol === th.dataset.sort) {
            sortDir = sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            sortCol = th.dataset.sort;
            sortDir = 'asc';
        }

        loadVisitors(1);
        return;
    }

    const btn = ev.target.closest('[data-page]');

    if (btn && !btn.closest('.disabled')) {
        loadVisitors(btn.dataset.page);
    }
});
</script>
</body>
</html>