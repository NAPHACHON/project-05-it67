<?php
/**
 * Admin - Student Management
 */

$pageTitle = 'จัดการนักศึกษา';
require_once '../includes/header.php';
requireRole('admin');

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $student = queryOne("SELECT user_id FROM students WHERE id = ?", [$id]);
    if ($student) {
        execute("DELETE FROM users WHERE id = ?", [$student['user_id']]);
        flash('success', 'ลบนักศึกษาสำเร็จ');
    }
    header('Location: students.php');
    exit;
}

// Get filters
$search = $_GET['search'] ?? '';
$faculty = $_GET['faculty'] ?? '';
$year = $_GET['year'] ?? '';

// Build query
$sql = "SELECT s.*, u.username, u.email, u.is_active, f.name as faculty_name, d.name as department_name
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        JOIN faculties f ON s.faculty_id = f.id 
        JOIN departments d ON s.department_id = d.id
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (s.student_code LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR u.email LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
}
if ($faculty) {
    $sql .= " AND s.faculty_id = ?";
    $params[] = $faculty;
}
if ($year) {
    $sql .= " AND s.year_level = ?";
    $params[] = $year;
}

$sql .= " ORDER BY s.student_code";
$students = query($sql, $params);
$faculties = query("SELECT * FROM faculties ORDER BY name");
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">จัดการนักศึกษา</h1>
        <a href="student_form.php" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i>เพิ่มนักศึกษา
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหา..." class="px-4 py-2 border rounded-lg w-64">
            <select name="faculty" class="px-4 py-2 border rounded-lg">
                <option value="">-- คณะทั้งหมด --</option>
                <?php foreach ($faculties as $f): ?>
                <option value="<?= $f['id'] ?>" <?= $faculty == $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" class="px-4 py-2 border rounded-lg">
                <option value="">-- ชั้นปีทั้งหมด --</option>
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <option value="<?= $i ?>" <?= $year == $i ? 'selected' : '' ?>>ปี <?= $i ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                <i class="fas fa-search mr-2"></i>ค้นหา
            </button>
            <a href="students.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">รีเซ็ต</a>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสนักศึกษา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">คณะ/สาขา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ชั้นปี</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($students)): ?>
                <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">ไม่พบข้อมูลนักศึกษา</td></tr>
                <?php else: ?>
                <?php foreach ($students as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($s['student_code']) ?></td>
                    <td class="px-6 py-4">
                        <div><?= e($s['first_name'] . ' ' . $s['last_name']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($s['email']) ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm"><?= e($s['faculty_name']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($s['department_name']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-center"><?= getYearLevel($s['year_level']) ?></td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($s['is_active']): ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">ใช้งาน</span>
                        <?php else: ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">ระงับ</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <a href="student_form.php?id=<?= $s['id'] ?>" class="text-indigo-600 hover:text-indigo-800 mr-3"><i class="fas fa-edit"></i></a>
                        <a href="students.php?delete=<?= $s['id'] ?>" onclick="return confirmDelete()" class="text-red-600 hover:text-red-800"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-4 text-gray-600 text-sm">พบ <?= count($students) ?> รายการ</div>
</div>

<?php require_once '../includes/footer.php'; ?>
