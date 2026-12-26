# StyroQ Production-Safe CI/CD Pipeline

This repository uses GitHub Actions for continuous integration and manually gated production deployment to FastComet cPanel (`/home/styroqco/public_html`).

## Workflows

- **CI** ([`.github/workflows/ci.yml`](../.github/workflows/ci.yml))
  - Runs on every `push` and `pull_request` to `main` (and `workflow_dispatch`).
  - Installs Composer and npm dependencies strictly from `composer.lock` and `package-lock.json` on PHP 8.4 and Node.js 22.
  - Verifies the MyFatoorah SDK self-updater guard (`vendor/myfatoorah/library/.mf-env` = `development`).
  - Runs `composer audit --locked` and `npm audit --omit=dev`.
  - Builds Vite with the verified public env vars (`VITE_APP_NAME=STYROQ`, `VITE_DEFAULT_LOCALE=en`, `VITE_FALLBACK_LOCALE=en`, `VITE_SUPPORTED_LOCALES=en,ar`, `VITE_STORAGE_PATH=storages`, `STORAGE_PATH=storages`) and mirrors `public/build/` to `build/`.
  - Runs PHPUnit against an isolated in-memory SQLite database (`APP_URL=http://localhost`, `memory_limit=512M`).

- **Deploy Production (Manual)** ([`.github/workflows/deploy-production.yml`](../.github/workflows/deploy-production.yml))
  - Triggered **manually only** via `workflow_dispatch`. Automatic deployment on push to `main` is intentionally disabled until manual dry-run and live deployment verification are complete.
  - Enforces `origin/main` as the single source of truth (rejects commits not reachable from `origin/main`).
  - Uses concurrency group `production-styroq-deploy` (`cancel-in-progress: false`) to prevent simultaneous production deployments.
  - Supports `dry-run` (default, zero writes inside `public_html`) and `deploy` (requires `confirm_production` set to `DEPLOY-STYROQ-PRODUCTION`).

## Required GitHub Secrets

Configure these under **Settings → Environments → production** (or **Repository Secrets**):

| Secret | Description |
| --- | --- |
| `FASTCOMET_SSH_HOST` | FastComet server hostname or IP (e.g., `styroq.com` or assigned node hostname) |
| `FASTCOMET_SSH_PORT` | SSH port confirmed in cPanel / FastComet (TCP probe on 2026-12-26 showed port `22` open with OpenSSH 9.9 and port `17177` closed) |
| `FASTCOMET_SSH_USER` | cPanel SSH username (`styroqco`) |
| `FASTCOMET_SSH_PRIVATE_KEY` | Dedicated Ed25519 SSH private key authorized ONLY for deployment |
| `FASTCOMET_SSH_KNOWN_HOSTS` | Trusted `known_hosts` entry verified out-of-band via cPanel/FastComet support |

Optional GitHub Actions **Variables**:

- `FASTCOMET_APP_PATH` (default: `/home/styroqco/public_html`)
- `FASTCOMET_DEPLOY_BASE` (default: `/home/styroqco/_deploy`)
- `FASTCOMET_PHP_BIN` (default: `ea-php84`)

## Server Setup in FastComet cPanel

1. In cPanel **SSH Access → Manage SSH Keys**, generate or import a dedicated Ed25519 deploy key (e.g., `styroq_github_deploy`), then **Authorize** the public key.
2. Obtain the server's **trusted SSH host key fingerprint** from FastComet support or cPanel Terminal (`cat /etc/ssh/ssh_host_ed25519_key.pub` or `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub`). Do **not** blindly trust an unverified `ssh-keyscan` output.
3. Format `FASTCOMET_SSH_KNOWN_HOSTS` with the exact host and verified public key (for non-22 ports, use `[host]:port <type> <key>`).
4. Store the private key and all credentials exclusively in GitHub Secrets and delete any temporary local copy.
5. Verify `/home/styroqco/public_html` retains `.env`, `.htaccess`, `public/.htaccess`, `storage/oauth-private.key`, `storage/oauth-public.key`, and `blog/`, and that `ea-php84` and `rsync` are available in the SSH shell.

## Dry-Run, Deploy & Rollback

1. **Dry-run first:** Open **Actions → Deploy Production (Manual) → Run workflow**, keep `mode: dry-run`, leave `confirm_production` blank. Inspect the `rsync -azn --itemize-changes` output to confirm only application-managed files and dual Vite build directories would change.
2. **Live deploy:** Run with `mode: deploy` and `confirm_production: DEPLOY-STYROQ-PRODUCTION`. The workflow creates a scoped backup under `/home/styroqco/_deploy/backups/<release_id>/backup.tar.gz`, syncs allowlisted paths, refreshes safe caches (`optimize:clear`, `package:discover`, `view:cache`), runs HTTPS health checks against `https://styroq.com`, and records the deployed commit SHA in `/home/styroqco/_deploy/current_release.json` and `deploy_history.log`.
3. **Rollback:** If deployment or health checks fail after backup creation, the workflow automatically runs `scripts/deploy/remote-deploy.sh --rollback --release-id <release_id>`. Manual rollback can be run over SSH with the same command (restores code/assets from the backup tarball without touching `.env`, storage, uploads, WordPress, or the database).

## Strict Production Safeguards

- **Never** executes database migrations, archived legacy migrations (`database/legacy-migrations/`), `migrate:fresh`, `migrate:rollback`, or seeders.
- **Never** runs `config:cache` or `route:cache` due to verified legacy compatibility issues.
- **Preserves** `.env`, `.htaccess`, `public/.htaccess`, `storage/`, Passport keys, MyFatoorah credentials, uploaded media, WordPress `blog/`, Apache/PHP config, and cron jobs.
- **Preserves** both Vite build directories (`build/` and `public/build/`) and keeps checkout publicly accessible (`health-check.sh` fails on `500`/`503`).
- **No** unrestricted destructive `rsync` on `public_html` — `--delete` is scoped only to code-only directories (`app`, `config`, `database`, `lang`, `resources`, `routes`, `vendor`, `build`, `public/build`, and `bootstrap` excluding `cache/`).

## Enabling Automatic Deployment Later

Only after a successful manual `dry-run` and verified live `deploy`, you may uncomment the `push: branches: [main]` trigger in `.github/workflows/deploy-production.yml` and remove the `confirm_production` gate if desired while keeping the GitHub `production` environment protection rules active.
