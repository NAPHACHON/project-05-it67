<?php
/**
 * Admin - Teacher Management
 */

$pageTitle = 'จัดการอาจารย์';
require_once '../includes/header.php';
requireRole('admin');

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $teacher = queryOne("SELECT user_id FROM teachers WHERE id = ?", [$id]);
    if ($teacher) {
        execute("DELETE FROM users WHERE id = ?", [$teacher['user_id']]);
        flash('success', 'ลบอาจารย์สำเร็จ');
    }
    header('Location: teachers.php');
    exit;
}

$search = $_GET['search'] ?? '';
$sql = "SELECT t.*, u.username, u.email, u.is_active, d.name as department_name, f.name as faculty_name
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        JOIN departments d ON t.department_id = d.id
        JOIN faculties f ON d.faculty_id = f.id
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (t.teacher_code LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$sql .= " ORDER BY t.teacher_code";
$teachers = query($sql, $params);
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">จัดการอาจารย์</h1>
        <a href="teacher_form.php" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i>เพิ่มอาจารย์
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex gap-4">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหา..." class="px-4 py-2 border rounded-lg w-64">
            <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700"><i class="fas fa-search mr-2"></i>ค้นหา</button>
            <a href="teachers.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">รีเซ็ต</a>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสอาจารย์</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ตำแหน่ง</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ภาควิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($teachers)): ?>
                <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">ไม่พบข้อมูลอาจารย์</td></tr>
                <?php else: ?>
                <?php foreach ($teachers as $t): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($t['teacher_code']) ?></td>
                    <td class="px-6 py-4">
                        <div><?= e($t['first_name'] . ' ' . $t['last_name']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($t['email']) ?></div>
                    </td>
                    <td class="px-6 py-4"><?= e($t['position']) ?></td>
                    <td class="px-6 py-4">
                        <div class="text-sm"><?= e($t['department_name']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($t['faculty_name']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?= $t['is_active'] ? '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">ใช้งาน</span>' : '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">ระงับ</span>' ?>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <a href="teacher_form.php?id=<?= $t['id'] ?>" class="text-indigo-600 hover:text-indigo-800 mr-3"><i class="fas fa-edit"></i></a>
                        <a href="teachers.php?delete=<?= $t['id'] ?>" onclick="return confirmDelete()" class="text-red-600 hover:text-red-800"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-4 text-gray-600 text-sm">พบ <?= count($teachers) ?> รายการ</div>
</div>

<?php require_once '../includes/footer.php'; ?>
