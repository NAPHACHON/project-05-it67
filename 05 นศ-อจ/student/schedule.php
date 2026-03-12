<?php
/**
 * Student - My Schedule
 */

$pageTitle = 'ตารางเรียน';
require_once '../includes/header.php';
requireRole('student');

$user = getCurrentUser();
$studentId = $user['profile_id'];

$schedules = query("SELECT s.*, c.course_code, c.name as course_name, c.credits, t.first_name as teacher_fname, t.last_name as teacher_lname
                    FROM schedules s 
                    JOIN courses c ON s.course_id = c.id
                    JOIN enrollments e ON e.course_id = c.id
                    LEFT JOIN teachers t ON c.teacher_id = t.id
                    WHERE e.student_id = ? AND e.status = 'enrolled'
                    ORDER BY FIELD(s.day_of_week, 'mon','tue','wed','thu','fri','sat','sun'), s.start_time", [$studentId]);

$days = ['mon' => 'จันทร์', 'tue' => 'อังคาร', 'wed' => 'พุธ', 'thu' => 'พฤหัสบดี', 'fri' => 'ศุกร์', 'sat' => 'เสาร์', 'sun' => 'อาทิตย์'];
$byDay = [];
foreach ($schedules as $s) {
    $byDay[$s['day_of_week']][] = $s;
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">ตารางเรียนของฉัน</h1>

    <?php if (empty($schedules)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">
        <i class="fas fa-calendar-alt text-4xl mb-4"></i>
        <p>ยังไม่มีตารางเรียน กรุณาลงทะเบียนเรียนก่อน</p>
        <a href="enroll.php" class="inline-block mt-4 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">ลงทะเบียนเรียน</a>
    </div>
    <?php else: ?>
    <div class="space-y-4">
        <?php foreach ($days as $dayKey => $dayName): ?>
        <?php if (isset($byDay[$dayKey])): ?>
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-3 bg-gradient-to-r from-indigo-500 to-purple-600 text-white font-semibold">
                <i class="fas fa-calendar-day mr-2"></i>วัน<?= $dayName ?>
            </div>
            <div class="divide-y">
                <?php foreach ($byDay[$dayKey] as $s): ?>
                <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                    <div class="flex items-center gap-4">
                        <div class="text-center px-4 py-2 bg-indigo-100 rounded-lg">
                            <div class="text-sm text-indigo-600 font-medium"><?= date('H:i', strtotime($s['start_time'])) ?></div>
                            <div class="text-xs text-gray-500"><?= date('H:i', strtotime($s['end_time'])) ?></div>
                        </div>
                        <div>
                            <div class="font-medium"><?= e($s['course_code']) ?> - <?= e($s['course_name']) ?></div>
                            <div class="text-sm text-gray-500">
                                <i class="fas fa-chalkboard-teacher mr-1"></i><?= $s['teacher_fname'] ? e($s['teacher_fname'] . ' ' . $s['teacher_lname']) : '-' ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-600"><i class="fas fa-door-open mr-1"></i><?= e($s['room']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($s['building']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
