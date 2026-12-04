<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error('Method tidak diizinkan', 405);
json_ok(auth_user($conn));
