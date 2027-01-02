#!/usr/bin/env bash
set -euo pipefail
trap "docker logs shalo-caddy-qa 2>&1 || true; docker rm -f shalo-caddy-qa shalo-caddy-upstream >/dev/null 2>&1 || true; docker network rm shalo-caddy-qa >/dev/null 2>&1 || true" EXIT
docker network create shalo-caddy-qa
docker run -d --name shalo-caddy-upstream --network shalo-caddy-qa --network-alias nginx nginx:stable-alpine
printf "%s\n" "qa.localhost {" "  tls internal" "  header Strict-Transport-Security max-age=86400" "  reverse_proxy nginx:80 {" "    header_up X-Shalo-External 1" "  }" "}" > /tmp/Caddyfile.qa
docker run -d --name shalo-caddy-qa --network shalo-caddy-qa -p 127.0.0.1:18080:80 -p 127.0.0.1:18443:443 -v /tmp/Caddyfile.qa:/etc/caddy/Caddyfile:ro shalo-caddy:qa
curl --retry 30 --retry-all-errors --retry-connrefused --retry-delay 2 --connect-timeout 5 --max-time 10 -ksSf --resolve qa.localhost:18443:127.0.0.1 https://qa.localhost:18443/ | grep -q "Welcome to nginx"
curl -ksSfI --resolve qa.localhost:18443:127.0.0.1 https://qa.localhost:18443/ | grep -qi "strict-transport-security: max-age=86400"
curl -sSI --resolve qa.localhost:18080:127.0.0.1 http://qa.localhost:18080/ | grep -q "308"
echo CADDY_RUNTIME_TEST_PASS
