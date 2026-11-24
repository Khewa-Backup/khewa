# Live shop on PrestaShop 9.2: what was done

## Where things are

- Code: `khewa-updates/live/`
  - This folder is a git worktree of the `khewa` repo, on branch `live-prestashop-9`. It isn't pushed.
- Database: `khewa_live` in AMPPS MySQL (user `root`, password `mysql`).
- Shop: http://localhost:8084/dev-prestashop/khewa-updates/live/
- Admin: http://localhost:8084/dev-prestashop/khewa-updates/live/admin556cvt7923/
- POS till: http://localhost:8084/dev-prestashop/khewa-updates/live/en/pos
- The `khewa` repo site stays on AMPPS, port 80, PHP 7.4. Nothing there was changed.

`git log` on the branch lists every step. Code changes and database changes are written down below, because database changes don't show in git.

## How to start it

The live shop does **not** run through AMPPS on port 80. It needs PHP 8.5, so it has its own small web server on port 8084.

1. Start MySQL. Use the AMPPS app as usual, or run:
   ```
   cd /Applications/AMPPS/apps/mysql && bin/mysqld_safe --defaults-file=etc/my.cnf &
   ```
2. Start PHP 8.5. It's a background service on port 9085 and usually starts with the Mac.
   ```
   brew services start php
   ```
   **PHP version (2 Nov 2026):** the shop runs on **PHP 8.5.12**, the newest release. That release has the October security fix for the "PHP2Shell" break-in flaw (CVE-2026-109618/109619). A second flaw (CVE-2026-115560) has no PHP fix yet, so `session.upload_progress.enabled` is off in `/opt/homebrew/etc/php/8.5/conf.d/zz-khewa-security.ini`. PrestaShop 9.2 supports PHP 8.1 to 8.5.
   - Checked before switching: every PHP file was scanned with 8.3 and 8.5. No file that works on 8.3 fails on 8.5; 8.5 only adds "deprecated" warnings, which change nothing. Shop, admin and POS pages were compared on both, and a POS cash sale was done on 8.5.
   - PHP 8.3.36 is still installed but switched off (`brew services start php@8.3` and port 9083 in the web server config to go back).
   - **The live server needs the same: PHP 8.5.12 (or at least 8.3.36), and upload progress off.**
3. Start the port-8084 web server:
   ```
   /Applications/AMPPS/apps/apache/bin/httpd -f /Users/hello/khewa-php83-apache/httpd.conf -k start
   ```
   To stop it, run the same command with `-k stop`.
   If it won't start, check that nothing else uses port 8084 (`lsof -iTCP:8084 -sTCP:LISTEN`). The shop moved from 8083 to 8084 on 2 Nov 2026 because a Docker container (llama.cpp) took 8083.

The web server's errors go to `/Users/hello/khewa-php83-apache/logs/error_log`. Admin errors also go to `live/var/logs/prod-<date>.log`.

## Modules updated or fixed for 9.2

Every change in a vendor module's code is marked in the code with a comment starting `Khewa PS 9.2`. **A future update of that module from its vendor will overwrite these changes**, so check each one again after updating.

