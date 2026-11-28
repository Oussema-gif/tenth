# Archive installation check

Archive **Tenth-v0.1.0-preview.1-install.zip**

SHA-256 `1dd2335fa3942e9c9c644f7b291592ab59f56fe324ff89152077c630e780766e`

PHP 8.5.12, MariaDB 11.4.14-MariaDB-ubu2404. Inspected 6191 archive entries and CRCs.

Passed fresh extraction, private setup-key generation, database preflight, web installation, migrations, administrator creation, installer closure, health route, operator session login, platform page, asset loading, configuration caching and repeat migration. The check used a disposable local database and loopback HTTP. Commercial hosting, TLS, SMTP and real camera hardware require separate validation.

## Source archive

The matching source ZIP was extracted into a separate temporary directory. Node 24 completed `npm ci --no-fund --no-audit`, `npm run build`, `npm run lint` and `npm test` (2 passed). Both archive checksums matched their published SHA-256 files. npm reported that the pinned ESLint major is deprecated. Vite left the café image URL at its public path, which returned HTTP 200 during browser validation.
