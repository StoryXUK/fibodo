# fibodo website

Static HTML site. Serve the repo root with any static server (the shared navigation and footer are loaded with `fetch`, so `file://` will not work):

```
python3 -m http.server 8000
```

## One design system

- `fibodo-brand.css` is the single stylesheet for the brand. Link it **last** on every page.
- Accent colour is the only per-product variation. Set `data-product` on `<body>`:
  `core` (orange), `galaxy` (green), `pulsar` (purple), `enterprise` (blue). No attribute = corporate (ink).
- `navigation.html`, `footer.html` and `navigation.js` provide the shared header and footer. Mount with
  `<div data-root="../" id="core-navigation"></div>` (set `data-root` to the relative path to the repo root),
  a `<footer data-site-footer></footer>` and `<script src="../navigation.js"></script>`.

## Site map

| Section | Pages |
| --- | --- |
| Home | `/` |
| Products | `products.html`, `products/{core,galaxy,pulsar,enterprise}.html` |
| Pricing | `pricing.html`, `products/{core,galaxy,pulsar,enterprise}-pricing.html` |
| Features (CORE) | `features/index.html` and `features/*.html` |
| Sectors | `sectors.html`, `sectors/*.html` (CORE vertical pages) |
| Customers | `customers.html`, `case-study-*.html` |
| Resources | `blog.html` + posts, `support.html`, `faq.html`, `trust*.html`, `why-fibodo.html` |
| Company | `about-us.html`, `team.html`, `jobs.html`, `partners*.html`, `contact-us.html` |
| Other | `fibodo-free.html`, `apps.html`, legal pages |

Campaign and app pages (`offer/`, `landing_pages/`, `prizedraw/`, `login`, `register`, `switch`, `active-net`, `operators`, `suppliers`) are kept but excluded from `sitemap.xml` and `robots.txt`.

## Lead forms

The contact, GALAXY free-app, partner offer, prize-draw and meeting forms require PHP 7.4+ with cURL and DOM on cPanel; static hosting such as GitHub Pages cannot run their handlers. Configure `FIBODO_FORM_SECRET` as a private environment variable available to the PHP process, matching the Apps Script's Script Property of the same name. Do not put the secret in the repository, web-accessible files, browser code or logs. Allow at least 90 seconds for PHP and the web server to complete a two-receiver request. Deploy the handlers, supporting PHP files, configuration, scripts and pages together. If the variable or cURL is unavailable, the forms report an error before sending.

Contact enquiries are emailed to `contact@fibodo.com`. The GALAXY free-app form continues to send to its existing receiver. Once the original receiver accepts a submission, these forms also send to the enquiries sheet. Configure PHP `mail()` and its transport to accept `noreply@fibodo.com`. A mail acceptance is not proof of inbox delivery. If the sheet cannot be confirmed after the original delivery, the form warns against resubmission; the sheet service does not support idempotency, so an uncertain response cannot guarantee exactly-once delivery. Check mail logs and verify live delivery only with an authorised test.

The CORE and GALAXY Christmas offer pages link directly to their respective signup pages and do not capture leads through the Christmas offer handler. The handler remains available for any existing direct links.

Partner offers, prize draws and meeting preferences continue to use their existing receivers first, then the new sheet; the previously closed fibodo offer and prize-draw forms send only to the new sheet. The original receiver URLs remain configured in `offer/config.js`, `prizedraw/prize-draw-config.js` and `script.js`. Keep participant notices and sheet access consistent with the authorised terms. Prize-draw retries after an unconfirmed original receiver use the same entry ID; after an uncertain new-sheet submission the user is told not to resubmit. The original prize-draw `Code.gs` in this repository does not include `ciclozone`, `nfce-active-iq`, `our-corz` or `independent-gyms`: verify and update its deployed allowlist before relying on those four forms.

Run `php scripts/test-lead-delivery.php`, `php scripts/test-partner-submission.php` and `php scripts/test-contact-enquiry.php` for mocked checks; these do not submit live entries. Deploy `contact-enquiry-handler.php` alongside `contact-enquiry.php`.

Retired URLs are redirected in `_redirects` (301). Regenerate `sitemap.xml` when pages are added or removed.
