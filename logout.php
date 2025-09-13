<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/session.php';
start_session(); session_unset(); session_destroy(); header('Location: '.BASE_URL.'/');
