# Khewa changes inside other modules

These are changes Khewa asked for on purpose (features and business rules), typed straight into
other modules' own files. A new version of the module from its vendor **removes them**.

Before updating any module on this list from a zip:
1. Read its section here.
2. After the update, put each change back (the commits show the old code), or check that the new version already does it.
3. Test what the section says, then update this file.

Not on this list: fixes made only so a module runs on PrestaShop 9.2 or PHP 8 (those are in
`khewa-docs/live-prestashop-9.md`), and Khewa's own modules (khewacorechanges, khewareports,
khewamails, khwprodbulkmanu, khewatwofactor, bulkremove), which no vendor update touches.

In the code, newer changes are marked with a comment containing `Khewa`. Older ones (before 2026) often have no mark: use the commits.
Commits from before Oct 2026 are on the old branches `master` / `khewacorechanges` on GitHub.

---

## hspointofsalepro (RockPOS)

POS till: receipts, tax, discounts, refunds, credit slips. Put back by hand on 5.8.1 (Oct 2026), marked `// Khewa`.

| File | What it does |
|---|---|
| `views/js/apps/sales.js` | receipt and cart: prices without tax, subtotal after discount, tax lines, discount types Voucher / Gift Card / Credit Slip. Minified; the readable copy and its build script are in `khewa-docs/pos/` |
| `views/templates/front/sales.tpl` | loads the Khewa `sales.js` with a fixed version number |
| `hspointofsalepro.php` | labels (Full Refund, Credit Slip), order discount without tax |
| `controllers/front/sales.php` | discount checks and receipt info, extra payment line for voucher / gift card / credit slip, "CA Standard Rate" first in the tax list, quick-sale products get state 9, daily clean-up of quick-sale products off, loading an old order keeps its cart, credit slip codes use the letter P and no tax, refund date saved |
| `classes/PosProduct.php`, `classes/PosTax.php` | tax group fallback, tax rounded down (QST 9.975 to 2 decimals) |
| `classes/PosPaymentModule.php` | `isRock` flag other modules read |
| `classes/PosSalesSummary.php` | day summary tax columns |
| `classes/order/PosOrderPayment.php` | payment fields accept any value |
| `classes/order/PosOrderHistory.php` | refund changes, mail template and cart fixes (`1d354a46b`, `52b189a40`) |
| `classes/PosEmployee.php` | receipt printing fix (`5d44dec68`) |
| `controllers/admin/AdminRockPosManage.php` | PDF opens in the browser |

Also: root `override/classes/Cart.php` is RockPOS's override with Khewa's cart changes merged in (see `UPDATE_SAFETY.md`).
Old commits: 15 on `master` (2022–2026). Test: cash sale, $5 discount sale, return with credit slip, day summary.

## ordersexportsalesreportpro (sales report export)

Khewa's sales report: credit slip and voucher columns, online and in-store refunds, discounts online/offline, column order. 35 commits on `master` (2022–2026), e.g. `00ff20f03`, `1a25f6a0c`, `2da7da107`.

| File | What it does |
|---|---|
| `classes/ExportSales.php` | almost all of it (33 commits): columns, refunds, credit slips, vouchers |
| `ordersexportsalesreportpro.php` | module settings for the above |
| `controllers/admin/AdminOrdersExportSalesReportProController.php`, `controllers/admin/AdminReportExportController.php` | export pages |
| `views/templates/admin/export.tpl` | export page layout |

Test: export a day with a web order, a POS sale, a refund and a credit slip; compare with an old export.

## thegiftcard (gift cards)

