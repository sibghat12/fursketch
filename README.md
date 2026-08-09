# Fursketch

A hand-built PHP + MySQL shop for selling dog illustrations — ready-made digital downloads
and custom commissioned portraits — with PayPal checkout and a full studio admin panel.

No frameworks, no Composer, no build step. Upload it to cPanel hosting and it runs.

**→ Start with [SETUP-GUIDE.md](SETUP-GUIDE.md).**

---

## What it does

**For your customers**

- A clean gallery-style shop with collections, search, sorting and pagination
- Product pages with pricing, formats, dimensions and licence
- Cart and PayPal checkout (cards accepted, no PayPal account required)
- Instant download links by email, expiring and download-count limited
- A custom portrait request form with photo upload
- A private page per commission: see the quote, pay it, download the finished artwork

**For you**

- Dashboard with revenue, open commissions and a pre-launch checklist
- Add/edit illustrations with automatic watermarked previews
- Orders list, order detail, re-send confirmation, reset expired download links
- Commissions pipeline: quote → paid → being drawn → delivered
- Contact messages, newsletter subscribers with CSV export
- Editable site text — headline, about, licence — without touching code

## Built with

PHP 8 (PDO, prepared statements everywhere), MySQL, vanilla CSS and about 60 lines of
JavaScript. The PayPal integration talks to the REST API v2 directly over cURL.

## Security notes

- Prices are recalculated server-side at checkout — never taken from the browser
- Payment is only trusted after PayPal confirms `COMPLETED`, and the amount is verified
- Artwork files live outside the web root and are served only through tokenised links
- CSRF tokens on every form, bcrypt passwords, login lockout, session timeout

## Optional self test

```bash
php tools/selftest.php
```

Simulates a purchase and a commission end to end (no real PayPal calls) and checks that
download links are created and properly protected.

## Placeholder artwork

The eight example illustrations use generated SVG placeholders in `assets/img/samples/`.
Replace them with your real work — or just delete the demo products in the admin panel
and add your own.
