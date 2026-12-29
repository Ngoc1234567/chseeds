<?php
if (!defined('ABSPATH')) { exit; }
foreach (['setup', 'enqueue', 'helpers'] as $module) { require_once get_template_directory() . '/inc/' . $module . '.php'; }
