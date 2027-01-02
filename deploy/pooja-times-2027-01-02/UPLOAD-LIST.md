# Upload list: pooja time comes only from the priests (2 January 2027)

Website and admin both change, and there is one small database change. There is no `.env` change and nothing in `public` changes.

Never replace or upload the whole `public` or `storage` folder: live photos exist only on the server. Keep the order below.

1. Database: in Hostinger, open phpMyAdmin for the PoojaGo database, open the SQL tab, paste everything from `step-1-database.sql` and run it once. It adds one column to `bookings` and keeps the old time on bookings already made. If it says "Duplicate column name", it was already run: go on.
2. Website: open the website folder `public_html` (the one with `app`, `config` and `vendor` in it). Upload `step-2-website.zip`, extract it there and say yes to replacing files.
3. Delete everything inside `public_html/storage/framework/views`. Keep the folder itself.
4. Admin: open `public_html/admin`. Upload `step-3-admin.zip`, extract it there and say yes to replacing files. Take care not to mix up the two zips: both have an `app` folder.
5. Delete everything inside `public_html/admin/storage/framework/views`. Keep the folder itself.
6. In Hostinger, purge the CDN cache.
7. Check: the Satyanarayana Swamy Vratham page shows the priests' time, and Edit Pooja in the admin has no time box.
8. Delete the two zip files from the server.

## If something goes wrong

Extract `undo-website.zip` in `public_html` and `undo-admin.zip` in `public_html/admin`, saying yes to replacing files, then repeat steps 3, 5 and 6. Leave the database as it is: the new column does no harm.

Not included: your own unfinished change to the Refund Policy page.
