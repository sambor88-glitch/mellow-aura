#!/usr/bin/env bash
# Every CI job starts here: PHP 8.4 and Composer on top of the Playwright image (Ubuntu, Node, Chromium),
# then the PHP and npm packages, the built assets and .env. Used by .gitlab-ci.yml.
set -euo pipefail

export DEBIAN_FRONTEND=noninteractive
. /etc/os-release

# The key of ppa:ondrej/php comes from the keyserver by its full fingerprint, so the package source is pinned.
apt-get update -qq
apt-get install -yqq --no-install-recommends ca-certificates curl gnupg unzip git openssl > /dev/null
curl -fsSL --retry 3 'https://keyserver.ubuntu.com/pks/lookup?op=get&search=0xB8DC7E53946656EFBCE4C1DD71DAEAAB4AD4CAB6' \
    | gpg --dearmor --yes -o /usr/share/keyrings/ondrej-php.gpg
echo "deb [signed-by=/usr/share/keyrings/ondrej-php.gpg] https://ppa.launchpadcontent.net/ondrej/php/ubuntu ${VERSION_CODENAME} main" \
    > /etc/apt/sources.list.d/ondrej-php.list
apt-get update -qq
apt-get install -yqq --no-install-recommends \
    php8.4-cli php8.4-bcmath php8.4-curl php8.4-gd php8.4-intl php8.4-mbstring php8.4-mysql php8.4-sqlite3 php8.4-xml php8.4-zip \
    > /dev/null

curl -fsSL --retry 3 https://getcomposer.org/installer -o /tmp/composer-setup.php
expected=$(curl -fsSL --retry 3 https://composer.github.io/installer.sig)
echo "${expected}  /tmp/composer-setup.php" | sha384sum --check --quiet
php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer

export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-interaction --prefer-dist --no-progress
npm ci --no-audit --no-fund
# Views load assets through @vite, so the tests need the built manifest.
npm run build

cp .env.example .env
php artisan key:generate
