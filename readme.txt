=== OGD File Manager ===
Contributors: ogrodutit
Tags: file manager, wp-content, file browser, delete files
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Browse and manage files inside wp-content — scan folders, search by filename, edit text files, and delete single files or empty folders.

== Description ==

OGD File Manager adds a simple file browser under **Tools → OGD File Manager** for site administrators. Open any folder inside wp-content, see every file and folder with its size and last-modified date, search by filename, edit text files, and delete single files or empty folders when they are no longer needed.

* Browse wp-content with folder navigation and breadcrumbs
* File and folder totals with the total size of the folder you are viewing
* Search by filename inside the folder you are viewing
* Edit text files (PHP, CSS, JavaScript, JSON, HTML, XML, Markdown and other text files) with a built-in editor and a save confirmation
* Delete single files and empty folders, with a confirmation dialog
* Every path is checked to stay inside wp-content — nothing outside can be listed, edited or deleted
* Only administrators (manage_options) can open the page, edit or delete anything

Deleted files cannot be restored. Editing a PHP file can break your site if you make a mistake — back up the file before saving. OGD File Manager never deletes a folder that still has files in it.

== Installation ==

1. Upload the `ogd-scanner` folder to the `/wp-content/plugins/` directory, or install it from the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to **Tools → OGD File Manager** to browse wp-content.

== Frequently Asked Questions ==

= Can I delete a folder that has files in it? =

No. Only empty folders can be deleted. Empty the folder first, then delete it.

= Which files can be edited? =

Only text files: PHP, CSS, JavaScript, JSON, TXT, HTML, XML, Markdown, SVG, CSV and log files. Images and other binary files have no Edit button and cannot be saved.

= Can OGD File Manager reach files outside wp-content? =

No. Every path is resolved and checked to stay inside the wp-content folder. Paths that try to go outside are blocked.

= Who can use OGD File Manager? =

Only users with the manage_options capability — normally administrators.

== Screenshots ==

1. The wp-content listing with folders, files, sizes and totals.
2. A subfolder view with breadcrumbs and search.
3. The delete confirmation and the result notice.
4. The file editor with the backup warning and save confirmation.

== Changelog ==

= 1.1.3 =
* Renamed: the plugin is now called OGD File Manager (menu, page heading and readme). No functional change.

= 1.1.2 =
* Added: copyright line in the plugin header.

= 1.1.1 =
* Save and delete messages now show as proper green success notices, and after saving a file you stay in the editor with the message shown there instead of being sent back to the folder listing. If a save fails, the error shows in the editor and your typed changes are kept.

= 1.1.0 =
* Added a file editor: edit text files from the listing, with a backup warning, save confirmation and a success notice.
* Binary files (images and other non-text files) have no Edit button and cannot be edited.

= 1.0.0 =
* Initial release.
