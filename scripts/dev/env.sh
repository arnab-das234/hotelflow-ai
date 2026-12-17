#!/usr/bin/env bash
# Source this file: `source scripts/dev/env.sh`
# Puts the user-local toolchain (.tooling) on PATH for the current shell.
_HF_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
export HOTELFLOW_ROOT="$_HF_ROOT"
export PATH="$_HF_ROOT/.tooling/bin:$PATH"
export CARGO_HOME="$_HF_ROOT/.tooling/cargo"
export RUSTUP_HOME="$_HF_ROOT/.tooling/rustup"
export HOTELFLOW_PGDATA="$_HF_ROOT/.tooling/pgdata"
unset _HF_ROOT
