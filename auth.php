<?php
// +-----------------------------------------------------------------------+
// | Piwigo-Privacy - keep your piwigo content private                     |
// +-----------------------------------------------------------------------+
// | Copyright(C) 2015 Yonijah                                             |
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
ini_set('log_errors', 1);
define('PHPWG_ROOT_PATH','./');
session_cache_limiter('public');
include_once(PHPWG_ROOT_PATH.'include/common.inc.php');

// Check Access and exit when user status is not ok
check_status(ACCESS_GUEST);

function do_error( $code, $str ) {
  error_log($code . ' '.  $str . ' ' . filter_input(INPUT_SERVER, 'REMOTE_ADDR'));
  set_status_header( $code );
  echo $str ;
  exit();
}

function get_file_from_path($path) {
  // Try to find the start of standard Piwigo content directories
  foreach (['upload/', 'galleries/', '_data/i/'] as $dir) {
    $pos = strpos($path, $dir);
    if ($pos !== false) {
      return substr($path, $pos);
    }
  }
  return null;
}

$path = filter_input(INPUT_SERVER, 'REQUEST_URI', FILTER_SANITIZE_URL);
$req_path = get_file_from_path($path);

if (!$req_path) {
  do_error(400, 'Invalid request - path');
}

$query = 'SELECT * FROM '. IMAGES_TABLE.' WHERE path = \''.
        pwg_db_real_escape_string($req_path).
        '\' LIMIT 1;';

$element_info = pwg_db_fetch_assoc(pwg_query($query));

if (empty($element_info)) {
  // If not found by exact path, try searching for the filename part (for derivatives)
  $filename = basename($req_path);
  // Remove derivative postfix if present (e.g., -th.jpg, -me.jpg)
  $basename = preg_replace('/-([a-z0-9_]+)\.[a-z0-9]+$/i', '', $filename);
  
  $query = 'SELECT * FROM '. IMAGES_TABLE.' WHERE path LIKE \'%'.
          pwg_db_real_escape_string($basename).
          '%\' LIMIT 1;';
  $element_info = pwg_db_fetch_assoc(pwg_query($query));
}

if ( empty($element_info) ) { 
  do_error(401, 'Access denied');
}

// $filter['visible_categories'] and $filter['visible_images']
// are not used because it's not necessary (filter <> restriction)
$query='
SELECT id
  FROM '.CATEGORIES_TABLE.'
    INNER JOIN '.IMAGE_CATEGORY_TABLE.' ON category_id = id
  WHERE image_id = '.$element_info['id'].'
'.get_sql_condition_FandF(
  array(
      'forbidden_categories' => 'category_id',
      'forbidden_images' => 'image_id',
    ),
  '    AND'
  ).'
  LIMIT 1
;';
if ( pwg_db_num_rows(pwg_query($query))<1 ) {
  do_error(401, 'Access denied');
}

include_once(PHPWG_ROOT_PATH.'include/functions_picture.inc.php');

if ( !$user['enabled_high'] &&  strpos($element_info['path'], $path) !== false) {
   do_error(401, 'Access denied');
}

echo 'OK';
