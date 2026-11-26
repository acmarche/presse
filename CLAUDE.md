# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

"Presse" is a press-review app for the Ville de Marche: admins upload press clippings (PDFs/images) into dated albums, the text is OCR'd and indexed in Meilisearch, and albums are mailed to a recipient list. UI and messages are in French.

General Symfony conventions for this repo (attributes, autowiring, Flex recipes, migrations, `.env` vs `.env.local`) are in `AGENTS.md` — follow it.

## Stack

Symfony 8.1, PHP ≥ 8.4, Doctrine ORM 3 / DBAL 4 / doctrine-bundle 3, MySQL, AssetMapper + Stimulus + Turbo (no Node build), VichUploader 3, LiipImagine, Messenger, Meilisearch, LDAP auth. Served locally by FrankenPHP.

## Commands

```bash
bin/console cache:clear
bin/console lint:container
bin/console lint:twig src/AcMarche/Presse/templates templates
bin/console doctrine:schema:validate
bin/console messenger:consume async          # sends album/message mails

bin/console presse:ocr                       # OCR articles (needs pdftoppm + tesseract with the "fra" language)
bin/console presse:meilisearch               # rebuild the search index
bin/console presse:sync-destinataires        # sync recipients from LDAP
bin/console presse:create-user

php bin/phpunit                              # PHPUnit 9; tests/ is currently empty
php bin/phpunit --filter SomeTest
```

`var/` is owned by the `frankenphp` user, so `cache:clear` run as the developer user can fail with permission errors; restart FrankenPHP (worker mode keeps code in memory) after cache-affecting changes.

## Architecture

All application code lives in a single in-repo bundle, **`src/AcMarche/Presse/`** (namespace `AcMarche\Presse\`), not in `src/App`/`src/Entity`/`src/Controller` (those are empty skeleton leftovers; `App\Kernel` is the only class there).

- `src/AcMarche/Presse/src/AcMarchePresseBundle.php` (an `AbstractBundle`) is the wiring hub: `loadExtension()` imports `config/services.php`, and `prependExtension()` imports the bundle's own `config/packages/*.php` (doctrine mapping, framework, liip_imagine, security firewall/providers, twig paths, vich mappings). When changing security, Vich, Liip or Doctrine mapping, look there first, not only in the root `config/packages/*.yaml`.
- Those bundle config files must use `$containerConfigurator->extension('name', [...])` arrays — the `Symfony\Config\*Config` builder classes no longer exist in Symfony 8.
- Routes: controllers in `src/AcMarche/Presse/src/Controller/` are imported by attribute from root `config/routes.yaml`. Templates are namespaced `@AcMarchePresse/...` (`src/AcMarche/Presse/templates`).
- **Domain**: `Album` (dated, self-referencing `parent` tree, has a cover image, has a `sended` flag) → many `Article` (the uploaded file, `mime`, `dateArticle`); `Message` (ad-hoc mail with an attachment); `Destinataire` (mail recipients with `attachment`/`notification` preferences); `User`.
- **Uploads**: Vich mappings `article_file`, `album_image`, `message_attachment` write under `public/files`. `ArticleDirectoryNamer`/`AlbumDirectoryNamer` choose sub-directories. Entities use `use Vich\UploaderBundle\Mapping\Attribute as Vich;` — the old `Mapping\Annotation` namespace was removed in Vich 3 and fails silently (the class just becomes "not uploadable").
- **Timestamps**: `AcMarche\Presse\Doctrine\TimestampableTrait` (replaces knplabs/doctrine-behaviors). Entities using it need `#[ORM\HasLifecycleCallbacks]`. Use mutable `\DateTime` for `datetime` columns (DBAL 4 rejects `DateTimeImmutable` there).
- **Mailing**: controllers dispatch `Messenger\SendAlbum` / `SendMessage` (routed to the `async` transport); handlers build mails via `Service\MailerPresse` and send to each `Destinataire`, picking the with/without-attachments variant, then mark the entity `sended`.
- **Mail worker in production**: `deploy/presse-messenger-worker.service` is the systemd unit that runs `messenger:consume async --time-limit=3600 --env=prod` as `www-data`, with `Restart=always`. The hourly time limit frees memory, and systemd brings the worker straight back. Without this worker, album and message mails stay queued. Restart it after deploying code (`systemctl restart presse-messenger-worker`), because a running worker keeps the old code loaded. Install it by copying the unit to `/etc/systemd/system/`, then run `systemctl daemon-reload` and `systemctl enable --now presse-messenger-worker`.
- **Search**: `Search\Ocr` shells out to `pdftoppm`/`tesseract` to produce text files next to the uploads; `Search\MeiliServer`/`SearchMeili` index and query Meilisearch (`MEILI_INDEX_PRESSE_NAME`, `MEILI_MASTER_KEY`).
- **Security**: firewall `main` with `PresseAuthenticator` (form login against the `User` entity) plus `PresseLdapAuthenticator` when `symfony/ldap` is available (LDAP host from `ACLDAP_URL`). `Security\LdapPresse` is a copy of Symfony's `Ldap` class and must track `LdapInterface` changes. Roles: `ROLE_PRESSE`, `ROLE_PRESSE_ADMIN`.

## Database

`migrations/` is empty; the production schema predates it (`presse.sql` is a dump). Check `doctrine:schema:update --dump-sql` against a real DB before generating a migration, so it doesn't try to recreate existing tables.
