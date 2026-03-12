<?php
/**
 * User Profile
 */

$pageTitle = 'ข้อมูลส่วนตัว';
require_once 'includes/header.php';
requireLogin();

$user = getCurrentUser();
$role = $user['role'];

// Get profile data
if ($role === 'student') {
    $profile = queryOne("SELECT s.*, f.name as faculty_name, d.name as dept_name 
                         FROM students s 
                         JOIN faculties f ON s.faculty_id = f.id 
                         JOIN departments d ON s.department_id = d.id 
                         WHERE s.user_id = ?", [$user['id']]);
} elseif ($role === 'teacher') {
    $profile = queryOne("SELECT t.*, d.name as dept_name, f.name as faculty_name 
                         FROM teachers t 
                         JOIN departments d ON t.department_id = d.id 
                         JOIN faculties f ON d.faculty_id = f.id 
                         WHERE t.user_id = ?", [$user['id']]);
} else {
    $profile = null;
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $userData = queryOne("SELECT password FROM users WHERE id = ?", [$user['id']]);
    
    if (!password_verify($current, $userData['password'])) {
        flash('error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
    } elseif (strlen($new) < 6) {
        flash('error', 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร');
    } elseif ($new !== $confirm) {
        flash('error', 'รหัสผ่านใหม่ไม่ตรงกัน');
    } else {
        execute("UPDATE users SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('success', 'เปลี่ยนรหัสผ่านสำเร็จ');
    }
    header('Location: profile.php');
    exit;
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">ข้อมูลส่วนตัว</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Card -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center gap-6 mb-6">
                    <div class="w-20 h-20 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full flex items-center justify-center text-white text-3xl font-bold">
                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold"><?= e($profile ? $profile['first_name'] . ' ' . $profile['last_name'] : $user['username']) ?></h2>
                        <p class="text-gray-500 capitalize"><?= e($role) ?></p>
                    </div>
                </div>
                
                <?php if ($profile): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php if ($role === 'student'): ?>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">รหัสนักศึกษา</p>
                        <p class="font-medium"><?= e($profile['student_code']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">ชั้นปี</p>
                        <p class="font-medium"><?= getYearLevel($profile['year_level']) ?></p>
                    </div>
                    <?php else: ?>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">รหัสอาจารย์</p>
                        <p class="font-medium"><?= e($profile['teacher_code']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">ตำแหน่ง</p>
                        <p class="font-medium"><?= e($profile['position']) ?></p>
                    </div>
                    <?php endif; ?>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">คณะ</p>
                        <p class="font-medium"><?= e($profile['faculty_name']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">สาขา/ภาควิชา</p>
                        <p class="font-medium"><?= e($profile['dept_name']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">อีเมล</p>
                        <p class="font-medium"><?= e($user['email']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500">เบอร์โทร</p>
                        <p class="font-medium"><?= e($profile['phone'] ?: '-') ?></p>
                    </div>
                </div>
                <?php else: ?>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-xs text-gray-500">อีเมล</p>
                    <p class="font-medium"><?= e($user['email']) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Change Password -->
        <div>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold mb-4">เปลี่ยนรหัสผ่าน</h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-700 mb-1">รหัสผ่านปัจจุบัน</label>
                        <input type="password" name="current_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700 mb-1">รหัสผ่านใหม่</label>
                        <input type="password" name="new_password" required minlength="6" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700 mb-1">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" name="confirm_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <button type="submit" name="change_password" class="w-full px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        <i class="fas fa-key mr-2"></i>เปลี่ยนรหัสผ่าน
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
