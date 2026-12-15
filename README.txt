=== Admin Plugins Description ===
Contributors: michalrobak
Donate link: https://michalrobak.pl/
Tags: plugin notes, notes, plugins, plugin management, admin
Requires at least: 6.2
Requires PHP: 7.2
Tested up to: 7.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Add custom descriptions to plugins in your admin panel on the plugins page and have more control over your installed plugins.

== Description ==

Admin Plugins Description plugin allows you to add your own description, a note about a specific plugin.

This way you don't have to remember what you used the plugin for or what functionality you use. 
You can make a note of the plugin modification information or any other important information about the selected plugin.

Notes can have multiple lines and are visible to every administrator who can manage plugins.

== Installation ==

Go to `Plugins -> Add New` section from your admin account and search for `Admin Plugins Description`.

You can also install this plugin manually:

1. Download the plugin’s ZIP archive and unzip it.
2. Upload unzipped files to the `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress

== Screenshots ==

1. Admin Plugins Description - plugins list.

== Changelog ==

= 1.1.0 =
* Security: only users who can activate plugins can save and delete notes.
* New: notes can have multiple lines.
* New: cancel button in the note form.
* New: error messages are shown in the note form.
* Fix: notes are assigned to the plugin file, so they no longer disappear when a plugin changes its name. Existing notes are moved automatically on the first visit to the plugins page.
* Fix: notes work for plugins with names in non-Latin scripts, e.g. Cyrillic.
* Change: scripts and styles are loaded only on the plugins page.
* Change: deleting the plugin now removes all notes from the database.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Security fix, please update. Reload the plugins page after the update. From this version on, deleting the plugin also removes all notes.
