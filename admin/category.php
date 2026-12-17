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

// Image Upload Function
function uploadCategoryImage($file, $name)
{
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'])) {
        return null;
    }

    $folder = __DIR__ . '/uploads/category/';

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $fileName = preg_replace('/[^a-zA-Z0-9]+/', '-', $name) . '-' . time() . '-' . rand(100, 999) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return null;
    }

    return 'uploads/category/' . $fileName;
}

// Save - Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $parentId = $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
    $name = trim($_POST['category_name'] ?? '');
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($_POST['slug'] ?? $name)), '-'));
    $desc = trim($_POST['description'] ?? '');
    $active = (int) ($_POST['active'] ?? 1);
    $type = $parentId ? 'sub' : 'parent';

    if ($name !== '' && $slug !== '') {
        if ($id) {
            $stmt = $db->prepare("UPDATE categories SET parent_id=?, category_type=?, category_name=?, slug=?, description=?, status=1, active=?, updated_by=1, updated_date=NOW() WHERE id=?");
            $stmt->bind_param('issssii', $parentId, $type, $name, $slug, $desc, $active, $id);
            $stmt->execute();
            $stmt->close();

            $categoryId = $id;
        } else {
            $stmt = $db->prepare("INSERT INTO categories (parent_id, category_type, category_name, slug, description, sort_order, status, active, created_by, created_date, updated_by, updated_date) VALUES (?,?,?,?,?,0,1,?,1,NOW(),1,NOW())");
            $stmt->bind_param('issssi', $parentId, $type, $name, $slug, $desc, $active);
            $stmt->execute();
            $categoryId = $db->insert_id;
            $stmt->close();
        }

        // Image Upload Pannirundha images Table la Save
        $imagePath = uploadCategoryImage($_FILES['image'] ?? null, $name);

        if ($imagePath) {
            $check = $db->prepare("SELECT id FROM images WHERE reference_id=? AND type='category' AND status=1 LIMIT 1");
            $check->bind_param('i', $categoryId);
            $check->execute();
            $imageRow = $check->get_result()->fetch_assoc();
            $check->close();

            if ($imageRow) {
                $stmt = $db->prepare("UPDATE images SET image_path=?, image_alt=?, status=1, active=?, updated_by=1, updated_date=NOW() WHERE id=?");
                $stmt->bind_param('ssii', $imagePath, $name, $active, $imageRow['id']);
            } else {
                $stmt = $db->prepare("INSERT INTO images (reference_id, type, image_path, image_alt, is_featured, sort_order, status, active, created_by, created_date, updated_by, updated_date) VALUES (?,'category',?,?,0,0,1,?,1,NOW(),1,NOW())");
                $stmt->bind_param('issi', $categoryId, $imagePath, $name, $active);
            }

            $stmt->execute();
            $stmt->close();
        }
    }

    header('Location: category.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $db->prepare("UPDATE categories SET status=0, active=1, updated_date=NOW() WHERE id=?");
    $id = (int) $_GET['delete'];
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    header('Location: category.php');
    exit;
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$tab = $_GET['tab'] ?? 'all';
$where = 'WHERE 1=1';
$types = '';
$params = [];

if ($tab === 'deleted') {
    $where .= ' AND c.status = 0';
} elseif ($tab === 'active') {
    $where .= ' AND c.status = 1 AND c.active = 1';
} elseif ($tab === 'inactive') {
    $where .= ' AND c.status = 1 AND c.active = 0';
} else {
    $where .= ' AND c.status = 1';
}

if ($search !== '') {
    $where .= " AND CONCAT_WS(' ', c.category_name, c.slug, c.category_type) LIKE ?";
    $types = 's';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*) FROM categories c $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();

$total = (int) $count->get_result()->fetch_row()[0];
$perPage = 10;
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$list = $db->prepare("SELECT c.*, p.category_name AS parent_name, images.image_path FROM categories c LEFT JOIN categories p ON p.id = c.parent_id LEFT JOIN images ON images.reference_id = c.id AND images.type = 'category' AND images.status = 1 $where ORDER BY c.id DESC LIMIT ? OFFSET ?");
$list->bind_param($types . 'ii', ...[...$params, $perPage, $offset]);
$list->execute();

$rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);

