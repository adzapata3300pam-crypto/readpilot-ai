<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
unset($_SESSION['readpilot_student']);
session_regenerate_id(true);
header('Location: student-join.php');
exit;
