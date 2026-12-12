<?php
/*
Plugin Name: OGD File Manager
Plugin URI: https://ogrodutit.com/wp-plugins/ogd-file-manager
Description: Browse and manage files inside wp-content — scan folders, search by filename, edit text files, and delete single files or empty folders.
Version: 1.1.3
Author: Ogrodut IT
Author URI: https://ogrodutit.com
Copyright (c) 2026 Ogrodut IT
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: ogd-scanner
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

define('OGD_SCANNER_VERSION', '1.1.3');
define('OGD_SCANNER_PATH', plugin_dir_path(__FILE__));
define('OGD_SCANNER_URL', plugin_dir_url(__FILE__));

require_once OGD_SCANNER_PATH . 'includes/class-ogd-scanner-admin.php';

add_action('plugins_loaded', 'ogd_scanner_bootstrap');

function ogd_scanner_bootstrap()
{
    OGD_Scanner_Admin::init();
}
