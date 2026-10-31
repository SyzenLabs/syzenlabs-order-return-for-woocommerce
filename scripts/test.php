<?php
$binary = dirname(__DIR__) . '/vendor/bin/phpunit';
$args = array_slice($argv, 1);
if (isset($args[0]) && '--' === $args[0]) { array_shift($args); }
$cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($binary);
foreach ($args as $arg) { $cmd .= ' ' . escapeshellarg($arg); }
passthru($cmd, $exit);
exit($exit);
