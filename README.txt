=== PluginGuard – Plugin Notes & Status ===
Contributors: michalrobak
Donate link: https://michalrobak.pl/
Tags: plugin notes, plugin management, abandoned plugins, closed plugins, plugin status
Requires at least: 6.5
Requires PHP: 7.2
Tested up to: 7.2
Stable tag: 2.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Notes for your plugins and their status on WordPress.org: closed, not updated for years or not in the directory.

== Description ==

PluginGuard (formerly Admin Plugins Description) shows on the plugins page why each plugin is installed and whether it is still safe to keep.

= Plugin notes =

Add a note to any plugin: what it is used for, who asked for it, what was changed in it or why it must not be updated. Notes can have multiple lines and are visible to every administrator who can manage plugins.

Notes are also shown on the Dashboard → Updates screen, next to each plugin with an update, together with a warning when the plugin has not been updated for years. You see them right before you click Update.

= Status on WordPress.org =

After you enable it, PluginGuard shows next to each plugin:

* when it was last updated and which WordPress version it was tested with,
* a warning when it has not been updated for over 2 years,
* a warning when it has been closed on WordPress.org, with the date and the reason, e.g. a security issue,
* a short note when it is not available on WordPress.org, e.g. a premium plugin.

The status is checked once a day in the background, so the plugins page does not get slower. A note and a warning side by side tell you at a glance whether a plugin needs your attention.

The status check is off until an administrator enables it. Notes work without it.

== Installation ==

Go to `Plugins -> Add New` section from your admin account and search for `PluginGuard`.

You can also install this plugin manually:

1. Download the plugin’s ZIP archive and unzip it.
2. Upload unzipped files to the `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress

After activation, go to the plugins page and click Enable to turn on the status check, or open Settings → PluginGuard.

== Frequently Asked Questions ==

= I used Admin Plugins Description. Are my notes still there? =

Yes. The plugin got a new name, but it is the same plugin and your notes stay where they were.

= Why does my premium plugin say "Not on WordPress.org"? =

Most premium plugins are distributed outside of WordPress.org. This is information, not a warning.

= Why is there no status next to some plugins? =

PluginGuard shows a status only when it is sure which plugin in the directory it belongs to. For example, a custom plugin may use the same folder name as an unrelated plugin on WordPress.org.

= What happens to my notes when I delete the plugin? =

By default all notes and settings are removed from the database. To keep them, turn on "Keep notes and settings when the plugin is deleted" in Settings → PluginGuard.

== External services ==

When the status check is enabled, PluginGuard connects to the WordPress.org Plugin Directory API (api.wordpress.org) to find out whether the installed plugins are available on WordPress.org, when they were last updated and whether they have been closed.

* What is sent: the folder names (slugs) of installed plugins. No notes, plugin versions, user data or the site address.
* When: at most once a day, when an administrator opens the plugins page, and when "Check now" is clicked in Settings → PluginGuard.
* The status check is off until an administrator enables it, and it can be turned off at any time.

The service is provided by WordPress.org: [privacy policy](https://wordpress.org/about/privacy/).

== Screenshots ==

1. Notes and WordPress.org status on the plugins page.
2. Settings page.
3. Notes and warnings on the Dashboard → Updates screen.

== Changelog ==

= 2.0.0 =
* New name: PluginGuard – Plugin Notes & Status (formerly Admin Plugins Description). Your notes stay.
* New: WordPress.org status next to each plugin: last update, not updated for over 2 years, closed with the date and the reason, not on WordPress.org. Off until an administrator enables it.
* New: notes and warnings on the Dashboard → Updates screen.
* Change: notes stand out on the plugins page and are edited in place. "Edit" and "Delete" are right below the note, and everything works with the keyboard (Ctrl+Enter saves, Esc cancels).
* Change: deleting a note and discarding unsaved changes ask for confirmation in a dialog.
* Fix: new texts are translated with the translations shipped with the plugin until the language pack from translate.wordpress.org has them.
* New: settings page in Settings → PluginGuard.
* New: option to keep notes and settings when the plugin is deleted.
* Change: requires WordPress 6.5. On older versions notes were not shown.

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

= 2.0.0 =
New name and WordPress.org status for your plugins. Your notes stay. Requires WordPress 6.5.

= 1.1.0 =
Security fix, please update. Reload the plugins page after the update. From this version on, deleting the plugin also removes all notes.
