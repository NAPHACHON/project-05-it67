<?php
/**
 * Admin - Course Management
 */

$pageTitle = 'จัดการรายวิชา';
require_once '../includes/header.php';
requireRole('admin');

// Handle delete
if (isset($_GET['delete'])) {
    execute("DELETE FROM courses WHERE id = ?", [(int)$_GET['delete']]);
    flash('success', 'ลบรายวิชาสำเร็จ');
    header('Location: courses.php');
    exit;
}

$search = $_GET['search'] ?? '';
$sql = "SELECT c.*, t.first_name as teacher_fname, t.last_name as teacher_lname, d.name as dept_name,
        (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND status = 'enrolled') as enrolled
        FROM courses c 
        LEFT JOIN teachers t ON c.teacher_id = t.id
        LEFT JOIN departments d ON c.department_id = d.id
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (c.course_code LIKE ? OR c.name LIKE ?)";
    $params = ["%$search%", "%$search%"];
}

$sql .= " ORDER BY c.course_code";
$courses = query($sql, $params);
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">จัดการรายวิชา</h1>
        <a href="course_form.php" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i>เพิ่มรายวิชา
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex gap-4">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหา..." class="px-4 py-2 border rounded-lg w-64">
            <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700"><i class="fas fa-search mr-2"></i>ค้นหา</button>
            <a href="courses.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">รีเซ็ต</a>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสวิชา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อวิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">หน่วยกิต</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ผู้สอน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ลงทะเบียน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($courses)): ?>
                <tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">ไม่พบข้อมูลรายวิชา</td></tr>
                <?php else: ?>
                <?php foreach ($courses as $c): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($c['course_code']) ?></td>
                    <td class="px-6 py-4">
                        <div><?= e($c['name']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($c['dept_name']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-center"><?= $c['credits'] ?></td>
                    <td class="px-6 py-4"><?= $c['teacher_fname'] ? e($c['teacher_fname'] . ' ' . $c['teacher_lname']) : '-' ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="<?= $c['enrolled'] >= $c['max_students'] ? 'text-red-600' : 'text-green-600' ?>"><?= $c['enrolled'] ?>/<?= $c['max_students'] ?></span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?= $c['is_active'] ? '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">เปิด</span>' : '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">ปิด</span>' ?>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <a href="course_form.php?id=<?= $c['id'] ?>" class="text-indigo-600 hover:text-indigo-800 mr-3"><i class="fas fa-edit"></i></a>
                        <a href="courses.php?delete=<?= $c['id'] ?>" onclick="return confirmDelete()" class="text-red-600 hover:text-red-800"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-4 text-gray-600 text-sm">พบ <?= count($courses) ?> รายการ</div>
</div>

<?php require_once '../includes/footer.php'; ?>
