<?php
// login.php – ACTIVITY 1 (+ BONUS: 15-minute lockout after 5 failed attempts)
declare(strict_types=1);
require __DIR__ . '/includes/init.php';

const MAX_ATTEMPTS  = 5;
const LOCK_MINUTES  = 15;
const GENERIC_ERROR = 'Invalid username or password.';

// If you are already logged in, go to the dashboard.
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // ---- Step 1: prepared statement --------------------------------------
    $stmt = $conn->prepare(
        'SELECT id, username, password_hash, role, failed_attempts, locked_until,
                (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
         FROM users WHERE username = ? LIMIT 1'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();   // null when the username does not exist
    $stmt->close();

    if ($user && (int) $user['is_locked'] === 1) {
        // BONUS: account is locked – refuse WITHOUT checking the password,
        // and show the same generic message (no hint that the account exists).
        $error = GENERIC_ERROR;

    } elseif ($user && password_verify($password, $user['password_hash'])) {
        // ---- Step 2: success --------------------------------------------
        session_regenerate_id(true);                       // stops session fixation
        $_SESSION['user_id']  = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        // BONUS: reset the counters after a successful login
        $reset = $conn->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?');
        $reset->bind_param('i', $user['id']);
        $reset->execute();
        $reset->close();

        header('Location: dashboard.php');
        exit;

    } else {
        // ---- Step 3: failure – ONE generic message -----------------------
        $error = GENERIC_ERROR;

        if (!$user) {
            // Spend the same time as a real check so response time does not reveal valid usernames.
            password_verify($password, '$2y$10$23xi9Ri1VvxkeSB0yVoQ2e5twxXJBbvC4xVpqrBxIX306FyyBJS96');
        } else {
            // BONUS: count the failure. If a previous lock has already expired, start again from 1.
            $lockExpired = $user['locked_until'] !== null;   // not locked now, but was locked before
            $attempts = $lockExpired ? 1 : ((int) $user['failed_attempts'] + 1);

            if ($attempts >= MAX_ATTEMPTS) {
                $upd = $conn->prepare(
                    'UPDATE users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?'
                );
            } else {
                $upd = $conn->prepare('UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE id = ?');
            }
            $upd->bind_param('ii', $attempts, $user['id']);
            $upd->execute();
            $upd->close();
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="login.php">
        <label>Username
            <input type="text" name="username" value="<?= e($username) ?>" required autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit">Log in</button>
    </form>
    <p class="muted">No account yet? <a href="register.php">Register</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
