# StyroQ Production-Safe CI/CD Pipeline

This repository uses a single consolidated GitHub Actions workflow ([`.github/workflows/ci-cd.yml`](../.github/workflows/ci-cd.yml)) for continuous integration, release packaging, and production deployment to FastComet cPanel (`/home/styroqco/public_html`).

## Workflow: `StyroQ CI/CD`

- **Single consolidated workflow** ([`.github/workflows/ci-cd.yml`](../.github/workflows/ci-cd.yml))
  - Replaces the previous separate `ci.yml` and `deploy-production.yml` workflows.
  - **`verify-and-package` job** (`styroq-verify-*` concurrency; cancels in-progress runs on pull requests only):
    - Installs Composer and npm dependencies strictly from `composer.lock` and `package-lock.json` on PHP 8.4 and Node.js 22.
    - Verifies the MyFatoorah SDK self-updater guard (`vendor/myfatoorah/library/.mf-env` = `development`).
    - Runs `composer audit --locked` and `npm audit --omit=dev`.
    - Builds Vite with the verified public env vars (`VITE_APP_NAME=STYROQ`, `VITE_DEFAULT_LOCALE=en`, `VITE_FALLBACK_LOCALE=en`, `VITE_SUPPORTED_LOCALES=en,ar`, `VITE_STORAGE_PATH=storages`, `STORAGE_PATH=storages`) and mirrors `public/build/` to `build/`.
    - Runs PHPUnit against an isolated in-memory SQLite database (`APP_URL=http://localhost`, `memory_limit=512M`).
    - For `push` to `main` and manual `dry-run`/`deploy` runs only, reinstalls production Composer dependencies (`--no-dev --optimize-autoloader`), re-checks the MyFatoorah guard, runs `scripts/deploy/build-release-payload.sh`, and uploads the verified `styroq-release-payload` artifact once.
  - **`deploy` job** (`needs: verify-and-package`, `if: needs.verify-and-package.outputs.should_deploy == 'true'`):
    - Uses concurrency group `production-styroq-deploy` (`cancel-in-progress: false`) and the GitHub `production` environment (`https://styroq.com`) to prevent simultaneous production deployments.
    - Downloads and deploys the exact verified `styroq-release-payload` artifact built by `verify-and-package`.
    - Enforces `origin/main` as the single source of truth (rejects commits not reachable from `origin/main`).
    - Preserves dedicated SSH key & `known_hosts` verification, scoped backup outside `public_html`, automatic rollback on failure, post-deployment health checks, and cleanup.

## Triggers

| Trigger | Verification & Audits | Packaging | Deployment |
| --- | --- | --- | --- |
| `push` to `main` (code changes) | Yes (once) | Yes (once) | Automatic live deploy to FastComet |
| `push` to `main` (docs-only: `gabour-styroq-dev-documentation.md`, `**.md`, `docs/**`) | Skipped (`paths-ignore`) | Skipped | Skipped (no redeployment) |
| `pull_request` to `main` | Yes (once) | Skipped | Skipped (never deploys) |
| `workflow_dispatch` (`mode: dry-run`, default) | Yes (once) | Yes (once) | Dry-run rsync preview (zero writes inside `public_html`) |
| `workflow_dispatch` (`mode: deploy`) | Yes (once) | Yes (once) | Live deploy (requires `confirm_production: DEPLOY-STYROQ-PRODUCTION`) |
| `workflow_dispatch` (`mode: verify-only`) | Yes (once) | Skipped | Skipped |

Normal pushes to `main` do **not** require a separate manual dry-run or confirmation phrase. Manual `dry-run` / `deploy` / `verify-only` modes remain available for maintenance.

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

## Deployment, Dry-Run & Rollback

1. **Standard release (push to `main`):** Pushing non-documentation changes to `main` runs `verify-and-package` once and automatically proceeds to `deploy` only if all checks, audits, Vite build, and payload assembly succeed.
2. **Maintenance dry-run:** Open **Actions → StyroQ CI/CD → Run workflow**, keep `mode: dry-run`, leave `confirm_production` blank. Inspect the `rsync -azn --itemize-changes` output to confirm only application-managed files and dual Vite build directories would change.
3. **Maintenance live deploy:** Run with `mode: deploy` and `confirm_production: DEPLOY-STYROQ-PRODUCTION`.
4. **Backup & SHA recording:** Live deployments create a scoped backup under `/home/styroqco/_deploy/backups/<release_id>/backup.tar.gz`, sync allowlisted paths, refresh safe caches (`optimize:clear`, `package:discover`, `view:cache`), run HTTPS health checks against `https://styroq.com`, and record the deployed commit SHA in `/home/styroqco/_deploy/current_release.json` and `deploy_history.log`.
5. **Rollback:** If deployment or health checks fail after backup creation, the workflow automatically runs `scripts/deploy/remote-deploy.sh --rollback --release-id <release_id>`. Manual rollback can be run over SSH with the same command (restores code/assets from the backup tarball without touching `.env`, storage, uploads, WordPress, or the database).

## Strict Production Safeguards

- **Never** executes database migrations, archived legacy migrations (`database/legacy-migrations/`), `migrate:fresh`, `migrate:rollback`, or seeders.
- **Never** runs `config:cache` or `route:cache` due to verified legacy compatibility issues.
- **Preserves** `.env`, `.htaccess`, `public/.htaccess`, `storage/`, Passport keys, MyFatoorah credentials, uploaded media, WordPress `blog/`, Apache/PHP config, and cron jobs.
- **Preserves** both Vite build directories (`build/` and `public/build/`) and keeps checkout publicly accessible (`health-check.sh` fails on `500`/`503`).
- **No** unrestricted destructive `rsync` on `public_html` — `--delete` is scoped only to code-only directories (`app`, `config`, `database`, `lang`, `resources`, `routes`, `vendor`, `build`, `public/build`, and `bootstrap` excluding `cache/`).
