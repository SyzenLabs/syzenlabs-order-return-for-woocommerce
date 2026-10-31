<?php
$mode=getenv('SYZERMA_HTTP_MODE') ?: 'legacy';
if (!in_array($mode,array('legacy','hpos','minimum','zip'),true)) { http_response_code(500); exit; }
$root = realpath(getenv('HOME') . '/.cache/syzerma-order-return-tests/' . ($mode==='legacy' ? 'wordpress' : 'wordpress-'.$mode));
if (realpath($_SERVER['DOCUMENT_ROOT']) !== $root) { http_response_code(500); exit; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_file($root . $path) || is_dir($root . $path)) { return false; }
require $root . '/index.php';
