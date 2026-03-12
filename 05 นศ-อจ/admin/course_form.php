<?php
/**
 * Admin - Course Form (Add/Edit)
 */

$pageTitle = 'ฟอร์มรายวิชา';
require_once '../includes/header.php';
requireRole('admin');

$id = $_GET['id'] ?? null;
$course = $id ? queryOne("SELECT * FROM courses WHERE id = ?", [$id]) : null;

$teachers = query("SELECT id, teacher_code, first_name, last_name FROM teachers ORDER BY first_name");
$departments = query("SELECT d.*, f.name as faculty_name FROM departments d JOIN faculties f ON d.faculty_id = f.id ORDER BY f.name, d.name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'course_code' => trim($_POST['course_code']),
        'name' => trim($_POST['name']),
        'name_en' => trim($_POST['name_en']),
        'description' => trim($_POST['description']),
        'credits' => (int)$_POST['credits'],
        'teacher_id' => $_POST['teacher_id'] ?: null,
        'department_id' => $_POST['department_id'] ?: null,
        'max_students' => (int)$_POST['max_students'],
        'semester' => (int)$_POST['semester'],
        'academic_year' => trim($_POST['academic_year']),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];
    
    try {
        if ($id && $course) {
            execute("UPDATE courses SET course_code=?, name=?, name_en=?, description=?, credits=?, teacher_id=?, department_id=?, max_students=?, semester=?, academic_year=?, is_active=? WHERE id=?",
                [...array_values($data), $id]);
            flash('success', 'อัปเดตรายวิชาสำเร็จ');
        } else {
            execute("INSERT INTO courses (course_code, name, name_en, description, credits, teacher_id, department_id, max_students, semester, academic_year, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                array_values($data));
            flash('success', 'เพิ่มรายวิชาสำเร็จ');
        }
        header('Location: courses.php');
        exit;
    } catch (Exception $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
}
?>

<div class="p-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="courses.php" class="text-gray-600 hover:text-gray-800"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-2xl font-bold text-gray-800"><?= $id ? 'แก้ไขรายวิชา' : 'เพิ่มรายวิชา' ?></h1>
    </div>

    <form method="POST" class="bg-white rounded-xl shadow-sm p-6 max-w-4xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสวิชา *</label>
                <input type="text" name="course_code" value="<?= e($course['course_code'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500" <?= $id ? 'readonly' : '' ?>>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">หน่วยกิต *</label>
                <input type="number" name="credits" value="<?= e($course['credits'] ?? 3) ?>" min="1" max="12" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อวิชา (ไทย) *</label>
                <input type="text" name="name" value="<?= e($course['name'] ?? '') ?>" required
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อวิชา (EN)</label>
                <input type="text" name="name_en" value="<?= e($course['name_en'] ?? '') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">อาจารย์ผู้สอน</label>
                <select name="teacher_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- ไม่ระบุ --</option>
                    <?php foreach ($teachers as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ($course['teacher_id'] ?? '') == $t['id'] ? 'selected' : '' ?>><?= e($t['teacher_code'] . ' - ' . $t['first_name'] . ' ' . $t['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ภาควิชา</label>
                <select name="department_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- ไม่ระบุ --</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($course['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['faculty_name'] . ' - ' . $d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">จำนวนนักศึกษาสูงสุด</label>
                <input type="number" name="max_students" value="<?= e($course['max_students'] ?? 40) ?>" min="1"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ภาคเรียน</label>
                <select name="semester" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="1" <?= ($course['semester'] ?? 1) == 1 ? 'selected' : '' ?>>ภาคเรียนที่ 1</option>
                    <option value="2" <?= ($course['semester'] ?? '') == 2 ? 'selected' : '' ?>>ภาคเรียนที่ 2</option>
                    <option value="3" <?= ($course['semester'] ?? '') == 3 ? 'selected' : '' ?>>ภาคฤดูร้อน</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ปีการศึกษา</label>
                <input type="text" name="academic_year" value="<?= e($course['academic_year'] ?? '2567') ?>"
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">คำอธิบายรายวิชา</label>
                <textarea name="description" rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"><?= e($course['description'] ?? '') ?></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" <?= ($course['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded">
                    <span class="text-sm text-gray-700">เปิดให้ลงทะเบียน</span>
                </label>
            </div>
        </div>
        <div class="flex gap-4 mt-6 pt-6 border-t">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-save mr-2"></i>บันทึก</button>
            <a href="courses.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">ยกเลิก</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
