<?php
$root = dirname(__DIR__);
$paths = array_merge(glob($root . '/*.php'), array($root . '/src', $root . '/templates'));
foreach ($paths as $path) {
 $files = is_dir($path) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) : array($path);
 foreach ($files as $file) {
  if ('php' !== pathinfo((string) $file, PATHINFO_EXTENSION)) { continue; }
  exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg((string) $file) . ' 2>&1', $out, $code);
  if ($code) { echo implode("\n", $out); exit($code); }
 }
}
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/vendor/bin/phpcs') . ' --standard=phpcs.xml.dist', $code);
exit($code);
