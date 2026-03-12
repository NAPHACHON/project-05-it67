<?php
/**
 * Teacher - My Courses
 */

$pageTitle = 'รายวิชาของฉัน';
require_once '../includes/header.php';
requireRole('teacher');

$user = getCurrentUser();
$teacherId = $user['profile_id'];

$courses = query("SELECT c.*, d.name as dept_name,
                  (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND status = 'enrolled') as enrolled
                  FROM courses c 
                  LEFT JOIN departments d ON c.department_id = d.id
                  WHERE c.teacher_id = ? AND c.is_active = 1
                  ORDER BY c.course_code", [$teacherId]);
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">รายวิชาที่รับผิดชอบ</h1>

    <?php if (empty($courses)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">
        <i class="fas fa-book text-4xl mb-4"></i>
        <p>ยังไม่มีรายวิชาที่รับผิดชอบ</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($courses as $c): ?>
        <div class="bg-white rounded-xl shadow-sm p-6 card-hover">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <span class="text-xs text-indigo-600 font-medium"><?= e($c['course_code']) ?></span>
                    <h3 class="text-lg font-semibold mt-1"><?= e($c['name']) ?></h3>
                    <p class="text-sm text-gray-500 mt-1"><?= e($c['dept_name']) ?></p>
                </div>
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <span class="text-indigo-600 font-bold"><?= $c['credits'] ?></span>
                </div>
            </div>
            <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                <span><i class="fas fa-users mr-1"></i><?= $c['enrolled'] ?>/<?= $c['max_students'] ?> คน</span>
                <span>ภาค <?= $c['semester'] ?>/<?= $c['academic_year'] ?></span>
            </div>
            <div class="flex gap-2">
                <a href="attendance.php?course=<?= $c['id'] ?>" class="flex-1 text-center px-3 py-2 bg-indigo-100 text-indigo-600 rounded-lg text-sm hover:bg-indigo-200">
                    <i class="fas fa-clipboard-check mr-1"></i>เช็คชื่อ
                </a>
                <a href="grades.php?course=<?= $c['id'] ?>" class="flex-1 text-center px-3 py-2 bg-emerald-100 text-emerald-600 rounded-lg text-sm hover:bg-emerald-200">
                    <i class="fas fa-star mr-1"></i>คะแนน
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
