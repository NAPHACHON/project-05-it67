<?php
/**
 * Teacher - Reports & Dashboard
 */

$pageTitle = 'รายงาน';
require_once '../includes/header.php';
requireRole('teacher');

$user = getCurrentUser();
$teacherId = $user['profile_id'];
$courseId = $_GET['course'] ?? null;

$courses = query("SELECT * FROM courses WHERE teacher_id = ? AND is_active = 1 ORDER BY course_code", [$teacherId]);

$data = [];
if ($courseId) {
    $data = query("SELECT s.student_code, s.first_name, s.last_name,
                   SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                   SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                   COUNT(a.id) as total,
                   g.total_score, g.grade
                   FROM students s
                   JOIN enrollments e ON s.id = e.student_id
                   LEFT JOIN grades g ON e.id = g.enrollment_id
                   LEFT JOIN schedules sc ON sc.course_id = e.course_id
                   LEFT JOIN attendance a ON a.student_id = s.id AND a.schedule_id = sc.id
                   WHERE e.course_id = ? AND e.status = 'enrolled'
                   GROUP BY s.id
                   ORDER BY s.student_code", [$courseId]);
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">รายงานรายวิชา</h1>

    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex gap-4">
            <select name="course" onchange="this.form.submit()" class="px-4 py-2 border rounded-lg">
                <option value="">-- เลือกรายวิชา --</option>
                <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $courseId == $c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' - ' . $c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($courseId && !empty($data)): ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัส</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">มา/รวม</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">%เข้าเรียน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">คะแนนรวม</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">เกรด</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($data as $row): ?>
                <?php $pct = $row['total'] > 0 ? round(($row['present_count'] / $row['total']) * 100) : 0; ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($row['student_code']) ?></td>
                    <td class="px-6 py-4"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td class="px-6 py-4 text-center"><?= $row['present_count'] ?>/<?= $row['total'] ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="<?= $pct >= 80 ? 'text-green-600' : ($pct >= 60 ? 'text-yellow-600' : 'text-red-600') ?>"><?= $pct ?>%</span>
                    </td>
                    <td class="px-6 py-4 text-center"><?= $row['total_score'] ?? '-' ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="font-bold <?= getGradeColor($row['grade'] ?? '') ?>"><?= $row['grade'] ?? '-' ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php elseif ($courseId): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">ไม่มีข้อมูล</div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
