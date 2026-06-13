<?php
require __DIR__ . '/../../includes/init.php';
startSession();
unset($_SESSION['applied_coupon']);
echo json_encode(['success' => true]);
