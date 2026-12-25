# Product

<!-- impeccable:product-schema 1 -->

> Inferred from the coordinator's written brief (2026-12-25), not from an interview: this
> session is a child build session running that brief. Every line below comes from the brief
> or the research it names.

## Platform

web

## Users

- **Senders:** staff inside a Filament 4/5 admin panel (sales, HR, operations, agencies) who
  need a quote, contract, consent form or record PDF signed by people outside the panel.
- **Signers:** customers, employees or partners who open an emailed link, often on a phone,
  with no account and no panel login. They read the document, confirm who they are, sign
  and leave. Many sign once and never come back.

## Product Purpose

A self-hosted document signing workflow for Filament: send a Record PDF or any uploaded PDF
to one or more signers (at once or in order), collect drawn or typed signatures on a public
page, and get back a stamped PDF with an audit certificate attached to the record. Success:
a signer finishes in under a minute without help, and the sender can show who signed what,
when, from where, and that the file was not changed.

## Positioning

The only signing workflow in the Filament directory, on Packagist or GitHub that runs inside
the app itself (no DocuSign/ZapSign account, no per-envelope fee) and signs the PDFs the app
already makes through Record PDF.

## Capabilities and Constraints

- Simple electronic signature only. No eIDAS advanced/qualified, no certificate-based
  digital signature, no legal advice. Wording must say "simple electronic signature".
- Free core (MIT): send, sign, decline, void, remind, expire, audit certificate, SHA-256 hashes.
- Pro (designed, not built): field placement templates, bulk send, branding, SMS one-time codes.
- Signer page must work with no JavaScript build step, no panel assets, on phones, keyboard only.
- Fixtures and demos use obviously fake values (`*.example.test`).

## Brand Commitments

Personal side (Amjad Iqbal, amjad.com.pk). No Codeboiler mention. No artwork until Amjad asks.
The signer page takes the host panel's primary colour, not a brand of ours.
No brown, tan or muted dark orange anywhere.

## Evidence on Hand

None yet: no customers, testimonials or install counts. Do not invent any.

## Product Principles

1. The signer is a guest: no login, no clutter, one task.
2. Tell the truth about what the signature proves and what it does not.
3. Every state change leaves an audit event.
4. Build on Record PDF instead of re-inventing PDF rendering.

## Accessibility & Inclusion

WCAG 2.1 AA on the signer page: a typed signature is always an alternative to drawing, every
control is reachable by keyboard, labels are visible, targets are at least 44px.
