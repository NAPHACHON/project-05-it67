<?php
/**
 * Admin - Dashboard
 */

$pageTitle = 'แดชบอร์ดผู้ดูแลระบบ';
require_once '../includes/header.php';
requireRole('admin');

header('Location: ' . baseUrl() . '/index.php');
exit;
