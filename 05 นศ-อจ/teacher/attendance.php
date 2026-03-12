<?php
/**
 * Teacher - Take Attendance
 */

$pageTitle = 'เช็คชื่อเข้าเรียน';
require_once '../includes/header.php';
requireRole('teacher');

$user = getCurrentUser();
$teacherId = $user['profile_id'];

$courseId = $_GET['course'] ?? null;
$scheduleId = $_GET['schedule'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

// Get teacher's courses
$courses = query("SELECT * FROM courses WHERE teacher_id = ? AND is_active = 1 ORDER BY course_code", [$teacherId]);

// Get schedules for selected course
$schedules = [];
$students = [];
$attendanceData = [];

if ($courseId) {
    $schedules = query("SELECT * FROM schedules WHERE course_id = ? ORDER BY FIELD(day_of_week,'mon','tue','wed','thu','fri','sat','sun'), start_time", [$courseId]);
    
    if ($scheduleId) {
        // Get enrolled students
        $students = query("SELECT s.* FROM students s 
                          JOIN enrollments e ON s.id = e.student_id 
                          WHERE e.course_id = ? AND e.status = 'enrolled'
                          ORDER BY s.student_code", [$courseId]);
        
        // Get existing attendance
        $existing = query("SELECT student_id, status FROM attendance WHERE schedule_id = ? AND attendance_date = ?", [$scheduleId, $date]);
        foreach ($existing as $a) {
            $attendanceData[$a['student_id']] = $a['status'];
        }
    }
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $scheduleId) {
    $statuses = $_POST['status'] ?? [];
    
    foreach ($statuses as $studentId => $status) {
        $existing = queryOne("SELECT id FROM attendance WHERE schedule_id = ? AND student_id = ? AND attendance_date = ?", 
            [$scheduleId, $studentId, $date]);
        
        if ($existing) {
            execute("UPDATE attendance SET status = ? WHERE id = ?", [$status, $existing['id']]);
        } else {
            execute("INSERT INTO attendance (schedule_id, student_id, attendance_date, status) VALUES (?, ?, ?, ?)",
                [$scheduleId, $studentId, $date, $status]);
        }
    }
    
    flash('success', 'บันทึกการเช็คชื่อสำเร็จ');
    header("Location: attendance.php?course=$courseId&schedule=$scheduleId&date=$date");
    exit;
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">เช็คชื่อเข้าเรียน</h1>

    <!-- Selection Form -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <select name="course" onchange="this.form.submit()" class="px-4 py-2 border rounded-lg">
                <option value="">-- เลือกรายวิชา --</option>
                <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $courseId == $c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' - ' . $c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            
            <?php if ($courseId && !empty($schedules)): ?>
            <select name="schedule" onchange="this.form.submit()" class="px-4 py-2 border rounded-lg">
                <option value="">-- เลือกคาบเรียน --</option>
                <?php foreach ($schedules as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $scheduleId == $s['id'] ? 'selected' : '' ?>><?= getDayNameThai($s['day_of_week']) ?> <?= formatTime($s['start_time']) ?> - <?= formatTime($s['end_time']) ?> (<?= e($s['room']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            
            <?php if ($scheduleId): ?>
            <input type="date" name="date" value="<?= $date ?>" onchange="this.form.submit()" class="px-4 py-2 border rounded-lg">
            <?php endif; ?>
        </form>
    </div>

    <?php if ($scheduleId && !empty($students)): ?>
    <!-- Attendance Form -->
    <form method="POST" class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 bg-gray-50 border-b flex justify-between items-center">
            <span class="font-medium">วันที่ <?= formatDateThai($date) ?></span>
            <div class="flex gap-2">
                <button type="button" onclick="setAll('present')" class="px-3 py-1 bg-green-100 text-green-600 rounded text-sm hover:bg-green-200">มาทั้งหมด</button>
                <button type="button" onclick="setAll('absent')" class="px-3 py-1 bg-red-100 text-red-600 rounded text-sm hover:bg-red-200">ขาดทั้งหมด</button>
            </div>
        </div>
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัส</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">มา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ขาด</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">สาย</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">ลา</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($students as $s): ?>
                <?php $currentStatus = $attendanceData[$s['id']] ?? 'present'; ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium"><?= e($s['student_code']) ?></td>
                    <td class="px-6 py-4"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                    <td class="px-6 py-4 text-center">
                        <input type="radio" name="status[<?= $s['id'] ?>]" value="present" class="status-radio" <?= $currentStatus === 'present' ? 'checked' : '' ?>>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <input type="radio" name="status[<?= $s['id'] ?>]" value="absent" class="status-radio" <?= $currentStatus === 'absent' ? 'checked' : '' ?>>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <input type="radio" name="status[<?= $s['id'] ?>]" value="late" class="status-radio" <?= $currentStatus === 'late' ? 'checked' : '' ?>>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <input type="radio" name="status[<?= $s['id'] ?>]" value="leave" class="status-radio" <?= $currentStatus === 'leave' ? 'checked' : '' ?>>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="p-4 bg-gray-50 border-t">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                <i class="fas fa-save mr-2"></i>บันทึกการเช็คชื่อ
            </button>
        </div>
    </form>
    <?php elseif ($courseId && empty($schedules)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">ไม่มีคาบเรียนสำหรับรายวิชานี้</div>
    <?php elseif ($scheduleId && empty($students)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">ไม่มีนักศึกษาลงทะเบียนในรายวิชานี้</div>
    <?php endif; ?>
</div>

<script>
function setAll(status) {
    document.querySelectorAll('input.status-radio[value="' + status + '"]').forEach(r => r.checked = true);
}
</script>

<?php require_once '../includes/footer.php'; ?>
