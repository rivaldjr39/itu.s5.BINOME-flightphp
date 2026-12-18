#!/bin/bash
set -eu

BASE="${BASE_URL:-http://localhost:8000/api/V1}"

curl -sS "$BASE/torrents" > /tmp/v1_liste.json
curl -sS "$BASE/torrents/1" > /tmp/v1_une.json
curl -sS "$BASE/torrents/999999" > /tmp/v1_404.json
curl -sS -X POST -H 'Content-Type: application/json' \
    -d '{"title":"Regression test"}' "$BASE/torrents" > /tmp/v1_creation.json
curl -sS -X POST -H 'Content-Type: application/json' \
    -d '{' "$BASE/torrents" > /tmp/v1_validation.json
curl -sS -X DELETE "$BASE/torrents/999999" > /tmp/v1_suppression.json