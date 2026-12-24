#!/usr/bin/env bash
# Creates a store in $SITE_DIR and starts it at $WP_URL: WordPress in $WP_DIR, with Easy Digital Downloads and SatisPress
# installed with Composer, and a stand-in for Software Licensing. SatisPress has the version from composer.json.
set -euo pipefail

ci_directory=$(cd "$(dirname "$0")" && pwd)
satispress=$(jq -r '."require-dev"."thefrosty/satispress"' "$ci_directory/../../composer.json")

mkdir -p "$WP_DIR"
cd "$SITE_DIR"
cat > composer.json <<JSON
{
  "name": "ci/store",
  "repositories": [{"type": "composer", "url": "https://repo.wp-packages.org"}],
  "require": {"composer/installers": "^2.0", "thefrosty/satispress": "$satispress", "wp-plugin/easy-digital-downloads": "^3.5"},
  "extra": {"installer-paths": {"wordpress/wp-content/plugins/{\$name}/": ["type:wordpress-plugin"]}},
  "config": {"allow-plugins": {"composer/installers": true}}
}
JSON

cd "$WP_DIR"
wp core download
composer --working-dir="$SITE_DIR" install --no-interaction --no-progress

# Composer's autoloader is above the WordPress directory, like in Bedrock.
wp config create --dbname="$DB_NAME" --dbuser=root --dbpass=root --dbhost=127.0.0.1 --skip-check --extra-php <<'PHP'
require_once dirname(__DIR__) . '/vendor/autoload.php';
PHP
wp config set WP_DEBUG true --raw
wp config set WP_DEBUG_LOG true --raw
wp config set WP_DEBUG_DISPLAY false --raw

wp core install --url="$WP_URL" --title='Store' --admin_user=admin --admin_password=password \
  --admin_email=ci@example.com --skip-email
wp option update permalink_structure '/%postname%/'
# Without this, EDD's onboarding redirects the first admin request, which ends the next WP-CLI command without an error.
wp option update edd_onboarding_prevent_redirect 1
wp plugin activate easy-digital-downloads satispress
mkdir -p wp-content/mu-plugins
cp "$ci_directory/software-licensing.php" wp-content/mu-plugins/

address=${WP_URL#*//}
PHP_CLI_SERVER_WORKERS=4 nohup wp server --host="${address%:*}" --port="${address#*:}" > /tmp/wp-server.log 2>&1 &

for _ in $(seq 1 20); do curl --silent --output /dev/null "$WP_URL" && exit 0; sleep 0.5; done
echo "::error::The web server did not start."
exit 1
