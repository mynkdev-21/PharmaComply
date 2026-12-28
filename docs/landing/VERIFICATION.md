> Historical report. This software landing page has been retired. The installed root now displays the pharmacy, and /pharmacy redirects to /.

# PharmaComply product homepage

The installed application at http://127.0.0.1:8012/ serves the product page. Before installation, the Installed middleware redirects to the seven-step wizard. This change requires no migration. Browser writes and authentication checks used disposable data. The existing pharmacy was accessed read-only.

## Routing

- GET / serves the product homepage. GET /pharmacy serves Classic Medical. The former /home alias redirects permanently to /pharmacy. The previous installation had no pharmacy content slug collision. The new slug is reserved.
- GET /docs/{document} exposes ten selected guides. GET /previews/{image}.png serves the five reviewed screenshots.
- Pharmacy navigation, sign-in return link, admin website link and homepage QR codes now target /pharmacy. Catalogue links and catalogue QR codes retain /medicines. Reprint old homepage posters if they point at the product origin.
- The sitemap includes both homepage paths, / and /pharmacy, once each. Product metadata is independent of pharmacy-specific SEO settings.

## Files created

- app/Http/Controllers/Product.php
- resources/views/product/{index,brand,cta,document,symbols}.blade.php
- resources/css/product.css
- tests/Feature/ProductTest.php
- docs/landing/{desktop.png,tablet.png,mobile.png,VERIFICATION.md}

## Files modified

- routes/web.php, app/Http/Controllers/{Site,Admin}.php
- resources/views/admin/shell.blade.php, resources/views/login.blade.php, resources/views/errors/404.blade.php, resources/views/themes/classic/site.blade.php
- resources/css/app.css and generated public/app.css
- tests/Feature/{MySqlInstallTest,PharmacyTest,ReleaseTest}.php
- README.md and THEME-DEVELOPMENT.md

## Verification

- Chromium full-page captures [desktop](desktop.png), [tablet](tablet.png) and [mobile](mobile.png). Document widths matched viewport widths of 1420, 820 and 390 CSS pixels. No horizontal overflow. Gallery, FAQ, links and responsive menus worked. Mobile navigation, gallery and FAQ also worked with JavaScript disabled.
- Local browser downloads returned the original UI release candidate (23,959,445 bytes) and matching checksum. ZIP integrity passed. SHA-256 was 4ef75f6c2b655e4c60166045f6f4244ae505b6087fe33711a537fa2a93d9b572.
- All ten guides, internal references, license, changelog, social image, canonical links, sitemap, login redirect and installer lock were checked. Isolated browser checks covered admin sign-in and logout, QR targets, filtered catalogue, medicine detail, custom content and pharmacy home links.
- MySQL 8 regression suite passed with 22 tests, 392 assertions and no skips. Existing application authentication, stock calculations, data schema and installer security were unchanged.
- This checkout hosts the product page. The downloaded UI ZIP is unchanged and retains the pharmacy homepage at its own root. No live hosting, external social preview, Safari or Firefox test was performed.