// Parent Dropdown
$all = $db->query("SELECT id, category_name FROM categories WHERE active = 1 AND status = 1 ORDER BY sort_order ASC, id ASC")->fetch_all(MYSQLI_ASSOC);

function pageLink($number, $label, $search, $tab, $disabled = false, $active = false)
{
    $class = 'page-item';

    if ($disabled) {
        $class .= ' disabled';
    }

    if ($active) {
        $class .= ' active';
    }

    $url = '?' . http_build_query(['q' => $search, 'tab' => $tab, 'page' => $number]);

    echo '<li class="' . $class . '"><a class="page-link" href="' . e($url) . '" data-page="' . $number . '">' . $label . '</a></li>';
}

function showResults($rows, $total, $page, $pages, $offset, $search, $tab)
{
    ?>
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Id</th>
                        <th>Name</th>
                        <th>Parent</th>
                        <th>Type</th>
                        <th>Slug</th>
                        <th>Active</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="8" class="text-center text-secondary py-4">No categories found</td></tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><?= e($r['category_name']) ?></td>
                            <td><?= e($r['parent_name'] ?: '-') ?></td>
                            <td><?= e($r['category_type']) ?></td>
                            <td><?= e($r['slug']) ?></td>
                            <td>
                                <?php if ($r['status'] == 0): ?>
                                    <span class="badge text-bg-danger">Deleted</span>
                                <?php elseif ($r['active'] == 1): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">In-Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= $r['created_date'] ? date('d M Y, h:i A', strtotime($r['created_date'])) : '-' ?></td>
                            <td class="text-nowrap">
                                <button class="btn btn-sm btn-light" onclick='editCat(<?= json_encode($r) ?>)'><i class="bi bi-pencil"></i></button>
                                <a class="btn btn-sm btn-light text-danger" href="?delete=<?= $r['id'] ?>" onclick="return confirm('Delete this category?')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span>Showing <?= $total ? $offset + 1 : 0 ?> to <?= $offset + count($rows) ?> of <?= $total ?> entries</span>

        <ul class="pagination pager mb-0 ms-auto">
            <?php
            pageLink(max(1, $page - 1), '&lsaquo;', $search, $tab, $page === 1);

            for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++) {
                pageLink($n, $n, $search, $tab, false, $n === $page);
            }

            pageLink(min($pages, $page + 1), '&rsaquo;', $search, $tab, $page === $pages);
            ?>
        </ul>
    </div>
    <?php
}

