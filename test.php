<?php
require __DIR__.'/config.php';
require __DIR__.'/includes/track_visitor.php';

var_dump(defined('VISITOR_HASH_KEY') ? VISITOR_HASH_KEY : 'NOT DEFINED');
var_dump($db instanceof mysqli);
var_dump($_SERVER['REMOTE_ADDR'] ?? 'no ip');

trackVisitor($db);
echo "done - check tables";