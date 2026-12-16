# Security review, 2026-12-16

Scope: local WordPress plugin 2.6.20, public tracking endpoints, admin actions, CSV, charts, GitHub updater, Sheets sender/receiver, and generic PHP webhook receiver. Source review and mock tests only. No production traffic, hosting/WAF configuration, database permissions, deployed Apps Script source, or live CodeIgniter deployment was tested.

## Findings

1. **Medium: unauthenticated tracking data injection and replay.** Both `/utm-recorder/v1/hit` and `/utm-recorder/v1/wa-click` accept syntactically valid visitor/session UUIDs supplied by the caller. Origin/Referer checks are skipped when headers are absent; non-browser clients can also forge these headers. Every accepted request inserts a record. There is no server-issued event identity, uniqueness constraint for event retries, or rate limit in the plugin. Attackers can distort source/campaign reports, inflate WA clicks, and propagate fabricated clicks into Sheets/backend. Public tracking itself is intentional and is not an authorization bypass into the admin. Requiring a REST nonce alone would not authenticate anonymous visitors. Mitigate with host/WAF limits, appropriately scoped application quotas, and per-event idempotency while preserving legitimate repeated clicks. Origin checks are defense in depth only.

2. **Medium: database/log resource amplification.** Public requests have no plugin-level body-size/rate guard. Accepted hits produce tracking rows; tracking responses also produce activity records, including rejected requests. Retention runs later via cron and does not impose an immediate insertion ceiling. A sustained flood can consume application/database resources. This shares the public ingestion attack surface with finding 1, rather than being a separate privilege escalation. Body limits should be enforced at the web server before PHP and API processing; application limits and sampled rejection logs should supplement edge protection.

3. **Low, conditional: integration credentials stored as recoverable plaintext in WordPress options.** UI masking and log redaction are implemented, but a database dump/backup leak exposes Sheets and webhook bearer credentials. This requires separate access to the database/backup and is not evidence of public key disclosure. Prefer secrets outside the database where deployment supports it, restrict backups, and rotate keys after exposure. Database-stored encryption keys do not mitigate a full database compromise.

4. **Low, privacy: full referrer URLs can retain query secrets.** `utr_clean_referrer_url` retains the URL query string. A legitimate referring URL containing an email, token, or other private parameter can be stored in pageview history and exported to authorized administrators. Strip sensitive query parameters or default to origin/path if full queries are not needed for reporting.

## Controls observed

- Admin handlers check capabilities and nonces; report pages require manage_options.
- Filter values use prepared SQL; dynamic chart/grouping columns come from fixed code.
- Report/chart output is escaped; updater notes are escaped.
- CSV and Apps Script output neutralize spreadsheet formula prefixes.
- Webhook requests use HTTPS and WordPress safe HTTP APIs, disable redirects, and do not forward bearer credentials across redirects.
- Sheets response redirects are restricted to HTTPS script.googleusercontent.com and fetched without the original POST body.
- Generic backend receiver checks bearer-token hashes with hash_equals, validates registered source URLs, validates batches, and acknowledges after storage commit. It does not prove that a browser click really occurred.
- Updater restricts assets to the configured GitHub repository. Repository/maintainer compromise remains a software supply-chain trust boundary; independent artifact signatures are not implemented.

No confirmed SQL injection, stored XSS, admin authorization bypass, or arbitrary code execution was found within this review scope. This is not proof those vulnerability classes are absent.

## Reproduction and validation

`tests/php-security-audit.php` invokes each real public handler three times with the same valid payload, no Origin/Referer, and a mock database. Both handlers return 201 three times and create three records. No requests are sent to production. The probe documents current behavior, not a passing mitigation test.

Existing Sheets, webhook, storage transaction, updater, activity-log, admin, UTM filter, and chart PHP tests passed using PHP 8.1.10. No production security fixes were applied in this audit; findings remain open. No new release was built or published.
