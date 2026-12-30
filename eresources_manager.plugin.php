<?php
/**
 * Plugin Name: eResources Manager
 * Plugin URI: https://github.com/bintangshada/slims-eresources-manager
 * Description: Dynamic eResources section manager for SLiMS Poltek theme. Upload custom logos/images, edit titles, descriptions, links, order, and section settings with responsive OPAC rendering.
 * Version: 1.0.0
 * Author: Bintang Shada Kawibya Putra
 * Author URI: https://shada.my.id
 */

use SLiMS\Plugins;

require_once __DIR__ . '/helper.php';

$plugin = Plugins::getInstance();

// Register Admin -> System -> eResources Manager
$plugin->registerMenu('system', __('eResources Manager'), __DIR__ . '/index.php');
