<?php
/** Optional plugin-owned deletion. Data is retained by default. @package Syzerma */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
require_once __DIR__ . '/autoload.php';
\Syzerma\Privacy\Uninstaller::run();
