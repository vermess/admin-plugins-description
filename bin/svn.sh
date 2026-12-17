#!/usr/bin/env bash
# Copies the built package to a local SVN working copy: trunk/ and tags/<version>/.
# It never commits - review and commit the result in your SVN client.
# Usage: bin/svn.sh    - run bin/build.sh first
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_SLUG="$(basename "$ROOT_DIR")"
PACKAGE_DIR="$ROOT_DIR/dist/$PLUGIN_SLUG"
SVN_DIR="$ROOT_DIR/svn-local" # a working copy or a symlink to one

die() { echo "✖ $*" >&2; exit 1; }
version() { grep -m1 -E '^[[:space:]*]*Version:' "$1/$PLUGIN_SLUG.php" | sed -E 's/^.*Version:[[:space:]]*//' | tr -d '\r[:space:]'; }

command -v rsync >/dev/null || die "Missing command: rsync"

# 1. The package must exist and match the current version
[ -f "$PACKAGE_DIR/$PLUGIN_SLUG.php" ] || die "No package in dist/ - run npm run release first"
VERSION="$(version "$PACKAGE_DIR")"
[ -n "$VERSION" ] || die "Missing 'Version:' in the package"
[ "$VERSION" = "$(version "$ROOT_DIR")" ] || die "The package in dist/ is version $VERSION, the code is $(version "$ROOT_DIR") - run npm run release"

# 2. Make sure this is the right working copy before deleting anything in it
[ -d "$SVN_DIR/.svn" ] || die "svn-local is not an SVN working copy - see README.md"
[ -d "$SVN_DIR/tags" ] || die "Missing tags/ in svn-local"
[ -f "$SVN_DIR/trunk/$PLUGIN_SLUG.php" ] || die "Missing trunk/$PLUGIN_SLUG.php in svn-local"

# 3. Never change a released version
TAG_DIR="$SVN_DIR/tags/$VERSION"
[ ! -e "$TAG_DIR" ] || die "tags/$VERSION already exists. If it is not committed yet, delete it and run this again"

# 4. Copy. No permissions or times, because they cannot be set on Windows drives
rsync -r --checksum --delete "$PACKAGE_DIR/" "$SVN_DIR/trunk/"
rsync -r "$PACKAGE_DIR/" "$TAG_DIR/"

echo "✔ Version $VERSION copied to svn-local/trunk and svn-local/tags/$VERSION"
echo "  Nothing has been published. Commit svn-local in your SVN client, including added and missing files."
