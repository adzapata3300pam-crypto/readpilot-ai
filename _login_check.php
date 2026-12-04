<?php
require_once __DIR__ . '/config.php';
$pdo = db();
foreach (['teacher@readpilot.local', 'admin@readpilot.local'] as $email) {
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $hash = $stmt->fetchColumn();
    $ok = $hash !== false && password_verify('ReadPilot2026!', $hash);
    echo $email . ' => ' . ($ok ? 'VALID' : 'INVALID') . PHP_EOL;
}
