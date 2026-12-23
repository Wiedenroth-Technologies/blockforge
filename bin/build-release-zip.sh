#!/usr/bin/env bash
# Builds the release ZIP analogous to “wp dist-archive”, honouring .distignore.
# Prefers WP-CLI (dist-archive-command); falls back to rsync/zip.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PLUGIN_DIRNAME="${PLUGIN_DIRNAME:-wiedenroth-technologies-blockforge}"
OUT_DIR="${OUT_DIR:-dist}"
ZIP_NAME="${ZIP_NAME:-wiedenroth-technologies-blockforge.zip}"
DISTIGNORE="${DISTIGNORE:-.distignore}"

mkdir -p "$OUT_DIR"
ZIP_PATH="$OUT_DIR/$ZIP_NAME"
rm -f "$ZIP_PATH"

build_with_wp_cli() {
	if ! command -v wp >/dev/null 2>&1; then
		return 1
	fi
	if ! wp package path wp-cli/dist-archive-command >/dev/null 2>&1; then
		wp package install wp-cli/dist-archive-command:@stable >/dev/null
	fi
	wp dist-archive . "$ZIP_PATH" --plugin-dirname="$PLUGIN_DIRNAME"
}

build_with_rsync() {
	if [[ ! -f "$DISTIGNORE" ]]; then
		echo "Missing: $DISTIGNORE" >&2
		exit 1
	fi
	if ! command -v rsync >/dev/null 2>&1; then
		echo "Neither wp dist-archive nor rsync available." >&2
		exit 1
	fi
	if ! command -v zip >/dev/null 2>&1; then
		echo "zip is required for the fallback build." >&2
		exit 1
	fi

	STAGE="$(mktemp -d)"
	FILTER="$(mktemp)"
	# shellcheck disable=SC2064
	trap 'rm -rf "$STAGE" "$FILTER"' EXIT
	grep -vE '^\s*(#|$)' "$DISTIGNORE" > "$FILTER" || true

	mkdir -p "$STAGE/$PLUGIN_DIRNAME"
	# Defense in depth: keep CI / E2E / tooling out of the release ZIP even if
	# .distignore is incomplete. WordPress.org must never ship these paths.
	rsync -a \
		--exclude-from="$FILTER" \
		--exclude '.git' \
		--exclude 'dist' \
		--exclude 'node_modules' \
		--exclude 'vendor' \
		--exclude '.github' \
		--exclude 'tests' \
		--exclude '.wp-env.json' \
		--exclude '.wp-env.override.json' \
		--exclude 'playwright.config.js' \
		--exclude 'playwright.config.ts' \
		--exclude 'playwright.config.mjs' \
		--exclude 'playwright.config.cjs' \
		--exclude 'playwright-report' \
		--exclude 'test-results' \
		--exclude 'blob-report' \
		./ "$STAGE/$PLUGIN_DIRNAME/"

	(
		cd "$STAGE"
		zip -qr "$ROOT/$ZIP_PATH" "$PLUGIN_DIRNAME"
	)
}

if [[ "${FORCE_RSYNC:-0}" == "1" ]]; then
	echo "FORCE_RSYNC=1 – building with rsync+zip."
	build_with_rsync
	echo "Release ZIP via rsync+zip: $ZIP_PATH"
elif build_with_wp_cli; then
	echo "Release ZIP via wp dist-archive: $ZIP_PATH"
else
	echo "Note: WP-CLI/dist-archive not available – fallback rsync+zip."
	build_with_rsync
	echo "Release ZIP via rsync+zip: $ZIP_PATH"
fi

echo "Size: $(du -h "$ZIP_PATH" | awk '{print $1}')"
echo "Contents (sample):"
unzip -Z1 "$ZIP_PATH" | head -40
