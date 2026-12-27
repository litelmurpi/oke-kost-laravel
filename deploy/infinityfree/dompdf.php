<?php

$config = require base_path('vendor/barryvdh/laravel-dompdf/config/dompdf.php');
$config['public_path'] = public_path();
$config['options']['chroot'] = [base_path(), public_path('images')];

return $config;
