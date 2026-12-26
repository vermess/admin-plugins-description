#!/usr/bin/env bash
# Updates translations: POT -> PO -> MO (+ JSON for JS scripts)
# Usage: bin/i18n.sh            - updates all existing languages/*.po files
#        bin/i18n.sh de_DE      - also creates a new language
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_SLUG="$(basename "$ROOT_DIR")"
MAIN_FILE="$ROOT_DIR/$PLUGIN_SLUG.php"
LANG_DIR="$ROOT_DIR/languages"

die() { echo "✖ $*" >&2; exit 1; }

for cmd in wp msgmerge msginit msgattrib msgfmt; do
  command -v "$cmd" >/dev/null || die "Missing command: $cmd (wp-cli / gettext)"
done

TEXT_DOMAIN="$(grep -m1 -E 'Text Domain:' "$MAIN_FILE" | sed -E 's/.*Text Domain:[[:space:]]*//' | tr -d '\r[:space:]')"
[ -n "$TEXT_DOMAIN" ] || die "Missing 'Text Domain:' in $MAIN_FILE"
POT_FILE="$LANG_DIR/$TEXT_DOMAIN.pot"

WP=(wp)
[ "$(id -u)" -eq 0 ] && WP+=(--allow-root)

# JS is scanned in its built form (assets/), because WordPress matches the JSON
# files to it. The src/ sources are skipped to avoid duplicate entries.
[ -d "$ROOT_DIR/assets" ] || die "Missing assets/ - run npm run build first"

echo "▶ Generating $TEXT_DOMAIN.pot"
mkdir -p "$LANG_DIR"
"${WP[@]}" i18n make-pot "$ROOT_DIR" "$POT_FILE" \
  --domain="$TEXT_DOMAIN" \
  --exclude="node_modules,vendor,dist,src,languages,svn-local,docs" \
  --skip-audit

# Locales: existing PO files + locales passed as arguments
LOCALES=("$@")
for f in "$LANG_DIR/$TEXT_DOMAIN"-*.po; do
  [ -e "$f" ] || continue
  loc="$(basename "$f" .po)"; LOCALES+=("${loc#"$TEXT_DOMAIN"-}")
done
[ ${#LOCALES[@]} -gt 0 ] || die "No PO files found. Pass a locale, e.g.: bin/i18n.sh pl_PL"
mapfile -t LOCALES < <(printf '%s\n' "${LOCALES[@]}" | sort -u)

for LOCALE in "${LOCALES[@]}"; do
  PO="$LANG_DIR/$TEXT_DOMAIN-$LOCALE.po"
  MO="$LANG_DIR/$TEXT_DOMAIN-$LOCALE.mo"
  echo "▶ $LOCALE"

  if [ -f "$PO" ]; then
    msgmerge --quiet --update --backup=off --previous "$PO" "$POT_FILE"
  else
    # msginit sets the Language and Plural-Forms headers (3 forms for pl)
    msginit --no-translator --locale="$LOCALE.UTF-8" --input="$POT_FILE" --output-file="$PO"
  fi

  msgattrib --no-obsolete --output-file="$PO" "$PO"
  printf '  '; msgfmt --check --statistics --output-file="$MO" "$PO"
done

# JSON for wp_set_script_translations(); --no-purge keeps JS entries in the PO
if grep -q '^#: assets/.*\.js' "$POT_FILE"; then
  echo "▶ JSON for JS scripts"
  "${WP[@]}" i18n make-json "$LANG_DIR" --no-purge --pretty-print
fi

echo "✔ Translations updated. Fuzzy and untranslated entries are not included in the MO files."
