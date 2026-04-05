<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('manager');
include __DIR__ . '/pages/users.php';
