<?php

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

function reply(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
    ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch'
) {
    reply(403, ['ok' => false, 'error' => 'Invalid request.']);
}

// Must match the options in jobs.php
$qualifications = ['10th / SSLC', '12th / HSC', 'Diploma', 'Degree', 'Post graduate', 'Other'];

// Must match the accept attribute in jobs.php
$maxBytes = 2 * 1024 * 1024;

$d = [];

foreach (['job_id', 'name', 'mobile', 'email', 'qualification'] as $k) {
    $v = $_POST[$k] ?? '';
    $d[$k] = is_string($v) ? trim($v) : '';
}

$jobId = (int) $d['job_id'];

if ($jobId <= 0) {
    reply(422, ['ok' => false, 'error' => 'Invalid job selected.']);
}

if ($d['name'] === '' || mb_strlen($d['name']) > 150) {
    reply(422, ['ok' => false, 'error' => 'Please enter your name.']);
}

if (!preg_match('/^[6-9][0-9]{9}$/', $d['mobile'])) {
    reply(422, ['ok' => false, 'error' => 'Enter a valid 10-digit mobile number.']);
}

if (
    $d['email'] !== '' &&
    (mb_strlen($d['email']) > 191 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL))
) {
    reply(422, ['ok' => false, 'error' => 'Enter a valid email address.']);
}

if (!in_array($d['qualification'], $qualifications, true)) {
    reply(422, ['ok' => false, 'error' => 'Please select your qualification.']);
}

// Resume validation
$file = $_FILES['resume'] ?? null;

if (!$file || !is_uploaded_file($file['tmp_name'] ?? '') || $file['error'] !== UPLOAD_ERR_OK) {
    reply(422, ['ok' => false, 'error' => 'Please upload your resume (max 2 MB).']);
}

if ($file['size'] > $maxBytes) {
    reply(422, ['ok' => false, 'error' => 'Maximum file size is 2 MB.']);
}

$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$head = (string) file_get_contents($file['tmp_name'], false, null, 0, 8);

$signatures = [
    'pdf'  => str_starts_with($head, '%PDF'),
    'doc'  => str_starts_with($head, "\xD0\xCF\x11\xE0"),
    'docx' => str_starts_with($head, "PK\x03\x04"),
];

if (empty($signatures[$ext])) {
    reply(422, ['ok' => false, 'error' => 'Upload a valid PDF, DOC or DOCX file.']);
}

$path = null;

try {
    // Is the job still open?
    $q = $db->prepare(
        'SELECT id FROM jobs
         WHERE id = ? AND status = 1 AND active = 1
           AND (last_date IS NULL OR last_date >= CURDATE())'
    );
    $q->bind_param('i', $jobId);
    $q->execute();

    if (!$q->get_result()->fetch_row()) {
        reply(422, ['ok' => false, 'error' => 'This job is no longer open.']);
    }

    // Same mobile cannot apply to the same job twice
    $q = $db->prepare('SELECT id FROM job_applications WHERE job_id = ? AND mobile = ? AND active = 1');
    $q->bind_param('is', $jobId, $d['mobile']);
    $q->execute();

    if ($q->get_result()->fetch_row()) {
        reply(422, ['ok' => false, 'error' => 'You have already applied for this job.']);
    }

    // Resume folder (outside operations/, at project root)
    $dir = __DIR__ . '/../uploads/resumes';

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Could not create the resume folder.');
    }

    // Block direct access to resumes through the URL
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }

    // Hash of job + name + mobile, with the original extension
    $resume = hash('sha256', $jobId . '|' . $d['name'] . '|' . $d['mobile']) . '.' . $ext;
    $path   = $dir . '/' . $resume;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('Resume upload failed.');
    }

    $email = $d['email'] !== '' ? $d['email'] : null;

    $q = $db->prepare(
        'INSERT INTO job_applications (
            job_id, applicant_name, email, mobile, qualification, resume,
            application_status, status, active
        ) VALUES (?, ?, ?, ?, ?, ?, 0, 1, 1)'
    );
    $q->bind_param('isssss', $jobId, $d['name'], $email, $d['mobile'], $d['qualification'], $resume);
    $q->execute();

    reply(200, ['ok' => true]);
} catch (Throwable $ex) {
    // Remove the uploaded resume if the database save failed
    if ($path && is_file($path)) {
        unlink($path);
    }

    error_log('Job application failed: ' . $ex->getMessage());

    reply(500, [
        'ok'    => false,
        'error' => !empty($debug) ? $ex->getMessage() : 'Could not submit. Please try again.',
    ]);
}