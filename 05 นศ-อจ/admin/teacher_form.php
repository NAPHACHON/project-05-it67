<?php
/**
 * Admin - Teacher Form (Add/Edit)
 */

$pageTitle = 'ฟอร์มอาจารย์';
require_once '../includes/header.php';
requireRole('admin');

$id = $_GET['id'] ?? null;
$teacher = null;
$user = null;

if ($id) {
    $teacher = queryOne("SELECT * FROM teachers WHERE id = ?", [$id]);
    if ($teacher) {
        $user = queryOne("SELECT * FROM users WHERE id = ?", [$teacher['user_id']]);
    }
}

$departments = query("SELECT d.*, f.name as faculty_name FROM departments d JOIN faculties f ON d.faculty_id = f.id ORDER BY f.name, d.name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'teacher_code' => trim($_POST['teacher_code']),
        'first_name' => trim($_POST['first_name']),
        'last_name' => trim($_POST['last_name']),
        'first_name_en' => trim($_POST['first_name_en']),
        'last_name_en' => trim($_POST['last_name_en']),
        'position' => trim($_POST['position']),
        'department_id' => (int)$_POST['department_id'],
        'gender' => $_POST['gender'],
        'phone' => trim($_POST['phone']),
        'office_room' => trim($_POST['office_room']),
    ];
    
    try {
        if ($id && $teacher) {
            execute("UPDATE teachers SET teacher_code=?, first_name=?, last_name=?, first_name_en=?, last_name_en=?, position=?, department_id=?, gender=?, phone=?, office_room=? WHERE id=?",
                [...array_values($data), $id]);
            execute("UPDATE users SET email=?, is_active=? WHERE id=?", [$_POST['email'], isset($_POST['is_active']) ? 1 : 0, $teacher['user_id']]);
            
            if (!empty($_POST['password'])) {
                execute("UPDATE users SET password=? WHERE id=?", [password_hash($_POST['password'], PASSWORD_DEFAULT), $teacher['user_id']]);
            }
            flash('success', 'อัปเดตข้อมูลอาจารย์สำเร็จ');
        } else {
            $username = $data['teacher_code'];
            $password = password_hash($_POST['password'] ?: '123456', PASSWORD_DEFAULT);
            
            execute("INSERT INTO users (username, password, email, role, is_active) VALUES (?, ?, ?, 'teacher', ?)",
                [$username, $password, $_POST['email'], isset($_POST['is_active']) ? 1 : 0]);
            $userId = lastInsertId();
            
            execute("INSERT INTO teachers (user_id, teacher_code, first_name, last_name, first_name_en, last_name_en, position, department_id, gender, phone, office_room) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$userId, ...array_values($data)]);
            flash('success', 'เพิ่มอาจารย์สำเร็จ');
        }
        header('Location: teachers.php');
        exit;
    } catch (Exception $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
}
?>

<div class="p-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="teachers.php" class="text-gray-600 hover:text-gray-800"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-2xl font-bold text-gray-800"><?= $id ? 'แก้ไขอาจารย์' : 'เพิ่มอาจารย์' ?></h1>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-sm p-6 max-w-4xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสอาจารย์ *</label>
                <input type="text" name="teacher_code" value="<?= e($teacher['teacher_code'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500" <?= $id ? 'readonly' : '' ?>>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล *</label>
                <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อ (ไทย) *</label>
                <input type="text" name="first_name" value="<?= e($teacher['first_name'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">นามสกุล (ไทย) *</label>
                <input type="text" name="last_name" value="<?= e($teacher['last_name'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">First Name (EN)</label>
                <input type="text" name="first_name_en" value="<?= e($teacher['first_name_en'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name (EN)</label>
                <input type="text" name="last_name_en" value="<?= e($teacher['last_name_en'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ตำแหน่ง</label>
                <select name="position" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="อาจารย์" <?= ($teacher['position'] ?? '') == 'อาจารย์' ? 'selected' : '' ?>>อาจารย์</option>
                    <option value="ผู้ช่วยศาสตราจารย์" <?= ($teacher['position'] ?? '') == 'ผู้ช่วยศาสตราจารย์' ? 'selected' : '' ?>>ผู้ช่วยศาสตราจารย์</option>
                    <option value="รองศาสตราจารย์" <?= ($teacher['position'] ?? '') == 'รองศาสตราจารย์' ? 'selected' : '' ?>>รองศาสตราจารย์</option>
                    <option value="ศาสตราจารย์" <?= ($teacher['position'] ?? '') == 'ศาสตราจารย์' ? 'selected' : '' ?>>ศาสตราจารย์</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ภาควิชา *</label>
                <select name="department_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- เลือกภาควิชา --</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($teacher['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['faculty_name']) ?> - <?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">เพศ</label>
                <select name="gender" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="male" <?= ($teacher['gender'] ?? '') == 'male' ? 'selected' : '' ?>>ชาย</option>
                    <option value="female" <?= ($teacher['gender'] ?? '') == 'female' ? 'selected' : '' ?>>หญิง</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">เบอร์โทร</label>
                <input type="tel" name="phone" value="<?= e($teacher['phone'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ห้องทำงาน</label>
                <input type="text" name="office_room" value="<?= e($teacher['office_room'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่าน <?= $id ? '(เว้นว่างถ้าไม่เปลี่ยน)' : '*' ?></label>
                <input type="password" name="password" <?= $id ? '' : 'required' ?>
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" <?= ($user['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded">
                    <span class="text-sm text-gray-700">เปิดใช้งานบัญชี</span>
                </label>
            </div>
        </div>
        <div class="flex gap-4 mt-6 pt-6 border-t">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-save mr-2"></i>บันทึก</button>
            <a href="teachers.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">ยกเลิก</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
