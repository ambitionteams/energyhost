<?php
/** cPanel cron, every 5 minutes:  /usr/local/bin/php /home/energyhost/public_html/includes/cron-run.php
 *  (includes/ is blocked from the web by .htaccess, and this file refuses to run outside the command line.) */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$lock = fopen(sys_get_temp_dir() . '/eh-cron.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit;           // never run twice at the same time
require __DIR__ . '/bootstrap.php';
$log = run_automations();
if ($log) echo date('c'), ' ', implode('; ', $log), "\n";