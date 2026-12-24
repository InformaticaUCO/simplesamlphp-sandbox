# SimpleSAMLphp Sandbox

A disposable SimpleSAMLphp 2.x node for developing modules and for CI. It acts as both IdP and SP against itself, with test users, so a full SAML login works out of the box. It serves SimpleSAMLphp with Nginx and PHP-FPM, as in SimpleSAMLphp's install guide.

**Never use it in production:** keys are generated per container, the secret salt is public and it serves plain HTTP.

## Standalone

```sh
docker run --rm -p 127.0.0.1:8080:80 ghcr.io/informaticauco/simplesamlphp-sandbox
```

Open <http://localhost:8080/simplesaml/>. The admin password is `admin`.

| User | Password |
|---|---|
| `student` | `studentpass` |
| `employee` | `employeepass` |

To log in through the local SP: <http://localhost:8080/simplesaml/module.php/saml/sp/login/default-sp?ReturnTo=http://localhost:8080/simplesaml/module.php/core/welcome>

Without a module mounted, it runs the SimpleSAMLphp bundled in the image (see `SSP_VERSION` in the `Dockerfile`).

## With your module

```sh
composer require --dev informaticauco/simplesamlphp-sandbox
vendor/bin/sandbox up
```

It runs the SimpleSAMLphp in the module's `vendor/`, the version its `composer.lock` pins, with the module's dependencies already autoloaded and the module enabled. It takes the module's name from `composer.json` and uses the image of the package's version, so `composer.lock` pins the sandbox too.

The module is mounted at `vendor/simplesamlphp/simplesamlphp/modules/<name>`. That leaves an empty directory there on the host, owned by root; it is harmless.

Any other argument goes to `docker compose`: `vendor/bin/sandbox logs -f`, `vendor/bin/sandbox down`.

Template and route changes show up on the next request. Changes to `config/` or `metadata/` overrides need `vendor/bin/sandbox restart`.

## Configuration

| Variable | Default | |
|---|---|---|
| `SSP_MODULES` | | Comma-separated modules to enable on top of `admin`, `core`, `saml` and `exampleauth`. |
| `SSP_BASEURL` | `http://localhost:8080` | Where the browser reaches the sandbox. Entity IDs and endpoints derive from it. |
| `SSP_ADMIN_PASSWORD` | `admin` | |
| `SSP_LOG_LEVEL` | `info` | `debug`, `info`, `notice`, `warning`, `err`. |
| `SSP_ROOT` | | Path of the SimpleSAMLphp to run, if neither `/app/vendor/simplesamlphp/simplesamlphp` nor the bundled one. |

`vendor/bin/sandbox up` takes these options, listed by `vendor/bin/sandbox --help`. Each has a variable, for CI or to set it for good:

| Option | Variable | Default | |
|---|---|---|---|
| `--host` | `SANDBOX_HOST` | `127.0.0.1` | Address on the host. `SSP_BASEURL` follows it. |
| `--port` | `SANDBOX_PORT` | `8080` | Port on the host. `SSP_BASEURL` follows it. |
| `--php` | `SANDBOX_PHP` | `8.4` | PHP version of the image. |
| | `SANDBOX_IMAGE` | | Image to run instead, such as one built from this repository. |
| | `SANDBOX_MODULE` | | Module name, if it does not follow from `composer.json`. |

### From another device

The sandbox only answers on the machine it runs on, since its passwords are public. To reach it over Tailscale, and only there:

```sh
vendor/bin/sandbox up --host "$(tailscale ip -4)"
```

It then answers at `http://<tailscale-ip>:8080/simplesaml/`, no longer at `localhost`. To use a MagicDNS name, set `SSP_BASEURL=http://<name>:8080` too.

`--host 0.0.0.0` publishes it on every network the machine is on.

### Overrides

Create a `sandbox/` directory in the module with `config/` and `metadata/` subdirectories. It is mounted at `/overrides`:

- A file with the name of one the sandbox ships (`config.php`, `authsources.php`, `saml20-idp-hosted.php`, `saml20-idp-remote.php`, `saml20-sp-remote.php`) runs after it, with `$config` or `$metadata` in scope. Change only what you need:

  ```php
  <?php
  // overrides/config/config.php
  $config['database.dsn'] = 'mysql:host=mariadb;dbname=dev';
  ```

  Login forms warn that this is a pre-production system. To see them as in production, for a theme for instance, set `$config['production'] = true;`.