| Module | Version | What was wrong on 9.2 | What was done | Tested |
|---|---|---|---|---|
| hspointofsalepro (POS) | 4.2.7 → **5.8.1** | 4.2.7 broke the whole site (PHP 8 syntax, `PrestaShopAutoload` removed) | Updated from `module files/v5.8.1-hspointofsalepro.zip`, with its own upgrade steps 4.2.8 and 5.6.0 run. Old files kept in `modules/hspointofsalepro_pre_9.2`. | Admin pages, till screen, 2 cash test sales |
| canadapostlabels (Canada Post, ZH Media) | 4.1.1 (no newer version) | `Tools::encrypt`, `Tools::displayPrice`, `Carrier::getCarrierNameFromShopName` removed; `ObjectPresenter` moved; manifests page used removed `l()`; tracking page list needs `currentIndex`; label PDF merge used PHP's removed `each()` | Fixed in its code (9 files). The secret key keeps the 1.7 value, so existing links still work. The 5 Canada Post carriers are switched back on. | Live rates at checkout, admin rate quote, all 9 admin pages + settings, order page panel, tracking lookup, merging 3 real label PDFs |
| kbetsy (Etsy, Knowband) | 4.0.4 (newest) | `Tools::encrypt`, `Tools::stripslashes`, `Tools::displayPrice` removed; advanced stock check removed | Fixed in its code (3 files). Also added 2 admin tabs the module defines but that were never installed (Return Policy, Customers Listing). | All 20 admin pages + settings |
| mailchimppro (Mailchimp) | 3.1.6 | Nothing | No change needed | 22 admin pages + settings (read real data), cart, checkout and a POS sale with it on |
| paypal (202 ecommerce) | 6.7.1 (newest) | 1) **PayPal is not shown at checkout on the live site either.** Its files are 6.7.1, but on the live server its upgrade never ran (the live database said 5.4.2). 6.x needs the account secret encrypted, and the live secret was still the old plain 5.x value. 2) Five old 5.x admin pages (2021 files) no longer work: Setup, Customize checkout, Help, Installment, Get credentials. | 1) The upgrade ran during the 9.2 update. The secret was encrypted the same way PayPal 6.x saves it (`ToolKit::encrypt`). **PayPal now shows at checkout.** 2) Their menu entries are hidden; PayPal 6.x uses Modules › PayPal › Configure instead. One harmless line fix in one of those old files (`jsonEncode` → `json_encode`). | Checkout shows "Pay with Paypal", settings and logs pages |
| thegiftcard (Keyrnel) | 1.18.1 → **1.18.3** | Choosing a gift card amount failed: 9.2 rejects the gift card variants' ISBN values (see "Catalog ISBN problem" below) | Updated from `module files/v1.18.3-thegiftcard.zip`. Cleared ISBN on the gift card product (4523) and its 23 variants only; old values saved in table `zz_giftcard_isbn_backup`. | Gift card page, picking $20 and $50, preview PDF, add to cart |
| amazzingfilter (Amazzing Filter, the product filter on category pages) | 3.2.6 (no newer version) | Admin › Catalog › Products crashed (`setMedia()` called on the new product page). Also: `Tools::encrypt` and `Tools::link_rewrite` removed (cron link, product links), `addColorsToProductList` removed (filter updates on the shop page would crash), the autoloader class moved (settings page, Overrides tab would crash), the attribute class is now `ProductAttribute` (its cache was not cleared when attributes change). The old product-page script does not work on the new product page. | Fixed in its code (7 files). The cron link keeps its old secret, so it still works. When a product's combinations are added, changed or removed on the new product page, the product is now re-indexed on the server at the end of that save. PHP 8.2+ warnings about added properties are switched off for its own classes. Module is on again. | Category pages (EN and FR): picking categories and colours, price slider, pages, sorting, links with filters, reload. Best sales page filter, search, home, product page, add to cart. Admin: settings page (all 15 tabs), edit and save a template, save settings, clear cache, re-index all products in all 3 shops, Catalog › Products list and product edit page, Catalog › Categories. Re-index after a product save and after a combination change (run directly) |
| Warehouse theme + its modules (iqit, ThemeForest) | 4.5.5 → **4.8.2** (the PrestaShop 9 version) | Elementor, mega menu, links, extended product, Revolution slider and the blog crashed (`Tools::encrypt`, `Tools::jsonDecode`, `Hook::getRetroHookName`, `_PS_PROD_IMG_DIR_` removed). Theme editor admin page crashed (`l()` removed). | Followed the vendor path 4.5.5 → 4.7.2 → 4.8.2 from `module files/themeforest-…zip` and `theme_4_8_2.zip`: new theme files, new module files copied over the old ones (their translations, uploads and generated CSS kept), each module's own upgrade steps run. Revolution slider 5.4.7.6 → 6.2.22.5 (folder replaced, `uploads/` kept). Khewa's own theme changes put back (list below). Small fix in 4 admin files: `$this->l(` → `$this->module->l(` (marked `Khewa PS 9.2`). Theme editor CSS made again from the saved settings (same as pressing Save). All 7 modules switched back on. New 4.8.2 modules (iqitproductflags, iqitproductvariants, iqitcustomwidget) are copied but not installed. | Home (EN, FR, and shops 2 and 3), menu, footer links, mobile 375px home + menu, category page with the filter (colour filter: 176 → 3), product page, add to cart, cart, checkout step 1 (guest and logged in), search box suggestions + results, blog list, customer login, account, credit slip codes page. Admin: Theme editor, Elementor pages, Content on hooks, Mega menu, Links manager, Revolution slider, Blog posts/categories/settings, product edit › Modules › extended product. No new PHP errors. |
| wpfooterslider (logo slider in the footer, shops 2 and 3) | 2.0.1 → **2.1.0** | Shops 2 (ENTREPOT) and 3 (Kisisam) came out blank: `Tools::encrypt()` removed. Dragging slides to change their order failed: PS 9 blocks direct calls to `.php` files inside `modules/` (403). | Updated from `module files/v2.1.0-wpfooterslider.zip` (no upgrade steps in the zip; uploaded logos, `config*.xml` and `translations/qc.php` kept). Fixed in `wpfooterslider.php`: the secret key is made the old 1.7 way, and the slide order is now saved through the module's own settings page. 2.1.0 adds a "Display heading" switch; it is left off, so the look is the same. | Home EN/FR of shops 2 and 3 (6 logos each), shop 1 not changed. Admin: settings page, save settings, edit and save a slide, drag order saved and put back |
| featuredproducts (home page product sliders) | 3.1.1 (same as the zip) | Home page crashed now and then: some random products have a default variant that is not in the current shop, so 9.2 finds no price (`formatPrice(null)`) | Fixed in `classes/SliderProduct.php`: products and their default variant are read for the current shop only, and the list is never `false`. | Every product of the 5 active sliders shown one by one in all 3 shops, EN and FR: 0 errors (731 each). Home EN/FR (120 slides with prices). Admin: slider list, edit, save (a deleted category id was dropped from slider 2's list on save; put back) |
| pm_crosssellingoncart (products under the cart) | 2.4.7.1 (same as the zip) | Every page crashed: the product query asked for `meta_keywords`, a column removed in 9; `Tools::displayPrice()` removed; an empty setting crashed on PHP 8; `.size()` removed in jQuery 3; admin product search used `ajax_products_list.php`, removed in 9 | Fixed in its code (6 files: `pm_crosssellingoncart.php`, `views/js/front.js`, `views/js/pm_crosssellingoncart.js`, `views/js/admin17.js`, `views/templates/admin/_configure/helpers/form/form.tpl`, `views/templates/admin/core/support.tpl`). Product search now runs inside the module settings page. Its calls to the Addons / Presta-Module sites and the logo and ads loaded from presta-module.com are switched off. | Cart EN/FR: 11 cards shown, add one to cart from the block. Product page, home pages of all shops. Admin: settings page, product pictures, product search, add a product (not saved), save |
| an_wishlist (wish list) | 2.2.8 (same as the zip) | Every page crashed: `addJquery()` removed. Also `ajaxDie()` removed (add/remove button) and `meta_keywords` column removed (admin Products tab) | Fixed in its code (3 files: `an_wishlist.php`, `controllers/front/ajax.php`, `classes/an_wish_products.php`). The wish list now reads the current shop's product data. | Category and product pages (hearts shown), heart as a visitor (asks to log in), add, wish list page EN/FR with price, wish list in cart, remove. Admin: Settings, Products and Customers tabs, save |
| bulkactions (Handy bulk actions) | 1.3.0 (same as the zip) | Admin › Catalog › Categories crashed: `setMedia()` does not exist on the new admin pages. Its actions also posted to a wrong address on these pages (404), and `Tools::displayPrice()` was removed (set price). | Fixed in `bulkactions.php`. | On a test category set: set parent, copy to parent, add and restrict group access. On a test product: add to / remove from category, set default category, set price, add / remove feature value, replace text. On a test customer: add to / remove from group. Settings page. All test data deleted. Not working: the old combination tools on the product edit page (PS 9 has a new product page with its own bulk edit for combinations). |
| rc_pgtagmanager (Google Tag Manager, ReactionCode) | 2.5.4 (no zip; same as installed) | **Cart and checkout pages came out blank**: constant `_PS_PRICE_COMPUTE_PRECISION_` removed. Also: 9.2 blocks direct calls to `.php` files in `modules/` (`modules/.htaccess`), so its ajax file `rc_pgtagmanager-ajax.php` gave 403: no product data for lists, clicks, add to cart and product page, and orders were never marked as sent (sent again on every reload). Order tab buttons in admin had the same 403. Version check said "made for 1.7 only". Old hook names (`header`, `orderConfirmation`, …) are only aliases now. A status change on the new order page never sent the order. Small PHP 8 warnings. | Fixed in its code (6 files, one new: `controllers/front/ajax.php`, a module page that does the job of the blocked ajax file; the JS now calls it). Precision taken from the currency. Hooks moved to their real names. Status change on the order page now counts as a back office change (ajax calls like the POS till still don't). Back office client id fixed (it was new every time). Module is on again. | Guest/new customer, Google blocked in the browser, data layer read locally: home and category (product views on scroll, also after an amazzingfilter filter), product click, product page, add to cart, cart page (+1 and remove), checkout steps 1–5 incl. carrier choice, order confirmation (purchase event, order marked sent), FR shop. Admin: settings page and save, order page tracking tab (remove from table, force send), status change → purchase and refund hits. Server hits were stubbed and only logged, never sent (and they are Universal Analytics, which Google shut down in 2024). POS cash sale. |
| wktrash (Restore Deleted Data, Webkul) | 4.0.2 (same as the zip) | Every admin page crashed: `Tools::encrypt()` and the admin `l()` method removed. Its overrides (Customer, Attribute, AttributeGroup, Feature, AdminSuppliersController) can't work on 9.2 and are not installed. On the new 9.2 admin pages, products lose images and combinations, and customers, attribute groups, features and suppliers lose their linked data before the "delete" hook runs, so the trash copy was missing them. Saving a deleted customer failed (`isPlaintextPassword` check removed). `_PS_PROD_IMG_DIR_` renamed, `Tools::stripslashes()` removed, `Attribute` class renamed. "Successful restore" showed as "Signed in to PrestaShop Addons". | Fixed in its code (21 files, one new: `classes/WkTrashAdminTranslationTrait.php`). The overrides are replaced by hooks, and the module copies a product, customer, supplier, attribute group or feature just before the admin page deletes it. The module's `override` folder is renamed `override-ps17-not-used`, so switching it on never copies them into `override/`. Module is on again. | All 9 trash pages and settings page. Deleted on the 9.2 admin pages and restored: product (with image and combination), category, customer (full delete, with address and group; and "can't register again" delete), attribute group (with its value), attribute value, feature, supplier. All test data then deleted for good, trash rows and history too. POS cash sale. |
| updateproducts (Product Catalog Export/Update, MyPrestaModules) | 3.9.4 (already installed; same as the zip, so no upgrade steps to run) | **Security hole:** the import saved the upload as `files/import_products.<format>`, with `<format>` taken straight from the request, so a logged-in employee could upload a `.php` file. An empty `files/import_products.php` (12 Sep 2026) was there. The export file name also came from the request (`../` worked, and `x.php.csv` names). Image import saved each downloaded image under its own name from the link (`x.php` possible) in the module's `upload/` folder, and accepted any link type (local files too). Excel/CSV import and export were broken: the bundled PHPExcel 1.7.9 does not load on PHP 8. A CSV import read a file from a folder that does not exist. | Import: only `xlsx` and `csv`, the file name must end with the same one, an `.xlsx` must really be an Excel (zip) file, saved under the fixed name `files/import_products.xlsx` / `.csv`. Export: only `xlsx` and `csv`; the name you type is cut down to letters, numbers, `-` and `_`. Image import: only `http(s)` links, saved under a random name in the system temp folder and always deleted. Image link values escaped in its SQL. New `.htaccess` in `files/` (no scripts of any kind, also blocks `x.php.csv`; the uploaded import file can't be downloaded), `upload/` (nothing served) and `error/` (no scripts). Excel/CSV now use PhpSpreadsheet, which comes with PrestaShop 9.2; the broken PHPExcel folder is removed. 2 files changed: `classes/export.php`, `classes/update.php`. `files/import_products.php` moved to the quarantine as `.txt`. | Admin config page. Export to Excel and CSV (1 test product, and all 2167 rows over 3 pages), file downloads. Import of a CSV and an Excel file that changed the price of a test product (product then deleted). Refused, nothing written: name `x.php` with format `php`, `x.php` as CSV, `x.csv` with format `php`, format `../x`, `x.php.csv` as Excel, PHP text named `x.xlsx`. Export name `../../../up-trav.php` saved as `files/up-trav_php.csv`. Direct web calls to a `.php.csv` file, `index.php` and the import file in `files/`: 403. |
| smartargetmessagebar (Smartarget Message Bar) | 1.0.6 | Loads `https://smartarget.online/loader.js` in the page head. The message bar's settings live only on Smartarget's site, not in the shop, so it can't be checked here without contacting them. On this copy it had no shop rows, so it was already not shown anywhere. | **Switched off** (`active = 0`; a shop 1 row is kept in `zz_module_shop_off`, as on the old live site, so the normal switch-on puts it back on shop 1). Also changed `smartargetmessagebar.php` so that, when switched on, it never loads on cart, checkout, order confirmation, account, login, password and any module page (payment pages are module pages). **Client:** check your Smartarget account; if a bar is in use, switch the module back on. | Switched on for shop 1 for the test, with smartarget.online blocked in the browser, page HTML read: loader on home (EN/FR), category, product; not on cart, checkout, login/account, order history. Then switched off again: on no page. |
| directlabelprintproduct (Direct Label Print, Leone MusicReader) | 3.6.3 → **3.8.0** | Every admin page crashed: `addJquery()` removed. Also `ajaxDie()` and `Tools::encrypt()` removed, so the label data calls failed (500). 9.2's stricter ISBN check made the label fail for products with an old ISBN. The settings page scripts never loaded (the page address changed). `'' + true` is an error on PHP 8. Template saving put text from the page straight into SQL. `removesettings.php` wiped the settings with no login. | Updated from `module files/v3.8.0-directlabelprintproduct.zip` (no upgrade steps for 3.8.0). Saved label templates (`ps_dlpp_templates`) and settings kept; `MyText.label` and the vendor sample files are the same as in the zip. Fixed in `directlabelprintproduct.php`, `controllers/admin/AdminDirectLabelPrintProductController.php` and `removesettings.php` (now command line only). Template and variant values are escaped before SQL. Old files not in 3.8.0 moved out: `getproductids.php`, `getproductinfo.php` (old direct scripts), `views/css/bootstrap.css`, `views/css/summernote.css`, `views/js/bootstrap.js`, `views/js/summernote.js`, `views/templates/admin/settings_old.tpl`, and the `override/` folder (it overrides the old `AdminProductsController`, which 9.2 no longer has; it was not installed). | Settings page (scripts load, save printer settings: no change), Catalog › Products (a Label item in each row; asks how many labels, then says no DYMO printer, which is right here), Orders. Label data calls: product ids, product info (normal, variant, barcode, a product with an old ISBN), template list, template, product search. |
| wkhelpdesk (Help Desk, Webkul) | 5.0.0 → **5.0.2** | Admin pages crashed: admin `l()` removed. Also `Tools::link_rewrite()`, `Tools::redirectLink()`, `Tools::cleanNonUnicodeSupport()`, `Tools::jsonEncode()` removed; `Tools::hash()` now gives a new value each time, so the IMAP cron token never matched. Settings page loaded a script from prestashop.webkul.com. **Security:** the bundled file manager (`libs/filemanager`, used by the editor on the customer ticket pages) had no login check at all, so anyone could upload, rename and delete files. In 5.0.0 anyone could open any ticket by its number (5.0.2 fixes this). Ticket files folder had no protection of its own. Customer names and ticket subjects were printed in pages without escaping. | 5.0.2 files merged by hand with **Khewa's own changes** (Webkul custom work: tickets linked to Customer Service threads both ways (`WkHdTicketManager.php`, table `wk_hd_ticket_thread`), "Tkt#" in mail subjects and IMAP replies, "Internal note & close", change status of many tickets at once, ticket list newest first, colours and counters, `ticketlist3.js`). Files with no Khewa change were taken from 5.0.2; the 7 files with Khewa changes kept them and got the 5.0.2 fixes and escaping. Translations merged (Khewa's wording wins; `qc.php`, `en.php` kept). New `classes/WkHdAdminTranslationTrait.php` puts `l()` back for the admin pages. New `upgrade/upgrade-5.0.2.php` takes off the hooks 5.0.2 no longer uses. The file manager is **switched off** (its `config.php` stops at once, plus `.htaccess` deny all); the editor no longer offers it (images by web address still work). `tinymce_wk_setup.js` has no injected line (only change from the vendor file: `// language: iso`, kept, it turns off a missing language file). Ticket files are only saved with safe types (txt, rtf, doc, docx, pdf, zip, rar, png, gif, jpg, jpeg, videos) and must also be allowed in the settings; `ticketattachments/` has `.htaccess` deny all (files go out only through the download page); `libs/source` and `libs/thumbs` refuse scripts. The cron token is the old fixed value again. The IMAP import: PHP here has no imap, it says "IMAP configuration is not correct" and stops, no error. | Guest: create ticket with a png (ok), with `evil.php` and `evil.php.png` (refused), a message with `<script>` (refused), view with token, view without token (sent to login), other ticket with this token (refused), reply with a txt (ok) and a php file (refused), download file. Direct web calls to `ticketattachments/`, the file manager: 403. Admin: all 7 help desk pages and settings, ticket view, staff reply with a txt file, php file refused, internal note & close (ticket closed), IMAP import button and cron link. Ticket shows up as a Customer Service thread; replies there (old and new page) go into the ticket. Home EN/FR. All test data deleted. Not tested: ticket list as a logged-in customer (login is blocked by invrecaptcha in the test browser). |
| bestkit_log (Admin actions log, Best-Kit) | 1.7.4 → **2.0.1** | Admin log pages crashed: admin `l()` removed. 1.7.4 used overrides of `ObjectModel` and `AdminLoginController` (not installed on 9.2). Once on, **every POS add-to-cart ran out of memory**: its "save" hooks load a fresh copy of the object, which saved other objects and ran its hooks again and again. | Updated from `module files/v2.0.1-bestkit_log.zip` (made for PS 9: logs logins with a Symfony listener, no overrides). Its upgrade step 2.0.0 ran (columns made wider, hooks). Old override files (`override/classes/ObjectModel.php`, `override/controllers/admin/AdminLoginController.php`) moved out. Fixed in `bestkit_log.php`: its hooks do nothing while one of them is already running. Old log rows kept. | Actions log, Login attempts (the test login was logged), Visit history, settings page. Actions logged on admin saves and on the POS till. POS cash sale with it on. |
| wkinventory (Wk Inventory Management, Khoufi Wissem) | 2.8.90 (the zip is the same version but cut short: only 674 of its files could be read, and none differ from the installed ones) | All its admin pages crashed: `Translate::getAdminTranslation()`, `addJquery()`, `Tools::displayPrice()`, `Tools::stripslashes()` removed; `Tools::displayDate()` now needs true/false; `implode()` with the arguments the wrong way round (settings save); creating an inventory with no brand picked failed on PHP 8; the PDF library mPDF clashed with the newer `Psr\Log` in 9.2 ("big inventory" PDF mode crashed). Also: the stock movements were saved with the + and - inventory reasons swapped; a plain update wiped the inventory's "reset unchanged products" setting. **Security:** the "big inventory" PDF report was written to the public `img/` folder (anyone could download it, with cost prices); the barcode page put brand/supplier lists into SQL unchecked. | Fixed in its code (8 module files + 8 mPDF files, `: void` on `setLogger`). The PDF report now stays in `pdf_list/` (closed to the web by a new `pdf_list/.htaccess`) and is sent by the admin page. mPDF temp files go to `var/cache`. `translations/qc.php` was empty: now has the French text. The unused old `libraries/` folder (mPDF 6 from 2021 with open demo scripts, not in the clean zip, not used by any code) was moved out to the scratchpad. | All 5 admin pages + settings (saved). A test stocktake on a test product: added by reference, changed the count twice, edited the real qty in the list, CSV export, PDF report (both modes, also a 148-page one from the 2021 inventory), "update sold quantities", then closed: stock went 10 → 9 with a "-" inventory movement. Barcode generation for one test brand only (EAN and UPC made). Deleting the product took it out of the open inventory (hook). POS cash sale with it on: stock 58 → 57, inventory data not touched. Test product, brand, inventory and logs deleted after. |
| ntbackupandrestore (NT Backup And Restore, 2N Technologies) | 14.7.0 (no newer zip) | Admin page crashed: `Tools::encrypt()`, admin `l()`, `Tools::stripslashes()` removed, `Tools::displayDate()` signature changed, `toolbar.tpl` gone. 9.2 blocks direct `.php` calls in `modules/`, so progress, stop, download and cron (`ajax/*.php`) no longer worked. **Security holes:** on PS 9 a module admin page runs its `ajaxPreprocess()` before the login check, so every action (make, download, delete, restore a backup) worked **without login**; the backup download path came from the request (could read any file); public "secure download links" let anyone with the link get the full backup; it wrote PHP files with the secret key into `ajax/`; it called the vendor (version check, usage tracking, remote cron `ntcron.2n-tech.com`, IP lookup, cacert download) and put the vendor's IPs in the maintenance allow list on every visit | Fixed in its code (8 files + 1 new). Actions now run only after login (`postProcess`). Progress, stop and download are admin actions. Download by backup number only. Path checks on download, move and file-map delete. Public download links and generated PHP files switched off (old ones moved out). All vendor calls switched off. New secret key `md5(_COOKIE_KEY_ . 'ntbackupandrestore_khewa_cron')` (the old one was sent to the vendor). New cron URL: front controller `cron` (see below). Deny-all `.htaccess` in `backup/` and `ajax/` (2.2 + 2.4), also added to any other backup folder. Backup names now end with a random part. Tar headers fixed so normal `tar` can open the backup. Restore: the copied `restore.php` only answers the IP that started it. No `exec`/`shell_exec`/`system` needed (pure PHP tar). | Admin page and all tabs; 3 full backups (admin button, cron URL, command line), about 2 GB each, 2–4 min; archive opened with `tar`: 89,333 files, `dump.sql` (632 tables) and `parameters.php` inside; full download byte-identical; delete; stop; config save; restore page loads (no restore run). No login: all actions go to the login page. Wrong admin token, wrong cron key, path tricks: refused. Test backups deleted. |
| cronjobs (Cron tasks manager, PrestaShop) | 1.4.0 (newest on GitHub, from 2017) | Every admin page and `bin/console prestashop:module` crashed: `Tools::encrypt()` removed. It also defined `_PS_ADMIN_DIR_` outside the admin, could register the shop with PrestaShop's remote cron service (`webcron.prestashop.com`), and checked its token with a loose `!=` | Fixed in its code (3 files). Always local "advanced" mode, the remote "Basic" mode is gone and never called. Token: the stored one is kept (so a server crontab keeps working); if it's ever missing it becomes `md5(_COOKIE_KEY_ . 'cronjobs')`. Timing-safe token check, 403 on a wrong token. | Config page, add and edit task forms, cron URL with good, wrong, empty and array token; one run with a local test task (then deleted) and the gift card hook. `bin/console prestashop:module:list` works. RockPOS `crons/rockposprodcount.php` (6918) and `rockposcustindex.php` (1193) run on PHP 8.5 CLI and by URL. |
| Warehouse 4.8.2 front fixes (iqitmegamenu, iqitthemeeditor, featuredproducts, productcomments, stripe_official, rc_pgtagmanager) | same versions (4.2.0, 4.8.2, 3.1.1, 9.0.0, 3.9.0, 2.5.4) | 1) **Main menu drop-downs were empty white boxes** (only Footwear worked): the Warehouse update put the theme editor before the mega menu in the page head, so the mega menu's white background beat the theme editor's brown one, and the white link text was white on white. 2) **Mobile menu showed only top names, no sub-menus, no links**: the theme editor's saved option list had no `mm_content` (new in 4.7/4.8), so the menu used the wrong template. Its text was in an icon font: featuredproducts' icon CSS (`[class*=" m-"]`) caught the new Bootstrap 5 class `m-0`. 3) **Every page was hidden for 4 seconds** (`opacity: 0`): the Google Optimize page-hiding code (Optimize shut down in 2023, so it always waited the full time). 4) JS errors on product pages: `productCommentMandatoryMessage is not defined` (productcomments 9.x script runs, but its review form is not on the page; Warehouse uses iqitreviews) and `stripe_product_out_of_stock is not defined` / `Cannot read properties of null` (Stripe express checkout script runs after a variant change and cart update, but its product-page part is not hooked, same as on the old site). Add to cart itself worked in every test (no button covered or left disabled). | 1) Page head order put back like the old site: compare, elementor, mega menu, popup, reviews, **theme editor**, wishlist, extended product, free delivery (all 3 shops). 2) Theme editor saved option list rebuilt from the saved settings (vendor's own `setCachedOptions()`, same as Save): adds `mm_content` = accordion, `mm_expand_trigger`, `sm_tiktok`, `h_txt`, `fc_txt`, nothing else changed. `featuredproducts/views/css/myprestamodules-fonts.css`: icon font no longer given to `m-0`…`m-5`, `m-auto`. 3) rc_pgtagmanager: Google Optimize ID emptied in its settings (admin Save; only that value changed), so the hiding code is gone. 4) `productcomments/views/js/post-comment.js` stops when the review form is not on the page; theme copy `post-comment-modal.tpl` gets the two missing variables and the theme `jquery.rating.plugin.js` sets `ratingChosen` (for when the form is shown). `stripe_official/views/js/expressCheckout.js` (and `extensions/` source) stops when the express checkout part is not on the page. Also: mega menu tables `ps_iqitmenulinks` and `_lang` created (in its install SQL, were missing on the old site too; the Custom links admin list uses them). | Desktop 1400px: all 8 drop-downs (Art, Clothing, Wellness, Fashion Accessories, Footwear, Kitchen, Decor, Gift Ideas) show their lists, brown like the old site. Mobile 375px (FR): menu opens, Vêtements opens its sub-list. Add to cart: simple product 610, combination products 680, 16915, 16913 (option changed first), 16885 in /qc/, list buttons on Clothing (EN) and Footwear (FR), quick view (EN, FR, option changed), with a stand-in for Stripe's script (nothing sent out) and with Tag Manager present; cart shows the right items. Home EN/FR, category filter (in stock: 255 → 246), checkout to the payment step with a test account (guest checkout is off; invrecaptcha off for a moment, back on; account deleted after), admin mega menu page, POS cash sale. No JS errors left on these pages, no new PHP errors. |

Database changes in this section (not in git):
- Canada Post carriers 377, 378, 383, 384, 430 switched back on.
- Etsy tabs `AdminEtsyReturnPolicy` and `AdminEtsyCustomersListing` added.
- PayPal: `PAYPAL_EC_SECRET_LIVE` encrypted. Menu entries `AdminPayPalSetup`, `AdminPayPalCustomizeCheckout` and `AdminPayPalHelp` hidden (`active = 0`).
- Gift card product 4523: ISBN cleared.
- amazzingfilter switched back on (rows moved back from `zz_module_shop_off` to `ps_module_shop`, `active = 1`). Its product index (`ps_af_index`) was rebuilt from its settings page.
- Warehouse theme update: module versions in `ps_module` raised by each module's upgrade steps (iqitthemeeditor 4.8.2, iqitelementor 1.2.4, iqitmegamenu 4.2.0, iqitextendedproduct 1.2.0, iqitadditionaltabs 1.3.0, iqitcompare 1.1.3, iqitcookielaw 1.0.2, iqitcrossselling 1.1.0, iqitfreedeliverycount 1.4.2, iqitpopup 1.1.2, iqitreviews 1.0.5, iqitwishlist 1.1.3, revsliderprestashop 6.2.22.5). These steps also moved hooks from `Header` to `displayHeader`, added a few hooks and admin tabs, and added new settings (theme editor mobile menu `iqitthemeed_mm_*`, `sm_tiktok`, `IQITCROSSSELLING_NBR` = 10, `IQITCROSSSELLING_HIDE_OOSP` = 0, `iqitextendedproduct_hook` = modal, `iqit_elementor_inst_token` emptied). Revolution slider: `ps_revslider_options` columns renamed, old tabs removed, table `ps_revslider_backup_slides` added (there are no sliders).
- New mobile menu text colours (`iqitthemeed_mm_main_tab_color`, `_arrow_icon_color`, `_accordion_tab2_color`, `_submenu_title_color`, `_submenu_text_color`) set to `#dcd3e0`, Khewa's old menu text colour, so the text shows on Khewa's black menu.
- iqitelementor, iqitmegamenu, iqitlinksmanager, iqitextendedproduct, revsliderprestashop, ph_simpleblog, ph_relatedposts switched back on (rows moved back from `zz_module_shop_off`, `active = 1`).
- wpfooterslider: `ps_module.version` set to 2.1.0 (the zip has no upgrade steps). Its new setting `WP_FOOTER_SHOWHEAD` is not saved, so the heading stays hidden as before.
- featuredproducts, pm_crosssellingoncart, an_wishlist, bulkactions switched back on (rows moved back from `zz_module_shop_off`, `active = 1`).
- rc_pgtagmanager and wktrash switched back on (rows moved back from `zz_module_shop_off`, `active = 1`).
- rc_pgtagmanager: hooks moved to their real names (`displayHeader`, `displayOrderConfirmation`, `displayBackOfficeHeader`, `actionOrderStatusUpdate`; the old alias names removed), all 3 shops.
- wktrash: hooks added (`actionObjectSupplierDeleteBefore`, `actionObjectCustomerDeleteBefore`, `actionObjectProductAttributeDeleteBefore`, `actionObjectAttributeGroupDeleteBefore`, `actionObjectFeatureDeleteBefore`, `actionDispatcherBefore`), all 3 shops.
- updateproducts: no setting changed (its saved export/import settings were put back as they were after testing). The test product made for the import test is deleted.
- smartargetmessagebar switched off (`active = 0`, shop 1 row in `zz_module_shop_off`).
- directlabelprintproduct, wkhelpdesk, bestkit_log switched back on (rows moved back from `zz_module_shop_off`, `active = 1`). Versions in `ps_module`: 3.8.0, 5.0.2, 2.0.1.
- wkhelpdesk: its upgrade step took off the hooks `displayHeader` and `displayBackOfficeHeader` and a broken hook name `ctionObjectWkHdTicketMsgAddAfter`.
- bestkit_log: upgrade step 2.0.0 changed its table columns and hooks. The old `header` hook taken off.
- Tag Manager was loaded twice. The theme editor setting `iqitthemeed_codes_gtm` (all shops, one row) was `GTM-5KGMN2V`, the same container rc_pgtagmanager loads. It is now empty, in that row and in the theme editor's saved list `iqitthemeed_options`. Old rows saved in `backups/iqitthemeed-gtm-before-removal-2026-11-03.sql` (run it with `mysql khewa_live < file` to put them back). Now Tag Manager shows once on home, category, product, cart, checkout and login pages (only from rc_pgtagmanager). **Client:** rc_pgtagmanager still has the old Universal Analytics id `UA-167525008-1`; Google shut that down in 2024, so it should be replaced by a GA4 tag inside Tag Manager.
- wkinventory switched back on (rows moved back from `zz_module_shop_off`, `active = 1`). Its `backOfficeHeader` hook moved to the real name `displayBackOfficeHeader` (all 3 shops). Its settings were saved once from its page (same values).
- ntbackupandrestore and cronjobs switched back on (rows moved back from `zz_module_shop_off`, `active = 1`).
- ntbackupandrestore: `NTBR_AUTOMATION_2NT` set to 0 (vendor remote cron off). Its config row 1 `backup_dir` reset by the module to the local `modules/ntbackupandrestore/backup/` (the live value was `/home/kbklzsah/...`). Row 240 in `ps_ntbr_backups` (a July backup that isn't in this copy) was removed by the module's "keep 1 backup" rule during the tests.
- cronjobs: no data changed. Its tasks (`ps_cronjobs`): #2 thegiftcard hook (every hour, on), #3 "Sales Report" URL task (off since 2021, points at khewa.com), #5 canadapostlabels hook (every hour, on). No RockPOS task in it. #2's last run date is now 2 Nov 2026 (test run).
- Warehouse front fixes (3 Nov): `ps_hook_module` positions of `displayHeader` (all 3 shops) put in the old order (iqitthemeeditor after iqitmegamenu, iqitpopup, iqitreviews; before iqitwishlist, iqitextendedproduct, iqitfreedeliverycount) and numbered 1…34 with no gaps. `iqitthemeed_options` rebuilt (5 new keys, see the table). `RC_PGTAGMANAGER_OPT_ID` emptied (was `OPT-PF8Q8NH`, Google Optimize, shut down). Tables `ps_iqitmenulinks` and `ps_iqitmenulinks_lang` created, empty. `PS_CCCCSS_VERSION` / `PS_CCCJS_VERSION` raised (new combined CSS/JS files).


### Khewa's own Warehouse theme changes, put back on 4.8.2

Found by comparing the old theme and modules with the stock 4.5.5 files. Each one is marked `Khewa` in the code. **A new Warehouse version from the vendor will remove them again.**

- "Vouchers" is called "Credit slip codes" (account menu, account page, page title).
- Cart, side cart and checkout: a shipping line with no price in it (like "Free") shows no value.
- Newsletter block: "Subscribe to Newsletter" title added; GDPR box under it hidden.
- GDPR: the consent box is not shown, consent is sent as a hidden field; label tag left open as before.
- Product lists and product page: stock badge hidden.
- Product page: brand and reference moved below the add-to-cart part; specific references table (ISBN, UPC…) hidden.
- Contact block: map icon links to Khewa on Google Maps (module iqitcontactpage).
- `custom.css`: newsletter button colour, social icons spacing.
- `theme.css`: logo width 142px, menu tab max width, no arrow before footer links.
- New for 4.8.2 (to keep the old look, in `custom.css`): newsletter and "Follow us" side by side in the footer; h4 titles keep the old size on wide screens.
- Not carried: a commented-out block in the language selector and two whitespace edits (they changed nothing).

Things seen while testing the Warehouse update, not changed:
- Shops 2 (ENTREPOT) and 3 (Kisisam) show a blank page (even for an admin; normal visitors get the maintenance page). Cause: module `wpfooterslider` (not part of the theme) calls the removed `Tools::encrypt()`. **Fixed later: wpfooterslider updated to 2.1.0 and fixed (see the table above).** With it off for a moment, both home pages showed fine with the 4.8.2 theme. Shop 2 also uses an old purple test colour file from the vendor (`iqitthemeeditor/views/css/custom_s_2.css`), same as before.
- The home page "New Products" block is empty: the Elementor block shows module `newprodslider`, which is not switched on for any shop (same on the old live site).
- Mega menu drop-downs ask for category pictures (`thumb` is on) that do not exist in `img/c/` (same on the old site). Each one is a full 404 page, and leaves a gap under the column title. Turning off "thumb" in each tab, or adding the pictures, would fix it.
- In French, after adding from the quick view, the "added to cart" pop-up says "There are N items in your cart" in English (the rest is French; from the product page it is French).
- Shop 3 (Kisisam) has no theme editor or mega menu colour file (`custom_s_3.css`, `iqitmegamenu_s_3.css`), same as the old site.
- Admin product edit page shows the word "Array" at the very top. It is not from the theme modules (still there with them off).
- There are no blog posts and no Revolution sliders in the database, so related posts and sliders show nothing.

### Cron jobs for the live server (cPanel → Cron Jobs)

**First, before adding anything: read the whole current cron list in cPanel and delete every line you don't recognise.** The cron list was never checked after the hack, and attackers often add a cron that puts their files back.

**General:**
- A cron line that runs PHP from the command line must use **PHP 8.5**, not the server's default `php`, which may be an old version. On cPanel this is usually `/usr/local/bin/ea-php85` or `/opt/cpanel/ea-php85/root/usr/bin/php`; check in cPanel → MultiPHP. Lines that use `curl` to call a URL don't care about this.
- The account's home is `/home/kbklzsah/`, and the shop is in `/home/kbklzsah/public_html/`. The old POS scripts mention `/home/j8m1o8hr4gjg/` only in a comment; that's an older account, not used.
- After the upload, run each line below once by hand (or open the URL) and check it answers.

| # | What | Cron line (every … ) | Change? |
|---|---|---|---|
| 1 | **Cron tasks module** (runs the gift card job, Canada Post job and the bulkremove "South West" rule, all hourly) | every hour: `curl -s "https://khewa.com/admin556cvt7923/index.php?controller=AdminCronJobs&token=c822eab0bf0ddccfa598ee949ebe73d6"` | Keep or add. The token is the old one, so an existing line keeps working. If the admin folder becomes IP-only, let the server's own IP through. |
| 2 | **POS product index** | `/bin/bash /home/kbklzsah/public_html/crons/rockposcornpi.sh` (as before) | Keep as it is. The script now sends a secret key itself. |
| 3 | **POS customer index** | `/bin/bash /home/kbklzsah/public_html/crons/rockposcornci.sh` (as before) | Keep as it is. |
| 4 | **Cache clean-up** (`clear_ps_cache.sh`, yours) | every 30 min: `/bin/sh $HOME/clear_ps_cache.sh` | The script is meant to sit in the **home folder**, not in `public_html`. After the upload, copy `public_html/clear_ps_cache.sh` to `/home/kbklzsah/clear_ps_cache.sh` and point the cron there. |
| 5 | **Backups** (ntbackupandrestore), only if you want automatic backups | e.g. daily at night: `/usr/local/bin/ea-php85 /home/kbklzsah/public_html/modules/ntbackupandrestore/ajax/backup.php 1` (no key needed), or `curl -s "https://khewa.com/index.php?fc=module&module=ntbackupandrestore&controller=cron&secure_key=<key>&config=1"` (key in the module's Automation tab) | **Change.** The old `modules/ntbackupandrestore/ajax/backup.php?secure_key=…` URL and the vendor's remote cron no longer work. Each backup is about 2 GB; keep only 1–2. |
| 6 | Gift card (thegiftcard) own cron URL | — | **Remove** any separate line. It runs through #1. |
| 7 | Canada Post own cron URL | — | **Remove** any separate line. It runs through #1. |
| 8 | Mailchimp cron | — | **Remove** if present (last ran 2024; the module syncs on its own). |
| 9 | Etsy (kbetsy) sync cron | — | **Remove** if present. Etsy isn't connected, and its old cron key no longer works. |
| 10 | Help desk email fetch (wkhelpdesk IMAP) | — | **Remove** if present. PHP 8.5 on this setup has no IMAP, so it only prints an error. |
| 11 | Orders export scheduled report | — | **Remove** if present. The module is switched off. |
| 12 | Superspeed page-cache refresh, Google Merchant feed | as they are | Keep if present. Their URLs still work (each checks its own token). |
| 13 | Anything calling `robots.php`, `prestaeditor`, `sucuri*`, `geoff*`, the old root `/hspointofsalepro/`, or any unknown URL or file | — | **Remove.** These are gone or were the attacker's. |

## What was NOT tested, on purpose

The local database holds the client's real accounts, so nothing was done that changes something outside this computer:
- **Canada Post:** creating labels, returns, manifests and end-of-day transmit. These create real shipments that cost money.
- **Etsy:** anything that talks to Etsy. It isn't connected anyway: there's no access token, and the last sync was in June 2021.
- **Mailchimp:** sending data. For the cart, checkout and POS tests the API key was blanked, then put back.
  For the Tag Manager and trash tests the key was not blanked. Mailchimp's own API log shows no calls during those tests.
- **PayPal:** clicking "Pay with Paypal", which creates a real PayPal order.

## Test orders left in the local database

- 34244 (`UIESLVUMY`) and 34245 (`TALUPUPRK`): POS cash sales of $6.32 each, guest customer.
- 34246 (`WHPIFDLIT`): POS cash sale, $28.74. Its return was opened but not finished.
- 34247 (`FHEGATPIK`): POS cash sale with a $5 discount, $22.13, then returned with a credit slip (voucher `V2008C186P34247`).
- 34248 (`LVUKVATIN`): POS cash sale, $28.74, done on PHP 8.5.
- 34250 (`MLBQXDEKV`): POS cash sale, $28.74, khewacorechanges check.
- 34251 (`DKMBEQJMT`): POS cash sale with a $5 discount (cart rule 2023), $22.99, khewacorechanges check.
- 34253 (`SBKWJDSNJ`) and 34254 (`DPNJWDMMO`): POS cash sales, $28.74 each, Tag Manager and trash checks.
- 34255 (`ANYQOBYAB`) and 34256 (`FWSCUWJZS`): POS cash sales, checks after the security clean-up.
- 34258 (`HYXCEGRKH`): POS cash sale, $28.74, check with bestkit_log, wkhelpdesk and directlabelprintproduct on.
- 34260: POS cash sale (Small Print - Moon Wisdom), check with wkinventory on.
- 34261 (`BJQQBBSTF`): POS cash sale, $28.74, check with ntbackupandrestore and cronjobs on.
- 34262 (`JCZSJRNLT`): POS cash sale, $28.74, check after the login-check gap pass.
- 34263 (`YMLBSHQMF`): POS cash sale, $28.74, check after the Warehouse front fixes (menu, add to cart).

## POS (RockPOS)

POS 5.8.1 works on 9.2: the till opens, and cash sales complete with every fixed module switched on. Nothing is blocking it any more.

### Khewa's own POS changes, put back on 5.8.1

Every Khewa change in the old 4.2.7 files was put into the 5.8.1 files. Where 5.8.1 already had the same code, nothing was needed. Each change is marked `// Khewa` in the code. **A new RockPOS version from the vendor will remove them again.**

- `views/js/apps/sales.js`: receipt and cart changes (prices without tax, subtotal after discount, tax lines, discount types Voucher / Gift Card / Credit Slip). The file is minified. The readable copy and the script that builds it are in `khewa-docs/pos/`.
- `views/templates/front/sales.tpl`: loads the Khewa `sales.js` with a fixed version number, so browsers don't keep the old one.
- `hspointofsalepro.php`: labels (Full Refund, Credit Slip) and the order discount without tax.
- `controllers/front/sales.php`: discount checks and discount info for the receipt, extra payment line for voucher / gift card / credit slip, "CA Standard Rate" first in the tax list, quick-sale products get state 9, daily clean-up of quick-sale products off, loading an old order keeps its cart, credit slip codes use the letter P and no tax, refund date saved on the order.
- `classes/PosProduct.php`, `PosTax.php`, `PosPaymentModule.php`, `PosSalesSummary.php`, `order/PosOrderPayment.php`, `controllers/admin/AdminRockPosManage.php`: tax group fallback, tax rounding down, `isRock` flag for other modules, the day summary's tax columns, payment fields accept any value, PDF opens in the browser.

Tested on 9.2: login, barcode scan, cash sale, $5 discount sale, receipt data, return with credit slip, day summary.

## khewacorechanges module (installed)

`modules/khewacorechanges` is installed (2026-11-02, shop 1). The 9.2 update put every core file back to stock, so this module is now the only thing that carries Khewa's core changes. Each item was checked on 9.2 and proven by switching the module part off: see the module's `VERIFICATION.md`, section "PrestaShop 9.2".

What works (all checked): $10 tax-excluded voucher takes $10 off; POS $5 discount takes $5 before tax ($5.75 with tax, like the old shop; was $6.61); Orders list fast with a correct New customer column and filter; product URLs; PDF footer TPS/TVQ and Khewa invoice totals; customer-service total hidden; "Total spent" badge hidden; pickup sentence in order_conf; core "Product out of stock" mail and POS "new order" mail blocked (web orders still alerted); customer-service mails get `{link}`; specific references hidden; "Free" shipping label hidden; POS cash and discount sales.

New on 9.2: the gift card fix (old commit `edd95ec6b`) is now in the module too (item #18). Stock 9.2 took $64.39 off for a $60 gift card; now it takes $60 and the order still keeps its full tax.

Fixed in the module while installing: a `vendor/autoload.php` (without it the back office gave a 500 error), the cart totals (Cart `newCalculator()` override, merged into RockPOS's `override/classes/Cart.php`), an Order override for the tax lines, install no longer deletes RockPOS's `Cart.php`, the customer-service thread page template, and the two Warehouse cart templates the module keeps (were the old 4.5 files). Details in the module's `UPDATE_SAFETY.md`.

Good to know:
- Disabling the module does not switch off its Orders grid and customer-service mail services (9.2 loads services of every installed module). Uninstall it for that.
- Merging into RockPOS's `Cart.php` removes the comments in that file (PrestaShop does this). The code is the same.
- Not working / not tested: nothing open. A gift card bigger than the products total without tax gives a "Total (Tax excl.)" of $0.00 on the invoice while the tax line shows the full tax (same as the old shop).

## Catalog ISBN problem (needs a decision)

PrestaShop 9.2 checks ISBN values much more strictly than 1.7.
- **All 5,255 products and 6,193 variants that have an ISBN fail the 9.2 check.** Almost all of them are just a copy of the product's UPC (for example `754000003621`).
- Anything that saves those products through PrestaShop's normal save will fail with "Property ... isbn is not valid". That can include admin product edits and modules that update products.
- Possible fixes: clear ISBN where it equals UPC (UPC stays), or keep the old, looser ISBN rule with a small override. It's the client's choice. Only the gift card product was changed.

## Modules switched off

Each of these crashed a page on 9.2, so it's switched off. The files and the data are still there.

| Module | What broke | Error |
|---|---|---|
| ps_metrics | Whole site, cache clear | `LoggerAdapter::emergency()` doesn't match the new `Psr\Log` interface. **Folder renamed to `ps_metrics_pre_9.2`.** |
| ps_facebook | Its admin page | Can't reach `billing-api.distribution.prestashop.net`. **This is a network problem, not a 9.2 code problem.** |

The same list, one name per line, is in `backups/modules-switched-off.txt`.

`iqitthemeeditor` (Warehouse theme settings) stayed on the whole time: switching it off makes **every category page blank**, because the theme's templates use its `add_url_param` modifier. Its admin page works again since the Warehouse 4.8.2 update.

The Warehouse theme modules (Elementor, mega menu, links, slider, blog) are on again since the Warehouse 4.8.2 update.

**To switch a module back on** (replace `NAME`):
```sql
INSERT IGNORE INTO ps_module_shop SELECT z.* FROM zz_module_shop_off z JOIN ps_module m USING(id_module) WHERE m.name='NAME';
DELETE z FROM zz_module_shop_off z JOIN ps_module m USING(id_module) WHERE m.name='NAME';
UPDATE ps_module SET active=1 WHERE name='NAME';
```
Then clear the cache by emptying `live/var/cache/`. For a renamed folder, also remove `_pre_9.2` from its name.

`zz_module_shop_off` is a table I added. It keeps the shop rows of every module I switched off.

**A page that comes out completely blank** with nothing in the logs is usually a template error swallowed during rendering, like the Tag Manager and theme editor cases above.

## Database changes the update tool missed

The update tool that came with the shop (autoupgrade 7.6.5) had an old copy of the 9.2.0 database step. I took the steps from the newer tool (7.6.6) and ran the missing ones with that tool's own functions:

- **9.2.0:**
  - `cart_rule`: `date_to` can be empty; new `total_quantity` column
  - `image_type.image_fitment` column. Without it, every page with images crashed.
  - `extra_property_definition` tables
  - `order_return_detail.cancelled` and `order_return_state.is_cancelling_return` columns
  - `shipment.deleted` column
  - more product `condition` values
  - new hooks, feature flags and admin tabs
- **9.1.5:** the `actionNotFound` and `displayOrderDetailProductLine` hooks
- **9.0.0:** `ps_900_init_feature_value_positions()`

The shop's update tool is now 7.6.6. The old one is in `backups/modules-moved-out/autoupgrade-7.6.5/`.

## Other things changed

- **1.7 override files moved out of `live/override/`** to `backups/override-1.7/`, because 9.2 can't start with them. The 33 core files that were edited directly on the live server were also replaced by the update. The old versions of both are in commit 1 and in the backup.
- **Overrides now in `live/override/`:** `classes/Cart.php` from POS 5.8.1 (installed by POS itself).
- **Not a module problem:** Admin › Advanced › Extra property definitions (a new 9.2 page) fails with "Illegal mix of collations". The new 9.2 tables use `utf8mb4_unicode_ci`, and the shop's older tables use `utf8mb4_general_ci`.
- **Local-only settings:**
  - the shop address is `localhost:8084`
  - https is off
  - emails are off (`PS_MAIL_METHOD = 3`)
  - `.htaccess` points to the local path; the server copy is in `backups/live-server-config/`

## Backups (`khewa-updates/backups/`)

- `live-code-2026-10-16.tar.gz`: live code before the update, with the repo changes after 22 Sep already applied
- `khewa_live-2026-10-16.sql.gz`: database before the update
- `khewa_live-after-9.2-before-sqlfix.sql.gz`: database after the update, before the missed 9.2 database changes
- `khewa_live-before-pos-5.8.1.sql.gz`, `khewa_live-before-giftcard-paypal-carriers.sql.gz`, `khewa_live-before-module-fixes.sql.gz`: database before each round of module work
- `update-to-8.2.8.log`, `update-to-9.2.0.log`: update tool output

## Preview through a Cloudflare tunnel (4 Nov 2026)

The client sees **this local 9.2 shop** (16 Oct data) at **https://khewa.shopiman.com/** while this Mac is on and awake.
- **Login in front of the whole site** (browser asks): user and password are in `/Users/hello/khewa-php83-apache/tunnel-login.txt`. Then the normal shop, admin (`/admin556cvt7923/`, accounts #1 and #2) and POS (`/en/pos`).
- **Start:** `khewa-updates/tunnel/start.sh` (after MySQL, PHP 8.5 and the web server are running, see "How to start it"). **Stop:** `khewa-updates/tunnel/stop.sh`. Log: `tunnel/tunnel.log`.
- How it works: Cloudflare tunnel `khewa` (id `c16e1a99-…`, config `khewa-updates/tunnel/config.yml`, `protocol: http2` because QUIC/UDP is blocked on this network) → `127.0.0.1:8086` (checks the login, removes it, passes on) → `127.0.0.1:8087` (the shop at the root). Both are in `/Users/hello/khewa-php83-apache/httpd.conf`. The other shopiman.com tunnels (bookchat, shopify-app, ttsapi) are untouched.
- **Changed in the local shop for the tunnel** (backup: `backups/khewa_live-before-tunnel-2026-11-04.sql.gz`):
  - shop address `khewa.shopiman.com`, root `/`, https on (3 shops). **`localhost:8084` now redirects to the tunnel address**; use the tunnel address locally too.
  - same safety as staging (`tunnel/tunnel-settings.sql`): emails off, Stripe test mode (card 4242 4242 4242 4242), PayPal sandbox, Mailchimp / Tag Manager / Etsy off.
  - `.htaccess` rebuilt for the new address (security block kept); `.env` `PS_TRUSTED_PROXIES=127.0.0.1,::1` so the shop trusts the tunnel's https.
  - **Spam protection (invrecaptcha) on the tunnel (4 Nov):** customers could not sign in, sign up, or send the contact/newsletter forms. Google's reCAPTCHA key only works on khewa.com and its subdomains, so on khewa.shopiman.com the check always failed ("Invalid domain for site key") and the Sign in button did nothing. Fixed in the module's code (`modules/invrecaptcha/invrecaptcha.php`, marked `Khewa`): it reads the shop address from the settings, and only for `khewa.com` or `*.khewa.com` is the Google check on. On any other address (local, tunnel) it is off. The module stays switched on everywhere. Checked: khewa.com on, stage.khewa.com on, khewa.shopiman.com off, evilkhewa.com off; sign in through the tunnel works.
  - **Before the real upload these are set again for khewa.com** (`live-settings.sql`, `.htaccess`, `.env`).
- **Menu pictures (4 Nov):** the new mega menu (4.2.0) showed a broken picture under each column title when the category has no picture (the old 4.0.0 showed none). `modules/iqitmegamenu/iqitmegamenu.php` now only adds the picture when the category has one (marked `Khewa PS 9.2`). No more broken pictures or gaps in the menu.
- **Speed fixes on this Mac (4 Nov):** PHP code cache 512 MB / 100,000 files (`/opt/homebrew/etc/php/8.5/conf.d/zz-khewa-opcache.ini`), MySQL buffer 2 GB and lighter disk flushing (`/Applications/AMPPS/apps/mysql/etc/my.cnf`), web server 150 workers with short keep-alive, PHP-FPM 20 workers. Home page: was 1.8–3.5 s locally, now about 1.1 s; through the tunnel the full home page loads in about 2–8 s.

## Staging copy on stage.khewa.com (4 Nov 2026)

The client wants to check the 9.2 shop on `stage.khewa.com` before it goes live. The files are in `khewa-updates/for-stage/` (outside git):
- `khewa_stage_9.2-2026-11-04.sql.gz`: export of the local 9.2 database (632 tables). Tested by importing it into a spare local database: no errors, about 2 minutes. MySQL-8-only collations changed to `utf8mb4_unicode_ci` so it also imports on MariaDB.
- `stage-settings.sql`: sets the address to `stage.khewa.com` (3 shops, root, https), keeps emails off, puts Stripe in test mode and PayPal in sandbox, and switches off Mailchimp, Tag Manager and Etsy. Tested on the same spare database.
- `README-stage.md`: the steps (empty the staging DB, import, run the settings), plus what is changed in the files after the zip is uploaded (`parameters.php`, `.htaccess` with the security block and the staging IP lock, `robots.txt` = `Disallow: /`, empty cache).

## Server home folder clean-up (4 Nov 2026, before the 9.2 upload)

Checked over FTP (read only) on 4 Nov. The main live shop (`public_html`) stays until upload day.

**Saved first** to `/Users/hello/khewa-incident-2026-10-29/evidence/`: the July, September and October access logs (`logs/…ssl_log-{Jul,Sep,Oct}-2026.gz`, `logs/…-{Sep,Oct}-2026.gz`), `.php.error.log`, and `.bash_history` (as `home/bash_history-2026-11-04.txt`). The 34 shell commands run between 28 Oct and 1 Nov are all read-only checks (logs, settings, `crontab -l`, file counts); none change, download or delete anything.

**Safe to remove:**
- `stage.khewa.com/` (old staging files; keep the subdomain if the new site goes there; its database `kbklzsah_stage` is separate)
- `test.khewa.com/` (nearly empty: `.htaccess`, `.well-known`)
- `themeforest.zip` (125 MB, Warehouse theme package; a copy is local)
- `example-queries.txt` (a database query list from 25 Oct; no password, but names the database and its user)
- everything inside `logs/` (saved locally; keep the folder)
- `public_ftp/incoming`, `public_ftp/public_html` (empty)
- `.htpasswds/public_html/thewayofm.com` (old domain)
- `.trash/` contents, `.wp-cli/`, `lscache/` (empty)
- inside `tmp/`: `analog`, `awstats`, `webalizer`, `webalizerftp`, `pma_template_compiles_kbklzsah`, old `sess_*` files (keep `pear`)
- `.ssh/id_rsa` (unless that key is used to log in somewhere; `authorized_keys` is empty)
- `.softaculous/` only if Softaculous is never used (it just records the 2 installs)

**Do not touch:** `public_html` (until upload day), `mail`, `etc`, `ssl`, `bin`, `php`, `perl5`, `lscmData`, `access-logs` and `www` (links), and the other dot folders (`.cpanel`, `.cagefs`, `.cl.selector`, `.clwpos`, `.cphorde`, `.pki`, `.razor`, `.redis`, `.memcached`, `.spamassassin`, `.subaccounts`, `.a2opt`).

**Done on 4 Nov over FTP:** deleted `themeforest.zip`, `example-queries.txt` (copy in evidence), all 55 files in `logs/` (all saved first in `evidence/logs/`, checked), the 7 old `tmp/sess_*` files, the empty `public_ftp/incoming` and `public_ftp/public_html`, and `.htpasswds/public_html/thewayofm.com`. Shop checked after: loads. `.ssh/id_rsa` kept (not confirmed unused). **Left for cPanel File Manager:** `stage.khewa.com/`, `test.khewa.com/`, the `tmp` stats folders, `.trash/`, `.wp-cli/`.

**How:** small files can go over FTP in a minute. Big folders (`stage.khewa.com`, the `tmp` stats folders, `.trash`) are much faster with cPanel File Manager (it deletes on the server in seconds; over FTP every file is one command, which can take hours for a full shop copy). Check cPanel → Cron Jobs for lines pointing into `stage.khewa.com` or `test.khewa.com` before deleting them.

## Hack report: local 9.2 copy (3 Nov 2026)

**Attacker code found and removed:**
1. `robots.php` and 4 fake `wp-admin.php` / `wp-core.php` files in `classes/`: backdoors (Aug 2026)
2. `.well-known/acme-challenge/init.php`: backdoor
3. `modules/prestaeditor/`: file-editor module uploaded with a stolen admin login (14 Aug 2026)
4. `controllers/front/AuthController.php`: backdoor inside the login code. Replaced by the 9.2 update, clean now.
5. `controllers/front/OrderController.php`: card skimmer at checkout (9 Sep). Replaced by 9.2, clean now.
6. `modules/wkhelpdesk/views/js/tinymce/tinymce_wk_setup.js`: a second copy of the same card skimmer (9 Sep)
7. `modules/mailchimppro/views/js/front/mc-cdn-health.js`: script pulling attack code from the Ethereum blockchain, on every page (16 Sep)
8. `modules/ps_shoppingcart/controllers/front/redirect.php`: encrypted backdoor from an **older break-in, Sep 2025** (also in the `khewa` git repo)
- Plus leftover tools: `geoff*.php`, `phpinfo.php`, `inode_diagnostic2.php`, 6 `sucuri*` files. All kept as evidence in `/Users/hello/khewa-incident-2026-10-29/quarantine-local-9.2/`.

**Holes closed (ways in, or ways that could have been used):**
- updateproducts: `.php` upload through import (the likely way in), image import, export names.
- wkhelpdesk: built-in file manager with no login check.
- ntbackupandrestore: full backups could be made and downloaded without a login.
- 9 more modules where PrestaShop 9 runs admin code before the login check (worst: read and delete any file on the server). See "Login-check gap pass".
- Removed: old card-sale logs with the Virtual Merchant PIN, old export files with cost prices, database backups in the admin folder.
- Admin accounts cut to #1 (developer) and #2 (client).

**How the files were checked:**

| What | How | Result |
|---|---|---|
| Every file (151,000, incl. hidden and git-ignored) | fingerprints of the real attack + general backdoor patterns | clean after removals |
| Core | file by file vs official PrestaShop 9.2.0 (43,323 files) | match |
| Warehouse theme + 46 modules | file by file vs the vendor zips | match, except our marked changes |
| 4 Khewa modules + 10 free modules (PayPal, Stripe, stats, cron, autoupgrade…) | file by file vs git or the official exact version | clean; old leftovers removed |
| directlabelprintproduct, bestkit_log, wkhelpdesk | updated from the vendor zips | match the vendor (wkhelpdesk keeps Khewa's changes) |
| Database | 1,063 text columns, admin accounts, modules, hooks, keys | clean |

**Modules with no exact clean copy (pattern check only, nothing bad found):** prettyurls, loyaltypointsrsi, newprodslider, upc2isbn, virtualmerchant, iqitaddthisplugin, bulkremove, rc_pgtagmanager, smartargetmessagebar (off), ntbackupandrestore, ets_sociallogin, wpheadertext, pronesissizechart, ordersexportsalesreportpro (off). Also wkinventory (about half compared; its zip is cut short) and Mailchimp (checked against 3.1.8, not its own 3.1.6). Zips of their exact versions would close this.

**Key files of those 14 modules read by eye (3 Nov):** main files, all admin and shop pages, cron/ajax files, overrides, and the end of every front JS file. **No attacker code in any of them.** Also checked: Orders Export's saved FTP/email targets are the client's own (malcolm@khewa.com FTP, malcolm_armstrong@rogers.com) and its schedule is off; Virtual Merchant card logging is off and its logs folder is empty; no `restore.php` or backup archive in the shop root. Vendor-made weaknesses noted but left as the vendors made them: pronesissizechart's two standalone pages (unescaped text, no login), rc_pgtagmanager's two admin-style ajax actions usable with the public page token, ets_sociallogin's open redirect, bulkremove's raw ids in admin SQL. **bulkremove** also switches off any 0-stock product whose short description says "South West" on every page view, a custom rule made by the developer, kept on purpose. **Changed (3 Nov):** it no longer runs on every page view; the Cron tasks module (cronjobs) runs it once an hour (cron job #7, hook `actionCronJob`), in one query instead of one per product (same 457 products picked). Its admin form ids are now numbers only, and its "copy of" rule (clear UPC/ISBN on product copies) works again on 9.2's product page. The unused old copy `ordersexportsalesreportpro/classes/-ExportSales.php` was moved out.

**Still to do at upload:** new passwords (including the Virtual Merchant PIN), the cookie key (ideally), `.htaccess` for khewa.com, the security checklist, one scan of the server copy afterwards.

## Security clean-up of this local copy (2 Nov 2026)

This copy was taken from the live server on 16 Oct, before the 29 Oct clean-up, so it still had the attacker's files. **Only this local copy was cleaned. The live server was not touched.**

- **Moved out** (not deleted) to `/Users/hello/khewa-incident-2026-10-29/quarantine-local-9.2/`, same folder layout:
  - backdoors: `robots.php`, `classes/wp-admin.php`, `classes/controller/wp-admin.php`, `classes/range/wp-admin.php`, `classes/stock/wp-core.php`, `.well-known/acme-challenge/init.php`, `modules/prestaeditor/`
  - leftover tools: `geoff.php`, `geoffs_assassin.php`, `phpinfo.php`, `inode_diagnostic2.php`, 6 `sucuri*` files
- **New attack script found (not found on 29 Oct):** `modules/mailchimppro/views/js/front/mc-cdn-health.js`. It is a real Mailchimp file with one hidden scrambled line (874 KB) added on 16 Sep. In the browser it fetches its real code from the Ethereum blockchain, so the attacker can change it at any time. It runs on every shop page. The file was cut back to its real 137 lines; the infected copy is in the quarantine folder (`.txt`). **The live server most likely still has it.**
- **`.htaccess`:** the 29 Oct safety block is now on top (blocks `robots.php`, WordPress scans, `.php` files that don't exist, scraper URLs, junk bots).
- **`robots.txt`:** the 5 lines from 29 Oct added under `# Private pages`.
- Checked after: shop, category, product, admin and POS work; a POS cash sale went through. `/robots.php`, `/classes/wp-admin.php` and made-up `.php` names give 403.

- **Found by the full scan (3 Nov), also moved out or cleaned:**
  - `modules/wkhelpdesk/views/js/tinymce/tinymce_wk_setup.js`: line 30 was the **same card skimmer** as in `OrderController.php` (same fingerprint), added 9 Sep. Line removed; the rest matches the vendor file. Infected copy in quarantine.
  - `modules/ps_shoppingcart/controllers/front/redirect.php`: an **encrypted backdoor** (runs code sent in a secret cookie, deletes itself if changed). Dated 18 Sep 2025, so it is from an **older break-in**. PrestaShop's cart module has no such file. Moved to quarantine. **It is also in the `khewa` git repo** (commit `c90e4c5cd`, 18 Jun 2026, "sync working tree to production backup"), so git is not a clean copy either.
- **Unneeded files removed (3 Nov):** 79 items (418 MB) moved to `khewa-updates/backups/removed-from-live-2026-11-03/` (list in `LIST.txt` there), so they don't go up with the upload:
  - unused module folders: old copies (`*_pre_9.2`, `crazyelements-`, `gamification-`, `reportsale-`, `pronesissizechart-`, `thegiftcard_after_Musa_upate`, `thegiftcard_withmytext_changes`, `mailalerts_old`, `sekeywords_old`, `elegantalseoessentials_disable`), `modules/clone.khewa.com/`, migration tools (`ets_oneclicktomigrate`, `ets_pres2prespwkeeper`) and other modules that aren't installed and don't come with PrestaShop
  - all `.zip` files in `modules/`, `themes/` and `translations/`
  - `themes/classic-` (old copy), root `/hspointofsalepro/` (old POS copy; the POS cron jobs use the real module), `khewa.com/` folder (2021 sales spreadsheets)
  - database backups `admin556cvt7923/backups/*.sql.bz2`
  - empty 2021 stub files, 1.7 leftovers (`AdminOutstandingController.php`, `AdminZonesController.php`; 9.2 has its own pages), `robots_old.txt`, `phptest-*`, `htaccess_original...`, all `error_log` files
  - **Second pass (3 Nov), 64 more items** (list in `LIST-2.txt`): old `.htaccess_*` copies, `.user.ini_`, `.ftpquota`, root `*.log` files, `403.shtml`, empty `cgi-bin/` and `Sales_Reports/`, `admin…/.htaccess-`, `admin…/.rnd`, empty `app/test/`, old 1.7 `config/settings.inc.php`, module log files, all `.DS_Store` files, and **`modules/virtualmerchant/logs/` (2021 card-sale logs that include the Virtual Merchant gateway PIN — that PIN should be changed with Elavon/Converge).**
  - Kept on purpose: modules that come with PrestaShop 9.2 (even if not installed), the new Warehouse 4.8.2 modules, Google/site verification `.html` files, Google Merchant feed files, modules' own install `.sql` files.
  - Checked after: shop pages, 11 admin pages and a POS sale (order 34256).
- **Admin accounts (3 Nov):** all removed except #1 (developer.musa, the developer) and #2 (m@v-x.cc, the client). 15 accounts removed, including the store staff and the POS till logins (Rock@khewa.com, Rock_Window@khewa.com, Nancy, Breanna, Charlotte, Nathalie and others). **Staff need new accounts with new passwords before they can use the admin or the POS.** Backup of the account tables: `backups/khewa_live-employees-before-removal-2026-11-03.sql.gz`.
- **wkinventory: the unfinished 2021 stocktake (inventory #2, 3,688 products) is locked (3 Nov):** marked finished and "stock already updated", so its 2021 counts can never be pushed into real stock. Renamed "Inventory 2021 (disabled, never applied)". Backup: `backups/wkinventory-2-before-disable-2026-11-03.sql.gz`.
- **Old updateproducts exports (3 Nov):** about 495 old export files (2021–2026, some with cost prices) moved out of `modules/updateproducts/files/` to the removed-files backup.
- **Old PayPal 5.4.2 and Stripe 3.7.3 leftover files (3 Nov):** 872 files moved out (`LIST-3.txt`); the code that runs matches the official PayPal 6.7.1 and Stripe 3.9.0 exactly.
- **Stripe: Khewa's own change put back (3 Nov).** Commit `1f9a45d8c` (19 Aug 2026) in the khewa repo made Stripe remove discount codes that are no longer valid before charging, so the amount charged matches the order. Stripe 3.9.0 had lost it; re-added in `classes/model/CartContextModel.php` and `classes/services/PrestashopCartService.php::getAmount()` (marked `Khewa`). The older "stripe changes" commit `ffcac2604` was only a Stripe version update, not a Khewa change.
- **POS cron counter pages locked (3 Nov):** `crons/rockposprodcount.php` and `crons/rockposcustindex.php` (Khewa-made in 2023, not part of a module) showed product/customer counts to anyone. They now answer only from the command line or with a secret key; `crons/rockposcornpi.sh` and `rockposcornci.sh` already send it, so the live crontab lines don't change. The key is `md5(cookie_key . "khewa_pos_crons")` from `app/config/parameters.php`; if the cookie key is ever changed, put the new key into both `.sh` files. `crons/.htaccess` blocks web access to the `.sh` files. Left as the vendors made them, on purpose: RockPOS's own `searchCron` (no token), Mailchimp's cron (no token), Superspeed's short cron token. `ordersexportsalesreportpro` stays switched off (not needed).
- **Live server fixed on 3 Nov** (the old 1.7 shop, before the 9.2 upload). Server copies saved first in `/Users/hello/khewa-incident-2026-10-29/evidence/live-server-2026-11-03/`:
  - `modules/wkhelpdesk/views/js/tinymce/tinymce_wk_setup.js`: the card skimmer line (line 30) removed; file now 1,513 bytes.
  - `modules/ps_shoppingcart/controllers/front/redirect.php`: the encrypted backdoor deleted (`/module/ps_shoppingcart/redirect` now 404).
  - `modules/updateproducts/files/import_products.php`: empty attacker file deleted.
  - `modules/mailchimppro/views/js/front/mc-cdn-health.js`: already replaced on 27 Oct with a harmless one-line placeholder; left as it is.
  - Shop home checked after: loads normally.
- Full scan outputs: `/Users/hello/khewa-incident-2026-10-29/scan-2026-11-03/`.

## Login-check gap pass (3 Nov)

**Why:** in 1.7, `AdminController::init()` sent visitors who were not logged in to the login page. 9.2 took that out and lets Symfony do the login check instead. But Symfony first builds the old-style admin page (to find the route), and that already runs:

1. the page's constructor,
2. `init()`, which calls `ajaxPreprocess()` (when `ajax=1`), `initProcess()`, `initBreadcrumbs()`, `initModal()`, `initToolbarFlags()` (→ `initToolbar()`, `initPageHeaderToolbar()`), `initNotifications()`,
3. the hooks `actionDispatcherBefore`, `actionControllerInitBefore/After`, `actionAdminControllerInitBefore/After`.

Only after that come the login check, then the rights check, then `setMedia()`, `postProcess()` and `initContent()` / `displayAjax*()`. The token in the URL is not checked before `init()` either. (Core: `src/PrestaShopBundle/Routing/LegacyRouterChecker.php`, `Controller/Admin/LegacyController.php`.) Also: an admin page is reachable as long as its menu entry (`ps_tab`) exists, even if the module is off for every shop.

So any module admin page that does real work in those early steps could be used by anyone, with no login. All module admin pages (installed or not, with a menu entry) were scanned by a script, the hits read, and each real one tried without login. Module front pages, root `.php` files and the `.htaccess` rules in `modules/` were checked too.

| Module | File | What a visitor with no login could do | Fixed |
|---|---|---|---|
| khewareports | `AdminKhewaReportsQuickActionController.php`, `AdminKhewaReportsReportsController.php` | Download the full sales report (Excel) for any dates | Yes: the export runs in `postProcess()` |
| ordersexportsalesreportpro | `AdminOrdersExportSalesReportProController.php` | Its `init()` never checked anything (open on 1.7 too): **read and then delete any file on the server** (`action=getFile&id=../../../…`), export orders, list customers, save or delete its settings | Yes: all moved to `postProcess()`; file download only takes plain names of its own files in `output/` |
| revsliderprestashop | `AdminRevolutionsliderAjax.php`, `AdminRevolutionsliderFmanager.php` | Run every slider admin action (import, delete, save sliders and settings) and the file manager (upload/delete files; its files are missing, so this part only crashed). Open on 1.7 too | Yes: moved to `postProcess()` |
| ets_superspeed | `AdminSuperSpeedAjaxController.php` | Change speed settings (and so rewrite `.htaccess`), optimise/upload/delete images, clear caches, call Cloudflare | Yes: moved to `postProcess()` |
| kbetsy | `AdminEtsyProductsListingController.php` | Switch Etsy listings on or off (open on 1.7 too) | Yes: moved to `postProcess()` |
| kbetsy | `AdminEtsyProfileManagementController.php` | Make the shop call etsy.com, read category mappings | Yes: moved to `postProcess()` |
| kbetsy | `controllers/front/cron.php` (public page) | `action=testConnection&cron=token_generate` **showed the module's secret key** (in the Etsy link), which unlocks every sync job; any `code=` wiped the saved Etsy connection | Yes: needs the key to start (the admin button adds it); the Etsy reply must bring the key back in `state`; strict key compare |
| iqitelementor | `AdminIqitElementor.php` | Remove the saved Instagram settings | Yes: moved to `postProcess()` |
| updateproducts | `AdminUpdateProductsController.php` | Empty the module's error log | Yes: moved to `postProcess()` |
| gmerchantcenterpro | `controllers/front/shoppingaction.php` (public page) | No check at all: create customers, carts, orders and products, change order states. Not usable today: the module is off in every shop and the page crashes first (`_GMCP_GSA_LIB` missing) | Yes anyway: needs the feed token (`GMCP_FEED_TOKEN`) |
| khewamails | `controllers/front/submitemail.php` (public form) | Put HTML/links in the name, which went into the welcome email sent to any typed address | Yes: name escaped and cut to 64 characters |
| kbetsy | `AdminEtsyShippingTemplatesEntriesController.php`, `AdminEtsyShippingUpgradesController.php` | (Logged-in only) raw `id_etsy_shipping_templates` went into SQL | Yes: `(int)` |

All marked `Khewa PS 9.2`. Each was tried without login before (it worked) and after (sent to login), and with a logged-in admin after (still works: report downloads, toggle, Etsy checks, Superspeed and slider ajax, Instagram removal, update products page). Data changed by the tests was put back.

**Checked and fine:** cronjobs (strict token, fixed earlier), ntbackupandrestore (fixed earlier), autoupgrade (constructor only copies its own file; work stops when nobody is logged in), RockPOS (`AdminRockPosSales` only redirects; the POS page and its ajax refuse without a POS login), ps_mbo API pages (signed, and no menu entry), mailchimppro, wkhelpdesk, wkinventory, wktrash, paypal (`AdminPaypalDiagnostic` has no menu entry), ps_checkout and ps_googleanalytics (no menu entry), canadapostlabels, ps_accounts, ps_facebook, stripe_official. Front pages: wishlists, reviews, psgdpr exports, help desk download/view (token or owner checked), loyalty points (own customer only), Canada Post, the gift card, amazzingfilter/gsitemap/thegiftcard/wkhelpdesk crons (token), ordersexport export (key). `modules/.htaccess` blocks every `.php` in `modules/`; only `modules/ets_superspeed/cronjob.php` is let through by that module's own `.htaccess`, and it only passes to the token-checked cron page. Root: `index.php`, `init.php`, `autoload.php` do nothing on their own; `gmerchantcenterpro.xml.php` needs the feed token.

**Left (small):**
- `hspointofsalepro` `searchCron` (POS search index rebuild) has no token. Anyone can start a rebuild (slow page, no data out). The live crontab (`crons/rockposcornpi.sh`, `rockposcornci.sh`) calls it without a token, so adding one means changing the server crontab at the same time.
- `crons/rockposprodcount.php` and `rockposcustindex.php` show the number of products and customers to anyone.
- `mailchimppro` front `cronjob` has no token (only starts a sync to Mailchimp when cron sync is on).
- `ets_superspeed` cron token (`ETS_SPEED_SUPER_TOCKEN`) is only 6 characters (it only refreshes the page cache).
- `gmerchantcenterpro.xml.php` with the feed token can run any of the module's settings actions (the token is in the Google feed links).
- Visitors with no login who open a kbetsy admin page get an error page instead of the login page (not a leak; a 9.2 login-redirect problem with that module).
- ordersexportsalesreportpro is off in every shop and still uses removed 9.2 functions (`Tools::jsonEncode`) in its filters, so its admin page is not fully working. Not fixed here (off).

## Security: what's left (3 Nov 2026)

**In the local copy:**
1. ~~updateproducts import could upload a `.php` file~~ **Fixed 3 Nov 2026** (see the module table). 3.9.4 from the zip had the same hole; it is closed in the code.
2. **About 10 modules and the modules' `vendor/` folders** only got the pattern check, with no clean copy to compare. Small leftover risk. Clean zips from the vendors would close it.
3. ~~Third-party scripts on every page~~ **Fixed 3 Nov 2026:** smartargetmessagebar switched off (and never loads on cart, checkout or account pages if switched on again). Tag Manager now loads once (rc_pgtagmanager only).
4. **updateproducts export files are open to anyone with the link.** `modules/updateproducts/files/` holds about 495 old exports (2021 to 2026, some with cost prices). Names are dates, so they can be guessed. Delete the old ones (or move them off the server) before the upload, and delete each new export after downloading it.
5. ~~Modules not fixed yet~~ **All fixed 3 Nov 2026** (ntbackupandrestore and cronjobs last, see the module table). wkinventory's public PDF report in `img/` is closed. wkhelpdesk's file manager, which let anyone upload files with no login, is switched off. ntbackupandrestore's actions no longer work without login, and its backups can't be downloaded from the web.
   - ~~Module admin pages that run code before the login check~~ **Checked and fixed 3 Nov 2026** for every module (see "Login-check gap pass (3 Nov)" above).
   - **Maintenance IP list:** `PS_MAINTENANCE_IP` (all shops) still holds the 2N Technologies cron server IPs `188.165.241.158`, `94.23.43.136`, `2001:41d0:2:bc9e::`, `2001:41d0:2:2c88::` (added by ntbackupandrestore in the past) and many other old IPs. Not changed here; clean the list on the live server.
   - **Restoring from the module** copies the backup (whole DB + `parameters.php`) and `restore.php` into the shop root while it runs, and passes the DB password in the restore URL (so it lands in the web server's access log). `restore.php` now only answers the IP that started the restore. Prefer restoring by hand on the server, and delete `restore.php` and the `.tar` from the root if a restore stops half way.

**For the upload:**
6. **`.htaccess` has local paths** (`/dev-prestashop/khewa-updates/live/`). Regenerate it for khewa.com on the server, and keep the security block on top. Same for the shop URL in the database.
7. **Passwords:** the 2 admin accounts left (#1 developer, #2 client), new accounts for staff, the new DB password in `parameters.php`, cPanel/FTP, and the **Virtual Merchant PIN** (found in the old logs).
8. **The checklist below** ("Security setup for the live upload"): 2FA, admin folder open only to your IPs, read-only files, dangerous PHP functions off, firewall, file-change alerts, PHP 8.5.12 with upload progress off.
9. **After the upload,** run the same fingerprint scan once on the server copy, to be sure what is live matches what was cleaned.

**Later, not for the upload:** the `khewa` git repo still has the `redirect.php` backdoor (`modules/ps_shoppingcart/controllers/front/redirect.php`); clean it before future work there.

Debug mode is off (`_PS_MODE_DEV_` = false), which is right for live.

## Security setup for the live upload (to discuss)

Why: in Aug 2026 someone logged into the admin with a real account and uploaded a module (`prestaeditor`) that let them change any file. An admin who can upload modules can run any code; PrestaShop can't stop that by design. So the protection has to stop the login, or limit what a backdoor can do. To do on the live server when 9.2 goes up:

1. **Stop the login**
   - 2-factor login for every admin account.
   - Strong, unique passwords (start with account #1).
   - Admin folder (`admin556cvt7923/`) only reachable from your IPs, via `.htaccess`.
2. **Fewer powerful accounts:** staff get limited profiles. Only 1–2 SuperAdmins can install modules. Check employee #19 "Suport Support".
3. **Read-only files:** the web server can't write to core and module folders. Writing is only switched on for a planned update, then off again. A backdoor then can't edit files like `AuthController.php`.
4. **Turn off dangerous PHP functions** in php.ini: `exec`, `system`, `shell_exec`, `passthru`, `proc_open`, `popen`. A backdoor then can't run server commands. Test first: some modules (backup tools, for example) may need them. (ntbackupandrestore doesn't: it makes the tar and the dump in plain PHP. It needs write access to `modules/ntbackupandrestore/backup/`.)
5. **Firewall:** Cloudflare or the host's WAF in front of the shop.
6. **File-change alerts:** get a message the same day a `.php` file is added or changed, not two months later.
7. **PHP:** 8.5.12 (or at least 8.3.36), with `session.upload_progress.enabled = Off` (see "How to start it").

## Go-live files (20 Nov 2026)
- Live data of 19 Nov 18:52 moved in (details and checks: `data-move-log.md`, run of 20 Nov). Files for the server are in `khewa-updates/for-live/` with the steps in `README-live.md`.
- **Staff accounts back (20 Nov):** the 11 active live staff accounts (including the POS tills) are copied from live with their live passwords, but **switched off** on the client's request (20 Nov): only #1 and #2 can sign in; any account can be switched back on in Advanced Parameters > Team. The 5 accounts already off on live stay out. #1 and #2 as before (#2 has its live password).

## Old 1.7 shop on this Mac (20 Nov 2026)
A copy of the old live shop (PrestaShop 1.7.8.7), to look things up after the move to 9.2.
- **Address:** https://khewa.shopiman.com/ (the tunnel, with the same browser password as before, see `/Users/hello/khewa-php83-apache/tunnel-login.txt`). Admin: `/admin556cvt7923/`, only accounts #1 and #2 (old live passwords). Directly on this Mac: `127.0.0.1:8088` (needs the host name `khewa.shopiman.com`).
- **Code:** `khewa-updates/old-live/`, unpacked from `backups/live-code-2026-10-16.tar.gz` (the live code of 16 Oct). Not in git.
- **Database:** `khewa_old_live`, a copy of the live 1.7 dump of 19 Nov 18:52 (`khewa_cutover`). Settings: `data-move/old-live-settings.sql`.
- **Runs on:** PHP 7.4 (AMPPS) as its own PHP-FPM on port 9074 (`/Users/hello/khewa-php83-apache/php74-fpm.conf`; start: `/Applications/AMPPS/apps/php74/sbin/php-fpm -y /Users/hello/khewa-php83-apache/php74-fpm.conf`), and the web server in `/Users/hello/khewa-php83-apache/httpd.conf`: port 8086 (browser password) now passes on to 8088 (old-live). Search engines are told not to list it (`X-Robots-Tag: noindex`). Debug mode off.
- **Cleaned the same way as the 9.2 copy (attacker files moved, not deleted, to `/Users/hello/khewa-incident-2026-10-29/quarantine-old-live/`):**
  - all files from the 3 Nov hack report: `robots.php`, the fake `wp-admin.php` / `wp-core.php` files, `.well-known/acme-challenge/init.php`, `modules/prestaeditor/`, `geoff*`, `sucuri*`, `phpinfo.php`, `inode_diagnostic2.php`, the `ps_shoppingcart` backdoor `redirect.php`, the empty `updateproducts` attacker file
  - `controllers/front/AuthController.php` (backdoor) and `OrderController.php` (card skimmer): replaced by the official 1.7.8.7 files. The live copies were the official file plus only the attacker code.
  - the skimmer line in `wkhelpdesk/.../tinymce_wk_setup.js` and the hidden line in `mailchimppro/.../mc-cdn-health.js`: cut out
  - the theme's combined script files from September (`themes/warehouse/assets/cache/`) and `config/xml/untrusted_modules_list.xml`: moved out, the shop makes them again
  - the same unneeded files as on 3 Nov (old copies, zips, logs, the 2021 card-sale logs with the Virtual Merchant PIN), except what 1.7 still uses
  - two file managers with no login check are blocked from the web: `wkhelpdesk/libs/filemanager` (also stopped in its `config.php`) and `revsliderprestashop/include/filemanager` (**this hole was also on the old live server**)
- **Checked:** the attack scan (`/Users/hello/khewa-incident-2026-10-29/scan-old-live-2026-11-20/`) finds nothing left. Every core file compared with official 1.7.8.7: the only differences are Khewa's own changes (all the same as in the `khewa` repo), two admin screen tweaks that hide order totals, and two harmless Symfony test files. Known attack addresses give 403 or 404.
- **Switched off so nothing goes out** (rows kept in `zz_module_shop_off`): emails, PayPal, Stripe (also test mode), Virtual Merchant test mode, Canada Post labels, Mailchimp, Etsy, Tag Manager, Facebook, PrestaShop account / eventbus / metrics / marketplace, cron jobs, backups module, auto-upgrade, spam protection (Google's key only works on khewa.com, so it would block every sign in here). Staff: only #1 and #2 active, the others switched off.
- **Tested:** home, a product, a customer sign-in and an admin sign-in (temporary test accounts, deleted after).
- **Not there:** 41 product pictures added after 16 Oct (newest ids 10716–10721). They are only on the live server.
- Not changed, on purpose: the old modules' own weak spots (behind the browser password; only 2 admin accounts).

**The local 9.2 shop is now local only:** http://127.0.0.1:8087/ (admin `/admin556cvt7923/`). Shop address and `.htaccess` changed to `127.0.0.1:8087`, https off (`data-move/local-only-settings.sql`, backup first: `backups/khewa_live-before-local-only.sql.gz`). To put it back on the tunnel: run `tunnel/tunnel-settings.sql`, put the `.htaccess` host back, and in `httpd.conf` point port 8086 at 8087 again.

## Label printing fix (21 Nov 2026)

Store staff got labels with only a barcode, no name or price. Two causes:

1. **Label button in the products list.** The module looks for `data-product-id` on the row, which the 9.2 list doesn't have. So it asked for product "null" and printed the layout's sample text. Fixed in `modules/directlabelprintproduct/views/templates/admin/header.tpl` (`prepareProductLabel()`, marked `Khewa PS 9.2`): it now takes the product number from the row's checkbox, or from the Preview link.
   - **On live:** upload `for-live/directlabelprintproduct-header.tpl` to `public_html/modules/directlabelprintproduct/views/templates/admin/header.tpl`.
   - Then clear the cache: delete `var/cache/prod/smarty/compile`, or use Advanced Parameters > Performance > "Clear cache".
   - **A module update undoes this.** Put the change back after any update of Direct Label Print.
2. **Old label layout.** The 9.2 copy kept an old 1 in x 1 in QR layout. The store uses the 30336 layout from live 1.7. On live, run `for-live/label-layout-fix.sql` (also in `data-move/post-fixes.sql` part F).

Tested as a store staff account (profile 6 "Sales"): 3 dots > "Label" on products 18258 and 16600. The label gets the real name, price, reference and UPC. Proof: `for-live/label-proof-2026-11-21-v2.pdf` (screen drawing, not a Dymo print).

**Size labels and bulk print (21 Nov, same header.tpl):** the 9.2 product page (Combinations tab) now has a print button on each size row, next to the pencil. The 3 bulk "Print Product Labels" items are back in the products list "Bulk actions" menu. Tested as profile 6 on 18098: size S gives UPC 75400001964 (the Dymo adds the last digit 6), "Taille - P", "$ 89,00", name and reference. XS and the bulk "Products + Combinations" (6 labels) are right too. Upload the same `for-live/directlabelprintproduct-header.tpl` (it holds all three changes). Note: printing a size of a product with no main UPC moves the auto-UPC counter on, but saves no UPC, because no UPC start value is set.

## Duplicate fix (24 Nov 2026)

"Duplicate for current store" failed for most products with "An unexpected error occurred. [CoreException code 0]".

- **Cause.** The old module `upc2isbn` copied every UPC into the ISBN field. 1.7 took any digits as an ISBN. 9.2 only takes a real book ISBN (10 digits, or 13 starting 978/979). When 9.2 copies a product it checks every field, sees "Product->isbn is not valid", and stops. Products with sizes copied fine, because their own ISBN was empty (the sizes are copied without that check). Saving such a product in the product page could fail on the ISBN too.
- **Fix (data only, no code).** `for-live/duplicate-fix.sql` (also `data-move/post-fixes.sql` part G): saves the old ISBN values in `ps_khewa_isbn_backup_product` and `ps_khewa_isbn_backup_combination`, clears only the ISBN values 9.2 refuses, and turns off `upc2isbn`. UPC and EAN are not touched. Nothing uses the ISBN field (labels use UPC). Local: 5272 products and 6179 sizes cleared.
- **Barcode on copies.** 1.7 kept the UPC and EAN on a copy (live 1.7: 18455 and 18457 both have UPC 400000050454). 9.2 does the same: the product UPC and every size's UPC are copied. So once copying works, the label of a copy prints the same barcode as the original, like before. The label module's own "auto UPC" never worked on 1.7 either (no start value set), so it is left as it was.
- **Tested locally** as employee 1, shop Khewa: copies of 17661, 16780, 16264 and 16857 (sizes, 2 shops) were right: name "copy of ...", turned off, only the current store, images, categories, sizes with their UPC and EAN. The label data for the copies has the UPC. Test copies deleted.
- Local only: 18458 could not be copied because its newest image files are not on this Mac. On live the files are there.

## Stray black hearts fix (24 Nov 2026)

Big solid black hearts showed on product lists, above the menu bar, and on the order confirmation page over "Order items".

- **Cause.** The old wishlist module `an_wishlist` adds a black heart to every product in a list (hook `displayProductListReviews`). Its own CSS (`.an_wishlist-mini { top: -238px }`) moves that heart 238px up. In list view it lands next to the price of the product above, and the first one lands on the menu bar. On the order confirmation, the "Our Products" block (ps_featuredproducts) pushes 4 of them up onto "Order items". The old 1.7 shop had the same hearts in list view, but there the menu covered the first one, so it was less easy to see.
- **Not needed.** The shop's real wishlist is `iqitwishlist` (outline heart under "Add to cart", "Wishlist (n)" at the top). `an_wishlist` has no new wishlists since 2022.
- **Fix (data only, no code).** `for-live/wishlist-hearts-fix.sql` takes `an_wishlist` off `displayProductListReviews` only. The module stays on; its cart and account parts are untouched. On live: run the SQL, then Advanced Parameters > Performance > "Clear cache" (the "Our Products" block keeps its old HTML in the cache until then).
- **Tested locally:** Wish Cards list, home page and an order confirmation page show no black hearts; the iqitwishlist outline hearts are still there.
