<?php
/**
 * Student - My Grades
 */

$pageTitle = 'ผลการเรียน';
require_once '../includes/header.php';
requireRole('student');

$user = getCurrentUser();
$studentId = $user['profile_id'];

$grades = query("SELECT c.course_code, c.name, c.credits, g.midterm_score, g.final_score, g.attendance_score, g.assignment_score, g.quiz_score, g.total_score, g.grade, g.grade_point
                 FROM enrollments e 
                 JOIN courses c ON e.course_id = c.id
                 LEFT JOIN grades g ON e.id = g.enrollment_id
                 WHERE e.student_id = ? AND e.status IN ('enrolled', 'completed')
                 ORDER BY c.course_code", [$studentId]);

// Calculate GPA
$totalCredits = 0;
$totalPoints = 0;
foreach ($grades as $g) {
    if ($g['grade_point'] !== null) {
        $totalCredits += $g['credits'];
        $totalPoints += $g['credits'] * $g['grade_point'];
    }
}
$gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">ผลการเรียน</h1>

    <!-- GPA Summary -->
    <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-xl p-6 text-white mb-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-white/80">เกรดเฉลี่ยสะสม (GPA)</p>
                <p class="text-4xl font-bold mt-2"><?= number_format($gpa, 2) ?></p>
            </div>
            <div class="text-right">
                <p class="text-white/80">หน่วยกิตรวม</p>
                <p class="text-2xl font-bold mt-2"><?= $totalCredits ?></p>
            </div>
        </div>
    </div>

    <!-- Grades Table -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัสวิชา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อวิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">หน่วยกิต</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">กลางภาค</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ปลายภาค</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">รวม</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">เกรด</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($grades)): ?>
                <tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">ยังไม่มีข้อมูลผลการเรียน</td></tr>
                <?php else: ?>
                <?php foreach ($grades as $g): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($g['course_code']) ?></td>
                    <td class="px-6 py-4"><?= e($g['name']) ?></td>
                    <td class="px-6 py-4 text-center"><?= $g['credits'] ?></td>
                    <td class="px-6 py-4 text-center"><?= $g['midterm_score'] ?? '-' ?></td>
                    <td class="px-6 py-4 text-center"><?= $g['final_score'] ?? '-' ?></td>
                    <td class="px-6 py-4 text-center font-medium"><?= $g['total_score'] ?? '-' ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="text-xl font-bold <?= getGradeColor($g['grade'] ?? '') ?>"><?= $g['grade'] ?? '-' ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
