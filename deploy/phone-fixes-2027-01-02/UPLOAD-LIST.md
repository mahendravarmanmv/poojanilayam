# Upload list: 8 phone fixes and the phone menu titles (2 January 2027)

Files refreshed on 2 January to include the phone menu fix. If you copied `step-1.zip` or `step-2.zip` before that, use the new ones. The steps are the same.

Only the website (poojago.com) changes. There is no database change, no admin change and no `.env` change.

Never replace or upload the whole `public` or `storage` folder: live photos exist only on the server. Keep the order below, because the new pages need the step 1 files to be there first.

1. In the Hostinger File Manager, open the website folder `public_html` (the one that has `app`, `config` and `vendor` in it).
2. Upload `step-1.zip` there and extract it. Say yes to replacing files.
3. In `bootstrap/cache`, delete `routes-v7.php` and `config.php` if they are there. Do this before step 4: without it, pages with photos can show an error.
4. Upload `step-2.zip` to `public_html` and extract it. Say yes to replacing files.
5. Delete everything inside `storage/framework/views`. Keep the folder itself.
6. In Hostinger, purge the CDN cache.
7. Check on your phone: the home page, one pooja, the priest list, the store, search "ganapathi", the sign-up page, and the menu.
8. The site makes the small photos by itself in `public/photos`. If that folder is not there after opening the pooja list, tell Claude. The pages still work and show the full-size photos.
9. Delete the two zip files from the server.

## If something goes wrong

Upload `undo.zip` to `public_html` and extract it, then repeat steps 3, 5 and 6. It puts back the earlier version of every replaced file. The new files that stay behind do no harm.

## What is inside

`step-1.zip` (11 files):

- `app/Support/SmallPhoto.php` (new)
- `app/Support/SearchWords.php` (new)
- `app/Http/Controllers/Web/SmallPhotoController.php` (new)
- `app/Http/Controllers/Web/StoreCartController.php`
- `app/Http/Controllers/Web/SearchController.php`
- `app/Http/Controllers/Web/Auth/AuthenticationController.php`
- `app/Models/PriestPageLink.php`
- `routes/web.php`
- `public/images/home/hero-phone.webp` (new)
- `public/build/assets/app-DHdp66Kv.css` (new)
- `public/build/assets/app-BMu6b7C3.js` (new)

`step-2.zip` (13 files): `public/build/manifest.json` and, in `resources/views/frontend`:

- `auth/register.blade.php`, `auth/otp-verification.blade.php`
- `donations/donate.blade.php`
- `home.blade.php`
- `poojas/index.blade.php`, `poojas/show.blade.php`
- `priests/index.blade.php`
- `search/results.blade.php`
- `store/checkout.blade.php`, `store/layout.blade.php`, `store/product-details.blade.php`, `store/partials/product-card.blade.php`

Not included: your own unfinished change to the Refund Policy page (`cms/refund-policy.blade.php`).
