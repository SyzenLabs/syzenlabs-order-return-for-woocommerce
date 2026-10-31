<?php
$mode = getenv('SYZERMA_TEST_MODE') ?: 'legacy';
if (!in_array($mode, array('legacy', 'hpos', 'minimum', 'zip'), true)) { throw new RuntimeException('Invalid test storage mode'); }
$cache = getenv('HOME') . '/.cache/syzerma-order-return-tests';
$config = $cache . '/config-' . $mode . '.php';
$raw = file_get_contents($config);
if (false === strpos($raw, "'syzerma_test_" . $mode . "'")) { throw new RuntimeException('Disposable DB guard rejected configuration'); }
$test_root = $cache . ($mode==='legacy' ? '/wordpress' : '/wordpress-' . $mode);
$_SERVER['DOCUMENT_ROOT'] = $test_root;
define('WP_USE_THEMES', false);
require $config;
if (DB_NAME !== 'syzerma_test_' . $mode || realpath(ABSPATH) !== realpath($test_root)) { throw new RuntimeException('Unsafe test environment'); }
require dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists(dirname(__DIR__) . '/syzenlabs-order-return-for-woocommerce.php')) {
 require_once dirname(__DIR__) . '/syzenlabs-order-return-for-woocommerce.php';
}
if (class_exists('Syzerma\\Plugin')) { \Syzerma\Plugin::instance()->boot(); \Syzerma\Plugin::instance()->init(); }
require __DIR__ . '/Fixtures/TestCase.php';
// Tests never send real mail or run asynchronous external services.
add_filter('pre_wp_mail', '__return_true');

foreach (WC()->mailer()->get_emails() as $mail) {
 if (0 !== strpos($mail->id, 'syzerma_')) { add_filter('woocommerce_email_enabled_' . $mail->id, '__return_false'); }
}

add_filter('action_scheduler_allow_async_request_runner', '__return_false');
