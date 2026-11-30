<?php
/*
 * Tests notify_via_ntfy() from a patched notices.inc against a live ntfy
 * server.
 *
 * Usage: php ntfy_test.php <patched src dir> <ntfy url> <access token>
 * The ntfy server must deny anonymous access; <access token> must be
 * allowed to publish to and read any topic.
 */

[, $src, $server, $token] = $argv;
set_include_path(__DIR__ . '/stubs' . PATH_SEPARATOR . "{$src}/etc/inc");
require_once("notices.inc");

$failures = 0;

function check($name, $ok, $detail = '') {
	global $failures;
	printf("%s - %s%s\n", $ok ? 'ok' : 'not ok', $name,
	    ($ok || $detail === '') ? '' : ": {$detail}");
	if (!$ok) {
		$failures++;
	}
}

function set_ntfy($ntfy) {
	global $test_config;
	$test_config = [
		'system' => ['hostname' => 'fw', 'domain' => 'example.test'],
		'notifications' => ['ntfy' => $ntfy],
	];
}

/* Read back the newest message on a topic. */
function last_message($server, $token, $topic) {
	$conn = curl_init("{$server}/{$topic}/json?poll=1");
	curl_setopt($conn, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}"]);
	curl_setopt($conn, CURLOPT_RETURNTRANSFER, true);
	$lines = array_filter(explode("\n", curl_exec($conn)));
	curl_close($conn);
	return $lines ? json_decode(end($lines), true) : null;
}

/* Disabled and not forced: nothing is sent and nothing is reported. */
set_ntfy(['topic' => 'disabled', 'server' => $server, 'token' => $token]);
check('disabled returns null', notify_via_ntfy('should not arrive') === null);
check('disabled sends nothing',
    last_message($server, $token, 'disabled') === null);

/* Forced without a topic: the test button reports why. */
set_ntfy(['enabled' => true, 'server' => $server]);
$r = notify_via_ntfy('no topic', true);
check('missing topic reports error', is_string($r) && str_contains($r, 'Topic'), var_export($r, true));

/* Enabled with a valid token: delivered with title and priority. */
set_ntfy(['enabled' => true, 'server' => "{$server}/", 'topic' => 'alerts',
    'token' => $token, 'priority' => '4']);
$r = notify_via_ntfy("Gateway WAN is down\nloss 100%");
check('send with token returns null', $r === null, var_export($r, true));
$m = last_message($server, $token, 'alerts');
check('message body delivered', ($m['message'] ?? null) === "Gateway WAN is down\nloss 100%", json_encode($m));
check('title is hostname.domain', ($m['title'] ?? null) === 'fw.example.test', json_encode($m));
check('priority is sent', ($m['priority'] ?? null) === 4, json_encode($m));

/* Default priority is 3, which ntfy omits from the message. */
set_ntfy(['enabled' => true, 'server' => $server, 'topic' => 'defaults',
    'token' => $token]);
check('send with default priority returns null', notify_via_ntfy('hello') === null);
$m = last_message($server, $token, 'defaults');
check('default priority', !isset($m['priority']) || $m['priority'] === 3, json_encode($m));

/* No token on a server that denies anonymous access: error reported and logged. */
set_ntfy(['enabled' => true, 'server' => $server, 'topic' => 'alerts']);
$test_log = [];
$r = notify_via_ntfy('anonymous');
check('unauthorized reports error', is_string($r) && str_contains($r, 'Failed to send ntfy'), var_export($r, true));
check('unauthorized is logged', count($test_log) == 1, json_encode($test_log));

/* Unreachable server: error reported. */
set_ntfy(['enabled' => true, 'server' => 'http://127.0.0.1:9', 'topic' => 'alerts']);
$r = notify_via_ntfy('unreachable');
check('unreachable server reports error', is_string($r) && str_contains($r, 'expected format'), var_export($r, true));

/* notify_all_remote() includes ntfy. */
set_ntfy(['enabled' => true, 'server' => $server, 'topic' => 'all', 'token' => $token]);
$test_config['notifications']['smtp'] = ['disable' => true];
notify_all_remote('via notify_all_remote');
$m = last_message($server, $token, 'all');
check('notify_all_remote sends ntfy', ($m['message'] ?? null) === 'via notify_all_remote', json_encode($m));

exit($failures ? 1 : 0);
