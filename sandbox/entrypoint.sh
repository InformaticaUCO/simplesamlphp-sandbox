#!/bin/bash
set -euo pipefail
shopt -s nullglob

# A mounted module brings its own SimpleSAMLphp in vendor/, pinned by its composer.lock.
if [[ -z "${SSP_ROOT:-}" ]]; then
    if [[ -d /app/vendor/simplesamlphp/simplesamlphp/public ]]; then
        SSP_ROOT=/app/vendor/simplesamlphp/simplesamlphp
    else
        SSP_ROOT=/opt/simplesamlphp
    fi
fi
export SSP_ROOT

state=/var/sandbox
rm -rf "$state/config" "$state/metadata" "$state/cache"
mkdir -p "$state"/{config,metadata,cert,cache,tmp,data,log}

# Files the sandbox ships include their /overrides namesake themselves; any other override is copied as is.
for kind in config metadata; do
    cp /sandbox/"$kind"/*.php "$state/$kind/"
    for file in /overrides/"$kind"/*; do
        [[ -e "/sandbox/$kind/$(basename "$file")" ]] || cp "$file" "$state/$kind/"
    done
done

if [[ ! -f "$state/cert/server.key" ]]; then
    openssl req -x509 -newkey rsa:2048 -nodes -days 3650 -subj '/CN=simplesamlphp-sandbox' \
        -keyout "$state/cert/server.key" -out "$state/cert/server.crt" 2>/dev/null
fi

SSP_ADMIN_HASH=$(php -r 'echo password_hash(getenv("SSP_ADMIN_PASSWORD"), PASSWORD_DEFAULT);')
export SSP_ADMIN_HASH

sed "s|@SSP_ROOT@|$SSP_ROOT|g" /sandbox/nginx.conf > /etc/nginx/conf.d/sandbox.conf

chown -R www-data:www-data "$state"
chmod 600 "$state/cert/server.key"

echo "simplesamlphp-sandbox: SimpleSAMLphp from $SSP_ROOT at $SSP_BASEURL/simplesaml/" >&2
IFS=',' read -ra modules <<< "$SSP_MODULES"
for module in "${modules[@]}"; do
    module="${module// /}"
    [[ -z "$module" || -d "$SSP_ROOT/modules/$module" ]] \
        || echo "simplesamlphp-sandbox: warning: module '$module' not found in $SSP_ROOT/modules" >&2
done

exec "$@"
