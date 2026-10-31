<?php
require dirname(__DIR__).'/tests/bootstrap.php';
if (DB_NAME!=='syzerma_test_legacy') { exit(1); }
global $wpdb;
$ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='syzerma_return' AND post_excerpt=%s",'syzerma_performance_fixture'));
foreach($ids as $id){$wpdb->delete($wpdb->prefix.'syzerma_items',array('return_id'=>(int)$id));wp_delete_post((int)$id,true);}
echo 'Removed '.count($ids).' isolated benchmark snapshots only.'.PHP_EOL;
