<?php
/**
 * Student - My Attendance
 */

$pageTitle = 'สถิติการเข้าเรียน';
require_once '../includes/header.php';
requireRole('student');

$user = getCurrentUser();
$studentId = $user['profile_id'];

$attendance = query("SELECT c.course_code, c.name as course_name,
                     SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                     SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                     SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                     SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) as leave_count,
                     COUNT(a.id) as total
                     FROM enrollments e
                     JOIN courses c ON e.course_id = c.id
                     JOIN schedules sc ON sc.course_id = c.id
                     LEFT JOIN attendance a ON a.schedule_id = sc.id AND a.student_id = ?
                     WHERE e.student_id = ? AND e.status = 'enrolled'
                     GROUP BY c.id
                     ORDER BY c.course_code", [$studentId, $studentId]);
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">สถิติการเข้าเรียน</h1>

    <?php if (empty($attendance)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">
        <i class="fas fa-clipboard-check text-4xl mb-4"></i>
        <p>ยังไม่มีข้อมูลการเข้าเรียน</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($attendance as $a): ?>
        <?php $pct = $a['total'] > 0 ? round(($a['present_count'] / $a['total']) * 100) : 0; ?>
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <span class="text-xs text-indigo-600 font-medium"><?= e($a['course_code']) ?></span>
                    <h3 class="text-lg font-semibold mt-1"><?= e($a['course_name']) ?></h3>
                </div>
                <div class="text-2xl font-bold <?= $pct >= 80 ? 'text-green-500' : ($pct >= 60 ? 'text-yellow-500' : 'text-red-500') ?>">
                    <?= $pct ?>%
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="h-3 bg-gray-200 rounded-full overflow-hidden mb-4">
                <div class="h-full <?= $pct >= 80 ? 'bg-green-500' : ($pct >= 60 ? 'bg-yellow-500' : 'bg-red-500') ?>" style="width: <?= $pct ?>%"></div>
            </div>
            
            <!-- Stats -->
            <div class="grid grid-cols-4 gap-2 text-center text-sm">
                <div class="p-2 bg-green-50 rounded-lg">
                    <div class="text-lg font-bold text-green-600"><?= $a['present_count'] ?></div>
                    <div class="text-xs text-gray-500">มา</div>
                </div>
                <div class="p-2 bg-red-50 rounded-lg">
                    <div class="text-lg font-bold text-red-600"><?= $a['absent_count'] ?></div>
                    <div class="text-xs text-gray-500">ขาด</div>
                </div>
                <div class="p-2 bg-yellow-50 rounded-lg">
                    <div class="text-lg font-bold text-yellow-600"><?= $a['late_count'] ?></div>
                    <div class="text-xs text-gray-500">สาย</div>
                </div>
                <div class="p-2 bg-blue-50 rounded-lg">
                    <div class="text-lg font-bold text-blue-600"><?= $a['leave_count'] ?></div>
                    <div class="text-xs text-gray-500">ลา</div>
                </div>
            </div>
            
            <?php if ($pct < 80): ?>
            <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-600">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <?php if ($pct < 60): ?>
                เตือน: อาจไม่มีสิทธิ์สอบ (ต้องมาเรียนอย่างน้อย 80%)
                <?php else: ?>
                ควรเข้าเรียนให้สม่ำเสมอมากขึ้น
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