- Any other file, such as `module_mymodule.php`, is copied as is.

`sandbox/compose.yml`, if it exists, is added to the sandbox's own: for more services or environment variables.

```yaml
# sandbox/compose.yml
services:
  sandbox:
    environment:
      SSP_LOG_LEVEL: debug
    depends_on: [mariadb]
  mariadb:
    image: mariadb:11
```

### PHP extensions

The image has `intl`, `ldap`, `pdo_mysql`, `pdo_pgsql` and `bcmath`. For more, build on top:

```dockerfile
FROM ghcr.io/informaticauco/simplesamlphp-sandbox:php8.4
RUN docker-php-ext-install soap
```

## Testing your module in CI

```yaml
- run: composer install
- run: vendor/bin/sandbox up
- run: vendor/bin/sandbox smoke
- run: tests/e2e/sandbox.sh
```

Start it in a step, not as a job `services:` entry: services start before checkout, when neither the module nor `vendor/` exist yet.

`smoke` makes a full SAML login through the local SP and IdP, which fails if your module breaks SimpleSAMLphp. For another user: `vendor/bin/sandbox exec -T -e SMOKE_USER=student -e SMOKE_PASSWORD=studentpass sandbox smoke`.

What to check in your module is up to you. A starting point, for a page behind the admin login:

```bash
#!/bin/bash
set -euo pipefail

base=http://localhost:8080/simplesaml
jar=$(mktemp)
trap 'rm -f "$jar"' EXIT
fetch() { curl -fsS -b "$jar" -c "$jar" "$@"; }

# An admin page redirects to the login form; posting the credentials lands back on the page.
form=$(fetch -L -o /dev/null -w '%{url_effective}' "$base/module.php/mymodule/admin-page")
page=$(fetch -L "$form" --data-urlencode username=admin --data-urlencode password=admin)

grep -q 'Something the page shows' <<< "$page" || { echo "e2e: admin page not as expected" >&2; exit 1; }
```

[ucowatchdog's `tests/e2e/sandbox.sh`](https://github.com/InformaticaUCO/simplesamlphp-module-ucowatchdog/blob/main/tests/e2e/sandbox.sh) is a complete example: it fires the module's diagnostics and checks the events that reach a Sentry receiver.

## Tags

| Tag | |
|---|---|
| `<version>-php<version>` | A release, such as `1.0.0-php8.4`. `vendor/bin/sandbox` uses the one of the installed package. |
| `latest`, `php8.4` | Latest build of `main` on PHP 8.4. |
| `php8.3` | Latest build of `main` on PHP 8.3. |
| `ssp<version>-php<version>` | A given bundled SimpleSAMLphp. Only matters in standalone mode. |

Images from 1.1.0 on carry a signed build provenance attestation: it was built by this repository's CI, from a given commit. 1.0.0 has none. To check it:

```sh
gh attestation verify oci://ghcr.io/informaticauco/simplesamlphp-sandbox:latest --repo InformaticaUCO/simplesamlphp-sandbox
```

For a release, `--source-ref` also requires it to come from that tag:

```sh
gh attestation verify oci://ghcr.io/informaticauco/simplesamlphp-sandbox:1.1.0-php8.4 \
  --repo InformaticaUCO/simplesamlphp-sandbox --source-ref refs/tags/v1.1.0
```

## Development

```sh
composer install
vendor/bin/phpcs && vendor/bin/phpstan && vendor/bin/phpunit
docker build -t simplesamlphp-sandbox .
docker run -d --name sandbox -p 127.0.0.1:8080:80 simplesamlphp-sandbox
docker exec sandbox smoke
```

To try `bin/sandbox` on that image, `tests/fixtures/module` is a module that installs this repository:

```sh
cd tests/fixtures/module
composer install
SANDBOX_IMAGE=simplesamlphp-sandbox vendor/bin/sandbox up
```

A `vX.Y.Z` tag publishes the `X.Y.Z-php<version>` images; Packagist picks the tag up as the package's version.

Coding standards come from [simplesamlphp-test-framework](https://github.com/simplesamlphp/simplesamlphp-test-framework).

## License

[EUPL-1.2](LICENSE)
