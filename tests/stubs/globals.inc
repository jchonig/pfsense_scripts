<?php
/* Test stubs for the pfSense functions notices.inc depends on. */

define('LOG_PREFIX_NOTICE', 'notice');

$test_config = [];
$test_log = [];

function g_get($key, $default = null) {
	return ($key == 'tmp_path') ? sys_get_temp_dir() : $default;
}

function config_get_path($path, $default = null) {
	global $test_config;
	$node = $test_config;
	foreach (explode('/', $path) as $key) {
		if (!is_array($node) || !array_key_exists($key, $node)) {
			return $default;
		}
		$node = $node[$key];
	}
	return $node;
}

function config_path_enabled($path, $key = 'enable') {
	return !empty(config_get_path("{$path}/{$key}"));
}

function config_del_path($path) {
}

function logger($level, $msg, $prefix = '') {
	global $test_log;
	$test_log[] = $msg;
}

function set_curlproxy($conn) {
}

if (!function_exists('gettext')) {
	function gettext($s) {
		return $s;
	}
}

function is_platform_booting() {
	return false;
}
