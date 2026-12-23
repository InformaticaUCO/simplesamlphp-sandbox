#!/bin/bash
# Full SAML login of the local SP against the local IdP, from inside the container: docker compose exec sandbox smoke
# SMOKE_USER and SMOKE_PASSWORD pick the user, student by default.
set -euo pipefail

base="${SSP_BASEURL%/}/simplesaml"
jar=$(mktemp)
trap 'rm -f "$jar"' EXIT
# URLs carry SSP_BASEURL, the address outside the container; Nginx listens on port 80 inside.
fetch() { curl -fsS --connect-to ::127.0.0.1:80 -b "$jar" -c "$jar" "$@"; }
field() { sed -n "s/.*name=\"$1\" value=\"\([^\"]*\)\".*/\1/p" | head -1; }

fetch -o /dev/null "$base/module.php/saml/idp/metadata"

# Checked without -L: SimpleSAMLphp's next redirect restores the port and would hide a wrong one here.
for url in "${SSP_BASEURL%/}/" "$base"; do
    target=$(fetch -o /dev/null -w '%{redirect_url}' "$url")
    [[ "$target" == "$base/" ]] || { echo "smoke: $url redirects to $target" >&2; exit 1; }
done
fetch -o /dev/null "$base/"

# SP -> IdP -> login form.
return_to="$base/module.php/core/welcome"
form_url=$(fetch -L -o /dev/null -w '%{url_effective}' -G "$base/module.php/saml/sp/login/default-sp" \
    --data-urlencode "ReturnTo=$return_to")
auth_state=$(sed -n 's/.*[?&]AuthState=\([^&]*\).*/\1/p' <<< "$form_url")
[[ -n "$auth_state" ]] || { echo "smoke: no login form, ended at $form_url" >&2; exit 1; }

# Credentials -> auto-submit form carrying the SAMLResponse.
response_page=$(fetch -L "$form_url" \
    --data-urlencode "username=${SMOKE_USER:-student}" --data-urlencode "password=${SMOKE_PASSWORD:-studentpass}")
saml_response=$(field SAMLResponse <<< "$response_page")
relay_state=$(field RelayState <<< "$response_page")
[[ -n "$saml_response" ]] || { echo "smoke: login did not return a SAMLResponse" >&2; exit 1; }

# The ACS only sends the browser on to ReturnTo once it has accepted the assertion.
landed=$(fetch -L -o /dev/null -w '%{url_effective}' "$base/module.php/saml/sp/saml2-acs.php/default-sp" \
    --data-urlencode "SAMLResponse=$saml_response" --data-urlencode "RelayState=$relay_state")
[[ "$landed" == "$return_to" ]] || { echo "smoke: ACS ended at $landed" >&2; exit 1; }

echo "smoke: ok"
