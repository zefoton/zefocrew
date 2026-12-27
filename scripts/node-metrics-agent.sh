#!/usr/bin/env bash
set -euo pipefail

# Zefoton Production Node Metrics Reporter (runs via cron every 5 minutes)
# Usage: ZEFOCREW_URL="http://zefocrew-host:5284" NODE_NAME="node-1" NODE_TOKEN="..." ./node-metrics-agent.sh

ZEFOCREW_URL="${ZEFOCREW_URL:?ZEFOCREW_URL is required}"
NODE_NAME="${NODE_NAME:-$(hostname)}"
NODE_TOKEN="${NODE_TOKEN:?NODE_TOKEN is required}"
SSL_DOMAIN="${SSL_DOMAIN:-}"

CPU_PERCENT=$(awk '/^cpu /{u=$2+$4; t=$2+$4+$5; if (NR==1){u1=u; t1=t;} else printf "%.2f", ($2+$4-u1)*100/($2+$4+$5-t1);}' <(grep '^cpu ' /proc/stat) <(sleep 1; grep '^cpu ' /proc/stat))
RAM_PERCENT=$(free | awk '/Mem:/ {printf "%.2f", $3/$2 * 100.0}')
DISK_PERCENT=$(df -P / | awk 'NR==2 {gsub("%","",$5); print $5}')
UPTIME_SECONDS=$(awk '{print int($1)}' /proc/uptime)

SSL_DAYS=999
if [[ -n "$SSL_DOMAIN" ]]; then
  EXPIRY_DATE=$(echo | openssl s_client -servername "$SSL_DOMAIN" -connect "${SSL_DOMAIN}:443" 2>/dev/null | openssl x509 -noout -enddate 2>/dev/null | cut -d= -f2 || true)
  if [[ -n "$EXPIRY_DATE" ]]; then
    EXPIRY_EPOCH=$(date -d "$EXPIRY_DATE" +%s)
    NOW_EPOCH=$(date +%s)
    SSL_DAYS=$(( (EXPIRY_EPOCH - NOW_EPOCH) / 86400 ))
  fi
fi

PAYLOAD=$(cat <<JSON
{
  "node_name": "${NODE_NAME}",
  "cpu_percent": ${CPU_PERCENT:-0},
  "ram_percent": ${RAM_PERCENT:-0},
  "disk_percent": ${DISK_PERCENT:-0},
  "uptime_seconds": ${UPTIME_SECONDS:-0},
  "ssl_days_remaining": ${SSL_DAYS}
}
JSON
)

curl -fsS -X POST "${ZEFOCREW_URL}/api/metrics/report" \
  -H "Authorization: Bearer ${NODE_TOKEN}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "$PAYLOAD"
