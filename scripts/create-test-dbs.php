<?php
// Read connection constants only. Do not bootstrap the source site's WordPress.
$source = dirname(__DIR__, 4) . '/wp-config.php';
$text = file_get_contents($source);
$values = array();
foreach (array('DB_USER', 'DB_PASSWORD', 'DB_HOST') as $key) {
 preg_match('/define\(\s*[\'"]' . $key . '[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', $text, $matches);
 $values[$key] = $matches[1];
}
$parts = explode(':', $values['DB_HOST'], 2);
$host = $parts[0]; $socket = isset($parts[1]) && '/' === substr($parts[1], 0, 1) ? $parts[1] : null;
$socket = realpath(getenv('MYSQL_HOME') . '/../../mysql/mysqld.sock');
if (!$socket || !is_readable($socket)) { throw new RuntimeException('Current Local site socket unavailable'); }
$db = new mysqli($host, $values['DB_USER'], $values['DB_PASSWORD'], '', $socket ? 0 : (isset($parts[1]) ? (int) $parts[1] : 0), $socket);
foreach (array('syzerma_test_legacy', 'syzerma_test_hpos', 'syzerma_test_minimum', 'syzerma_test_zip') as $name) {
 if (0 !== strpos($name, 'syzerma_test_')) { exit(1); }
 $db->query('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4');
 echo "Disposable database ready: $name\n";
}
