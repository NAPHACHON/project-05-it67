<?php
/**
 * Teacher - Dashboard
 */

$pageTitle = 'แดชบอร์ดอาจารย์';
require_once '../includes/header.php';
requireRole('teacher');

header('Location: ' . baseUrl() . '/index.php');
exit;
