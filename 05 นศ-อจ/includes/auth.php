<?php
/**
 * Authentication Functions
 * ฟังก์ชันสำหรับระบบยืนยันตัวตน
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Login user
 * @param string $username
 * @param string $password
 * @return array|false
 */
function login($username, $password) {
    $user = queryOne("SELECT * FROM users WHERE username = ? AND is_active = 1", [$username]);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['avatar'] = $user['avatar'];
        
        // Get additional info based on role
        if ($user['role'] === 'student') {
            $student = queryOne("SELECT * FROM students WHERE user_id = ?", [$user['id']]);
            if ($student) {
                $_SESSION['profile_id'] = $student['id'];
                $_SESSION['full_name'] = $student['first_name'] . ' ' . $student['last_name'];
                $_SESSION['code'] = $student['student_code'];
            }
        } elseif ($user['role'] === 'teacher') {
            $teacher = queryOne("SELECT * FROM teachers WHERE user_id = ?", [$user['id']]);
            if ($teacher) {
                $_SESSION['profile_id'] = $teacher['id'];
                $_SESSION['full_name'] = $teacher['first_name'] . ' ' . $teacher['last_name'];
                $_SESSION['code'] = $teacher['teacher_code'];
            }
        } else {
            $_SESSION['full_name'] = 'Administrator';
            $_SESSION['code'] = 'ADMIN';
        }
        
        return $user;
    }
    
    return false;
}

/**
 * Logout user
 */
function logout() {
    session_unset();
    session_destroy();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'role' => $_SESSION['role'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'avatar' => $_SESSION['avatar'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? '',
        'code' => $_SESSION['code'] ?? '',
        'profile_id' => $_SESSION['profile_id'] ?? null
    ];
}

/**
 * Get current user role
 * @return string|null
 */
function getRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user has specific role
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    return in_array($_SESSION['role'], $roles);
}

/**
 * Require login - redirect to login if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . baseUrl() . '/login.php');
        exit;
    }
}

/**
 * Require specific role
 * @param string|array $roles
 */
function requireRole($roles) {
    requireLogin();
    
    if (!hasRole($roles)) {
        header('Location: ' . baseUrl() . '/index.php?error=unauthorized');
        exit;
    }
}

/**
 * Get base URL — คำนวณอัตโนมัติ ไม่ต้องแก้เมื่อย้ายเครื่อง
 * @return string
 */
function baseUrl() {
    // คำนวณ base path จาก document root จริง
    // DOCUMENT_ROOT = C:/xampp1/htdocs
    // __DIR__ = C:/xampp1/htdocs/project ปี 2/sell project/05 นศ-อจ/includes
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $currentDir = str_replace('\\', '/', dirname(__DIR__)); // โฟลเดอร์โปรเจค
    $basePath = str_replace($docRoot, '', $currentDir);
    return rtrim($basePath, '/');
}

/**
 * Redirect to URL
 * @param string $path
 */
function redirect($path) {
    // ถ้า path เริ่มต้นด้วย http หรือ https ให้ redirect ตรงๆ
    if (strpos($path, 'http') === 0) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . baseUrl() . $path);
    }
    exit;
}

/**
 * Flash message
 * @param string $type
 * @param string $message
 */
function flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
