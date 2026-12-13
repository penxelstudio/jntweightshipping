#!/usr/bin/env bash
# Build the release zip and update.json for the Penxel Studio download page.
#
#   composer build                      → build/jnt-weight-shipping-<version>.zip + build/update.json
#   DOWNLOAD_BASE=https://… composer build   (override where the zip will be hosted)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="jnt-weight-shipping"
VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' "$ROOT/$SLUG.php" | tr -d '[:space:]')"
DOWNLOAD_BASE="${DOWNLOAD_BASE:-https://penxelstudio.com/downloads/$SLUG}"
OUT="$ROOT/build"
STAGE="$OUT/stage/$SLUG"

if [[ -z "$VERSION" ]]; then
	echo "Could not read Version from $SLUG.php" >&2
	exit 1
fi

if ! grep -q "^## \[$VERSION\]" "$ROOT/CHANGELOG.md"; then
	echo "CHANGELOG.md has no entry for $VERSION" >&2
	exit 1
fi

rm -rf "$OUT/stage" "$OUT/$SLUG-$VERSION.zip"
mkdir -p "$STAGE"

# Copy everything except .distignore entries.
rsync -a --exclude-from="$ROOT/.distignore" --exclude=vendor "$ROOT/" "$STAGE/"

# Production dependencies only.
cp "$ROOT/composer.json" "$ROOT/composer.lock" "$STAGE/"
composer install --working-dir="$STAGE" --no-dev --optimize-autoloader --no-interaction --quiet
rm -f "$STAGE/composer.lock"

# Compile translations.
if command -v wp >/dev/null 2>&1; then
	for po in "$STAGE"/languages/*.po; do
		[[ -e "$po" ]] || continue
		wp i18n make-mo "$po" "$STAGE/languages" --quiet
		wp i18n make-php "$po" "$STAGE/languages" --quiet
	done
fi

(cd "$OUT/stage" && zip -rq "$OUT/$SLUG-$VERSION.zip" "$SLUG")

php "$ROOT/bin/make-update-json.php" "$ROOT" "$VERSION" "$DOWNLOAD_BASE/$SLUG-$VERSION.zip" > "$OUT/update.json"

rm -rf "$OUT/stage"
echo "Built $OUT/$SLUG-$VERSION.zip"
echo "Wrote $OUT/update.json"
echo "Upload both to $DOWNLOAD_BASE/"
