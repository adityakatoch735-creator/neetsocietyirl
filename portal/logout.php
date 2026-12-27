<?php
require_once __DIR__ . '/../includes/bootstrap.php';
logout_user();
flash('info', 'Signed out. Your progress is saved — come back any time.');
redirect('portal/login.php');