if ($isAjax) {
    showResults($rows, $total, $page, $pages, $offset, $search, $tab);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Category | Insure With Siva</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .app-body {
    background: #fff;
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

        .search-box.form-control {
            max-width: 420px;
            border-radius: 10px;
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

        .image-upload-box {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border: 1px dashed #adb5bd;
            border-radius: 8px;
            background: #fff;
            cursor: pointer;
        }

        .image-preview {
            display: block;
            height: 70px;
            max-width: 160px;
            object-fit: contain;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 4px;
            background: #fff;
        }
    </style>
</head>
<body class="sidebar-collapsed app-body">

<?php include __DIR__ . '/../includes/topnav.php'; ?>

<div class="layout d-flex">
    <?php include __DIR__ . '/../includes/sidenav.php'; ?>

    <main class="main-scroll p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h5 fw-bold mb-0">Category</h1>
            <button class="btn btn-sm btn-primary" data-bs-toggle="offcanvas" data-bs-target="#catOffcanvas" onclick="resetForm()">+ Add Category</button>
        </div>

        <div class="d-flex gap-3 mb-3">
            <a class="text-decoration-none <?= $tab === 'all' ? 'fw-bold' : 'text-secondary' ?>" href="?tab=all">All</a>
            <a class="text-decoration-none <?= $tab === 'active' ? 'fw-bold' : 'text-secondary' ?>" href="?tab=active">Active</a>
            <a class="text-decoration-none <?= $tab === 'inactive' ? 'fw-bold' : 'text-secondary' ?>" href="?tab=inactive">In-Active</a>
            <a class="text-decoration-none <?= $tab === 'deleted' ? 'fw-bold' : 'text-secondary' ?>" href="?tab=deleted">Deleted</a>
        </div>

        <input type="search" id="search" value="<?= e($search) ?>" class="form-control form-control-sm search-box mb-3" placeholder="Search">

        <div id="results">
            <?php showResults($rows, $total, $page, $pages, $offset, $search, $tab); ?>
        </div>
    </main>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="catOffcanvas">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold" id="offTitle">Add Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" id="fId">

            <label class="form-label fw-semibold">Select Parent Category</label>
            <select name="parent_id" id="fParent" class="form-select">
                <option value="">Select Parent Category</option>
                <?php foreach ($all as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="form-label fw-semibold mt-3">Category Name *</label>
            <input name="category_name" id="fName" class="form-control" placeholder="Enter Category Name" required>

            <label class="form-label fw-semibold mt-3">Slug *</label>
            <input name="slug" id="fSlug" class="form-control" placeholder="Enter Slug" required>

            <label class="form-label fw-semibold mt-3">Description</label>
            <textarea name="description" id="fDesc" class="form-control" rows="3" placeholder="Enter Description"></textarea>

            <label class="form-label fw-semibold mt-3">Image</label>
            <label class="image-upload-box" for="fImage">
                <i class="bi bi-cloud-arrow-up"></i>
                <span id="imageName">Choose main image</span>
            </label>
            <input type="file" name="image" id="fImage" class="d-none" accept="image/*,.ico">
            <img id="imagePreview" class="image-preview mt-2 d-none" alt="">

            <label class="form-label fw-semibold mt-3">Active *</label>
            <select name="active" id="fActive" class="form-select">
                <option value="1">Active</option>
                <option value="0">In-Active</option>
            </select>

            <button name="save_category" class="btn btn-primary w-100 mt-4">Submit</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const searchBox = document.getElementById('search');
const results = document.getElementById('results');
const tab = <?= json_encode($tab) ?>;
let timer;
let controller;

async function loadCategories(page) {
    controller?.abort();
    controller = new AbortController();

    const params = new URLSearchParams({ q: searchBox.value.trim(), tab, page });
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
            results.innerHTML = '<div class="alert alert-danger">Could not load categories. Please try again.</div>';
        }
    }
}

searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadCategories(1), 300);
});

results.addEventListener('click', (ev) => {
    const link = ev.target.closest('[data-page]');

    if (!link) {
        return;
    }

    ev.preventDefault();
    clearTimeout(timer);
    loadCategories(link.dataset.page);
});

document.getElementById('fName').addEventListener('input', function () {
    document.getElementById('fSlug').value = this.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
});

// Image Choose panna Preview
document.getElementById('fImage').addEventListener('change', function () {
    if (!this.files[0]) {
        return;
    }

    document.getElementById('imageName').textContent = this.files[0].name;
    const preview = document.getElementById('imagePreview');
    preview.src = URL.createObjectURL(this.files[0]);
    preview.classList.remove('d-none');
});

function resetForm() {
    document.getElementById('offTitle').textContent = 'Add Category';
    ['fId', 'fName', 'fSlug', 'fDesc'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('fParent').value = '';
    document.getElementById('fActive').value = '1';
    document.getElementById('fImage').value = '';
    document.getElementById('imageName').textContent = 'Choose main image';
    document.getElementById('imagePreview').src = '';
    document.getElementById('imagePreview').classList.add('d-none');
}

function editCat(r) {
    resetForm();
    document.getElementById('offTitle').textContent = 'Edit Category';
    document.getElementById('fId').value = r.id;
    document.getElementById('fParent').value = r.parent_id || '';
    document.getElementById('fName').value = r.category_name;
    document.getElementById('fSlug').value = r.slug;
    document.getElementById('fDesc').value = r.description || '';
    document.getElementById('fActive').value = r.active;

    if (r.image_path) {
        document.getElementById('imageName').textContent = r.image_path;
        const preview = document.getElementById('imagePreview');
        preview.src = r.image_path;
        preview.classList.remove('d-none');
    }

    new bootstrap.Offcanvas(document.getElementById('catOffcanvas')).show();
}
</script>
</body>
</html>