# Priest update link: upload order

Step 1. phpMyAdmin (live database), SQL tab: run the contents of `deploy/priest-updates.sql`.

Step 2. Website (poojago.com), in this order:

```
app/Models/PriestUpdate.php
app/Models/PriestPageLink.php
app/Services/Priests/PriestProfilePage.php
app/Services/Priests/PriestEditableDetails.php
app/Services/Email/TransactionalEmails.php
app/Http/Controllers/Web/PriestUpdateController.php
resources/views/frontend/priests/_no-photo.blade.php
resources/views/frontend/priests/_join-service.blade.php
resources/views/frontend/priests/update.blade.php
public/build/assets/app-BM9IsOd7.css
public/build/assets/app-BtnyN3vk.js
public/build/manifest.json
resources/views/frontend/account/wishlist/index.blade.php
resources/views/frontend/home.blade.php
resources/views/frontend/poojas/show.blade.php
resources/views/frontend/priests/book.blade.php
resources/views/frontend/priests/booking-success.blade.php
resources/views/frontend/priests/index.blade.php
resources/views/frontend/priests/join.blade.php
resources/views/frontend/priests/show.blade.php
routes/web.php
```

Step 3. Admin (admin.poojago.com, folder poojanilayam-admin), in this order:

```
app/Models/PriestUpdate.php
app/Models/PriestPageLink.php
app/Models/PujariProfile.php
app/Services/Admin/PriestChanges.php
app/Services/Admin/Attention.php
app/Http/Controllers/Admin/AdminPriestUpdateController.php
routes/web.php
app/Http/Controllers/Admin/AdminPujariVerificationController.php
resources/views/admin/verifications/pujaris/_changes.blade.php
resources/views/admin/verifications/pujaris/_update-link.blade.php
resources/views/admin/verifications/pujaris/index.blade.php
resources/views/admin/verifications/pujaris/show.blade.php
```
