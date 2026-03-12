<?php
/**
 * Main Dashboard
 * หน้าแดชบอร์ดหลัก
 */

$pageTitle = 'แดชบอร์ด';
require_once 'includes/header.php';
requireLogin();

$user = getCurrentUser();
$role = $user['role'];

// Get statistics based on role
if ($role === 'admin') {
    $studentCount = queryOne("SELECT COUNT(*) as c FROM students")['c'];
    $teacherCount = queryOne("SELECT COUNT(*) as c FROM teachers")['c'];
    $courseCount = queryOne("SELECT COUNT(*) as c FROM courses WHERE is_active = 1")['c'];
    $enrollmentCount = queryOne("SELECT COUNT(*) as c FROM enrollments WHERE status = 'enrolled'")['c'];
} elseif ($role === 'teacher') {
    $teacherId = $user['profile_id'];
    $courseCount = queryOne("SELECT COUNT(*) as c FROM courses WHERE teacher_id = ?", [$teacherId])['c'];
    $studentCount = queryOne("SELECT COUNT(DISTINCT e.student_id) as c FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.teacher_id = ? AND e.status = 'enrolled'", [$teacherId])['c'];
    $myCourses = query("SELECT c.*, (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND status = 'enrolled') as enrolled FROM courses c WHERE c.teacher_id = ? AND c.is_active = 1", [$teacherId]);
} else {
    $studentId = $user['profile_id'];
    $enrolledCourses = query("SELECT c.*, e.enrolled_at, g.grade, g.total_score FROM enrollments e JOIN courses c ON e.course_id = c.id LEFT JOIN grades g ON e.id = g.enrollment_id WHERE e.student_id = ? AND e.status = 'enrolled'", [$studentId]);
    $enrollmentCount = count($enrolledCourses);
    $totalCredits = array_sum(array_column($enrolledCourses, 'credits'));
}
?>

