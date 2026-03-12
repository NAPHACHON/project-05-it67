<?php
/**
 * Admin - Schedule Management
 */

$pageTitle = 'จัดการตารางเรียน';
require_once '../includes/header.php';
requireRole('admin');

// Handle delete
if (isset($_GET['delete'])) {
    execute("DELETE FROM schedules WHERE id = ?", [(int)$_GET['delete']]);
    flash('success', 'ลบตารางเรียนสำเร็จ');
    header('Location: schedules.php');
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['schedule_id'] ?? null;
    $data = [
        'course_id' => (int)$_POST['course_id'],
        'day_of_week' => $_POST['day_of_week'],
        'start_time' => $_POST['start_time'],
        'end_time' => $_POST['end_time'],
        'room' => trim($_POST['room']),
        'building' => trim($_POST['building']),
    ];
    
    // Check for room conflict
    $conflictSql = "SELECT s.*, c.name as course_name FROM schedules s JOIN courses c ON s.course_id = c.id 
                    WHERE s.day_of_week = ? AND s.room = ? AND s.start_time < ? AND s.end_time > ?";
    $conflictParams = [$data['day_of_week'], $data['room'], $data['end_time'], $data['start_time']];
    if ($id) {
        $conflictSql .= " AND s.id != ?";
        $conflictParams[] = $id;
    }
    $conflict = queryOne($conflictSql, $conflictParams);
    
    if ($conflict) {
        flash('error', "ห้อง {$data['room']} ติดตารางเรียนวิชา {$conflict['course_name']} แล้ว");
    } else {
        try {
            if ($id) {
                execute("UPDATE schedules SET course_id=?, day_of_week=?, start_time=?, end_time=?, room=?, building=? WHERE id=?",
                    [...array_values($data), $id]);
                flash('success', 'อัปเดตตารางเรียนสำเร็จ');
            } else {
                execute("INSERT INTO schedules (course_id, day_of_week, start_time, end_time, room, building) VALUES (?, ?, ?, ?, ?, ?)",
                    array_values($data));
                flash('success', 'เพิ่มตารางเรียนสำเร็จ');
            }
        } catch (Exception $e) {
            flash('error', 'เกิดข้อผิดพลาด');
        }
    }
    header('Location: schedules.php');
    exit;
}

$courses = query("SELECT * FROM courses WHERE is_active = 1 ORDER BY course_code");
$schedules = query("SELECT s.*, c.course_code, c.name as course_name FROM schedules s JOIN courses c ON s.course_id = c.id ORDER BY FIELD(s.day_of_week, 'mon','tue','wed','thu','fri','sat','sun'), s.start_time");
$days = ['mon' => 'จันทร์', 'tue' => 'อังคาร', 'wed' => 'พุธ', 'thu' => 'พฤหัสบดี', 'fri' => 'ศุกร์', 'sat' => 'เสาร์', 'sun' => 'อาทิตย์'];
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">จัดการตารางเรียน</h1>
        <button onclick="openModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i>เพิ่มตารางเรียน
        </button>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">รายวิชา</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">วัน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">เวลา</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ห้องเรียน</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($schedules)): ?>
                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">ไม่พบข้อมูลตารางเรียน</td></tr>
                <?php else: ?>
                <?php foreach ($schedules as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <div class="font-medium"><?= e($s['course_code']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($s['course_name']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-center"><?= $days[$s['day_of_week']] ?></td>
                    <td class="px-6 py-4 text-center"><?= formatTime($s['start_time']) ?> - <?= formatTime($s['end_time']) ?></td>
                    <td class="px-6 py-4">
                        <div><?= e($s['room']) ?></div>
                        <div class="text-sm text-gray-500"><?= e($s['building']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <button onclick="editSchedule(<?= htmlspecialchars(json_encode($s)) ?>)" class="text-indigo-600 hover:text-indigo-800 mr-3"><i class="fas fa-edit"></i></button>
                        <a href="schedules.php?delete=<?= $s['id'] ?>" onclick="return confirmDelete()" class="text-red-600 hover:text-red-800"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="modal" class="modal fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
        <h2 id="modalTitle" class="text-xl font-bold mb-4">เพิ่มตารางเรียน</h2>
        <form method="POST">
            <input type="hidden" name="schedule_id" id="schedule_id">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">รายวิชา *</label>
                    <select name="course_id" id="course_id" required class="w-full px-4 py-2 border rounded-lg">
                        <option value="">-- เลือกรายวิชา --</option>
                        <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['course_code'] . ' - ' . $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วัน *</label>
                    <select name="day_of_week" id="day_of_week" required class="w-full px-4 py-2 border rounded-lg">
                        <?php foreach ($days as $k => $v): ?>
                        <option value="<?= $k ?>"><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">เวลาเริ่ม *</label>
                        <input type="time" name="start_time" id="start_time" required class="w-full px-4 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">เวลาสิ้นสุด *</label>
                        <input type="time" name="end_time" id="end_time" required class="w-full px-4 py-2 border rounded-lg">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ห้องเรียน *</label>
                    <input type="text" name="room" id="room" required class="w-full px-4 py-2 border rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">อาคาร</label>
                    <input type="text" name="building" id="building" class="w-full px-4 py-2 border rounded-lg">
                </div>
            </div>
            <div class="flex gap-4 mt-6">
                <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">บันทึก</button>
                <button type="button" onclick="closeModal()" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modal').classList.remove('hidden');
    document.getElementById('modalTitle').textContent = 'เพิ่มตารางเรียน';
    document.getElementById('schedule_id').value = '';
}
function closeModal() {
    document.getElementById('modal').classList.add('hidden');
}
function editSchedule(s) {
    document.getElementById('modal').classList.remove('hidden');
    document.getElementById('modalTitle').textContent = 'แก้ไขตารางเรียน';
    document.getElementById('schedule_id').value = s.id;
    document.getElementById('course_id').value = s.course_id;
    document.getElementById('day_of_week').value = s.day_of_week;
    document.getElementById('start_time').value = s.start_time;
    document.getElementById('end_time').value = s.end_time;
    document.getElementById('room').value = s.room;
    document.getElementById('building').value = s.building || '';
}
</script>

<?php require_once '../includes/footer.php'; ?>
