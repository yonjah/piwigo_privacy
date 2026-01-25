<?php
// +-----------------------------------------------------------------------+
// | Piwigo-Privacy - keep your piwigo content private                     |
// +-----------------------------------------------------------------------+
// | Copyright(C) 2017 Yoni jah                                             |
// | Based on action.php file from Piwigo gallery                          |
// +-----------------------------------------------------------------------+
// | This program is free software; you can redistribute it and/or modify  |
// | it under the terms of the GNU General Public License as published by  |
// | the Free Software Foundation                                          |
// |                                                                       |
// | This program is distributed in the hope that it will be useful, but   |
// | WITHOUT ANY WARRANTY; without even the implied warranty of            |
// | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU      |
// | General Public License for more details.                              |
// |                                                                       |
// | You should have received a copy of the GNU General Public License     |
// | along with this program; if not, write to the Free Software           |
// | Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA 02111-1307, |
// | USA.                                                                  |
// +-----------------------------------------------------------------------+

defined('PHPWG_ROOT_PATH') or define('PHPWG_ROOT_PATH','../../');
session_cache_limiter('public');
include_once(PHPWG_ROOT_PATH.'include/common.inc.php');
include_once(PHPWG_ROOT_PATH . 'admin/include/image.class.php');
include_once('./helper_funcs.inc.php');

defined('PWG_DERIVATIVE_DIR') or define('PWG_DERIVATIVE_DIR', $conf['data_location'].'i/');

global $conf;

if (isset($conf['piwigo_privacy_redirect_header'])) {
	$full_path = filter_input(INPUT_SERVER, 'REQUEST_URI', FILTER_SANITIZE_URL);
	if (!$full_path) {
		pwg_privacy_reject_access('Could not get url path');
	}

	$root_url = parse_url(get_absolute_root_url(), PHP_URL_PATH);
	$root_url = rtrim($root_url, '/') . '/';

	if (strpos($full_path, $root_url) === 0) {
		$full_path = substr($full_path, strlen($root_url));
	}

	$full_path = ltrim($full_path, '/');
	if (preg_match('/^(\d+)\/(.*)$/', $full_path, $matches)) {
		$img_id = $matches[1];
		$req_path = $matches[2];
	} else {
		$img_id = null;
		$req_path = $full_path;
	}
	$req_path = urldecode($req_path);
} else {
	$img_id = filter_input(INPUT_GET, 'img_id', FILTER_VALIDATE_INT);
	$req_path = filter_input(INPUT_GET, 'file', FILTER_UNSAFE_RAW);
}

if ($req_path && strpos($req_path, 'i.php?') === 0) {
	$req_path = rtrim(PWG_DERIVATIVE_DIR, '/') . '/' . ltrim(substr($req_path, 6), '/');
}

if (!$img_id && $req_path) {
	$img_id = pwg_privacy_find_id_by_path($req_path);
}

//reject access if no id or path
if ( !$img_id || !$req_path ) {
	pwg_privacy_reject_access("Could not find image id (".($img_id?:'null').") for path ($req_path)");
}

$allow_whitespaces = isset($conf['piwigo_privacy_allow_whitespaces']) && $conf['piwigo_privacy_allow_whitespaces'] === true;
$allow_special_chars = isset($conf['piwigo_privacy_allow_special_chars']) && $conf['piwigo_privacy_allow_special_chars'] === true;

$req_path = pwg_privacy_sanitize_path($req_path, $allow_whitespaces, $allow_special_chars);
if (!$req_path) {
	pwg_privacy_reject_access('Could not sanitize path');
}

$path = pwg_privacy_verify_access($img_id, $req_path);

if (!$path) {
	pwg_privacy_reject_access('Access was rejected');
}

pwg_privacy_serve_file($path);
