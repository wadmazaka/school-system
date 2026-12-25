<?php
// includes/auth.php
// تسجيل الدخول والصلاحيات — يجب تضمينه قبل إخراج أي HTML
require_once __DIR__ . '/db.php';

const ROLES = ['data_entry' => 'مدخل بيانات', 'admin' => 'مدير النظام'];

const REMEMBER_COOKIE  = 'school_remember';
const REMEMBER_DAYS    = 30;
const MAX_ATTEMPTS     = 5;   // محاولات فاشلة قبل الإيقاف المؤقت
const LOCKOUT_MINUTES  = 15;
const MIN_PASSWORD_LEN = 8;

// مسار جذر الموقع نسبةً إلى الصفحة الحالية
define('ROOT', in_array(basename(dirname($_SERVER['SCRIPT_NAME'])), ['pages', 'includes'], true) ? '../' : '');

function cookieOptions(): array {
    return ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
}

session_name('school_session');
session_set_cookie_params(cookieOptions());
ini_set('session.use_strict_mode', '1');
session_start();

function redirect(string $path): never {
    header('Location: ' . ROOT . $path);
    exit;
}

function logActivity(PDO $pdo, string $action, string $details = '', ?string $username = null): void {
    $pdo->prepare('INSERT INTO activity_log (user_id, username, action, details, ip) VALUES (?, ?, ?, ?, ?)')
        ->execute([
            $_SESSION['user_id'] ?? null,
            mb_substr($username ?? $_SESSION['username'] ?? '', 0, 50),
            $action,
            mb_substr($details, 0, 255),
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
}

/** بصمة كلمة المرور: تغييرها يُنهي الجلسات المفتوحة */
function passwordStamp(array $user): string {
    return hash('sha256', $user['password_hash']);
}

function startUserSession(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['stamp']    = passwordStamp($user);
}

/** المستخدم الحالي — تُقرأ الصلاحية والحالة من قاعدة البيانات في كل طلب */
function currentUser(PDO $pdo): ?array {
    static $user = false;
    if ($user !== false) return $user;

    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        if ($row && hash_equals(passwordStamp($row), $_SESSION['stamp'] ?? '')) return $user = $row;
        $_SESSION = [];
    }
    return $user = loginFromRememberCookie($pdo);
}

function loginFromRememberCookie(PDO $pdo): ?array {
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/^([0-9a-f]{24}):([0-9a-f]{64})$/', $cookie, $m)) return null;

    $stmt = $pdo->prepare('SELECT u.*, t.token_hash FROM remember_tokens t JOIN users u ON u.user_id = t.user_id
                           WHERE t.selector = ? AND t.expires_at > NOW() AND u.is_active = 1');
    $stmt->execute([$m[1]]);
    $row = $stmt->fetch();
    if (!$row || !hash_equals($row['token_hash'], hash('sha256', $m[2]))) return null;

    startUserSession($row);
    logActivity($pdo, 'login', 'تذكرني');
    return $row;
}

function rememberUser(PDO $pdo, int $userId): void {
    $selector = bin2hex(random_bytes(12));
    $token    = bin2hex(random_bytes(32));
    $pdo->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');
    $pdo->prepare('INSERT INTO remember_tokens (selector, token_hash, user_id, expires_at)
                   VALUES (?, ?, ?, NOW() + INTERVAL ' . REMEMBER_DAYS . ' DAY)')
        ->execute([$selector, hash('sha256', $token), $userId]);
    setcookie(REMEMBER_COOKIE, "$selector:$token", ['expires' => time() + REMEMBER_DAYS * 86400] + cookieOptions());
}

/** تُرجع رسالة خطأ، أو null عند نجاح الدخول */
function attemptLogin(PDO $pdo, string $username, string $password, string $role, bool $remember): ?string {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log
                           WHERE action = 'login_failed' AND username = ? AND ip = ?
                             AND created_at > NOW() - INTERVAL " . LOCKOUT_MINUTES . ' MINUTE');
    $stmt->execute([mb_substr($username, 0, 50), $_SERVER['REMOTE_ADDR'] ?? '']);
    if ($stmt->fetchColumn() >= MAX_ATTEMPTS) {
        return 'محاولات كثيرة فاشلة. حاول مرة أخرى بعد ' . LOCKOUT_MINUTES . ' دقيقة.';
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // نتحقق دائمًا من بصمة ما حتى لا يكشف زمن الاستجابة وجود المستخدم
    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforeuKVFpY4dGiYSpGKAcZfa4kYOJyDrZlBG';
    $ok   = password_verify($password, $hash);

    if (!$user || !$ok || !$user['is_active'] || $user['role'] !== $role) {
        logActivity($pdo, 'login_failed', '', $username);
        return 'اسم المستخدم أو كلمة المرور أو نوع الصلاحية غير صحيح.';
    }

    startUserSession($user);
    if ($remember) rememberUser($pdo, (int)$user['user_id']);
    logActivity($pdo, 'login');
    return null;
}

function logout(PDO $pdo): void {
    if (currentUser($pdo)) logActivity($pdo, 'logout');
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (is_string($cookie) && $cookie !== '') {
        $pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([explode(':', $cookie)[0]]);
        setcookie(REMEMBER_COOKIE, '', ['expires' => 1] + cookieOptions());
    }
    $_SESSION = [];
    session_destroy();
}

/**
 * حماية الصفحة. بدون وسيط: أي مستخدم مسجَّل. requireLogin('admin'): المدير فقط.
 */
function requireLogin(?string $role = null): array {
    global $pdo;
    $user   = currentUser($pdo);
    $isJson = $_SERVER['REQUEST_METHOD'] === 'POST' || basename($_SERVER['SCRIPT_NAME']) === 'ajax.php';

    if ($user && ($role === null || $user['role'] === $role)) return $user;

    if ($isJson) {
        http_response_code($user ? 403 : 401);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['success' => false, 'message' => $user
            ? 'ليست لديك صلاحية لهذه العملية'
            : 'انتهت الجلسة، يرجى تسجيل الدخول من جديد']));
    }
    redirect($user ? 'index.php?denied=1' : 'login.php');
}

/** هل أُنشئ أول مستخدم؟ */
function hasUsers(PDO $pdo): bool {
    try {
        return (bool)$pdo->query('SELECT 1 FROM users LIMIT 1')->fetchColumn();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') return false; // الجداول لم تُنشأ بعد
        throw $e;
    }
}

function createUser(PDO $pdo, string $username, string $fullName, string $password, string $role): int {
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username))
        throw new Exception('اسم المستخدم: 3 أحرف إنجليزية أو أرقام على الأقل، بدون مسافات');
    if ($fullName === '') throw new Exception('الاسم الكامل مطلوب');
    if (!isset(ROLES[$role])) throw new Exception('نوع الصلاحية غير صحيح');
    try {
        return saveRecord($pdo, 'users', [
            'username' => $username, 'full_name' => $fullName,
            'password_hash' => hashPassword($password), 'role' => $role,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') throw new Exception('اسم المستخدم مستخدَم من قبل');
        throw $e;
    }
}

function hashPassword(string $password): string {
    if (mb_strlen($password) < MIN_PASSWORD_LEN)
        throw new Exception('كلمة المرور يجب ألا تقل عن ' . MIN_PASSWORD_LEN . ' أحرف');
    return password_hash($password, PASSWORD_DEFAULT);
}
