<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Pastikan tabel admin_users tersedia dan memiliki minimal 1 akun admin default.
 */
function ensure_admin_users_table() {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if (!function_exists('mysql_query')) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `username` VARCHAR(50) NOT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    @mysql_query($sql);

    $q = @mysql_query("SELECT COUNT(*) AS cnt FROM `admin_users`");
    if ($q && ($r = @mysql_fetch_assoc($q)) && (int)$r['cnt'] === 0) {
        $default_user = 'admin';
        $default_hash = mysql_real_escape_string(password_hash('admin123', PASSWORD_DEFAULT));
        @mysql_query("INSERT INTO `admin_users` (`username`, `password_hash`) VALUES ('$default_user', '$default_hash')");
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && !empty($_SESSION['admin_id']);
}

function current_admin_username() {
    return isset($_SESSION['admin_username']) ? (string)$_SESSION['admin_username'] : '';
}

function login_admin($username, $password) {
    ensure_admin_users_table();
    $u = mysql_real_escape_string(trim((string)$username));
    if ($u === '' || $password === '') {
        return false;
    }
    $q = @mysql_query("SELECT id, username, password_hash FROM `admin_users` WHERE `username` = '$u' LIMIT 1");
    if ($q && ($row = @mysql_fetch_assoc($q))) {
        if (password_verify((string)$password, $row['password_hash'])) {
            if (function_exists('session_regenerate_id')) {
                @session_regenerate_id(true);
            }
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_username'] = $row['username'];
            $_SESSION['role'] = 'admin';
            return true;
        }
    }
    return false;
}

function logout_admin() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        @setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    @session_destroy();
}

function require_admin_page($redirect_login = 'login.php') {
    if (is_admin()) {
        return;
    }
    $target = $redirect_login;
    if (!empty($_SERVER['REQUEST_URI'])) {
        $target .= '?redirect=' . urlencode($_SERVER['REQUEST_URI']);
    }
    header('Location: ' . $target);
    exit;
}

function require_admin_action($is_json = false) {
    if (is_admin()) {
        return;
    }
    http_response_code(403);
    if ($is_json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Akses ditolak. Silakan login sebagai Admin untuk mengubah data.'
        ]);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Akses Ditolak</title></head><body style="font-family:Segoe UI,Arial,sans-serif;padding:40px;background:#f4f6f9;text-align:center;"><div style="max-width:460px;margin:auto;background:#fff;padding:28px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);"><h3 style="color:#dc2626;margin-top:0;">Akses Ditolak</h3><p style="color:#475569;">Mode Guest hanya dapat melihat dashboard dan rekap data. Silakan login sebagai Admin untuk menambah, mengedit, atau menghapus data.</p><a href="login.php" style="display:inline-block;padding:10px 20px;background:#242c6d;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;">Login Admin</a></div></body></html>';
    exit;
}
