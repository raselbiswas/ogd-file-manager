<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Scanner_Admin
{
    private static $notice = '';
    private static $notice_class = 'success';

    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'register_page'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_init', array(__CLASS__, 'handle_delete'));
        add_action('admin_init', array(__CLASS__, 'handle_save'));
    }

    public static function register_page()
    {
        add_management_page(
            __('OGD File Manager', 'ogd-scanner'),
            __('OGD File Manager', 'ogd-scanner'),
            'manage_options',
            'ogd-scanner',
            array(__CLASS__, 'render_page')
        );
    }

    public static function enqueue_assets($hook)
    {
        if ($hook !== 'tools_page_ogd-scanner') {
            return;
        }
        wp_enqueue_style('ogd-scanner-admin', OGD_SCANNER_URL . 'assets/css/admin.css', array(), OGD_SCANNER_VERSION);
        wp_enqueue_script('ogd-scanner-admin', OGD_SCANNER_URL . 'assets/js/admin.js', array(), OGD_SCANNER_VERSION, true);
    }

    public static function handle_delete()
    {
        if (!isset($_POST['ogd_scanner_delete'])) {
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to delete files.', 'ogd-scanner'));
        }
        check_admin_referer('ogd_scanner_delete');
        $rel = isset($_POST['ogd_scanner_path']) ? wp_unslash($_POST['ogd_scanner_path']) : '';
        $target = self::resolve_path($rel);
        if ($target === false) {
            self::set_notice(__('That file or folder could not be found inside wp-content.', 'ogd-scanner'), 'error');
            return;
        }
        if ($target === self::content_root()) {
            self::set_notice(__('The wp-content folder itself cannot be deleted.', 'ogd-scanner'), 'error');
            return;
        }
        if (is_file($target)) {
            if (@unlink($target)) {
                self::set_notice(sprintf(__('Deleted file: %s', 'ogd-scanner'), basename($target)), 'success');
            } else {
                self::set_notice(__('The file could not be deleted. Check file permissions.', 'ogd-scanner'), 'error');
            }
            return;
        }
        if (is_dir($target)) {
            $items = scandir($target);
            if ($items === false) {
                self::set_notice(__('The folder could not be read.', 'ogd-scanner'), 'error');
                return;
            }
            if (count($items) > 2) {
                self::set_notice(__('Only empty folders can be deleted.', 'ogd-scanner'), 'error');
                return;
            }
            if (@rmdir($target)) {
                self::set_notice(sprintf(__('Deleted empty folder: %s', 'ogd-scanner'), basename($target)), 'success');
            } else {
                self::set_notice(__('The folder could not be deleted. Check file permissions.', 'ogd-scanner'), 'error');
            }
            return;
        }
        self::set_notice(__('That file or folder could not be found inside wp-content.', 'ogd-scanner'), 'error');
    }

    public static function handle_save()
    {
        if (!isset($_POST['ogd_scanner_save'])) {
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to edit files.', 'ogd-scanner'));
        }
        check_admin_referer('ogd_scanner_save');
        $rel = isset($_POST['ogd_scanner_path']) ? wp_unslash($_POST['ogd_scanner_path']) : '';
        $target = self::resolve_path($rel);
        if ($target === false || !is_file($target)) {
            self::set_notice(__('That file could not be found inside wp-content.', 'ogd-scanner'), 'error');
            return;
        }
        if (!self::is_editable_extension($target)) {
            self::set_notice(__('Only text files can be edited.', 'ogd-scanner'), 'error');
            return;
        }
        $content = isset($_POST['ogd_scanner_content']) ? wp_unslash($_POST['ogd_scanner_content']) : '';
        $content = str_replace(array("\r\n", "\r"), "\n", $content);
        if (@file_put_contents($target, $content) === false) {
            self::set_notice(__('The file could not be saved. Check file permissions.', 'ogd-scanner'), 'error');
            return;
        }
        self::set_notice(sprintf(__('Saved file: %s', 'ogd-scanner'), basename($target)), 'success');
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'ogd-scanner'));
        }
        $edit_rel = isset($_GET['edit']) ? wp_unslash($_GET['edit']) : '';
        if ($edit_rel !== '' && self::render_editor($edit_rel)) {
            return;
        }
        if (isset($_POST['ogd_scanner_save'])) {
            $save_rel = isset($_POST['ogd_scanner_path']) ? wp_unslash($_POST['ogd_scanner_path']) : '';
            if ($save_rel !== '') {
                $posted = null;
                if (self::$notice_class === 'error' && isset($_POST['ogd_scanner_content'])) {
                    $posted = wp_unslash($_POST['ogd_scanner_content']);
                }
                if (self::render_editor($save_rel, $posted)) {
                    return;
                }
            }
        }
        $rel = isset($_GET['dir']) ? wp_unslash($_GET['dir']) : '';
        if ($rel === '' && isset($_POST['dir'])) {
            $rel = wp_unslash($_POST['dir']);
        }
        $search = isset($_GET['s']) ? wp_unslash($_GET['s']) : '';
        $current = self::resolve_path($rel);
        if ($current === false) {
            self::set_notice(__('That folder is outside wp-content or does not exist. Showing wp-content.', 'ogd-scanner'), 'error');
            $current = self::content_root();
            $rel = '';
        }
        $entries = self::list_entries($current, $search);
        $totals = self::folder_totals($current);
        $page_url = admin_url('tools.php?page=ogd-scanner');
        ?>
        <div class="wrap ogd-scanner-wrap">
            <h1><?php echo esc_html__('OGD File Manager', 'ogd-scanner'); ?></h1>
            <?php if (self::$notice !== '') : ?>
                <div class="notice notice-<?php echo esc_attr(self::$notice_class); ?> is-dismissible"><p><?php echo esc_html(self::$notice); ?></p></div>
            <?php endif; ?>
            <p class="ogd-scanner-path">
                <?php echo esc_html__('Current folder:', 'ogd-scanner'); ?>
                <code>wp-content<?php echo $rel !== '' ? '/' . esc_html($rel) : ''; ?></code>
            </p>
            <p class="ogd-scanner-breadcrumbs"><?php echo self::breadcrumbs($rel); ?></p>
            <form method="get" action="<?php echo esc_url(admin_url('tools.php')); ?>" class="ogd-scanner-search">
                <input type="hidden" name="page" value="ogd-scanner">
                <input type="hidden" name="dir" value="<?php echo esc_attr($rel); ?>">
                <label for="ogd-scanner-search"><?php echo esc_html__('Search in this folder:', 'ogd-scanner'); ?></label>
                <input type="search" id="ogd-scanner-search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr__('Filename', 'ogd-scanner'); ?>">
                <input type="submit" class="button" value="<?php echo esc_attr__('Search', 'ogd-scanner'); ?>">
                <?php if ($search !== '') : ?>
                    <a class="button" href="<?php echo esc_url(add_query_arg(array('page' => 'ogd-scanner', 'dir' => $rel), admin_url('tools.php'))); ?>"><?php echo esc_html__('Clear', 'ogd-scanner'); ?></a>
                <?php endif; ?>
            </form>
            <p class="ogd-scanner-totals">
                <?php
                echo esc_html(sprintf(
                    _n('%d folder', '%d folders', $totals['folders'], 'ogd-scanner'),
                    $totals['folders']
                ));
                echo ' &middot; ';
                echo esc_html(sprintf(
                    _n('%d file', '%d files', $totals['files'], 'ogd-scanner'),
                    $totals['files']
                ));
                echo ' &middot; ';
                echo esc_html(sprintf(
                    __('Total size in this folder: %s', 'ogd-scanner'),
                    size_format($totals['size'])
                ));
                ?>
            </p>
            <?php if (empty($entries)) : ?>
                <p><?php echo esc_html__('No files or folders found here.', 'ogd-scanner'); ?></p>
            <?php else : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Name', 'ogd-scanner'); ?></th>
                            <th><?php echo esc_html__('Type', 'ogd-scanner'); ?></th>
                            <th><?php echo esc_html__('Size', 'ogd-scanner'); ?></th>
                            <th><?php echo esc_html__('Last modified', 'ogd-scanner'); ?></th>
                            <th><?php echo esc_html__('Actions', 'ogd-scanner'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry) : ?>
                            <tr>
                                <td>
                                    <?php if ($entry['is_dir']) : ?>
                                        <a href="<?php echo esc_url(add_query_arg(array('page' => 'ogd-scanner', 'dir' => $entry['rel']), admin_url('tools.php'))); ?>"><?php echo esc_html($entry['name']); ?>/</a>
                                    <?php else : ?>
                                        <?php echo esc_html($entry['name']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($entry['type']); ?></td>
                                <td><?php echo $entry['is_dir'] ? '&mdash;' : esc_html(size_format($entry['size'])); ?></td>
                                <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $entry['modified'])); ?></td>
                                <td>
                                    <?php if ($entry['is_dir'] && !$entry['is_empty']) : ?>
                                        <span class="ogd-scanner-disabled"><?php echo esc_html__('Not empty', 'ogd-scanner'); ?></span>
                                    <?php elseif ($entry['is_dir']) : ?>
                                        <form method="post" action="<?php echo esc_url($page_url); ?>" class="ogd-scanner-delete" data-confirm="<?php echo esc_attr(sprintf(__('Delete %s? This cannot be undone.', 'ogd-scanner'), $entry['name'])); ?>">
                                            <?php wp_nonce_field('ogd_scanner_delete'); ?>
                                            <input type="hidden" name="ogd_scanner_delete" value="1">
                                            <input type="hidden" name="ogd_scanner_path" value="<?php echo esc_attr($entry['rel']); ?>">
                                            <input type="hidden" name="dir" value="<?php echo esc_attr($rel); ?>">
                                            <input type="submit" class="button button-link-delete" value="<?php echo esc_attr__('Delete', 'ogd-scanner'); ?>">
                                        </form>
                                    <?php else : ?>
                                        <span class="ogd-scanner-actions">
                                            <?php if ($entry['is_editable']) : ?>
                                                <a class="button" href="<?php echo esc_url(add_query_arg(array('page' => 'ogd-scanner', 'dir' => $rel, 'edit' => $entry['rel']), admin_url('tools.php'))); ?>"><?php echo esc_html__('Edit', 'ogd-scanner'); ?></a>
                                            <?php endif; ?>
                                            <form method="post" action="<?php echo esc_url($page_url); ?>" class="ogd-scanner-delete" data-confirm="<?php echo esc_attr(sprintf(__('Delete %s? This cannot be undone.', 'ogd-scanner'), $entry['name'])); ?>">
                                                <?php wp_nonce_field('ogd_scanner_delete'); ?>
                                                <input type="hidden" name="ogd_scanner_delete" value="1">
                                                <input type="hidden" name="ogd_scanner_path" value="<?php echo esc_attr($entry['rel']); ?>">
                                                <input type="hidden" name="dir" value="<?php echo esc_attr($rel); ?>">
                                                <input type="submit" class="button button-link-delete" value="<?php echo esc_attr__('Delete', 'ogd-scanner'); ?>">
                                            </form>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p class="description"><?php echo esc_html__('OGD File Manager only works inside the wp-content folder. Files are deleted permanently. Only empty folders can be deleted. Text files can be edited from the listing.', 'ogd-scanner'); ?></p>
        </div>
        <?php
    }

    private static function render_editor($edit_rel, $posted_content = null)
    {
        $target = self::resolve_path($edit_rel);
        if ($target === false || !is_file($target)) {
            self::set_notice(__('That file could not be found inside wp-content.', 'ogd-scanner'), 'error');
            return false;
        }
        if (!self::is_editable_extension($target)) {
            self::set_notice(__('Only text files can be edited.', 'ogd-scanner'), 'error');
            return false;
        }
        if ($posted_content !== null) {
            $contents = $posted_content;
        } else {
            $contents = file_get_contents($target);
            if ($contents === false) {
                self::set_notice(__('The file could not be read.', 'ogd-scanner'), 'error');
                return false;
            }
        }
        $parent = dirname($edit_rel);
        if ($parent === '.') {
            $parent = '';
        }
        $page_url = admin_url('tools.php?page=ogd-scanner');
        $back_url = add_query_arg(array('page' => 'ogd-scanner', 'dir' => $parent), admin_url('tools.php'));
        ?>
        <div class="wrap ogd-scanner-wrap ogd-scanner-editor">
            <h1><?php echo esc_html__('Edit file', 'ogd-scanner'); ?></h1>
            <?php if (self::$notice !== '') : ?>
                <div class="notice notice-<?php echo esc_attr(self::$notice_class); ?> is-dismissible"><p><?php echo esc_html(self::$notice); ?></p></div>
            <?php endif; ?>
            <div class="notice notice-warning"><p><?php echo esc_html__('Editing a PHP file can break your site if you make a mistake. Back up the file before saving.', 'ogd-scanner'); ?></p></div>
            <p class="ogd-scanner-path">
                <?php echo esc_html__('File:', 'ogd-scanner'); ?>
                <code>wp-content/<?php echo esc_html($edit_rel); ?></code>
            </p>
            <form method="post" action="<?php echo esc_url($page_url); ?>" class="ogd-scanner-save" data-confirm="<?php echo esc_attr(__('Save the changes to this file?', 'ogd-scanner')); ?>">
                <?php wp_nonce_field('ogd_scanner_save'); ?>
                <input type="hidden" name="ogd_scanner_save" value="1">
                <input type="hidden" name="ogd_scanner_path" value="<?php echo esc_attr($edit_rel); ?>">
                <input type="hidden" name="dir" value="<?php echo esc_attr($parent); ?>">
                <textarea name="ogd_scanner_content" spellcheck="false"><?php echo esc_textarea($contents); ?></textarea>
                <p class="ogd-scanner-editor-actions">
                    <input type="submit" class="button button-primary" value="<?php echo esc_attr__('Save', 'ogd-scanner'); ?>">
                    <a class="button" href="<?php echo esc_url($back_url); ?>"><?php echo esc_html__('Back', 'ogd-scanner'); ?></a>
                </p>
            </form>
        </div>
        <?php
        return true;
    }

    private static function editable_extensions()
    {
        return array('php', 'css', 'js', 'json', 'txt', 'html', 'htm', 'xml', 'md', 'svg', 'csv', 'log');
    }

    private static function is_editable_extension($path)
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, self::editable_extensions(), true);
    }

    private static function set_notice($message, $class)
    {
        self::$notice = $message;
        self::$notice_class = $class;
    }

    private static function content_root()
    {
        $root = realpath(WP_CONTENT_DIR);
        return $root === false ? WP_CONTENT_DIR : $root;
    }

    private static function resolve_path($rel)
    {
        $rel = str_replace('\\', '/', (string) $rel);
        $rel = trim($rel, '/');
        if (strpos($rel, "\0") !== false) {
            return false;
        }
        $root = self::content_root();
        if ($rel === '') {
            return $root;
        }
        $target = realpath($root . '/' . $rel);
        if ($target === false) {
            return false;
        }
        if ($target !== $root && strpos($target, $root . '/') !== 0) {
            return false;
        }
        return $target;
    }

    private static function list_entries($dir, $search)
    {
        $items = scandir($dir);
        if ($items === false) {
            return array();
        }
        $root = self::content_root();
        $folders = array();
        $files = array();
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            if ($search !== '' && stripos($item, $search) === false) {
                continue;
            }
            $path = $dir . '/' . $item;
            $rel = ltrim(str_replace($root, '', $path), '/');
            $entry = array(
                'name' => $item,
                'rel' => $rel,
                'is_dir' => is_dir($path),
                'is_empty' => false,
                'is_editable' => false,
                'type' => '',
                'size' => 0,
                'modified' => filemtime($path),
            );
            if (is_dir($path)) {
                $entry['type'] = __('Folder', 'ogd-scanner');
                $children = scandir($path);
                $entry['is_empty'] = ($children !== false && count($children) <= 2);
                $folders[] = $entry;
            } else {
                $ext = pathinfo($item, PATHINFO_EXTENSION);
                $entry['type'] = $ext !== '' ? strtoupper($ext) : __('File', 'ogd-scanner');
                $entry['size'] = filesize($path);
                $entry['is_editable'] = self::is_editable_extension($item);
                $files[] = $entry;
            }
        }
        $sorter = function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        };
        usort($folders, $sorter);
        usort($files, $sorter);
        return array_merge($folders, $files);
    }

    private static function folder_totals($dir)
    {
        $items = scandir($dir);
        $totals = array('folders' => 0, 'files' => 0, 'size' => 0);
        if ($items === false) {
            return $totals;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $totals['folders']++;
            } elseif (is_file($path)) {
                $totals['files']++;
                $totals['size'] += filesize($path);
            }
        }
        return $totals;
    }

    private static function breadcrumbs($rel)
    {
        $parts = $rel !== '' ? explode('/', $rel) : array();
        $links = array();
        $links[] = '<a href="' . esc_url(add_query_arg(array('page' => 'ogd-scanner'), admin_url('tools.php'))) . '">wp-content</a>';
        $accumulated = '';
        foreach ($parts as $part) {
            $accumulated = $accumulated === '' ? $part : $accumulated . '/' . $part;
            $links[] = '<a href="' . esc_url(add_query_arg(array('page' => 'ogd-scanner', 'dir' => $accumulated), admin_url('tools.php'))) . '">' . esc_html($part) . '</a>';
        }
        return implode(' &raquo; ', $links);
    }
}
