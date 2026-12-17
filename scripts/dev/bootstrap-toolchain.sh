#!/usr/bin/env bash
# HotelFlow AI — user-local dev toolchain bootstrap (no root required).
# Installs into ./.tooling (git-ignored): static PHP CLI, Composer, Rust (rustup),
# and a pip-bundled PostgreSQL server. Idempotent: skips steps already done.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
T="$ROOT/.tooling"
mkdir -p "$T/bin" "$T/dl"
log() { echo "[$(date +%H:%M:%S)] $*"; }

PHP_VER="8.5.8"
PHP_URL="https://dl.static-php.dev/static-php-cli/bulk/php-${PHP_VER}-cli-linux-x86_64.tar.gz"

# ── 1. PHP (static CLI build) ─────────────────────────────────────────
if [ ! -x "$T/bin/php" ]; then
  log "downloading PHP ${PHP_VER} (static-php-cli bulk build)"
  curl -fsSL -A "hotelflow-bootstrap" "$PHP_URL" -o "$T/dl/php.tar.gz" || { log "FAIL php download"; exit 1; }
  mkdir -p "$T/php" && tar -xzf "$T/dl/php.tar.gz" -C "$T/php" || { log "FAIL php extract"; exit 1; }
  ln -sf "$T/php/php" "$T/bin/php"
else
  log "php already installed"
fi

# ── 2. Composer ───────────────────────────────────────────────────────
if [ ! -f "$T/bin/composer" ]; then
  log "downloading composer"
  curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$T/composer.phar" || { log "FAIL composer"; exit 1; }
  printf '#!/usr/bin/env bash\nexec "%s/php" "%s/composer.phar" "$@"\n' "$T/bin" "$T" > "$T/bin/composer"
  chmod +x "$T/bin/composer"
else
  log "composer already installed"
fi

# ── 3. Rust (rustup, minimal profile) ─────────────────────────────────
export RUSTUP_HOME="$T/rustup" CARGO_HOME="$T/cargo"
if [ ! -x "$T/cargo/bin/cargo" ]; then
  log "installing rustup (stable, minimal)"
  curl -fsSL https://sh.rustup.rs -o "$T/dl/rustup-init.sh" || { log "FAIL rustup download"; exit 1; }
  sh "$T/dl/rustup-init.sh" -y --no-modify-path --profile minimal --default-toolchain stable > "$T/dl/rustup.log" 2>&1 || { log "FAIL rustup"; tail -5 "$T/dl/rustup.log"; exit 1; }
  ln -sf "$T/cargo/bin/cargo" "$T/bin/cargo"
  ln -sf "$T/cargo/bin/rustc" "$T/bin/rustc"
else
  log "rust already installed"
fi

# ── 4. PostgreSQL (pip-bundled server in a venv) ──────────────────────
if [ ! -x "$T/pg-venv/bin/python" ]; then
  log "creating postgres venv"
  python3 -m venv "$T/pg-venv" && "$T/pg-venv/bin/pip" install -q pgserver > "$T/dl/pgserver.log" 2>&1 || { log "FAIL pgserver"; tail -5 "$T/dl/pgserver.log"; exit 1; }
else
  log "postgres venv already present"
fi

log "versions:"
"$T/bin/php" --version | head -1
"$T/bin/php" -r 'foreach (["pdo_pgsql","pgsql","mbstring","openssl","tokenizer","ctype","curl","fileinfo","zip","phar","dom","simplexml","xmlwriter","sodium","bcmath","intl","pcntl","posix","readline","session","gd","exif"] as $e) echo $e, "=", extension_loaded($e) ? "yes" : "NO", " "; echo PHP_EOL;'
"$T/bin/php" "$T/composer.phar" --version 2>/dev/null | head -1
"$T/cargo/bin/cargo" --version
"$T/pg-venv/bin/python" -m pgserver --help 2>&1 | head -12
log "DONE"