| File | What it does | Commits |
|---|---|---|
| `thegiftcard.php` | **new gift card vouchers are saved "tax excluded"** (`reduction_tax = 0`, `minimum_amount_tax = 1`), so the card comes off like a payment and the order keeps its full tax (works with khewacorechanges item #18) | `b335fe748`, `f3714c8cc`, `d13b963fe`, `7648922cd`, `c5b85fb61` |
| `thegiftcard.php` | gift card email shows the amount in local format | `69b75c73c` |
| `thegiftcard.php` | change for RockPOS gift cards | `dd1943718` |
| `controllers/front/page.php` | credit slip name, cron | `1b1152d6d` |

**Status (17 Dec 2026):** the "tax excluded" change was lost in the 1.18.1 → 1.18.3 update (`7670cb56a`, 22 Oct 2026), so gift cards sold on 9.2 were "tax included" and lowered the order's tax (example: order 35674, $200 card, tax shown $7.40 instead of $30.41). **Put back locally on 17 Dec 2026** in `hookActionOrderStatusUpdate()` (marked `Khewa`). Not yet on staging or live. Gift cards made in the back office ("Gift card created from back office") stay "tax included", as on the old shop.
Test: buy a gift card, check its voucher's Actions tab says Tax excluded; use a $200 card on a $233.95 cart: tax $30.41, paid $64.36.

## stripe_official (card payments)

| File | What it does | Commits |
|---|---|---|
| `stripe_official.php` | tax columns and refund rows | `ffcac2604`, `62979bf21` |
| `classes/actions/ValidationOrderActions.php`, `controllers/front/webhook.php` | gift card payment column ("cadeau") | `484a6553f` |
| `classes/model/CartContextModel.php`, `controllers/front/createIntent.php` | refresh discount codes before charging | `1f9a45d8c` |
| `classes/model/CartContextModel.php`, `classes/services/PrestashopCartService.php` | same refresh, put back on the new version | `af9ed4e57` (Nov 2026) |

Test: card payment with a voucher and with a gift card; refund; check the order's tax lines.

## wkhelpdesk (help desk)

| File | What it does | Commits |
|---|---|---|
| `classes/WkHdTicketManager.php` | tickets made from orders start as closed; a new customer message sets the ticket to open | `0b01a11aa`, `3b6cbc422`, `fd143e3da` |
| `wkhelpdesk.php` | same as above | `3b6cbc422` |
| `views/templates/admin/all_ticket/helpers/list/list_content.tpl` | back office "all tickets" list | `702f9d619` |
| `views/templates/front/_partials/sent_message.tpl`, `views/templates/front/viewticket.tpl` | `{link}` in reply emails | `764df5576` |

Also linked: the help desk email `{link}` in khewacorechanges, and the Warehouse child theme override.

## wkinventory (inventory, barcodes)

All in `wkinventory.php`, marked `Khewa`.

| What it does | Commits |
|---|---|
| copies get new size barcodes on Save | `fa1247e3b` (24 Nov 2026) |
| copies without sizes get a new UPC on Save | `a37774c9b` (26 Nov 2026) |
| barcode copied into ISBN on save, for products and sizes | `125490531` (3 Dec 2026) |
| a valid ISBN-13 made from the barcode (9.2 refuses 12 digits) | `ee93ae879` (5 Dec 2026) |

Test: copy a product with sizes and one without, Save, check new UPCs and ISBNs.

## directlabelprintproduct (price labels)

| File | What it does | Commits |
|---|---|---|
| `directlabelprintproduct.php` | label prices print as 59,00 (like the old shop) | `a106865bd` (21 Nov 2026) |

Also in the database: label template changes (backup `backups/khewa_live-ps_dlpp_templates-before-label-fix-2026-11-21.sql`).

## ps_emailalerts (mail alerts)

| File | What it does | Commits |
|---|---|---|
| `ps_emailalerts.php` | no employee "new order" email for RockPOS till sales (marked `Khewa`) | `2a5628fea` |
| `ps_emailalerts.php` | "Notify me" button fix (not needed on 3.0.1, the bug is gone there) | `90c571fad` |

A copy with the POS-sale skip is kept in `khewacorechanges/files/root/modules/ps_emailalerts/ps_emailalerts.php` (#16 in `UPDATE_SAFETY.md`): on a ps_emailalerts update, rebuild that copy from the new version.

## invrecaptcha (spam check)

| File | What it does | Commits |
|---|---|---|
| `invrecaptcha.php` | the Google check is on only for khewa.com and its subdomains, off on local and other addresses | `b1b380c1d` (4 Nov 2026) |

## iqitmegamenu (main menu)

| File | What it does | Commits |
|---|---|---|
| `iqitmegamenu.php` | no picture when the category has none (as on the old site) | `94c03f0eb` (4 Nov 2026) |

## canadapostlabels (Canada Post)

| File | What it does | Commits |
|---|---|---|
| `canadapostlabels.php` | no crash when switching language on the checkout page | `1517f212b` (2023) |

## featuredproducts (home sliders)

| File | What it does | Commits |
|---|---|---|
| `views/templates/hook/product.tpl`, `views/templates/hook/slider.tpl` | home featured slider grid made like the new slider | `03f28bed7` (2023) |

## newprodslider (new products slider)

| File | What it does | Commits |
|---|---|---|
| `views/templates/hook/home.tpl` | smaller product images | `08ed319e3` (2023) |

## wpfooterslider (footer)

| File | What it does | Commits |
|---|---|---|
| `views/js/wpfooterslider.js` | unwanted line in the footer removed | `734577fc9`, `b03659a66` (2024) |

## ps_socialfollow (social links)

| File | What it does | Commits |
|---|---|---|
| `ps_socialfollow.tpl` | icons instead of text for social links | `7bed02915` (2023) |

## ewrelatedproductspro (related products)

Module folder no longer in the shop (removed Nov 2026). Old change, only if it comes back:
`views/templates/hook/relatedproductsbyprod.tpl`, image display fix, `775c9e3ae` (2024).
