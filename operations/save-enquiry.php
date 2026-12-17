<?php

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

function reply(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

// Must match the options in contact.php
$services = [
    'Performance Marketing',
    'Branding & Brand Strategy',
    'Website Development',
    'Social Media Marketing',
    'SEO',
    'Content & Creative',
    'Lead Generation',
    'Marketing Consultation',
    'Something Else',
];

$d = [];

foreach (['name', 'email', 'phone', 'company', 'service', 'message'] as $k) {
    $v = $_POST[$k] ?? '';
    $d[$k] = is_string($v) ? trim($v) : '';
}

$errors = [];

if ($d['name'] === '' || mb_strlen($d['name']) > 150) {
    $errors['name'] = 'Please enter your name.';
}

if (
    $d['email'] === '' ||
    mb_strlen($d['email']) > 191 ||
    !filter_var($d['email'], FILTER_VALIDATE_EMAIL)
) {
    $errors['email'] = 'Please enter a valid email address.';
}

if ($d['phone'] !== '' && !preg_match('/^[6-9][0-9]{9}$/', $d['phone'])) {
    $errors['phone'] = 'Enter a valid 10-digit mobile number.';
}

if (mb_strlen($d['company']) > 150) {
    $errors['company'] = 'Company name is too long.';
}

if (!in_array($d['service'], $services, true)) {
    $errors['service'] = 'Please select a service.';
}

if ($d['message'] === '' || mb_strlen($d['message']) > 2000) {
    $errors['message'] = 'Please enter your message (up to 2000 characters).';
}

if ($errors) {
    reply(422, ['ok' => false, 'errors' => $errors]);
}

try {
    $mobile  = $d['phone'] !== '' ? $d['phone'] : null;
    $city    = null; // The MarkeBran form has no city field
    $subject = $d['service'];
    $message = $d['company'] !== ''
        ? 'Company: ' . $d['company'] . "\n\n" . $d['message']
        : $d['message'];
    $ipHash  = ip_hash();

    $sql = 'INSERT INTO contact_enquiries (
                name,
                email,
                mobile,
                city,
                subject,
                message,
                ip_address_hash
            ) VALUES (?, ?, ?, ?, ?, ?, ?)';

    $q = $db->prepare($sql);

    $q->bind_param(
        'sssssss',
        $d['name'],
        $d['email'],
        $mobile,
        $city,
        $subject,
        $message,
        $ipHash
    );

    $q->execute();

    reply(200, [
        'ok'      => true,
        'message' => 'Thank you! Your enquiry has been sent.',
    ]);
} catch (Throwable $ex) {
    error_log('Enquiry insert failed: ' . $ex->getMessage());

    reply(500, [
        'ok'    => false,
        'error' => $debug ? $ex->getMessage() : 'Could not save your enquiry. Please try again.',
    ]);
}