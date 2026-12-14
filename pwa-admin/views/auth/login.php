<?php
/**
 * SI-KESA PWA Admin | Redirect ke halaman login terpadu di PWA Guru
 */
// Folder induk aplikasi dari URL skrip (/pwa-admin/index.php -> ''; /si-kesa/pwa-admin/index.php -> /si-kesa).
$webBase = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/pwa-admin/index.php'))), '/');

$target = rtrim($webBase, '/') . '/pwa-guru/login?role=admin';
header('Location: ' . $target, true, 302);
exit;