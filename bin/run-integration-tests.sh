#!/usr/bin/env bash
#
# Drives the integration phpunit suite inside the wp-env cli container.
# Integration tests boot real WordPress (wp-load.php) and need the
# wp-env MariaDB + PHP runtime; running phpunit on the host would fail
# to require wp-load.php.
#
# The suite boots the DEV site's WordPress (the port-8888 site in the
# `…-cli-1` container), so a full run overwrites the dev site's
# `smly_rec_*` options with fixture values (`re-fixture.test`, fixture
# tenant "MiuMjau") — the F3-53 / LESSONS §2.17 failure mode that twice
# destroyed the real sandbox engine connection. This wrapper therefore
# (PRO-1240, guard logic shared via bin/lib-smly-snapshot.sh since
# PRO-1256):
#   1. snapshots the dev site's `smly_rec_*` options to a durable file
#      OUTSIDE the repo (~/.local/state/smaily-connect/, mode 600 — it
#      contains the encrypted API key) before the suite, never
#      overwriting a good snapshot with a fixture/empty one;
#   2. after the suite (even on failure — EXIT trap), restores the
#      options secret-safely (JSON piped over STDIN into
#      `docker exec -i … wp eval-file bin/restore-smly-rec-options.php`,
#      never on a command line) and prints the restored tenant_name,
#      warning loudly on "MiuMjau" (production) or a fixture value.
#   The same two steps guard the dev site's Smaily settings, which
#   EnvScrub::reset() deletes too (see bin/lib-smly-snapshot.sh).
#
# Usage:
#   bash bin/run-integration-tests.sh [--filter Pattern]
#   bash bin/run-integration-tests.sh --restore-only
#
# --restore-only skips the suite entirely and restores the dev site's
# smly_rec_* connection from the durable snapshot — for recovering after
# a hand-rolled phpunit run or a walk that scrubbed the connection
# (PRO-1256). Prints only non-secret fields (tenant_name, base URL,
# connected, row counts).
#
# Exit codes (suite's own exit code is preserved):
#   0 — all tests passed (or --restore-only restored successfully)
#   1 — at least one test failed (or the --restore-only restore failed)
#   1 — also: phpunit exited 0 but its output shows no test ran
#   2 — no running wp-env mounts this checkout (start it with
#       `npx @wordpress/env start`, or name the dev cli container in
#       WP_ENV_CLI_CONTAINER)
#   3 — --restore-only found no usable snapshot (of either set)
#   4 — SMAILY_CONNECT_TEST_ORDER_STORAGE is set to something other than
#       legacy or hpos
#
# SMAILY_CONNECT_TEST_ORDER_STORAGE=legacy|hpos (optional, PRO-3435) is passed
# into the container; the suite bootstrap then refuses to run unless that is
# the active WooCommerce order storage. Unset, the suite prints the storage it
# runs on and runs on it. CI sets it per matrix leg after switching storage.
#

set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# Shared smly_rec_* snapshot/restore guard + docker helpers (PRO-1240/1256).
# shellcheck source=bin/lib-smly-snapshot.sh
source "${PROJECT_DIR}/bin/lib-smly-snapshot.sh"

PLUGIN_PATH_IN_CONTAINER="$SMLY_PLUGIN_PATH_IN_CONTAINER"

ORDER_STORAGE_ENV=""
case "${SMAILY_CONNECT_TEST_ORDER_STORAGE:-}" in
  '') ;;
  legacy|hpos) ORDER_STORAGE_ENV="-e SMAILY_CONNECT_TEST_ORDER_STORAGE=${SMAILY_CONNECT_TEST_ORDER_STORAGE}" ;;
  *)
    echo "SMAILY_CONNECT_TEST_ORDER_STORAGE must be legacy or hpos." >&2
    exit 4
    ;;
esac

# The dev cli container whose plugin mount is this checkout, or the one
# WP_ENV_CLI_CONTAINER names; none prints why and the running ones.
if ! CONTAINER_NAME=$(smly_find_cli_container); then
  exit 2
fi
SMLY_CLI_CONTAINER="$CONTAINER_NAME"

# ---------------------------------------------------------------------------
# --restore-only: restore the dev connection from the durable snapshot
# without running the suite (PRO-1256).
# ---------------------------------------------------------------------------
if [[ "${1:-}" == "--restore-only" ]]; then
  rc=0
  smly_restore_from_durable_snapshot || rc=$?
  exit "$rc"
fi

smly_snapshot_options
trap smly_restore_options EXIT

echo "Running integration suite inside container: $CONTAINER_NAME"

# We pass through any extra CLI args (e.g. --filter) so a developer
# can iterate on a single test class without re-running the whole
# suite. Each arg is single-quoted into the sg-docker command string
# so the host shell doesn't interpret regex chars (e.g. "|") as
# pipeline separators.
QUOTED_ARGS=""
for arg in "$@"; do
  # Escape single quotes inside the arg before wrapping.
  escaped=${arg//\'/\'\\\'\'}
  QUOTED_ARGS="${QUOTED_ARGS} '${escaped}'"
done

# -d memory_limit: WP 7.0 core is heavier than 6.9 — the suite exhausted
# the container's 128M default during in-process REST dispatch when the
# baseline moved to WP 7.0 (2026-06-11). 512M gives ample headroom.
CMD="docker exec ${ORDER_STORAGE_ENV} \"$CONTAINER_NAME\" \
  php -d memory_limit=512M \"$PLUGIN_PATH_IN_CONTAINER/vendor/bin/phpunit\" \
    --configuration \"$PLUGIN_PATH_IN_CONTAINER/phpunit.integration.xml.dist\" \
    ${QUOTED_ARGS}"

# No `exec` here (it would skip the EXIT trap and the restore): run the
# suite, remember its exit code, let the trap restore, then exit with it.
#
# phpunit's stdout is also kept, so a run that exits 0 without running a
# test (no "OK (…)" / "Tests: …" summary — e.g. "No tests executed!" from a
# filter that matches nothing) fails instead of reading green.
suite_out=$(mktemp)
suite_rc=0
smly_run_docker "$CMD" | tee "$suite_out" || suite_rc=${PIPESTATUS[0]}
if [[ "$suite_rc" == "0" ]] && ! grep -qE 'OK \(|Tests: [0-9]' "$suite_out"; then
  echo "phpunit exited 0 but ran no tests — failing the run." >&2
  suite_rc=1
fi
rm -f "$suite_out"

exit "$suite_rc"
