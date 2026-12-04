<?php // delete_post.php (secure version)
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_login();                                   // 1. must be logged in
$uid   = (int) $_SESSION['user_id'];
$admin = ($_SESSION['role'] ?? '') === 'admin';

function audit(mysqli $c, int $uid, string $action, string $info): void {   // 6. accounting
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $s = $c->prepare('INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)');
    $s->bind_param('isss', $uid, $action, $info, $ip);
    $s->execute();
}
function deny(): void { http_response_code(403); require __DIR__ . '/403.php'; exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {       // 2. POST only
    header('Allow: POST'); http_response_code(405); exit('Method not allowed.');
}
$token = (string) ($_POST['csrf_token'] ?? '');    // 3. CSRF token
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    audit($conn, $uid, 'DELETE_POST_DENIED', 'Bad CSRF token'); deny();
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('Bad request.'); }   // 4. validate input

if ($admin) {                                      // 5. prepared statement + ownership
    $stmt = $conn->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->bind_param('i', $id);
} else {
    $stmt = $conn->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $uid);
}
$stmt->execute();
if ($stmt->affected_rows !== 1) {                  // not found OR not yours: same answer
    audit($conn, $uid, 'DELETE_POST_DENIED', "Post #$id not found or not owned"); deny();
}
audit($conn, $uid, 'DELETE_POST', "Deleted post #$id");
flash('Post deleted.');
header('Location: posts.php');
exit;
