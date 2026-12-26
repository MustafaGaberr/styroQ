#!/usr/bin/env bash
set -euo pipefail

MODE=""
APP_PATH="/home/styroqco/public_html"
DEPLOY_BASE="/home/styroqco/_deploy"
PHP_BIN="ea-php84"
COMMIT_SHA=""
RELEASE_ID=""
TARBALL=""
CHECKSUM=""
RETENTION=5

while [[ $# -gt 0 ]]; do
  case "$1" in
    --mode) MODE="$2"; shift 2 ;;
    --rollback) MODE="rollback"; shift ;;
    --record-release) MODE="record-release"; shift ;;
    --app-path) APP_PATH="$2"; shift 2 ;;
    --deploy-base) DEPLOY_BASE="$2"; shift 2 ;;
    --php-bin) PHP_BIN="$2"; shift 2 ;;
    --sha) COMMIT_SHA="$2"; shift 2 ;;
    --release-id) RELEASE_ID="$2"; shift 2 ;;
    --tarball) TARBALL="$2"; shift 2 ;;
    --checksum) CHECKSUM="$2"; shift 2 ;;
    *)
      echo "Unknown argument: $1" >&2
      exit 2
      ;;
  esac
done

# Normalize trailing slashes (except root)
APP_PATH="${APP_PATH%/}"
DEPLOY_BASE="${DEPLOY_BASE%/}"

if [[ -z "$MODE" || -z "$RELEASE_ID" ]]; then
  echo "Usage: remote-deploy.sh --mode <dry-run|deploy|rollback|record-release> --release-id <ID> [options]" >&2
  exit 2
fi

if [[ ! "$APP_PATH" =~ ^/.+ || "$APP_PATH" == "/" ]]; then
  echo "FATAL: Refusing invalid APP_PATH: $APP_PATH" >&2
  exit 1
fi

if [[ ! "$DEPLOY_BASE" =~ ^/.+ || "$DEPLOY_BASE" == "/" ]]; then
  echo "FATAL: Refusing invalid DEPLOY_BASE: $DEPLOY_BASE" >&2
  exit 1
fi

# Strictly require DEPLOY_BASE outside APP_PATH
if [[ "$DEPLOY_BASE" == "$APP_PATH" || "$DEPLOY_BASE" == "$APP_PATH/"* ]]; then
  echo "FATAL: DEPLOY_BASE ($DEPLOY_BASE) must be strictly outside APP_PATH ($APP_PATH)" >&2
  exit 1
fi

if [[ ! "$RELEASE_ID" =~ ^[A-Za-z0-9._-]+$ ]]; then
  echo "FATAL: Invalid RELEASE_ID: $RELEASE_ID" >&2
  exit 1
fi

