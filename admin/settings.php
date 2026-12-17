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
function uploadSettingImage($file, $key)
{
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'])) {
        return null;
    }

    $folder = __DIR__ . '/uploads/settings/';

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $fileName = preg_replace('/[^a-zA-Z0-9]+/', '-', $key) . '-' . time() . '-' . rand(100, 999) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return null;
    }

    return 'uploads/settings/' . $fileName;
}

// Save - Add Multiple / Edit Single
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_setting'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $active = (int) ($_POST['active'] ?? 1);
    $keys = $_POST['setting_key'] ?? [];
    $typesInput = $_POST['setting_type'] ?? [];
    $values = $_POST['setting_value'] ?? [];

    foreach ($keys as $i => $key) {
        $key = trim($key);

        if ($key === '') {
            continue;
        }

        $type = $typesInput[$i] ?? 'text';
        $value = trim($values[$i] ?? '');
        $imagePath = null;

        if ($type === 'file') {
            $file = null;

            if (isset($_FILES['setting_image']['name'][$i])) {
                $file = [
                    'name' => $_FILES['setting_image']['name'][$i],
                    'tmp_name' => $_FILES['setting_image']['tmp_name'][$i],
                    'error' => $_FILES['setting_image']['error'][$i],
                ];
            }

            $imagePath = uploadSettingImage($file, $key);

            if (!$imagePath && $id) {
                $imagePath = trim($_POST['existing_image'] ?? '') ?: null;
            }

            $value = '';
        }

        if ($id) {
            $stmt = $db->prepare("UPDATE settings SET setting_key=?, setting_value=?, status=1, active=?, updated_by=1, updated_date=NOW() WHERE id=?");
            $stmt->bind_param('ssii', $key, $value, $active, $id);
            $stmt->execute();
            $stmt->close();

            $settingId = $id;
        } else {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, status, active, created_by, created_date, updated_by, updated_date) VALUES (?,?,1,?,1,NOW(),1,NOW())");
            $stmt->bind_param('ssi', $key, $value, $active);
            $stmt->execute();
            $settingId = $db->insert_id;
            $stmt->close();
        }

        if ($type === 'file' && $imagePath) {
            $check = $db->prepare("SELECT id FROM images WHERE reference_id=? AND type='settings' AND status=1 LIMIT 1");
            $check->bind_param('i', $settingId);
            $check->execute();
            $imageRow = $check->get_result()->fetch_assoc();
            $check->close();

            if ($imageRow) {
                $stmt = $db->prepare("UPDATE images SET image_path=?, image_alt=?, status=1, active=?, updated_by=1, updated_date=NOW() WHERE id=?");
                $stmt->bind_param('ssii', $imagePath, $key, $active, $imageRow['id']);
            } else {
                $stmt = $db->prepare("INSERT INTO images (reference_id, type, image_path, image_alt, is_featured, sort_order, status, active, created_by, created_date, updated_by, updated_date) VALUES (?,'settings',?,?,0,0,1,?,1,NOW(),1,NOW())");
                $stmt->bind_param('issi', $settingId, $imagePath, $key, $active);
            }

            $stmt->execute();
            $stmt->close();
        }

        if ($type === 'text' && $id) {
            $stmt = $db->prepare("UPDATE images SET status=0, active=1, updated_date=NOW() WHERE reference_id=? AND type='settings'");
            $stmt->bind_param('i', $settingId);
            $stmt->execute();
            $stmt->close();
        }
    }

    header('Location: settings.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $db->prepare("UPDATE settings SET status=0, active=1, updated_date=NOW() WHERE id=?");
    $id = (int) $_GET['delete'];
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    header('Location: settings.php');
    exit;
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$tab = $_GET['tab'] ?? 'all';
$where = 'WHERE 1=1';
$types = '';
$params = [];

if ($tab === 'deleted') {
    $where .= ' AND settings.status = 0';
} elseif ($tab === 'active') {
    $where .= ' AND settings.status = 1 AND settings.active = 1';
} elseif ($tab === 'inactive') {
    $where .= ' AND settings.status = 1 AND settings.active = 0';
} else {
    $where .= ' AND settings.status = 1';
}

if ($search !== '') {
    $where .= " AND CONCAT_WS(' ', settings.setting_key, settings.setting_value) LIKE ?";
    $types = 's';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}

$count = $db->prepare("SELECT COUNT(*) FROM settings $where");

if ($params) {
    $count->bind_param($types, ...$params);
}

$count->execute();

$total = (int) $count->get_result()->fetch_row()[0];
$perPage = 10;
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$list = $db->prepare("SELECT settings.*, images.image_path FROM settings LEFT JOIN images ON images.reference_id = settings.id AND images.type = 'settings' AND images.status = 1 $where ORDER BY settings.id DESC LIMIT ? OFFSET ?");
$list->bind_param($types . 'ii', ...[...$params, $perPage, $offset]);
$list->execute();

$rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);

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
                        <th>Setting Key</th>
                        <th>Setting Value</th>
                        <th>Active</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-4">No settings found</td></tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><?= e($r['setting_key']) ?></td>
                            <td class="text-break"><?= e($r['setting_value'] ?: '-') ?></td>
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
                                <button class="btn btn-sm btn-light" onclick='editSetting(<?= json_encode($r) ?>)'><i class="bi bi-pencil"></i></button>
                                <a class="btn btn-sm btn-light text-danger" href="?delete=<?= $r['id'] ?>" onclick="return confirm('Delete this setting?')"><i class="bi bi-trash"></i></a>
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
    <title>Settings | Insure With Siva</title>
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
            <h1 class="h5 fw-bold mb-0">Settings</h1>
            <button class="btn btn-sm btn-primary" data-bs-toggle="offcanvas" data-bs-target="#settingOffcanvas" onclick="resetForm()">+ Add Setting</button>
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

