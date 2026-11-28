<?php
// helper for build-pages.php: renders one admin page (demo mode) to stdout
define('JV_DEMO', 1);
$_GET = json_decode($argv[1] ?? '{}', true) ?: [];
$_SERVER['SCRIPT_NAME'] = '/__JVB__/admin/index.php'; $_SERVER['HTTP_HOST'] = 'abid2929.github.io'; $_SERVER['HTTPS'] = 'on'; $_SERVER['REQUEST_METHOD'] = 'GET';
include dirname(__DIR__) . '/admin/index.php';
