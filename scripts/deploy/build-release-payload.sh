#!/usr/bin/env bash
set -euo pipefail

SOURCE_DIR="."
STAGING_DIR="release-payload"
OUTPUT_TARBALL="release-payload.tar.gz"
COMMIT_SHA=""

while [[ $# -gt 0 ]]; do
  case "$1" in
    --source) SOURCE_DIR="$2"; shift 2 ;;
    --staging) STAGING_DIR="$2"; shift 2 ;;
    --output) OUTPUT_TARBALL="$2"; shift 2 ;;
    --sha) COMMIT_SHA="$2"; shift 2 ;;
    *)
      echo "Unknown argument: $1" >&2
      exit 2
      ;;
  esac
done

SOURCE_DIR="$(cd "$SOURCE_DIR" && pwd)"

if [[ -z "$COMMIT_SHA" ]]; then
  COMMIT_SHA="$(git -C "$SOURCE_DIR" rev-parse HEAD)"
fi

if [[ ! "$COMMIT_SHA" =~ ^[0-9a-f]{40}$ ]]; then
  echo "Invalid commit SHA: $COMMIT_SHA" >&2
  exit 1
fi

echo "==> Building release payload for commit $COMMIT_SHA"

# 1. Verify required generated Vite assets and mirror public/build -> build
if [[ ! -f "$SOURCE_DIR/public/build/manifest.json" ]]; then
  echo "ERROR: $SOURCE_DIR/public/build/manifest.json is missing. Run 'npm run build' first." >&2
  exit 1
fi

rm -rf "$SOURCE_DIR/build"
mkdir -p "$SOURCE_DIR/build"
cp -a "$SOURCE_DIR/public/build/." "$SOURCE_DIR/build/"

if ! cmp -s "$SOURCE_DIR/public/build/manifest.json" "$SOURCE_DIR/build/manifest.json"; then
  echo "ERROR: build/manifest.json and public/build/manifest.json do not match." >&2
  exit 1
fi

# 2. Verify MyFatoorah SDK self-updater guard marker
MF_ENV_FILE="$SOURCE_DIR/vendor/myfatoorah/library/.mf-env"
if [[ ! -f "$MF_ENV_FILE" ]]; then
  echo "ERROR: Missing $MF_ENV_FILE" >&2
  exit 1
fi
MF_ENV_VAL="$(tr -d '[:space:]' < "$MF_ENV_FILE")"
if [[ "$MF_ENV_VAL" != "development" ]]; then
  echo "ERROR: Expected $MF_ENV_FILE to equal 'development', got '$MF_ENV_VAL'" >&2
  exit 1
fi

# 3. Prepare clean staging directory using an explicit allowlist ONLY
rm -rf "$STAGING_DIR" "$OUTPUT_TARBALL" "${OUTPUT_TARBALL}.sha256"
mkdir -p "$STAGING_DIR"

# Code and generated directories (synced with scoped per-dir --delete on remote)
CODE_DIRS=(
  "app"
  "config"
  "database"
  "lang"
  "resources"
  "routes"
  "vendor"
  "build"
  "public/build"
)

for dir in "${CODE_DIRS[@]}"; do
  if [[ ! -d "$SOURCE_DIR/$dir" ]]; then
    echo "ERROR: Required directory missing: $SOURCE_DIR/$dir" >&2
    exit 1
  fi
  mkdir -p "$STAGING_DIR/$dir"
  rsync -a "$SOURCE_DIR/$dir/" "$STAGING_DIR/$dir/"
done

# bootstrap/ excluding bootstrap/cache/*.php
mkdir -p "$STAGING_DIR/bootstrap"
rsync -a \
  --exclude='/cache/*.php' \
  --exclude='/cache/' \
  "$SOURCE_DIR/bootstrap/" "$STAGING_DIR/bootstrap/"

# Static managed asset directories (synced WITHOUT --delete on remote, excluding uploaded media)
ASSET_EXCLUDES_COMMON=(
  "--exclude=/images/categories/"
  "--exclude=/images/products/"
)
ASSET_EXCLUDES_WEB=(
  "--exclude=/files/"
  "--exclude=/images/products/"
  "--exclude=/images/product_categories/"
  "--exclude=/images/services/[0-9]*"
)

