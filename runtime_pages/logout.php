<?php
include __DIR__ . '/../bootstrap.php';

if (isset($_SESSION['user_id'])) {
    $AuditLogRepo->log((int)$_SESSION['user_id'], 'logout', 'session', null, 'User logout');
}

session_destroy();
header('Location: index.php');
exit;