CODE_DIRS_STRICT=(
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

ASSET_DIRS_COMMON=("assets" "public/assets")
ASSET_DIRS_WEB=("web_assets" "public/web_assets")
ASSET_DIRS_PLAIN=("public/models" "public/vendor" "vendors")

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

PRESERVED_REQUIRED=(
  ".env"
  ".htaccess"
  "public/.htaccess"
  "storage/oauth-private.key"
  "storage/oauth-public.key"
)

verify_app_invariants() {
  if [[ ! -d "$APP_PATH" ]]; then
    echo "FATAL: APP_PATH does not exist: $APP_PATH" >&2
    exit 1
  fi
  for rel in "${PRESERVED_REQUIRED[@]}"; do
    if [[ ! -f "$APP_PATH/$rel" ]]; then
      echo "FATAL: Required production file missing: $APP_PATH/$rel" >&2
      exit 1
    fi
  done
  if [[ ! -d "$APP_PATH/blog" ]]; then
    echo "FATAL: WordPress directory missing: $APP_PATH/blog" >&2
    exit 1
  fi
}

verify_php84() {
  if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "FATAL: PHP binary not found: $PHP_BIN" >&2
    exit 1
  fi
  local php_ver
  php_ver="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
  if [[ "$php_ver" != 8.4.* ]]; then
    echo "FATAL: Expected PHP 8.4.x from $PHP_BIN, got: $php_ver" >&2
    exit 1
  fi
  echo "==> Verified PHP binary: $PHP_BIN ($php_ver)"
}

verify_rsync() {
  if ! command -v rsync >/dev/null 2>&1; then
    echo "FATAL: rsync is required on the server." >&2
    exit 1
  fi
}

run_laravel_cache_hygiene() {
  echo "==> Refreshing safe Laravel caches (NO config:cache, NO route:cache, NO migrations, NO seeding)"
  (
    cd "$APP_PATH"
    "$PHP_BIN" artisan optimize:clear --no-interaction
    "$PHP_BIN" artisan package:discover --ansi --no-interaction
    "$PHP_BIN" artisan view:cache --no-interaction
  )
}

verify_dual_manifests() {
  if [[ ! -f "$APP_PATH/build/manifest.json" || ! -f "$APP_PATH/public/build/manifest.json" ]]; then
    echo "FATAL: Dual Vite manifest missing after sync." >&2
    exit 1
  fi
  if ! cmp -s "$APP_PATH/build/manifest.json" "$APP_PATH/public/build/manifest.json"; then
    echo "FATAL: build/manifest.json and public/build/manifest.json differ." >&2
    exit 1
  fi
  echo "==> Dual Vite manifests verified identical."
}

sync_payload() {
  local src="$1"
  local dry_flag="$2" # "" or "n"
  local base_flags="-az"
  local extra_flags=()

  if [[ "$dry_flag" == "n" ]]; then
    base_flags="-azn"
    extra_flags+=("--itemize-changes")
  fi

  # 1. Code and generated dirs (scoped per-dir --delete)
  for dir in "${CODE_DIRS_STRICT[@]}"; do
    echo "--> [sync code --delete] $dir/"
    if [[ "$dry_flag" != "n" ]]; then
      mkdir -p "$APP_PATH/$dir"
    fi
    rsync "$base_flags" --delete "${extra_flags[@]}" "$src/$dir/" "$APP_PATH/$dir/"
  done

  # bootstrap/ preserving bootstrap/cache/
  echo "--> [sync code --delete] bootstrap/ (preserving bootstrap/cache/)"
  if [[ "$dry_flag" != "n" ]]; then
    mkdir -p "$APP_PATH/bootstrap"
  fi
  rsync "$base_flags" --delete "${extra_flags[@]}" \
    --exclude='/cache/' \
    --exclude='/cache/*.php' \
    "$src/bootstrap/" "$APP_PATH/bootstrap/"

  # 2. Static managed asset dirs (NO --delete, exclude all uploaded media)
  for dir in "${ASSET_DIRS_COMMON[@]}"; do
    if [[ -d "$src/$dir" ]]; then
      echo "--> [sync assets no-delete] $dir/"
      if [[ "$dry_flag" != "n" ]]; then
        mkdir -p "$APP_PATH/$dir"
      fi
      rsync "$base_flags" "${extra_flags[@]}" \
        --exclude='/images/categories/' \
        --exclude='/images/products/' \
        "$src/$dir/" "$APP_PATH/$dir/"
    fi
  done

  for dir in "${ASSET_DIRS_WEB[@]}"; do
    if [[ -d "$src/$dir" ]]; then
      echo "--> [sync assets no-delete] $dir/"
      if [[ "$dry_flag" != "n" ]]; then
        mkdir -p "$APP_PATH/$dir"
      fi
      rsync "$base_flags" "${extra_flags[@]}" \
        --exclude='/files/' \
        --exclude='/images/products/' \
        --exclude='/images/product_categories/' \
        --exclude='/images/services/[0-9]*' \
        "$src/$dir/" "$APP_PATH/$dir/"
    fi
  done

  for dir in "${ASSET_DIRS_PLAIN[@]}"; do
    if [[ -d "$src/$dir" ]]; then
      echo "--> [sync assets no-delete] $dir/"
      if [[ "$dry_flag" != "n" ]]; then
        mkdir -p "$APP_PATH/$dir"
      fi
      rsync "$base_flags" "${extra_flags[@]}" "$src/$dir/" "$APP_PATH/$dir/"
    fi
  done

  # 3. Root/public managed files
  for file in "${MANAGED_FILES[@]}"; do
    echo "--> [sync file] $file"
    if [[ "$dry_flag" != "n" ]]; then
      mkdir -p "$APP_PATH/$(dirname "$file")"
    fi
    rsync "$base_flags" "${extra_flags[@]}" "$src/$file" "$APP_PATH/$file"
  done
}

create_backup() {
  local backup_dir="$DEPLOY_BASE/backups/$RELEASE_ID"
  mkdir -p "$backup_dir"
  chmod 700 "$DEPLOY_BASE/backups" "$backup_dir"

  local items_to_backup=()
  local candidates=(
    "${CODE_DIRS_STRICT[@]}"
    "bootstrap"
    "${ASSET_DIRS_COMMON[@]}"
    "${ASSET_DIRS_WEB[@]}"
    "${ASSET_DIRS_PLAIN[@]}"
    "${MANAGED_FILES[@]}"
  )

  for rel in "${candidates[@]}"; do
    if [[ -e "$APP_PATH/$rel" ]]; then
      items_to_backup+=("$rel")
    fi
  done

  echo "==> Creating scoped backup outside public_html: $backup_dir/backup.tar.gz"
  tar -czf "$backup_dir/backup.tar.gz" \
    -C "$APP_PATH" \
    --exclude='bootstrap/cache' \
    --exclude='assets/images/categories' \
    --exclude='assets/images/products' \
    --exclude='public/assets/images/categories' \
    --exclude='public/assets/images/products' \
    --exclude='web_assets/files' \
    --exclude='web_assets/images/products' \
    --exclude='web_assets/images/product_categories' \
    --exclude='web_assets/images/services/[0-9]*' \
    --exclude='public/web_assets/files' \
    --exclude='public/web_assets/images/products' \
    --exclude='public/web_assets/images/product_categories' \
    --exclude='public/web_assets/images/services/[0-9]*' \
    "${items_to_backup[@]}"

  if [[ -f "$DEPLOY_BASE/current_release.json" ]]; then
    cp -a "$DEPLOY_BASE/current_release.json" "$backup_dir/previous_release.json"
  fi

  tar -tzf "$backup_dir/backup.tar.gz" >/dev/null
  echo "==> Backup verified: $backup_dir/backup.tar.gz"

  # Prune old backups beyond retention count
  local count=0
  while IFS= read -r old_dir; do
    count=$((count + 1))
    if [[ $count -gt $RETENTION && -n "$old_dir" ]]; then
      echo "==> Pruning old backup: $old_dir"
      rm -rf "$old_dir"
    fi
  done < <(ls -1dt "$DEPLOY_BASE/backups"/*/ 2>/dev/null || true)
}

case "$MODE" in
  dry-run|deploy)
    if [[ -z "$TARBALL" || -z "$CHECKSUM" ]]; then
      echo "FATAL: --tarball and --checksum are required for mode=$MODE" >&2
      exit 2
    fi
    verify_app_invariants
    verify_php84
    verify_rsync

    mkdir -p "$DEPLOY_BASE/backups" "$DEPLOY_BASE/staging"
    chmod 700 "$DEPLOY_BASE" "$DEPLOY_BASE/backups" "$DEPLOY_BASE/staging"

    if [[ ! -w "$DEPLOY_BASE/backups" ]]; then
      echo "FATAL: Backup directory is not writable: $DEPLOY_BASE/backups" >&2
      exit 1
    fi

    if [[ ! -f "$TARBALL" || ! -f "$CHECKSUM" ]]; then
      echo "FATAL: Tarball or checksum file missing." >&2
      exit 1
    fi

    EXPECTED_HASH="$(awk '{print $1}' "$CHECKSUM" | tr -d '[:space:]')"
    ACTUAL_HASH="$(sha256sum "$TARBALL" | awk '{print $1}')"
    if [[ -z "$EXPECTED_HASH" || "$EXPECTED_HASH" != "$ACTUAL_HASH" ]]; then
      echo "FATAL: Checksum mismatch for $TARBALL (expected=$EXPECTED_HASH actual=$ACTUAL_HASH)" >&2
      exit 1
    fi
    echo "==> Tarball SHA-256 verified: $ACTUAL_HASH"

    STAGING_DIR="$DEPLOY_BASE/staging/$RELEASE_ID"
    rm -rf "$STAGING_DIR"
    mkdir -p "$STAGING_DIR"
    chmod 700 "$STAGING_DIR"
    trap 'rm -rf "$STAGING_DIR"' EXIT

    tar -xzf "$TARBALL" -C "$STAGING_DIR"

    if [[ ! -f "$STAGING_DIR/build/manifest.json" || ! -f "$STAGING_DIR/public/build/manifest.json" ]]; then
      echo "FATAL: Extracted payload is missing dual Vite manifests." >&2
      exit 1
    fi
    cmp -s "$STAGING_DIR/build/manifest.json" "$STAGING_DIR/public/build/manifest.json"

    MF_VAL="$(tr -d '[:space:]' < "$STAGING_DIR/vendor/myfatoorah/library/.mf-env")"
    if [[ "$MF_VAL" != "development" ]]; then
      echo "FATAL: Payload MyFatoorah guard marker invalid: $MF_VAL" >&2
      exit 1
    fi

    if [[ "$MODE" == "dry-run" ]]; then
      echo "==> DRY RUN: Previewing scoped rsync changes against $APP_PATH (NO files modified)"
      sync_payload "$STAGING_DIR" "n"
      echo "==> DRY RUN COMPLETE: Zero files modified in $APP_PATH."
      exit 0
    fi

    # Real deploy
    create_backup
    sync_payload "$STAGING_DIR" ""
    run_laravel_cache_hygiene
    verify_dual_manifests
    verify_app_invariants
    echo "==> DEPLOY SYNC COMPLETE for release $RELEASE_ID (SHA: $COMMIT_SHA). Awaiting health checks before recording release."
    ;;

  rollback)
    verify_app_invariants
    verify_php84
    BACKUP_TAR="$DEPLOY_BASE/backups/$RELEASE_ID/backup.tar.gz"
    if [[ ! -f "$BACKUP_TAR" ]]; then
      echo "FATAL: Rollback archive not found: $BACKUP_TAR" >&2
      exit 1
    fi
    echo "==> Verifying rollback archive: $BACKUP_TAR"
    tar -tzf "$BACKUP_TAR" >/dev/null

    echo "==> Rolling back managed code directories from $BACKUP_TAR"
    for dir in "${CODE_DIRS_STRICT[@]}"; do
      rm -rf "$APP_PATH/$dir"
    done
    # Restore archive (leaves .env, .htaccess, storage/, blog/, uploaded media untouched)
    tar -xzf "$BACKUP_TAR" -C "$APP_PATH"
    run_laravel_cache_hygiene
    verify_dual_manifests
    verify_app_invariants
    echo "==> ROLLBACK COMPLETE for release $RELEASE_ID."
    ;;

  record-release)
    if [[ -z "$COMMIT_SHA" ]]; then
      echo "FATAL: --sha is required for record-release" >&2
      exit 2
    fi
    mkdir -p "$DEPLOY_BASE"
    chmod 700 "$DEPLOY_BASE"
    DEPLOYED_AT_UTC="$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
    BACKUP_PATH="$DEPLOY_BASE/backups/$RELEASE_ID/backup.tar.gz"
    cat > "$DEPLOY_BASE/current_release.json" <<EOF
{
  "commit_sha": "${COMMIT_SHA}",
  "release_id": "${RELEASE_ID}",
  "deployed_at_utc": "${DEPLOYED_AT_UTC}",
  "backup_path": "${BACKUP_PATH}"
}
EOF
    printf '%s release=%s sha=%s backup=%s\n' "$DEPLOYED_AT_UTC" "$RELEASE_ID" "$COMMIT_SHA" "$BACKUP_PATH" >> "$DEPLOY_BASE/deploy_history.log"
    chmod 600 "$DEPLOY_BASE/current_release.json" "$DEPLOY_BASE/deploy_history.log"
    echo "==> Recorded deployed release SHA: $COMMIT_SHA"
    ;;

  *)
    echo "FATAL: Unknown mode: $MODE" >&2
    exit 2
    ;;
esac
