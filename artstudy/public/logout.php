<?php
require __DIR__ . '/../includes/bootstrap.php';
logout_user();
flash('info', 'Вы вышли из системы.');
redirect('index.php');
