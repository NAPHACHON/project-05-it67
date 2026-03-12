<?php
/**
 * Student - Dashboard
 */

$pageTitle = 'แดชบอร์ดนักศึกษา';
require_once '../includes/header.php';
requireRole('student');

header('Location: ' . baseUrl() . '/index.php');
exit;
