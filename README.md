# SimpleSAMLphp Sandbox

A disposable SimpleSAMLphp 2.x node for developing modules and for CI. It acts as both IdP and SP against itself, with test users, so a full SAML login works out of the box. It serves SimpleSAMLphp with Nginx and PHP-FPM, as in SimpleSAMLphp's install guide.

**Never use it in production:** keys are generated per container, the secret salt is public and it serves plain HTTP.

## Standalone

```sh
docker run --rm -p 8080:80 ghcr.io/informaticauco/simplesamlphp-sandbox
```

Open <http://localhost:8080/simplesaml/>. The admin password is `admin`.

| User | Password |
|---|---|
| `student` | `studentpass` |
| `employee` | `employeepass` |

To log in through the local SP: <http://localhost:8080/simplesaml/module.php/saml/sp/login/default-sp?ReturnTo=http://localhost:8080/simplesaml/module.php/core/welcome>

Without a module mounted, it runs the SimpleSAMLphp bundled in the image (see `SSP_VERSION` in the `Dockerfile`).

## With your module

Run `composer install` in the module first. The sandbox then runs the SimpleSAMLphp in the module's `vendor/`, the version its `composer.lock` pins, with the module's dependencies already autoloaded.

Copy [`examples/compose.yml`](examples/compose.yml) to the module, set the module's name and run:

```sh
docker compose up -d --wait
```

The module is mounted at `vendor/simplesamlphp/simplesamlphp/modules/<name>`. That leaves an empty directory there on the host, owned by root; it is harmless.

Template and route changes show up on the next request. Changes to `config/` or `metadata/` overrides need `docker compose restart`.

## Configuration

| Variable | Default | |
|---|---|---|
| `SSP_MODULES` | | Comma-separated modules to enable on top of `admin`, `core`, `saml` and `exampleauth`. |
| `SSP_BASEURL` | `http://localhost:8080` | Where the browser reaches the sandbox. Entity IDs and endpoints derive from it. |
| `SSP_ADMIN_PASSWORD` | `admin` | |
| `SSP_LOG_LEVEL` | `info` | `debug`, `info`, `notice`, `warning`, `err`. |
| `SSP_ROOT` | | Path of the SimpleSAMLphp to run, if neither `/app/vendor/simplesamlphp/simplesamlphp` nor the bundled one. |

### Overrides

Mount a directory at `/overrides` with `config/` and `metadata/` subdirectories:

- A file with the name of one the sandbox ships (`config.php`, `authsources.php`, `saml20-idp-hosted.php`, `saml20-idp-remote.php`, `saml20-sp-remote.php`) runs after it, with `$config` or `$metadata` in scope. Change only what you need:

  ```php
  <?php
  // overrides/config/config.php
  $config['database.dsn'] = 'mysql:host=mariadb;dbname=dev';
  ```

- Any other file, such as `module_mymodule.php`, is copied as is.

### PHP extensions

The image has `intl`, `ldap`, `pdo_mysql`, `pdo_pgsql` and `bcmath`. For more, build on top:

```dockerfile
FROM ghcr.io/informaticauco/simplesamlphp-sandbox:php8.4
RUN docker-php-ext-install soap
```

## CI

```yaml
- run: composer install
- run: docker compose up -d --wait
- run: ./your-e2e-tests.sh
```

Start it in a step, not as a job `services:` entry: services start before checkout, when neither the module nor `vendor/` exist yet.

[`tests/smoke.sh`](tests/smoke.sh) runs a full SAML login with curl and works as a template for your own checks.

## Tags

| Tag | |
|---|---|
| `latest`, `php8.4` | Latest build on PHP 8.4. |
| `php8.3` | Latest build on PHP 8.3. |
| `ssp<version>-php<version>` | A given bundled SimpleSAMLphp. Only matters in standalone mode. |

## Development

```sh
composer install
vendor/bin/phpcs && vendor/bin/phpstan && vendor/bin/phpunit
docker build -t simplesamlphp-sandbox .
docker run -d -p 8080:80 simplesamlphp-sandbox && ./tests/smoke.sh
```

Coding standards come from [simplesamlphp-test-framework](https://github.com/simplesamlphp/simplesamlphp-test-framework).

## License

[EUPL-1.2](LICENSE)
