#!/bin/bash
set -euo pipefail

php-fpm --daemonize
exec nginx -g 'daemon off;'