<div class="offcanvas offcanvas-end" tabindex="-1" id="settingOffcanvas" style="width:560px;max-width:95vw">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold" id="offTitle">Add Setting</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="post" id="settingForm" enctype="multipart/form-data">
            <input type="hidden" name="id" id="fId">
            <input type="hidden" name="existing_image" id="existingImage">

            <!-- Setting Key + Display + Add -->
            <div class="row g-2 align-items-end">
                <div class="col">
                    <label class="form-label fw-semibold">Setting Key *</label>
                    <input id="inputKey" class="form-control" placeholder="Enter Setting Key">
                </div>
                <div class="col">
                    <label class="form-label fw-semibold">Display</label>
                    <select id="inputDisplay" class="form-select">
                        <option value="text">Text Input</option>
                        <option value="file">File Upload</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary" id="addBtn">Add</button>
                </div>
            </div>

            <!-- Text Input na Idhu varum -->
            <div id="textBox" class="mt-3">
                <label class="form-label fw-semibold">Setting Value</label>
                <input id="inputValue" class="form-control" placeholder="Enter Setting Value">
            </div>

            <!-- File Upload na Idhu varum -->
            <div id="fileBox" class="mt-3 d-none">
                <label class="form-label fw-semibold">Image</label>
                <label class="image-upload-box" for="inputImage">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span id="imageName">Choose main image</span>
                </label>
                <input type="file" id="inputImage" class="d-none" accept="image/*,.ico">
                <img id="imagePreview" class="image-preview mt-2 d-none" alt="">
            </div>

            <!-- Add Press panna Keela Row Row-a varum -->
            <div id="addedList" class="mt-3"></div>

            <label class="form-label fw-semibold mt-3">Active *</label>
            <select name="active" id="fActive" class="form-select">
                <option value="1">Active</option>
                <option value="0">In-Active</option>
            </select>

            <button name="save_setting" class="btn btn-primary w-100 mt-4">Submit</button>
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

async function loadSettings(page) {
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
            results.innerHTML = '<div class="alert alert-danger">Could not load settings. Please try again.</div>';
        }
    }
}

searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => loadSettings(1), 300);
});

results.addEventListener('click', (ev) => {
    const link = ev.target.closest('[data-page]');

    if (!link) {
        return;
    }

    ev.preventDefault();
    clearTimeout(timer);
    loadSettings(link.dataset.page);
});

const inputKey = document.getElementById('inputKey');
const inputDisplay = document.getElementById('inputDisplay');
const inputValue = document.getElementById('inputValue');
const inputImage = document.getElementById('inputImage');
const imageName = document.getElementById('imageName');
const imagePreview = document.getElementById('imagePreview');
const addedList = document.getElementById('addedList');
let rowIndex = 0;

// Display Maarum pothu Text / File Box Maarum
inputDisplay.addEventListener('change', () => {
    document.getElementById('textBox').classList.toggle('d-none', inputDisplay.value !== 'text');
    document.getElementById('fileBox').classList.toggle('d-none', inputDisplay.value !== 'file');
});

// Image Choose panna Preview
inputImage.addEventListener('change', () => {
    if (!inputImage.files[0]) {
        return;
    }

    imageName.textContent = inputImage.files[0].name;
    imagePreview.src = URL.createObjectURL(inputImage.files[0]);
    imagePreview.classList.remove('d-none');
});

