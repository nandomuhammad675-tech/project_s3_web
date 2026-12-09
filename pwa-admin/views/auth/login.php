<?php
/**
 * SI-KESA PWA Admin | Redirect ke halaman login terpadu di PWA Guru
 */
// Hitung base path proyek relatif terhadap DOCUMENT_ROOT (fallback ke /si-kesa)
$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$projDir = rtrim(str_replace('\\', '/', dirname(__DIR__, 3)), '/'); // naik 3 tingkat dari views/auth -> /project_s3_web
$webBase = ($docRoot !== '' && strpos($projDir, $docRoot) === 0)
    ? substr($projDir, strlen($docRoot))
    : '/si-kesa';

// Alihkan sementara (HTTP 302) ke form login terpadu dengan parameter role=admin
$target = rtrim($webBase, '/') . '/pwa-guru/index.php?hal=login&role=admin';
header('Location: ' . $target, true, 302);
exit;