for dir in "assets" "public/assets"; do
  if [[ -d "$SOURCE_DIR/$dir" ]]; then
    mkdir -p "$STAGING_DIR/$dir"
    rsync -a "${ASSET_EXCLUDES_COMMON[@]}" "$SOURCE_DIR/$dir/" "$STAGING_DIR/$dir/"
  fi
done

for dir in "web_assets" "public/web_assets"; do
  if [[ -d "$SOURCE_DIR/$dir" ]]; then
    mkdir -p "$STAGING_DIR/$dir"
    rsync -a "${ASSET_EXCLUDES_WEB[@]}" "$SOURCE_DIR/$dir/" "$STAGING_DIR/$dir/"
  fi
done

for dir in "public/models" "public/vendor" "vendors"; do
  if [[ -d "$SOURCE_DIR/$dir" ]]; then
    mkdir -p "$STAGING_DIR/$dir"
    rsync -a "$SOURCE_DIR/$dir/" "$STAGING_DIR/$dir/"
  fi
done

# Root/public application-managed files
MANAGED_FILES=(
  "artisan"
  "composer.json"
  "composer.lock"
  "index.php"
  "public/index.php"
  "favicon.ico"
  "public/favicon.ico"
  "robots.txt"
  "public/robots.txt"
  "package.json"
  "package-lock.json"
  "vite.config.mjs"
)

for file in "${MANAGED_FILES[@]}"; do
  if [[ ! -f "$SOURCE_DIR/$file" ]]; then
    echo "ERROR: Required managed file missing: $SOURCE_DIR/$file" >&2
    exit 1
  fi
  mkdir -p "$STAGING_DIR/$(dirname "$file")"
  cp -a "$SOURCE_DIR/$file" "$STAGING_DIR/$file"
done

# 4. Hard safety assertions — forbid any production-owned or sensitive paths
FORBIDDEN_PATHS=(
  ".env"
  ".htaccess"
  "public/.htaccess"
  "storage"
  "blog"
  "storages"
  "public/storage"
  "public/storages"
  "uploads"
  "public/uploads"
  "exports"
  "public/exports"
  "backups"
  "backup"
  "wordpress-backups"
  ".user.ini"
  "php.ini"
  "wp-config.php"
  ".git"
)

for forbidden in "${FORBIDDEN_PATHS[@]}"; do
  if [[ -e "$STAGING_DIR/$forbidden" || -L "$STAGING_DIR/$forbidden" ]]; then
    echo "FATAL: Forbidden path detected inside release payload: $forbidden" >&2
    exit 1
  fi
done

ENV_LEAKS="$(find "$STAGING_DIR" -maxdepth 3 -name '.env*' ! -name '.env.example' -print)"
if [[ -n "$ENV_LEAKS" ]]; then
  echo "FATAL: Unexpected .env file(s) inside release payload:" >&2
  echo "$ENV_LEAKS" >&2
  exit 1
fi

# Double-check dual Vite manifests inside payload
cmp -s "$STAGING_DIR/public/build/manifest.json" "$STAGING_DIR/build/manifest.json"

# 5. Write release metadata
BUILT_AT_UTC="$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
cat > "$STAGING_DIR/.deploy-meta.json" <<EOF
{
  "commit_sha": "${COMMIT_SHA}",
  "built_at_utc": "${BUILT_AT_UTC}"
}
EOF

# 6. Create tarball and SHA-256 checksum
tar -czf "$OUTPUT_TARBALL" -C "$STAGING_DIR" .
ACTUAL_HASH="$(sha256sum "$OUTPUT_TARBALL" | awk '{print $1}')"
printf '%s  %s\n' "$ACTUAL_HASH" "$(basename "$OUTPUT_TARBALL")" > "${OUTPUT_TARBALL}.sha256"

echo "==> Payload built: $OUTPUT_TARBALL (SHA-256: $ACTUAL_HASH)"
echo "==> Dual Vite manifests verified; forbidden paths absent."
