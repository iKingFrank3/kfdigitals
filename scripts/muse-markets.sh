#!/usr/bin/env bash
# Muse market discovery — find under-served high-demand service markets,
# research them with live data, score, and (optionally) auto-publish sites.
#
# Usage:
#   ./scripts/muse-markets.sh FILE.csv            # discover + research + score
#   ./scripts/muse-markets.sh FILE.csv --dry-run  # preview, zero API spend
#   ./scripts/muse-markets.sh FILE.csv --approve=55 --publish --template=5
#
# CSV columns: service,geo_type,city,state,county,zip,metro
#   geo_type: city | county | zip | metro | cbsa
# See data/muse-candidates.example.csv.
set -euo pipefail
cd "$(dirname "$0")/.."
FILE="${1:?usage: muse-markets.sh <file> [--dry-run] [--approve=N] [--publish] [--template=N]}"
shift
php spark growth:muse "$FILE" "$@"
