<?php
/**
 * Student - Course Enrollment
 */

// Include required files for POST handling BEFORE header
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require student role
requireRole('student');

$user = getCurrentUser();
$studentId = $user['profile_id'];

// Handle enrollment - BEFORE header output
if (isset($_POST['enroll'])) {
    $courseId = (int)$_POST['course_id'];
    
    // Check if already enrolled (status = enrolled)
    if (isEnrolled($studentId, $courseId)) {
        flash('error', 'คุณลงทะเบียนวิชานี้แล้ว');
    } else {
        // Check seat availability
        $course = queryOne("SELECT * FROM courses WHERE id = ?", [$courseId]);
        $enrolled = getEnrolledCount($courseId);
        
        if ($enrolled >= $course['max_students']) {
            flash('error', 'วิชานี้เต็มแล้ว');
        } else {
            // Check schedule conflict
            $conflict = hasScheduleConflict($studentId, $courseId);
            if ($conflict) {
                flash('error', "ตารางเรียนซ้ำ: วัน{$conflict['day']} เวลา {$conflict['time']}");
            } else {
                // Check if enrollment record already exists (might be withdrawn)
                $existingEnrollment = queryOne("SELECT id, status FROM enrollments WHERE student_id = ? AND course_id = ?", [$studentId, $courseId]);
                
                if ($existingEnrollment) {
                    // Re-enroll: UPDATE existing record
                    execute("UPDATE enrollments SET status = 'enrolled', enrolled_at = NOW(), withdrawn_at = NULL WHERE student_id = ? AND course_id = ?", [$studentId, $courseId]);
                } else {
                    // New enrollment: INSERT
                    execute("INSERT INTO enrollments (student_id, course_id, status) VALUES (?, ?, 'enrolled')", [$studentId, $courseId]);
                }
                flash('success', 'ลงทะเบียนสำเร็จ');
            }
        }
    }
    header('Location: enroll.php');
    exit;
}

// Handle withdraw - BEFORE header output
if (isset($_POST['withdraw'])) {
    $courseId = (int)$_POST['course_id'];
    execute("UPDATE enrollments SET status = 'withdrawn', withdrawn_at = NOW() WHERE student_id = ? AND course_id = ?", [$studentId, $courseId]);
    flash('success', 'ถอนรายวิชาสำเร็จ');
    header('Location: enroll.php');
    exit;
}

// NOW include header (after all redirects are handled)
$pageTitle = 'ลงทะเบียนเรียน';
require_once '../includes/header.php';

// Get available courses
$availableCourses = query("SELECT c.*, t.first_name as teacher_fname, t.last_name as teacher_lname,
                           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND status = 'enrolled') as enrolled
                           FROM courses c 
                           LEFT JOIN teachers t ON c.teacher_id = t.id
                           WHERE c.is_active = 1
                           ORDER BY c.course_code");

// Get enrolled courses
$enrolledCourses = query("SELECT c.*, e.enrolled_at, t.first_name as teacher_fname, t.last_name as teacher_lname
                          FROM enrollments e 
                          JOIN courses c ON e.course_id = c.id
                          LEFT JOIN teachers t ON c.teacher_id = t.id
                          WHERE e.student_id = ? AND e.status = 'enrolled'
                          ORDER BY c.course_code", [$studentId]);

$enrolledIds = array_column($enrolledCourses, 'id');
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">ลงทะเบียนเรียน</h1>

    <!-- Enrolled Courses -->
    <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
            <i class="fas fa-check-circle text-green-500"></i>
            รายวิชาที่ลงทะเบียนแล้ว (<?= count($enrolledCourses) ?> วิชา)
        </h2>
        <?php if (empty($enrolledCourses)): ?>
        <p class="text-gray-500">ยังไม่ได้ลงทะเบียนวิชาใดๆ</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 text-left text-sm text-gray-600">รหัสวิชา</th>
                        <th class="py-2 text-left text-sm text-gray-600">ชื่อวิชา</th>
                        <th class="py-2 text-center text-sm text-gray-600">หน่วยกิต</th>
                        <th class="py-2 text-left text-sm text-gray-600">ผู้สอน</th>
                        <th class="py-2 text-center text-sm text-gray-600">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrolledCourses as $c): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="py-3 font-medium"><?= e($c['course_code']) ?></td>
                        <td class="py-3"><?= e($c['name']) ?></td>
                        <td class="py-3 text-center"><?= $c['credits'] ?></td>
                        <td class="py-3"><?= $c['teacher_fname'] ? e($c['teacher_fname'] . ' ' . $c['teacher_lname']) : '-' ?></td>
                        <td class="py-3 text-center">
                            <form method="POST" class="inline">
                                <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="withdraw" onclick="return confirm('ต้องการถอนรายวิชานี้?')" 
                                        class="px-3 py-1 bg-red-100 text-red-600 rounded text-sm hover:bg-red-200">
                                    <i class="fas fa-times mr-1"></i>ถอน
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-sm text-gray-500">หน่วยกิตรวม: <?= array_sum(array_column($enrolledCourses, 'credits')) ?> หน่วยกิต</p>
        <?php endif; ?>
    </div>

    <!-- Available Courses -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
            <i class="fas fa-book text-indigo-500"></i>
            รายวิชาที่เปิดให้ลงทะเบียน
        </h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 text-left text-sm text-gray-600">รหัสวิชา</th>
                        <th class="py-2 text-left text-sm text-gray-600">ชื่อวิชา</th>
                        <th class="py-2 text-center text-sm text-gray-600">หน่วยกิต</th>
                        <th class="py-2 text-left text-sm text-gray-600">ผู้สอน</th>
                        <th class="py-2 text-center text-sm text-gray-600">ที่นั่ง</th>
                        <th class="py-2 text-center text-sm text-gray-600">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($availableCourses as $c): ?>
                    <?php $isFull = $c['enrolled'] >= $c['max_students']; ?>
                    <?php $isEnrolled = in_array($c['id'], $enrolledIds); ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="py-3 font-medium"><?= e($c['course_code']) ?></td>
                        <td class="py-3"><?= e($c['name']) ?></td>
                        <td class="py-3 text-center"><?= $c['credits'] ?></td>
                        <td class="py-3"><?= $c['teacher_fname'] ? e($c['teacher_fname'] . ' ' . $c['teacher_lname']) : '-' ?></td>
                        <td class="py-3 text-center">
                            <span class="<?= $isFull ? 'text-red-600' : 'text-green-600' ?>"><?= $c['enrolled'] ?>/<?= $c['max_students'] ?></span>
                        </td>
                        <td class="py-3 text-center">
                            <?php if ($isEnrolled): ?>
                            <span class="px-3 py-1 bg-gray-100 text-gray-500 rounded text-sm">ลงทะเบียนแล้ว</span>
                            <?php elseif ($isFull): ?>
                            <span class="px-3 py-1 bg-red-100 text-red-500 rounded text-sm">เต็ม</span>
                            <?php else: ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="enroll" class="px-3 py-1 bg-indigo-100 text-indigo-600 rounded text-sm hover:bg-indigo-200">
                                    <i class="fas fa-plus mr-1"></i>ลงทะเบียน
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