<div class="p-6">
    <!-- Welcome Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">สวัสดี, <?= e($user['full_name'] ?: $user['username']) ?> 👋</h1>
        <p class="text-gray-500">ยินดีต้อนรับเข้าสู่ระบบจัดการนักศึกษาและอาจารย์</p>
    </div>
    
    <?php if ($role === 'admin'): ?>
    <!-- Admin Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">นักศึกษาทั้งหมด</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $studentCount ?></p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-graduate text-xl text-indigo-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-emerald-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">อาจารย์ทั้งหมด</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $teacherCount ?></p>
                </div>
                <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chalkboard-teacher text-xl text-emerald-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">รายวิชาที่เปิด</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $courseCount ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-book text-xl text-purple-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-amber-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">การลงทะเบียน</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $enrollmentCount ?></p>
                </div>
                <div class="w-12 h-12 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-xl text-amber-600"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">เมนูลัด</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="<?= baseUrl() ?>/admin/students.php" class="p-4 bg-indigo-50 hover:bg-indigo-100 rounded-xl text-center transition">
                <i class="fas fa-user-plus text-2xl text-indigo-600 mb-2"></i>
                <p class="text-sm text-gray-700">เพิ่มนักศึกษา</p>
            </a>
            <a href="<?= baseUrl() ?>/admin/teachers.php" class="p-4 bg-emerald-50 hover:bg-emerald-100 rounded-xl text-center transition">
                <i class="fas fa-user-tie text-2xl text-emerald-600 mb-2"></i>
                <p class="text-sm text-gray-700">เพิ่มอาจารย์</p>
            </a>
            <a href="<?= baseUrl() ?>/admin/courses.php" class="p-4 bg-purple-50 hover:bg-purple-100 rounded-xl text-center transition">
                <i class="fas fa-book-open text-2xl text-purple-600 mb-2"></i>
                <p class="text-sm text-gray-700">เพิ่มรายวิชา</p>
            </a>
            <a href="<?= baseUrl() ?>/admin/reports.php" class="p-4 bg-amber-50 hover:bg-amber-100 rounded-xl text-center transition">
                <i class="fas fa-chart-pie text-2xl text-amber-600 mb-2"></i>
                <p class="text-sm text-gray-700">ดูรายงาน</p>
            </a>
        </div>
    </div>
    
    <?php elseif ($role === 'teacher'): ?>
    <!-- Teacher Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">รายวิชาที่สอน</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $courseCount ?></p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-book text-xl text-indigo-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-emerald-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">นักศึกษาทั้งหมด</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $studentCount ?></p>
                </div>
                <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-xl text-emerald-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-purple-500">
            <a href="<?= baseUrl() ?>/teacher/attendance.php" class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">เช็คชื่อวันนี้</p>
                    <p class="text-lg font-semibold text-indigo-600">คลิกเพื่อเช็คชื่อ →</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clipboard-check text-xl text-purple-600"></i>
                </div>
            </a>
        </div>
    </div>
    
    <!-- My Courses -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">รายวิชาที่รับผิดชอบ</h2>
        <?php if (empty($myCourses)): ?>
        <p class="text-gray-500">ยังไม่มีรายวิชาที่รับผิดชอบ</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($myCourses as $course): ?>
            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                <div>
                    <p class="font-medium text-gray-800"><?= e($course['course_code']) ?> - <?= e($course['name']) ?></p>
                    <p class="text-sm text-gray-500"><?= $course['credits'] ?> หน่วยกิต | <?= $course['enrolled'] ?>/<?= $course['max_students'] ?> คน</p>
                </div>
                <div class="flex gap-2">
                    <a href="<?= baseUrl() ?>/teacher/attendance.php?course=<?= $course['id'] ?>" class="px-3 py-1 bg-indigo-100 text-indigo-600 rounded-lg text-sm hover:bg-indigo-200">เช็คชื่อ</a>
                    <a href="<?= baseUrl() ?>/teacher/grades.php?course=<?= $course['id'] ?>" class="px-3 py-1 bg-emerald-100 text-emerald-600 rounded-lg text-sm hover:bg-emerald-200">คะแนน</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <?php else: ?>
    <!-- Student Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">วิชาที่ลงทะเบียน</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $enrollmentCount ?></p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-book text-xl text-indigo-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-emerald-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">หน่วยกิตรวม</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $totalCredits ?></p>
                </div>
                <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calculator text-xl text-emerald-600"></i>
                </div>
            </div>
        </div>
        <div class="card-hover bg-white rounded-xl shadow-sm p-6 border-l-4 border-purple-500">
            <a href="<?= baseUrl() ?>/student/enroll.php" class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">ลงทะเบียนเพิ่ม</p>
                    <p class="text-lg font-semibold text-indigo-600">คลิกเพื่อลงทะเบียน →</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-plus-circle text-xl text-purple-600"></i>
                </div>
            </a>
        </div>
    </div>
    
    <!-- Enrolled Courses -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">รายวิชาที่ลงทะเบียน</h2>
        <?php if (empty($enrolledCourses)): ?>
        <p class="text-gray-500">ยังไม่ได้ลงทะเบียนวิชาใดๆ</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="text-left py-3 px-4 text-gray-600 text-sm">รหัสวิชา</th>
                        <th class="text-left py-3 px-4 text-gray-600 text-sm">ชื่อวิชา</th>
                        <th class="text-center py-3 px-4 text-gray-600 text-sm">หน่วยกิต</th>
                        <th class="text-center py-3 px-4 text-gray-600 text-sm">คะแนน</th>
                        <th class="text-center py-3 px-4 text-gray-600 text-sm">เกรด</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrolledCourses as $course): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="py-3 px-4 font-medium"><?= e($course['course_code']) ?></td>
                        <td class="py-3 px-4"><?= e($course['name']) ?></td>
                        <td class="py-3 px-4 text-center"><?= $course['credits'] ?></td>
                        <td class="py-3 px-4 text-center"><?= $course['total_score'] ?? '-' ?></td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold <?= getGradeColor($course['grade'] ?? '') ?>"><?= $course['grade'] ?? '-' ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
