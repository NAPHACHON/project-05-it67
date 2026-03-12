<?php
/**
 * Helper Functions
 * ฟังก์ชันช่วยเหลือทั่วไป
 */

/**
 * Escape HTML
 * @param string $str
 * @return string
 */
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format date to Thai format
 * @param string $date
 * @return string
 */
function formatDateThai($date) {
    if (!$date) return '-';
    $months = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.', 
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $months[(int)date('n', $timestamp)];
    $year = date('Y', $timestamp) + 543;
    return "$day $month $year";
}

/**
 * Format time
 * @param string $time
 * @return string
 */
function formatTime($time) {
    if (!$time) return '-';
    return date('H:i', strtotime($time)) . ' น.';
}

/**
 * Get day name in Thai
 * @param string $day
 * @return string
 */
function getDayNameThai($day) {
    $days = [
        'mon' => 'จันทร์',
        'tue' => 'อังคาร',
        'wed' => 'พุธ',
        'thu' => 'พฤหัสบดี',
        'fri' => 'ศุกร์',
        'sat' => 'เสาร์',
        'sun' => 'อาทิตย์'
    ];
    return $days[$day] ?? $day;
}

/**
 * Get attendance status badge
 * @param string $status
 * @return string
 */
function getAttendanceBadge($status) {
    $badges = [
        'present' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">มา</span>',
        'absent' => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">ขาด</span>',
        'late' => '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">สาย</span>',
        'leave' => '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">ลา</span>'
    ];
    return $badges[$status] ?? $status;
}

/**
 * Get enrollment status badge
 * @param string $status
 * @return string
 */
function getEnrollmentBadge($status) {
    $badges = [
        'enrolled' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">ลงทะเบียนแล้ว</span>',
        'withdrawn' => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">ถอนแล้ว</span>',
        'completed' => '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">เรียนจบแล้ว</span>'
    ];
    return $badges[$status] ?? $status;
}

/**
 * Get grade color class
 * @param string $grade
 * @return string
 */
function getGradeColor($grade) {
    $colors = [
        'A' => 'text-green-600',
        'B+' => 'text-green-500',
        'B' => 'text-blue-600',
        'C+' => 'text-blue-500',
        'C' => 'text-yellow-600',
        'D+' => 'text-yellow-500',
        'D' => 'text-orange-500',
        'F' => 'text-red-600'
    ];
    return $colors[$grade] ?? 'text-gray-600';
}

/**
 * Calculate grade from total score
 * @param float $score
 * @return array [grade, grade_point]
 */
function calculateGrade($score) {
    if ($score >= 80) return ['A', 4.00];
    if ($score >= 75) return ['B+', 3.50];
    if ($score >= 70) return ['B', 3.00];
    if ($score >= 65) return ['C+', 2.50];
    if ($score >= 60) return ['C', 2.00];
    if ($score >= 55) return ['D+', 1.50];
    if ($score >= 50) return ['D', 1.00];
    return ['F', 0.00];
}

/**
 * Get year level text
 * @param int $level
 * @return string
 */
function getYearLevel($level) {
    $levels = [
        1 => 'ปี 1',
        2 => 'ปี 2',
        3 => 'ปี 3',
        4 => 'ปี 4',
        5 => 'ปี 5',
        6 => 'ปี 6',
        7 => 'ปี 7',
        8 => 'ปี 8'
    ];
    return $levels[$level] ?? "ปี $level";
}

/**
 * Get gender text
 * @param string $gender
 * @return string
 */
function getGender($gender) {
    $genders = [
        'male' => 'ชาย',
        'female' => 'หญิง',
        'other' => 'อื่นๆ'
    ];
    return $genders[$gender] ?? $gender;
}

/**
 * Generate pagination HTML
 * @param int $currentPage
 * @param int $totalPages
 * @param string $baseUrl
 * @return string
 */
function pagination($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    
    $html = '<div class="flex items-center gap-2">';
    
    // Previous
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage - 1) . '" class="px-3 py-1 rounded bg-gray-200 hover:bg-gray-300">«</a>';
    }
    
    // Page numbers
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="px-3 py-1 rounded bg-indigo-600 text-white">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $baseUrl . '&page=' . $i . '" class="px-3 py-1 rounded bg-gray-200 hover:bg-gray-300">' . $i . '</a>';
        }
    }
    
    // Next
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage + 1) . '" class="px-3 py-1 rounded bg-gray-200 hover:bg-gray-300">»</a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Get enrolled count for a course
 * @param int $courseId
 * @return int
 */
function getEnrolledCount($courseId) {
    $result = queryOne(
        "SELECT COUNT(*) as count FROM enrollments WHERE course_id = ? AND status = 'enrolled'",
        [$courseId]
    );
    return $result['count'] ?? 0;
}

/**
 * Check if student already enrolled in course
 * @param int $studentId
 * @param int $courseId
 * @return bool
 */
function isEnrolled($studentId, $courseId) {
    $result = queryOne(
        "SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled'",
        [$studentId, $courseId]
    );
    return $result !== false;
}

/**
 * Check for schedule conflict
 * @param int $studentId
 * @param int $courseId
 * @return array|false
 */
function hasScheduleConflict($studentId, $courseId) {
    // Get schedules for the new course
    $newSchedules = query(
        "SELECT * FROM schedules WHERE course_id = ?",
        [$courseId]
    );
    
    // Get student's current enrolled course schedules
    $currentSchedules = query(
        "SELECT s.* FROM schedules s
         JOIN enrollments e ON s.course_id = e.course_id
         WHERE e.student_id = ? AND e.status = 'enrolled' AND e.course_id != ?",
        [$studentId, $courseId]
    );
    
    foreach ($newSchedules as $new) {
        foreach ($currentSchedules as $current) {
            if ($new['day_of_week'] === $current['day_of_week']) {
                // Check time overlap
                if ($new['start_time'] < $current['end_time'] && $new['end_time'] > $current['start_time']) {
                    return [
                        'conflict' => true,
                        'day' => getDayNameThai($new['day_of_week']),
                        'time' => formatTime($new['start_time']) . ' - ' . formatTime($new['end_time'])
                    ];
                }
            }
        }
    }
    
    return false;
}
