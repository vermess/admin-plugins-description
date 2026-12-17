#!/usr/bin/env bash
# Builds the release package: dist/<slug>/ and dist/<slug>-<version>.zip
# Usage: bin/build.sh [--allow-dirty]
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_SLUG="$(basename "$ROOT_DIR")"
MAIN_FILE="$ROOT_DIR/$PLUGIN_SLUG.php"
README_FILE="$ROOT_DIR/readme.txt"
[ -f "$README_FILE" ] || README_FILE="$ROOT_DIR/README.txt"
DIST_DIR="$ROOT_DIR/dist"
STAGE_DIR="$DIST_DIR/$PLUGIN_SLUG"

ALLOW_DIRTY=0
[ "${1:-}" = "--allow-dirty" ] && ALLOW_DIRTY=1

die() { echo "✖ $*" >&2; exit 1; }
step() { echo "▶ $*"; }

# Required tools
for cmd in git npm node rsync zip msgfmt; do
  command -v "$cmd" >/dev/null || die "Missing command: $cmd"
done
[ -f "$ROOT_DIR/composer.json" ] && { command -v composer >/dev/null || die "Missing command: composer"; }
[ -f "$MAIN_FILE" ] || die "Main plugin file not found: $MAIN_FILE"

cd "$ROOT_DIR"

# 1. Clean repo: the package contains only what is in git (+ build output)
if [ -n "$(git status --porcelain)" ]; then
  [ "$ALLOW_DIRTY" -eq 1 ] || die "The repository has uncommitted changes (use --allow-dirty to build anyway)"
  echo "⚠ Building with uncommitted changes"
fi

# 2. Version consistency
header_field() { grep -m1 -E "^[[:space:]/*#@]*$1:" "$2" | sed -E "s/^.*$1:[[:space:]]*//" | tr -d '\r[:space:]'; }
VERSION="$(header_field 'Version' "$MAIN_FILE")"
STABLE_TAG="$(header_field 'Stable tag' "$README_FILE")"
PKG_VERSION="$(node -p "require('./package.json').version")"
[ -n "$VERSION" ] || die "Missing 'Version:' in $MAIN_FILE"
[ "$VERSION" = "$STABLE_TAG" ] || die "Version ($VERSION) ≠ Stable tag ($STABLE_TAG) in $(basename "$README_FILE")"
[ "$VERSION" = "$PKG_VERSION" ] || die "Version ($VERSION) ≠ package.json ($PKG_VERSION)"
# The version constant, e.g. MY_PLUGIN_VERSION for the my-plugin slug
VERSION_CONST="$(tr 'a-z-' 'A-Z_' <<< "$PLUGIN_SLUG")_VERSION"
CONST_VERSION="$(sed -nE "s/^[[:space:]]*define\([[:space:]]*['\"]$VERSION_CONST['\"][[:space:]]*,[[:space:]]*['\"]([^'\"]+)['\"].*/\1/p" "$MAIN_FILE")"
if [ -z "$CONST_VERSION" ]; then
  echo "⚠ $VERSION_CONST not found in $(basename "$MAIN_FILE"), not checked"
elif [ "$VERSION" != "$CONST_VERSION" ]; then
  die "Version ($VERSION) ≠ $VERSION_CONST ($CONST_VERSION)"
fi
step "Version $VERSION"

# 3. Build JS/CSS from a clean dependency install
step "npm ci && npm run build"
npm ci --no-audit --no-fund
npm run build

# 4. Copy to the package staging directory
step "Copying files (excluding .distignore entries)"
rm -rf "$DIST_DIR"
mkdir -p "$STAGE_DIR"
rsync -a --exclude-from="$ROOT_DIR/.distignore" "$ROOT_DIR/" "$STAGE_DIR/"

# 5. PHP dependencies without dev packages - installed in the copy, local vendor/ stays untouched
if [ -f "$ROOT_DIR/composer.json" ]; then
  step "composer install --no-dev"
  cp "$ROOT_DIR/composer.json" "$STAGE_DIR/"
  [ -f "$ROOT_DIR/composer.lock" ] && cp "$ROOT_DIR/composer.lock" "$STAGE_DIR/"
  composer install --working-dir="$STAGE_DIR" --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --quiet
  rm -f "$STAGE_DIR/composer.json" "$STAGE_DIR/composer.lock"
fi

# 6. Verify the result
[ -f "$STAGE_DIR/$PLUGIN_SLUG.php" ] || die "$PLUGIN_SLUG.php is missing from the package"
[ -d "$STAGE_DIR/assets" ] || die "assets/ is missing from the package - did the build succeed?"
for f in "$ROOT_DIR"/languages/*.po; do
  [ -e "$f" ] || break
  mo="${f%.po}.mo"
  # MO must match the current PO (compare content, not dates - git does not preserve mtime)
  msgfmt --output-file=- "$f" | cmp -s - "$mo" || die "$(basename "$mo") does not match $(basename "$f") - run bin/i18n.sh"
done

# 7. Zip
ZIP_FILE="$DIST_DIR/$PLUGIN_SLUG-$VERSION.zip"
(cd "$DIST_DIR" && zip -rqX "$ZIP_FILE" "$PLUGIN_SLUG")
echo "✔ Done: ${ZIP_FILE#"$ROOT_DIR"/} ($(du -h "$ZIP_FILE" | cut -f1))"
