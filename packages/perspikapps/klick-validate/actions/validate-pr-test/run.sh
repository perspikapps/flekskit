#!/usr/bin/env bash

set -euo pipefail

cp .env.example .env || cp .env.testing .env || echo "No environment file template found"

if [[ -f "artisan" ]]; then
  php artisan key:generate --ansi
  php artisan config:clear
  php artisan config:cache
  php artisan migrate --force
fi

if [[ -f "./vendor/bin/pest" ]]; then
  ./vendor/bin/pest --coverage-clover coverage.xml
elif [[ -f "./vendor/bin/phpunit" ]]; then
  ./vendor/bin/phpunit --coverage-clover coverage.xml
else
  echo "No test runner found" >&2
  exit 1
fi
