<?php
/**
 * Admin - Reports
 */

$pageTitle = 'รายงาน';
require_once '../includes/header.php';
requireRole('admin');

$reportType = $_GET['type'] ?? 'students';

// Get data based on report type
if ($reportType === 'students') {
    $data = query("SELECT s.*, f.name as faculty_name, d.name as dept_name 
                   FROM students s JOIN faculties f ON s.faculty_id = f.id JOIN departments d ON s.department_id = d.id
                   ORDER BY s.student_code");
} elseif ($reportType === 'grades') {
    $data = query("SELECT s.student_code, s.first_name, s.last_name, c.course_code, c.name as course_name, c.credits, g.total_score, g.grade, g.grade_point
                   FROM grades g 
                   JOIN enrollments e ON g.enrollment_id = e.id
                   JOIN students s ON e.student_id = s.id
                   JOIN courses c ON e.course_id = c.id
                   ORDER BY s.student_code, c.course_code");
} else {
    $data = query("SELECT s.student_code, s.first_name, s.last_name, c.course_code, c.name as course_name,
                   SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                   SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                   SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                   COUNT(a.id) as total
                   FROM attendance a
                   JOIN schedules sc ON a.schedule_id = sc.id
                   JOIN courses c ON sc.course_id = c.id
                   JOIN students s ON a.student_id = s.id
                   GROUP BY s.id, c.id
                   ORDER BY s.student_code, c.course_code");
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">รายงาน</h1>

    <!-- Report Type Tabs -->
    <div class="flex gap-2 mb-6">
        <a href="?type=students" class="px-4 py-2 rounded-lg <?= $reportType === 'students' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            <i class="fas fa-user-graduate mr-2"></i>รายชื่อนักศึกษา
        </a>
        <a href="?type=grades" class="px-4 py-2 rounded-lg <?= $reportType === 'grades' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            <i class="fas fa-star mr-2"></i>ผลการเรียน
        </a>
        <a href="?type=attendance" class="px-4 py-2 rounded-lg <?= $reportType === 'attendance' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            <i class="fas fa-clipboard-check mr-2"></i>การเข้าเรียน
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <?php if ($reportType === 'students'): ?>
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัส</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">คณะ</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">สาขา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ชั้นปี</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($data as $row): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($row['student_code']) ?></td>
                    <td class="px-6 py-4"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td class="px-6 py-4"><?= e($row['faculty_name']) ?></td>
                    <td class="px-6 py-4"><?= e($row['dept_name']) ?></td>
                    <td class="px-6 py-4 text-center"><?= getYearLevel($row['year_level']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php elseif ($reportType === 'grades'): ?>
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสนักศึกษา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รายวิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">หน่วยกิต</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">คะแนน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">เกรด</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($data as $row): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($row['student_code']) ?></td>
                    <td class="px-6 py-4"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td class="px-6 py-4"><?= e($row['course_code'] . ' - ' . $row['course_name']) ?></td>
                    <td class="px-6 py-4 text-center"><?= $row['credits'] ?></td>
                    <td class="px-6 py-4 text-center"><?= $row['total_score'] ?? '-' ?></td>
                    <td class="px-6 py-4 text-center"><span class="font-bold <?= getGradeColor($row['grade'] ?? '') ?>"><?= $row['grade'] ?? '-' ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php else: ?>
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสนักศึกษา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รายวิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">มา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ขาด</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">สาย</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">%มา</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($data as $row): ?>
                <?php $pct = $row['total'] > 0 ? round(($row['present_count'] / $row['total']) * 100) : 0; ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($row['student_code']) ?></td>
                    <td class="px-6 py-4"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td class="px-6 py-4"><?= e($row['course_code'] . ' - ' . $row['course_name']) ?></td>
                    <td class="px-6 py-4 text-center text-green-600"><?= $row['present_count'] ?></td>
                    <td class="px-6 py-4 text-center text-red-600"><?= $row['absent_count'] ?></td>
                    <td class="px-6 py-4 text-center text-yellow-600"><?= $row['late_count'] ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="<?= $pct >= 80 ? 'text-green-600' : ($pct >= 60 ? 'text-yellow-600' : 'text-red-600') ?>"><?= $pct ?>%</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <div class="mt-4 text-gray-600 text-sm">พบ <?= count($data) ?> รายการ</div>
</div>

<?php require_once '../includes/footer.php'; ?>
