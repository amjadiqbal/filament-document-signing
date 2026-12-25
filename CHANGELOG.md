# Changelog

All notable changes to `filament-document-signing` are documented here.

## v1.0.1 - 2026-12-25

- Signer page: with one signer the completed state now says "Signed." instead of "All 1 signers have signed".
- CI: Composer download cache, retried installs, at most 4 parallel jobs, `composer audit`.

## v1.0.0 - 2026-12-25

- Send a Record PDF or an uploaded PDF to 1–10 signers, all at once or in order.
- Public signer page: draw or type a signature, confirm name and email, consent, decline with a reason.
- Signed PDF: footer line on every page plus a signature certificate with SHA-256 fingerprints and the audit trail.
- Signing requests resource: timeline, remind, void, copy or replace a signer link, downloads, verify a PDF.
- Status column, relation manager, emails, database notifications, events, policies, reminders and expiry.
