#!/usr/bin/env bash
#
# Destroy the e2e database, WordPress files, and seeded state, then recreate
# everything from scratch.
#
set -euo pipefail

E2E_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

docker compose -f "${E2E_DIR}/docker-compose.yml" down -v --remove-orphans
rm -rf "${E2E_DIR}/.state" "${E2E_DIR}/.auth"
bash "${E2E_DIR}/bin/setup.sh"
