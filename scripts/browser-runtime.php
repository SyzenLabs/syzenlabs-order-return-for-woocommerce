<?php
/** Guarded WordPress runtime shared by browser-only fixture helpers. */
$browser_mode = getenv('SYZERMA_TEST_MODE') ?: 'legacy';
if (!in_array($browser_mode,array('legacy','zip'),true)) { throw new RuntimeException('Browser fixtures require a disposable legacy or ZIP site'); }
$browser_cache=getenv('HOME').'/.cache/syzerma-order-return-tests';
$browser_root=$browser_cache.('zip'===$browser_mode?'/wordpress-zip':'/wordpress');
$browser_config=$browser_cache.'/config-'.$browser_mode.'.php';
if (false===strpos(file_get_contents($browser_config),"'syzerma_test_".$browser_mode."'")) { throw new RuntimeException('Disposable database configuration required'); }
$_SERVER['DOCUMENT_ROOT']=$browser_root;
define('WP_USE_THEMES',false);
require $browser_config;
if (DB_NAME!=='syzerma_test_'.$browser_mode || realpath(ABSPATH)!==realpath($browser_root)) { throw new RuntimeException('Unsafe browser fixture runtime'); }
if (!class_exists('Syzerma\\Plugin')) { require dirname(__DIR__).'/syzenlabs-order-return-for-woocommerce.php'; Syzerma\Plugin::instance()->boot(); Syzerma\Plugin::instance()->init(); }
add_filter('pre_wp_mail','__return_true');
add_filter('action_scheduler_allow_async_request_runner','__return_false');