function clearInputs() {
    inputKey.value = '';
    inputValue.value = '';
    inputDisplay.value = 'text';
    inputDisplay.dispatchEvent(new Event('change'));
    imageName.textContent = 'Choose main image';
    imagePreview.src = '';
    imagePreview.classList.add('d-none');
    inputKey.focus();
}

function addRow() {
    const key = inputKey.value.trim();

    if (!key) {
        inputKey.focus();
        return false;
    }

    const index = rowIndex++;
    const row = document.createElement('div');
    row.className = 'd-flex align-items-center gap-2 border rounded-3 p-2 mb-2 bg-light';

    const keySpan = document.createElement('span');
    keySpan.className = 'fw-semibold text-break';
    keySpan.style.flex = '1';
    keySpan.textContent = key;
    row.appendChild(keySpan);

    // Text-um Image-um Ore Value Box kulla, Straight-a varum
    const valueSpan = document.createElement('span');
    valueSpan.className = 'text-break';
    valueSpan.style.flex = '1';
    row.appendChild(valueSpan);

    if (inputDisplay.value === 'file' && inputImage.files[0]) {
        const img = document.createElement('img');
        img.className = 'image-preview';
        img.style.height = '50px';
        img.src = URL.createObjectURL(inputImage.files[0]);
        valueSpan.appendChild(img);

        // File Input-a Apdiye Row kulla Move pandrom, Submit la File pogum
        inputImage.name = 'setting_image[' + index + ']';
        inputImage.classList.add('d-none');
        row.appendChild(inputImage);

        // Puthu File Input Create panni Pazhaya Idathula Vekkirom
        const newInput = document.createElement('input');
        newInput.type = 'file';
        newInput.id = 'inputImage';
        newInput.className = 'd-none';
        newInput.accept = 'image/*,.ico';
        document.getElementById('fileBox').appendChild(newInput);
        bindImageInput(newInput);
    } else {
        valueSpan.textContent = inputDisplay.value === 'file' ? '-' : (inputValue.value.trim() || '-');
    }

    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-sm btn-light text-danger';
    removeBtn.innerHTML = '<i class="bi bi-trash"></i>';
    removeBtn.addEventListener('click', () => row.remove());
    row.appendChild(removeBtn);

    row.insertAdjacentHTML('beforeend', `
        <input type="hidden" name="setting_key[${index}]">
        <input type="hidden" name="setting_type[${index}]">
        <input type="hidden" name="setting_value[${index}]">
    `);

    const hidden = row.querySelectorAll('input[type="hidden"]');
    hidden[0].value = key;
    hidden[1].value = inputDisplay.value;
    hidden[2].value = inputDisplay.value === 'file' ? '' : inputValue.value.trim();

    addedList.appendChild(row);
    clearInputs();

    return true;
}

function bindImageInput(input) {
    input.addEventListener('change', () => {
        if (!input.files[0]) {
            return;
        }

        imageName.textContent = input.files[0].name;
        imagePreview.src = URL.createObjectURL(input.files[0]);
        imagePreview.classList.remove('d-none');
    });

    // inputImage Variable Update
    window.currentImageInput = input;
}

// inputImage eppavum Current Input-a edukka
Object.defineProperty(window, 'inputImage', {
    get() {
        return document.getElementById('inputImage');
    }
});

document.getElementById('addBtn').addEventListener('click', addRow);

// Submit - Add pannama Direct Submit pannalum Data pogum
document.getElementById('settingForm').addEventListener('submit', () => {
    if (inputKey.value.trim()) {
        addRow();
    }
});

function resetForm() {
    document.getElementById('offTitle').textContent = 'Add Setting';
    document.getElementById('fId').value = '';
    document.getElementById('existingImage').value = '';
    addedList.innerHTML = '';
    rowIndex = 0;
    document.getElementById('fActive').value = '1';
    clearInputs();
}

function editSetting(r) {
    resetForm();
    document.getElementById('offTitle').textContent = 'Edit Setting';
    document.getElementById('fId').value = r.id;
    inputKey.value = r.setting_key;

    if (r.image_path) {
        inputDisplay.value = 'file';
        inputDisplay.dispatchEvent(new Event('change'));
        document.getElementById('existingImage').value = r.image_path;
        imageName.textContent = r.image_path;
        imagePreview.src = r.image_path;
        imagePreview.classList.remove('d-none');
    } else {
        inputDisplay.value = 'text';
        inputDisplay.dispatchEvent(new Event('change'));
        inputValue.value = r.setting_value || '';
    }

    document.getElementById('fActive').value = r.active;
    new bootstrap.Offcanvas(document.getElementById('settingOffcanvas')).show();
}
</script>
</body>
</html>