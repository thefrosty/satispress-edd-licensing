#!/usr/bin/env bash
# Checks what customers can do with their license keys at $WP_URL, and installs a product with Composer.
set -euo pipefail

host=${WP_URL#*//}

expect() {
  local status
  status=$(curl --silent --output /dev/null --write-out '%{http_code}' "${@:3}" "$WP_URL/satispress$2")
  if [ "$status" != "$1" ]; then
    echo "::error::$2 returned $status instead of $1 with: ${*:3}"
    exit 1
  fi
  echo "$status $2 ${*:3}"
}

expect 401 /packages.json
expect 401 /packages.json --user unknown-key:license
expect 401 /packages.json --user disabled-key:license
expect 401 /packages.json --user expired-key:license
expect 401 /premium-plugin/1.2.0 --user expired-key:license
expect 200 /packages.json --user active-key:license
expect 200 /p2/satispress/premium-plugin.json --user active-key:license
expect 200 /premium-plugin/1.2.0 --user active-key:license
expect 404 /p2/satispress/other-plugin.json --user active-key:license
expect 403 /other-plugin/2.0.0 --user active-key:license

packages=$(curl --silent --user active-key:license "$WP_URL/satispress/packages.json" | jq -c '."available-packages"')
if [ "$packages" != '["satispress/premium-plugin"]' ]; then
  echo "::error::packages.json has $packages"
  exit 1
fi

project=$(mktemp -d)
cd "$project"
cat > composer.json <<JSON
{
  "repositories": {"store": {"type": "composer", "url": "$WP_URL/satispress/"}},
  "require": {"composer/installers": "^2.0", "satispress/premium-plugin": "^1.0"},
  "config": {"allow-plugins": {"composer/installers": true}, "secure-http": false}
}
JSON
export COMPOSER_AUTH="{\"http-basic\": {\"$host\": {\"username\": \"active-key\", \"password\": \"license\"}}}"
composer update --no-interaction --no-progress --no-cache
test -f wp-content/plugins/premium-plugin/premium-plugin.php
