# PluginGuard – Plugin Notes & Status

Formerly Admin Plugins Description. The slug and the text domain stay `admin-plugins-description`.

Notes for your plugins and their status on WordPress.org: closed, not updated for years or not in the directory.

## Development

Requirements: Node.js + npm, [WP-CLI](https://wp-cli.org/), gettext (`msgmerge`, `msginit`, `msgattrib`, `msgfmt`), `rsync`, `zip`, `git`.

```bash
npm install      # install build tools
npm start        # watch src/ and rebuild assets/ on change
npm run build    # one-off production build to assets/
```

Source files live in `src/` (JS and SCSS). The compiled files in `assets/` are not committed.

## Translations

```bash
npm run build             # JS strings are read from the compiled assets/
npm run i18n              # update the POT, all existing PO files and compile MO
npm run i18n -- de_DE     # also create a new language
```

`npm run i18n` runs `bin/i18n.sh`; the script can also be called directly.

The script:

1. Generates `languages/admin-plugins-description.pot` from PHP files and `assets/`.
2. Merges new strings into every `languages/*.po` (a new language is created with `msginit`, which sets the correct plural forms).
3. Removes obsolete entries and compiles `.mo` files, printing the number of translated, fuzzy and untranslated strings.
4. Generates `.json` files for JavaScript translations if there are any.

Translate the `.po` files (e.g. in Poedit), run `npm run i18n` again to compile them, then commit `languages/`.

Fuzzy and untranslated strings are not included in the `.mo` files.

## Release

1. Set the same version in:
   - `Version:` and `ADMIN_PLUGINS_DESCRIPTION_VERSION` in `admin-plugins-description.php`,
   - `Stable tag:` in `README.txt`,
   - `version` in `package.json`.
2. Update the changelog in `README.txt`, update translations and commit everything.
3. Build the package:

   ```bash
   npm run release
   ```

   (`npm run release` runs `bin/build.sh`.) The result is `dist/admin-plugins-description/` and `dist/admin-plugins-description-<version>.zip`.

The build script stops if:

- the repository has uncommitted changes (use `npm run release -- --allow-dirty` for a local test build),
- the versions listed above do not match,
- a `.mo` file does not match its `.po` file (run `npm run i18n`).

It runs `npm ci` and `npm run build`, copies the plugin without the files listed in `.distignore`, installs Composer dependencies without dev packages (if `composer.json` exists) and creates the zip.

Files excluded from the package are listed in `.distignore`. Patterns starting with `/` apply only to the plugin root.

## Publishing on WordPress.org

Set up once (example for WSL and TortoiseSVN):

1. Check out `https://plugins.svn.wordpress.org/admin-plugins-description` to a folder on the Windows drive, e.g. `C:\svn\admin-plugins-description`.
2. Link it in the plugin directory:

   ```bash
   ln -s /mnt/c/svn/admin-plugins-description svn-local
   ```

For every release:

1. Run SVN Update on the working copy.
2. Build and copy the package:

   ```bash
   npm run release
   npm run svn
   ```

   `npm run svn` runs `bin/svn.sh`. It replaces `trunk/` with the package and creates `tags/<version>/`. It does not publish anything and stops if the tag already exists.
3. Commit the whole working copy in your SVN client, with `trunk/` and `tags/<version>/` in one commit. Include new (unversioned) and missing (deleted) files.

The commit publishes the new version to all users.
