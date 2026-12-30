# Jitsi integration for Nextcloud

Maintained fork of [`nextcloud/jitsi`](https://github.com/nextcloud/jitsi) hosted at [`icefinger/jitsi`](https://github.com/icefinger/jitsi), updated for **Nextcloud 33–35** and **PHP 8.2–8.5**.

- **Original author:** Michael Weimann
- **Maintainer:** Christophe Hugon, behalf of Lovelace

## Features

- 🎥 Easy online conferences in Nextcloud utilising Jitsi
- 🔗 Sharable conference room links
- 🔎 Shows conference rooms in the global search
- ✅ System test before joining a conference

## Compatibility & Upgrade Notes

- Supports **Nextcloud 33–35** (verified live on Nextcloud `34.0.7` / PHP `8.2`) and **PHP 8.2–8.5**.
- Preserves existing `jitsi` app ID, `jitsi_rooms` database schema, and all 7 `oc_appconfig` keys for seamless upgrades from `0.19.x`.
- Unsigned self-built fork releases will display a Nextcloud code-signing integrity notice until signed with an App Store key.

## Setup

⚠ It is highly recommended to set up a dedicated Jitsi instance.
Further instructions can be found in the [Jitsi setup doc](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-start).

🔒 In addition to that the Jitsi instance should be secured via JSON Web Token.
Information about this can be found in the [Jitsi authentication doc](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker#authentication).

Nextcloud setup and configuration:

- Install and enable the Nextcloud Jitsi app
- Go to *Settings* → *Jitsi* and enter your server URL (and optional JWT settings)
- Start conferencing 🍻

## Building & Deploying from Source

1. Build the frontend assets from the repository root:

   ```bash
   npm ci && npm run build
   ```

2. Stage only runtime directories and files (`appinfo`, `css`, `img`, `js`, `l10n`, `lib`, `screenshots`, `sounds`, `templates`, `CHANGELOG.md`, `LICENCE`, `README.md`, `composer.json`, `composer.lock`), excluding `tests/`, `node_modules/`, `src/`, `.git/`, and development config files.
3. Install production PHP dependencies inside the staged directory:

   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

   > **Important:** Always deploy with `--no-dev --optimize-autoloader`. Development dependencies map `autoload-dev` (`OCP\` → `tests/Stubs/OCP/`), which must never be present in Nextcloud's runtime autoloader.

4. Deploy the staged directory as `apps/jitsi` with web-server ownership (for Debian Apache2, `www-data:www-data`) and enable the app:

   ```bash
   sudo -u www-data php occ app:enable jitsi
   ```

## Development & Tests

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
npm ci && npm test && npm run lint && npm run build
```

Unit tests default to RFC 2606 example hosts defined in [`tests/test-config.dist.json`](./tests/test-config.dist.json). To override hosts locally without committing them, create a gitignored `tests/test-config.local.json` or set `JITSI_TEST_NEXTCLOUD_HOST` and `JITSI_TEST_SERVER_URL`.

## Issues

Report issues and feature requests [here](https://github.com/icefinger/jitsi/issues).

## Changelog

[See CHANGELOG.md](./CHANGELOG.md)

## Translations

```bash
wget https://github.com/nextcloud/docker-ci/raw/master/translations/translationtool/translationtool.phar
chmod u+x translationtool.phar
./translationtool.phar create-pot-files
./translationtool.phar convert-po-files
```

## Licence

AGPL-3.0-or-later — see [LICENCE](./LICENCE).
