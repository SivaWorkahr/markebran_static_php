<?php
require_once __DIR__ . '/../config.php';
function trackVisitor($db = null) {
  try {
    if (empty($db)) {
      $db = $GLOBALS['db'] ?? $GLOBALS['conn'] ?? null;
    }

    if (!$db instanceof mysqli) {
      return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return;
    }

    $secretKey = defined('VISITOR_HASH_KEY') ? VISITOR_HASH_KEY : '';
    if (empty($secretKey)) {
      return;
    }

    $visitorHash = hash_hmac('sha256', $ip, $secretKey);

    // Current date and time
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    // Get current page URL
    $pageUrl = $_SERVER['REQUEST_URI'] ?? '/';
    $pageUrl = parse_url($pageUrl, PHP_URL_PATH) ?: '/';

    global $title;
    $pageTitle = $title ?? basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');

    // 1. UNIQUE VISITOR TRACKING
    $sql = "INSERT INTO visitor_daily(
              visitor_hash,
              visit_date,
              first_visit_at,
              last_visit_at,
              visit_count,
              status,
              active,
              created_by,
              created_date
          )
          VALUES (?, ?, ?, ?, 1, 1, 1, NULL, NOW())
          ON DUPLICATE KEY UPDATE
              visit_count = visit_count + 1,
              last_visit_at = VALUES(last_visit_at),
              updated_by = NULL,
              updated_date = NOW()";

    $stmt = $db->prepare($sql);

    if (!$stmt) {
        throw new Exception($db->error);
    }

    $stmt->bind_param(
      'ssss',
      $visitorHash,
      $today,
      $now,
      $now
    );
    $stmt->execute();
    $stmt->close();

    // 2. PAGE VIEW TRACKING - DB maathama, PHP la check pannu

    // First, innaiku itha page ah already paathirukkanu check pannu
    $checkSql = "SELECT id FROM visitor_page_views
                 WHERE visitor_hash = ?
                 AND page_url = ?
                 AND DATE(visited_at) = ?
                 LIMIT 1";

    $checkStmt = $db->prepare($checkSql);
    $checkStmt->bind_param('sss', $visitorHash, $pageUrl, $today);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $existing = $checkResult->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        // Already innaiku paathutan - puthu row venaam, count mattum +1
        $updateSql = "UPDATE visitor_page_views
                      SET visit_count = visit_count + 1,
                          visited_at = ?,
                          page_title = ?,
                          updated_by = NULL,
                          updated_date = NOW()
                      WHERE id = ?";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->bind_param('ssi', $now, $pageTitle, $existing['id']);
        $updateStmt->execute();
        $updateStmt->close();
    } else {
        // Innaiku first time - puthu row insert pannu
        $sql2 = "INSERT INTO visitor_page_views (
                visitor_hash,
                page_url,
                page_title,
                visit_count,
                visited_at,
                status,
                active,
                created_by,
                created_date
              )
              VALUES (?, ?, ?, 1, ?, 1, 1, NULL, NOW())";

        $stmt2 = $db->prepare($sql2);

        if (!$stmt2) {
            throw new Exception($db->error);
        }

        $stmt2->bind_param(
            'ssss',
            $visitorHash,
            $pageUrl,
            $pageTitle,
            $now
        );

        $stmt2->execute();
        $stmt2->close();
    }

  } catch (Throwable $ex) {
    error_log('Visitor Tracking Error: ' . $ex->getMessage());
  }
}
?>