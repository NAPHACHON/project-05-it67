<?php
/**
 * Header Template
 * ส่วนหัวของหน้าเว็บ
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = getCurrentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Student Management System') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'thai': ['Noto Sans Thai', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        * { font-family: 'Noto Sans Thai', sans-serif; }
        .sidebar-link.active { background: linear-gradient(90deg, rgba(99, 102, 241, 0.2) 0%, transparent 100%); border-left: 3px solid #6366f1; }
        .sidebar-link:hover { background: rgba(99, 102, 241, 0.1); }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1); }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <?php if ($currentUser): ?>
        <aside class="w-64 bg-slate-900 h-screen fixed left-0 top-0 z-50 flex flex-col">
            <!-- Logo -->
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-white font-bold text-lg">SMS</h1>
                        <p class="text-slate-400 text-xs">Student Management</p>
                    </div>
                </div>
            </div>
            
            <!-- User Info -->
            <div class="p-4 border-b border-slate-700">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-emerald-400 to-cyan-500 rounded-full flex items-center justify-center">
                        <span class="text-white font-semibold"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></span>
                    </div>
                    <div>
                        <p class="text-white text-sm font-medium"><?= e($currentUser['full_name'] ?: $currentUser['username']) ?></p>
                        <p class="text-slate-400 text-xs capitalize"><?= e($currentUser['role']) ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="p-4 overflow-y-auto flex-1">
                <ul class="space-y-1">
                    <!-- Common Links -->
                    <li>
                        <a href="<?= baseUrl() ?>/index.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-home w-5"></i>
                            <span>แดชบอร์ด</span>
                        </a>
                    </li>
                    
                    <?php if ($currentUser['role'] === 'admin'): ?>
                    <!-- Admin Links -->
                    <li class="pt-4">
                        <p class="px-4 text-xs text-slate-500 uppercase tracking-wider">จัดการข้อมูล</p>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/admin/students.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-user-graduate w-5"></i>
                            <span>นักศึกษา</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/admin/teachers.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-chalkboard-teacher w-5"></i>
                            <span>อาจารย์</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/admin/courses.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-book w-5"></i>
                            <span>รายวิชา</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/admin/schedules.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-calendar-alt w-5"></i>
                            <span>ตารางเรียน</span>
                        </a>
                    </li>
                    <li class="pt-4">
                        <p class="px-4 text-xs text-slate-500 uppercase tracking-wider">รายงาน</p>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/admin/reports.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-chart-bar w-5"></i>
                            <span>รายงาน</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($currentUser['role'] === 'teacher'): ?>
                    <!-- Teacher Links -->
                    <li class="pt-4">
                        <p class="px-4 text-xs text-slate-500 uppercase tracking-wider">การสอน</p>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/teacher/courses.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-book w-5"></i>
                            <span>รายวิชาของฉัน</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/teacher/attendance.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-clipboard-check w-5"></i>
                            <span>เช็คชื่อ</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/teacher/grades.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-star w-5"></i>
                            <span>บันทึกคะแนน</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/teacher/reports.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-chart-bar w-5"></i>
                            <span>รายงาน</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($currentUser['role'] === 'student'): ?>
                    <!-- Student Links -->
                    <li class="pt-4">
                        <p class="px-4 text-xs text-slate-500 uppercase tracking-wider">การเรียน</p>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/student/enroll.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-plus-circle w-5"></i>
                            <span>ลงทะเบียน</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/student/schedule.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-calendar-alt w-5"></i>
                            <span>ตารางเรียน</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/student/grades.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-star w-5"></i>
                            <span>ผลการเรียน</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/student/attendance.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-clipboard-check w-5"></i>
                            <span>สถิติการเข้าเรียน</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Profile & Logout -->
                    <li class="pt-4">
                        <p class="px-4 text-xs text-slate-500 uppercase tracking-wider">บัญชี</p>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/profile.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-slate-300 rounded-lg">
                            <i class="fas fa-user-cog w-5"></i>
                            <span>ข้อมูลส่วนตัว</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= baseUrl() ?>/logout.php" class="sidebar-link flex items-center gap-3 px-4 py-3 text-red-400 rounded-lg hover:bg-red-500/10">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span>ออกจากระบบ</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        <?php endif; ?>
        
        <!-- Main Content -->
        <main class="<?= $currentUser ? 'ml-64' : '' ?> flex-1 min-h-screen">
            <?php if ($flash): ?>
            <div id="flash-message" class="fixed top-4 right-4 z-50 max-w-md">
                <div class="<?= $flash['type'] === 'success' ? 'bg-green-500' : ($flash['type'] === 'error' ? 'bg-red-500' : 'bg-blue-500') ?> text-white px-6 py-4 rounded-lg shadow-lg flex items-center gap-3">
                    <i class="fas <?= $flash['type'] === 'success' ? 'fa-check-circle' : ($flash['type'] === 'error' ? 'fa-times-circle' : 'fa-info-circle') ?>"></i>
                    <p><?= e($flash['message']) ?></p>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-auto">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <script>
                setTimeout(() => {
                    const flash = document.getElementById('flash-message');
                    if (flash) flash.remove();
                }, 5000);
            </script>
            <?php endif; ?>
