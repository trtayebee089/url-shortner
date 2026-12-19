#!/bin/sh
set -eu
base='/home/u246888667/domains/247.bd/bio-release-20261103-r1'
root='/home/u246888667/domains/247.bd/public_html/api'
phpbin=/opt/alt/php84/usr/bin/php
mode="${1:-prepare}"
if [ -f "$base/$mode-shell.done" ]; then exit 0; fi
case "$mode" in
  prepare)
    "$phpbin" "$base/bio-release.php" prepare
    ;;
  install)
    test -f "$base/prepare.done"
    cd "$root"
    "$phpbin" "$base/composer.phar" dump-autoload --optimize --dev --no-scripts --no-interaction
    "$phpbin" artisan config:clear
    "$phpbin" artisan route:clear
    "$phpbin" artisan migrate --path="$base/backend/database/migrations/2026_11_03_000000_create_bio_pages.php" --realpath --force --no-interaction
    "$phpbin" "$base/bio-release.php" install
    "$phpbin" "$base/composer.phar" dump-autoload --optimize --dev --no-scripts --no-interaction
    "$phpbin" artisan config:clear
    "$phpbin" artisan route:clear
    "$phpbin" artisan config:cache
    "$phpbin" artisan route:cache
    "$phpbin" artisan queue:restart
    "$phpbin" artisan route:list --path=bio
    printf 'ready\n' > "$base/backend-ready.done"
    ;;
  enable)
    "$phpbin" "$base/bio-release.php" enable
    cd "$root"
    "$phpbin" artisan config:cache
    "$phpbin" artisan queue:restart
    ;;
  status) "$phpbin" "$base/bio-release.php" status ;;
  *) exit 1 ;;
esac
printf 'complete\n' > "$base/$mode-shell.done"
