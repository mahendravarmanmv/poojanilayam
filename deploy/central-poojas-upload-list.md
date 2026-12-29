# One pooja list with priest prices: upload order

Do the steps in this order. The SQL must run first, because the new files use the new columns.

Step 1. phpMyAdmin (live database): export a backup, then open the SQL tab and run the contents of `deploy/central-poojas.sql` once.

Step 2. Website (poojago.com):

```
app/Models/Pooja.php
app/Models/PriestBooking.php
app/Models/PujariService.php
app/Models/PujariServicePackage.php
app/Mail/PriestBookingConfirmedMail.php
app/Mail/PriestBookingNoticeMail.php
app/Mail/PriestRegistrationReceivedMail.php
app/Services/Email/TransactionalEmails.php
app/Services/Priests/PriestEditableDetails.php
app/Services/Priests/PriestOffers.php
app/Services/Priests/PriestPoojas.php
app/Services/Priests/PriestRegistrar.php
app/Services/Priests/PriestSlotService.php
public/build/assets/app-CttuiqzF.css
public/build/assets/app-SwjPjnpj.js
public/build/manifest.json
app/Http/Controllers/Web/BookingController.php
app/Http/Controllers/Web/Customer/CustomerBookingController.php
app/Http/Controllers/Web/Customer/CustomerWishlistController.php
app/Http/Controllers/Web/HomeController.php
app/Http/Controllers/Web/PoojaController.php
app/Http/Controllers/Web/PoojaPriestController.php
app/Http/Controllers/Web/PriestBookingController.php
app/Http/Controllers/Web/PriestController.php
app/Http/Controllers/Web/PriestRegistrationController.php
app/Http/Controllers/Web/PriestUpdateController.php
resources/views/frontend/poojas/_plan.blade.php
resources/views/frontend/poojas/_priest-picker.blade.php
resources/views/frontend/poojas/_priests.blade.php
resources/views/frontend/poojas/show.blade.php
resources/views/frontend/priests/_join-package.blade.php
resources/views/frontend/priests/_join-service.blade.php
resources/views/frontend/priests/_join-services.blade.php
resources/views/frontend/priests/_services.blade.php
resources/views/frontend/priests/book.blade.php
resources/views/frontend/priests/join.blade.php
resources/views/frontend/priests/update.blade.php
routes/web.php
```

Step 3. Admin (admin.poojago.com, folder poojanilayam-admin):

```
app/Models/Pooja.php
app/Models/PujariService.php
app/Models/PujariServicePackage.php
app/Mail/BookingNoticeMail.php
app/Mail/PriestApprovedMail.php
app/Services/Admin/Attention.php
app/Services/Admin/PoojaRequests.php
app/Services/Admin/PriestChanges.php
app/Services/Priests/PriestPoojas.php
public/build/assets/admin-BAYo3p1m.css
public/build/assets/admin-mdA23f9t.js
public/build/manifest.json
app/Http/Controllers/Admin/AdminPoojaCatalogController.php
app/Http/Controllers/Admin/AdminPoojaRequestController.php
app/Http/Controllers/Admin/AdminPriestPoojaController.php
app/Http/Controllers/Admin/AdminPriestUpdateController.php
app/Http/Controllers/Admin/AdminPujariVerificationController.php
resources/views/admin/layouts/_sidebar.blade.php
resources/views/admin/poojas/_offers.blade.php
resources/views/admin/poojas/_request-forms.blade.php
resources/views/admin/poojas/_request.blade.php
resources/views/admin/poojas/create.blade.php
resources/views/admin/poojas/edit.blade.php
resources/views/admin/poojas/index.blade.php
resources/views/admin/poojas/priest-poojas.blade.php
resources/views/admin/priest-bookings/show.blade.php
resources/views/admin/verifications/pujaris/_pooja-package.blade.php
resources/views/admin/verifications/pujaris/_pooja-row.blade.php
resources/views/admin/verifications/pujaris/_poojas.blade.php
resources/views/admin/verifications/pujaris/_registration.blade.php
resources/views/admin/verifications/pujaris/create.blade.php
resources/views/admin/verifications/pujaris/edit.blade.php
resources/views/admin/verifications/pujaris/index.blade.php
routes/web.php
```

These admin files are no longer used and can be deleted from the live server (after step 3):

```
app/Http/Controllers/Admin/AdminPujariServiceController.php
resources/views/admin/verifications/pujaris/services/create.blade.php
resources/views/admin/verifications/pujaris/services/edit.blade.php
resources/views/admin/verifications/pujaris/services/index.blade.php
```

Step 4. If the live sites keep cached routes or views, delete the files inside `bootstrap/cache` named `routes-v7.php` and everything inside `storage/framework/views` in both projects.

Step 5. In the admin panel: Manage Poojas > Match priest poojas. Check the correct names, link them, then archive the old poojas.

## Suggested names for step 5

From the priest pages shown on poojago.com on 29 Dec 2026. Prices and times stay as each priest entered them.

| Correct name (one pooja) | What the priests typed |
| --- | --- |
| Satyanarayana Swamy Vratham | Satyanarayana Swamy Vratham (Lalit vijay Pandey ₹3,100), Satynarayan pooja (Mahesh chander Pandey ₹5,100) |
| Griha Pravesham | Gruhapravesam (Dharma Chakram Sharma ₹35,000), Grihapravesh puja (Lalit vijay Pandey ₹7,100), Grah Pravesh pooja (Mahesh chander Pandey ₹11,000) |
| Rudrabhishekam | Rudrabhishekam (Dharma Chakram Sharma ₹25,000), Rudrabhishek pooja (Mahesh chander Pandey ₹5,100) |
| Maha Mrityunjaya Homam | Maha Mrityunjaya Homam (Dharma Chakram Sharma ₹15,000, Lalit vijay Pandey ₹5,100) |
| Ganapati Pooja | Ganapati Pooja (Lalit vijay Pandey ₹3,100) |
| Navagraha Shanti Pooja | Navagraha Shanthi (Dharma Chakram Sharma ₹35,000) |
| Chandi Yagam | Chandi Yagam (Dharma Chakram Sharma ₹35,000) |
| Shashti Poorthi | shashtipurti (Dharma Chakram Sharma ₹1,00,000) |
| Hindu Marriage | Hindu Marriage (Dharma Chakram Sharma ₹25,000) |
| Namakaranam | Namkaran pooja (Mahesh chander Pandey ₹5,100) |
| Janmadina Pooja (Birthday) | Janamdin pooja (Mahesh chander Pandey ₹5,100) |
| Moola Shanti Pooja | Moolshanti pooja (Mahesh chander Pandey ₹11,000) |

Priests who are not shown on the website yet also appear on the Match page.
