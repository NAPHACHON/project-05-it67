<?php
/**
 * Admin - Student Form (Add/Edit)
 */

$pageTitle = 'ฟอร์มนักศึกษา';
require_once '../includes/header.php';
requireRole('admin');

$id = $_GET['id'] ?? null;
$student = null;
$user = null;

if ($id) {
    $student = queryOne("SELECT * FROM students WHERE id = ?", [$id]);
    if ($student) {
        $user = queryOne("SELECT * FROM users WHERE id = ?", [$student['user_id']]);
    }
}

$faculties = query("SELECT * FROM faculties ORDER BY name");
$departments = query("SELECT * FROM departments ORDER BY name");

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'student_code' => trim($_POST['student_code']),
        'first_name' => trim($_POST['first_name']),
        'last_name' => trim($_POST['last_name']),
        'first_name_en' => trim($_POST['first_name_en']),
        'last_name_en' => trim($_POST['last_name_en']),
        'faculty_id' => (int)$_POST['faculty_id'],
        'department_id' => (int)$_POST['department_id'],
        'year_level' => (int)$_POST['year_level'],
        'gender' => $_POST['gender'],
        'phone' => trim($_POST['phone']),
        'address' => trim($_POST['address']),
    ];
    
    $userData = [
        'email' => trim($_POST['email']),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    try {
        if ($id && $student) {
            // Update existing
            execute("UPDATE students SET student_code=?, first_name=?, last_name=?, first_name_en=?, last_name_en=?, faculty_id=?, department_id=?, year_level=?, gender=?, phone=?, address=? WHERE id=?",
                [...array_values($data), $id]);
            execute("UPDATE users SET email=?, is_active=? WHERE id=?", [$userData['email'], $userData['is_active'], $student['user_id']]);
            
            if (!empty($_POST['password'])) {
                execute("UPDATE users SET password=? WHERE id=?", [password_hash($_POST['password'], PASSWORD_DEFAULT), $student['user_id']]);
            }
            flash('success', 'อัปเดตข้อมูลนักศึกษาสำเร็จ');
        } else {
            // Create new
            $username = $data['student_code'];
            $password = password_hash($_POST['password'] ?: '123456', PASSWORD_DEFAULT);
            
            execute("INSERT INTO users (username, password, email, role, is_active) VALUES (?, ?, ?, 'student', ?)",
                [$username, $password, $userData['email'], $userData['is_active']]);
            $userId = lastInsertId();
            
            execute("INSERT INTO students (user_id, student_code, first_name, last_name, first_name_en, last_name_en, faculty_id, department_id, year_level, gender, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$userId, ...array_values($data)]);
            flash('success', 'เพิ่มนักศึกษาสำเร็จ');
        }
        header('Location: students.php');
        exit;
    } catch (Exception $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
}
?>

<div class="p-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="students.php" class="text-gray-600 hover:text-gray-800"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-2xl font-bold text-gray-800"><?= $id ? 'แก้ไขนักศึกษา' : 'เพิ่มนักศึกษา' ?></h1>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-sm p-6 max-w-4xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสนักศึกษา *</label>
                <input type="text" name="student_code" value="<?= e($student['student_code'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500" <?= $id ? 'readonly' : '' ?>>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล *</label>
                <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อ (ไทย) *</label>
                <input type="text" name="first_name" value="<?= e($student['first_name'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">นามสกุล (ไทย) *</label>
                <input type="text" name="last_name" value="<?= e($student['last_name'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">First Name (EN)</label>
                <input type="text" name="first_name_en" value="<?= e($student['first_name_en'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name (EN)</label>
                <input type="text" name="last_name_en" value="<?= e($student['last_name_en'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">คณะ *</label>
                <select name="faculty_id" id="faculty_id" required onchange="filterDepartments()"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- เลือกคณะ --</option>
                    <?php foreach ($faculties as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= ($student['faculty_id'] ?? '') == $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">สาขา *</label>
                <select name="department_id" id="department_id" required
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- เลือกสาขา --</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" data-faculty="<?= $d['faculty_id'] ?>" <?= ($student['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชั้นปี *</label>
                <select name="year_level" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <option value="<?= $i ?>" <?= ($student['year_level'] ?? 1) == $i ? 'selected' : '' ?>>ปี <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">เพศ</label>
                <select name="gender" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="male" <?= ($student['gender'] ?? '') == 'male' ? 'selected' : '' ?>>ชาย</option>
                    <option value="female" <?= ($student['gender'] ?? '') == 'female' ? 'selected' : '' ?>>หญิง</option>
                    <option value="other" <?= ($student['gender'] ?? '') == 'other' ? 'selected' : '' ?>>อื่นๆ</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">เบอร์โทร</label>
                <input type="tel" name="phone" value="<?= e($student['phone'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่าน <?= $id ? '(เว้นว่างถ้าไม่เปลี่ยน)' : '*' ?></label>
                <input type="password" name="password" <?= $id ? '' : 'required' ?>
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">ที่อยู่</label>
                <textarea name="address" rows="2" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"><?= e($student['address'] ?? '') ?></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" <?= ($user['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded">
                    <span class="text-sm text-gray-700">เปิดใช้งานบัญชี</span>
                </label>
            </div>
        </div>
        <div class="flex gap-4 mt-6 pt-6 border-t">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                <i class="fas fa-save mr-2"></i>บันทึก
            </button>
            <a href="students.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">ยกเลิก</a>
        </div>
    </form>
</div>

<script>
function filterDepartments() {
    const facultyId = document.getElementById('faculty_id').value;
    const deptSelect = document.getElementById('department_id');
    const options = deptSelect.querySelectorAll('option');
    options.forEach(opt => {
        if (!opt.value || opt.dataset.faculty === facultyId) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    });
}
filterDepartments();
</script>

<?php require_once '../includes/footer.php'; ?>
