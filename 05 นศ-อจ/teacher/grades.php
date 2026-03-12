<?php
/**
 * Teacher - Grades Management
 */

$pageTitle = 'บันทึกคะแนน';
require_once '../includes/header.php';
requireRole('teacher');

$user = getCurrentUser();
$teacherId = $user['profile_id'];

$courseId = $_GET['course'] ?? null;
$courses = query("SELECT * FROM courses WHERE teacher_id = ? AND is_active = 1 ORDER BY course_code", [$teacherId]);

$students = [];
if ($courseId) {
    $students = query("SELECT s.*, e.id as enrollment_id, g.id as grade_id, g.midterm_score, g.final_score, g.attendance_score, g.assignment_score, g.quiz_score, g.total_score, g.grade
                       FROM students s 
                       JOIN enrollments e ON s.id = e.student_id 
                       LEFT JOIN grades g ON e.id = g.enrollment_id
                       WHERE e.course_id = ? AND e.status = 'enrolled'
                       ORDER BY s.student_code", [$courseId]);
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $courseId) {
    $scores = $_POST['scores'] ?? [];
    
    foreach ($scores as $enrollmentId => $data) {
        $midterm = floatval($data['midterm'] ?? 0);
        $final = floatval($data['final'] ?? 0);
        $attendance = floatval($data['attendance'] ?? 0);
        $assignment = floatval($data['assignment'] ?? 0);
        $quiz = floatval($data['quiz'] ?? 0);
        $total = $midterm + $final + $attendance + $assignment + $quiz;
        
        list($grade, $gradePoint) = calculateGrade($total);
        
        $existing = queryOne("SELECT id FROM grades WHERE enrollment_id = ?", [$enrollmentId]);
        
        if ($existing) {
            execute("UPDATE grades SET midterm_score=?, final_score=?, attendance_score=?, assignment_score=?, quiz_score=?, total_score=?, grade=?, grade_point=? WHERE id=?",
                [$midterm, $final, $attendance, $assignment, $quiz, $total, $grade, $gradePoint, $existing['id']]);
        } else {
            execute("INSERT INTO grades (enrollment_id, midterm_score, final_score, attendance_score, assignment_score, quiz_score, total_score, grade, grade_point) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$enrollmentId, $midterm, $final, $attendance, $assignment, $quiz, $total, $grade, $gradePoint]);
        }
    }
    
    flash('success', 'บันทึกคะแนนสำเร็จ');
    header("Location: grades.php?course=$courseId");
    exit;
}
?>

<div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">บันทึกคะแนน</h1>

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

    <?php if ($courseId && !empty($students)): ?>
    <form method="POST" class="bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full min-w-[900px]">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">รหัส</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">กลางภาค<br>(30)</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">ปลายภาค<br>(40)</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">เช็คชื่อ<br>(10)</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">งาน<br>(10)</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Quiz<br>(10)</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">รวม</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">เกรด</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($students as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium"><?= e($s['student_code']) ?></td>
                    <td class="px-4 py-3"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <input type="number" name="scores[<?= $s['enrollment_id'] ?>][midterm]" value="<?= $s['midterm_score'] ?? 0 ?>" min="0" max="30" step="0.5" class="w-16 px-2 py-1 border rounded text-center" onchange="calcTotal(this)">
                    </td>
                    <td class="px-4 py-3 text-center">
                        <input type="number" name="scores[<?= $s['enrollment_id'] ?>][final]" value="<?= $s['final_score'] ?? 0 ?>" min="0" max="40" step="0.5" class="w-16 px-2 py-1 border rounded text-center" onchange="calcTotal(this)">
                    </td>
                    <td class="px-4 py-3 text-center">
                        <input type="number" name="scores[<?= $s['enrollment_id'] ?>][attendance]" value="<?= $s['attendance_score'] ?? 0 ?>" min="0" max="10" step="0.5" class="w-16 px-2 py-1 border rounded text-center" onchange="calcTotal(this)">
                    </td>
                    <td class="px-4 py-3 text-center">
                        <input type="number" name="scores[<?= $s['enrollment_id'] ?>][assignment]" value="<?= $s['assignment_score'] ?? 0 ?>" min="0" max="10" step="0.5" class="w-16 px-2 py-1 border rounded text-center" onchange="calcTotal(this)">
                    </td>
                    <td class="px-4 py-3 text-center">
                        <input type="number" name="scores[<?= $s['enrollment_id'] ?>][quiz]" value="<?= $s['quiz_score'] ?? 0 ?>" min="0" max="10" step="0.5" class="w-16 px-2 py-1 border rounded text-center" onchange="calcTotal(this)">
                    </td>
                    <td class="px-4 py-3 text-center font-bold" id="total-<?= $s['enrollment_id'] ?>"><?= $s['total_score'] ?? '-' ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="font-bold <?= getGradeColor($s['grade'] ?? '') ?>" id="grade-<?= $s['enrollment_id'] ?>"><?= $s['grade'] ?? '-' ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="p-4 bg-gray-50 border-t">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                <i class="fas fa-save mr-2"></i>บันทึกคะแนน
            </button>
        </div>
    </form>
    <?php elseif ($courseId && empty($students)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">ไม่มีนักศึกษาลงทะเบียนในรายวิชานี้</div>
    <?php endif; ?>
</div>

<script>
function calcTotal(input) {
    const row = input.closest('tr');
    const inputs = row.querySelectorAll('input[type="number"]');
    let total = 0;
    inputs.forEach(i => total += parseFloat(i.value) || 0);
    
    const enrollmentId = input.name.match(/\[(\d+)\]/)[1];
    document.getElementById('total-' + enrollmentId).textContent = total.toFixed(1);
    
    // Calculate grade
    let grade = 'F';
    if (total >= 80) grade = 'A';
    else if (total >= 75) grade = 'B+';
    else if (total >= 70) grade = 'B';
    else if (total >= 65) grade = 'C+';
    else if (total >= 60) grade = 'C';
    else if (total >= 55) grade = 'D+';
    else if (total >= 50) grade = 'D';
    
    document.getElementById('grade-' + enrollmentId).textContent = grade;
}
</script>

<?php require_once '../includes/footer.php'; ?>
