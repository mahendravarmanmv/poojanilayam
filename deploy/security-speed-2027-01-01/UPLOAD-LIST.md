# Upload list: security and speed check (1 January 2027)

There is no database change. Never upload a `.env` file. Do the admin first, then the website.

## A. Admin (admin.poojago.com)

1. In the Hostinger File Manager, open the admin project folder (the one that has `app`, `config` and `vendor` in it).
2. Upload `admin-packages.zip` there. Wait until the upload is complete.
3. Rename the folder `vendor` to `vendor-old`, then extract `admin-packages.zip` in the same folder straight away. A new `vendor` folder appears. The admin does not open during this step; the website is not affected.
4. Upload `admin-files.zip` to the same folder and extract it. Say yes to replacing files.
5. In `bootstrap/cache`, delete `config.php`, `routes-v7.php`, `events.php` and `services.php` if they are there. Keep `packages.php`.
6. Open admin.poojago.com, sign in, and open Dashboard, Orders and Poojas.
7. If something does not open, delete `vendor`, rename `vendor-old` back to `vendor`, and tell Claude. If all is well, delete `vendor-old` and both zip files.

## B. Website (poojago.com)

1. Open the website project folder (the one that has `app`, `config` and `vendor` in it).
2. Upload `website-files.zip` there and extract it. Say yes to replacing files.
3. In `bootstrap/cache`, delete `config.php`, `routes-v7.php` and `events.php` if they are there.
4. Delete everything inside `storage/framework/views`. Keep the folder itself.
5. In Hostinger, purge the CDN cache, so that visitors get the lighter pictures.
6. In the live website `.env`, only look: `APP_URL` should be `https://poojago.com` and `APP_DEBUG` should be `false`. Do not upload another `.env`.
7. Open poojago.com, sign in, and open one pooja, one priest and one product. Then delete the zip file.

## What is inside

`admin-files.zip`:

- `app/Database/RetryingMySqlConnector.php`
- `app/Http/Controllers/Admin/AdminAuthController.php`
- `app/Http/Controllers/Admin/AdminHoroscopeController.php`
- `app/Http/Controllers/Admin/AdminPoojaCatalogController.php`
- `app/Http/Controllers/Admin/AdminPujariVerificationController.php`
- `app/Http/Controllers/Admin/Concerns/ManagesStoreProducts.php`
- `app/Http/Middleware/AdminSecurityHeaders.php`
- `app/Http/Middleware/EnsureUserIsAdmin.php`
- `app/Providers/AppServiceProvider.php`
- `app/Support/WebpPhoto.php`
- `composer.lock`
- `config/filesystems.php`
- `resources/views/admin/poojas/create.blade.php`

`website-files.zip`:

- `app/Database/RetryingMySqlConnector.php`
- `app/Http/Controllers/Web/Auth/AuthenticationController.php`
- `app/Http/Controllers/Web/Customer/CustomerSecurityController.php`
- `app/Http/Middleware/EnsureAccountIsActive.php`
- `app/Http/Middleware/OneSiteAddress.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/Auth/OtherSessions.php`
- `app/Services/Priests/PriestProfilePage.php`
- `app/Support/PageSeo.php`
- `bootstrap/app.php`
- `config/filesystems.php`
- `public/images/astrology-hero.webp`
- `public/images/favicon-512.png`
- `public/images/home/ganapathi.jpg`
- `public/images/home/ganapathi.webp`
- `public/images/home/hero.webp`
- `public/images/home/hero2.webp`
- `public/images/home/lakshmi.jpg`
- `public/images/home/rudrabhishekam.jpg`
- `public/images/home/satyanarayana.jpg`
- `public/images/logo-white-520.webp`
- `resources/views/frontend/account/bookings/show.blade.php`
- `resources/views/frontend/account/donations/show.blade.php`
- `resources/views/frontend/cms/about-us.blade.php`
- `resources/views/frontend/cms/legal/layout.blade.php`
- `resources/views/frontend/home.blade.php`
- `resources/views/frontend/poojas/show.blade.php`
- `resources/views/frontend/priests/index.blade.php`
- `resources/views/frontend/store/product-details.blade.php`
- `resources/views/frontend/support/contact.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/partials/footer.blade.php`
- `resources/views/partials/header.blade.php`
- `routes/booking.php`
- `routes/customer-security.php`
- `routes/web.php`

`admin-packages.zip`: the folder `vendor` with the security updates, and `bootstrap/cache/packages.php`.
