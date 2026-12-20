# PayU switch: deploy notes (2026-12-19)

Branches (local only, not pushed): website `feature/payu` (commit 0e56268), admin `feature/payu`.
No database migration is needed. Old Cashfree payments stay in the tables and keep showing.

## 1. Website files to upload (poojago.com)

New:
- app/Http/Controllers/Web/PayuController.php
- app/Services/Payments/PayuPaymentService.php
- app/Services/Booking/PoojaBookingPayments.php
- app/Services/Priests/PriestBookingPayments.php
- resources/views/frontend/payments/_payu-form.blade.php

Changed:
- app/Http/Controllers/Web/BookingController.php
- app/Http/Controllers/Web/Customer/CustomerBookingController.php
- app/Http/Controllers/Web/DonationController.php
- app/Http/Controllers/Web/PriestBookingController.php
- app/Http/Controllers/Web/StorePaymentController.php
- app/Mail/PoojaBookingConfirmedMail.php
- app/Mail/PriestBookingConfirmedMail.php
- app/Notifications/BookingCancelledAlert.php
- app/Services/Account/BookingCancellation.php
- app/Services/Account/CustomerAccount.php
- app/Services/Donation/DonationPaymentService.php
- app/Services/Store/StoreOrderService.php
- app/Services/Store/StoreSettings.php
- bootstrap/app.php
- config/services.php
- routes/booking.php
- routes/web.php
- resources/views/frontend/account/donations/show.blade.php
- resources/views/frontend/cms/privacy-policy.blade.php
- resources/views/frontend/cms/refund-policy.blade.php
- resources/views/frontend/cms/terms-conditions.blade.php
- resources/views/frontend/donations/donate.blade.php
- resources/views/frontend/donations/index.blade.php
- resources/views/frontend/poojas/payment-checkout.blade.php
- resources/views/frontend/priests/book.blade.php
- resources/views/frontend/store/checkout.blade.php
- resources/views/frontend/store/order-failed.blade.php
- resources/views/frontend/store/payment.blade.php

Delete on the server:
- app/Services/CashfreePaymentService.php

No CSS/JS build change (public/build is unchanged). No new vendor packages.

After uploading, delete these cache files on the server if they exist:
bootstrap/cache/config.php, bootstrap/cache/routes-*.php (so the new routes and config load).

## 2. Admin files to upload (admin.poojago.com)

- app/Http/Controllers/Admin/AdminCancellationController.php
- app/Http/Controllers/Admin/AdminOrderController.php
- app/Http/Controllers/Admin/AdminStoreSettingsController.php
- app/Models/CustomerBookingCancellation.php
- app/Models/DonationPayment.php
- resources/views/admin/cancellations/_panel.blade.php
- resources/views/admin/cancellations/index.blade.php
- resources/views/admin/donations/index.blade.php
- resources/views/admin/orders/index.blade.php
- resources/views/admin/orders/show.blade.php
- resources/views/admin/priest-bookings/show.blade.php

## 3. Live .env (website only)

    PAYU_MERCHANT_KEY=<live key from PayU dashboard, Live Mode > Developer > API Keys>
    PAYU_MERCHANT_SALT=<live salt (Salt v1) from the same page>
    PAYU_ENV=production

The CASHFREE_* lines can be deleted (nothing reads them any more).
Online payment (and the store's "Pay online" option) stays switched off until both key and salt are set.

## 4. PayU dashboard settings (Live Mode)

- Success URL and failure URL: nothing to set. The site sends them with every payment:
  https://poojago.com/payments/payu/return
- Webhook (Developer > Webhooks > Create Webhook), type Payments, events Successful and Failed:
  https://poojago.com/payments/payu/webhook
- If PayU asks for the website / domain to be whitelisted, add https://poojago.com.

## 5. Things to know

- A payment is only marked paid after PayU's verify_payment API confirms it for the exact amount.
- A failed PayU payment frees the pooja slot / priest time straight away (the devotee books again);
  a failed store payment keeps the order and its held stock until the payment window ends, so the
  customer can retry (each retry is a new PayU transaction id: <order>-<attempt>).
- Refunds: issue from the PayU dashboard for PayU payments, from the Cashfree dashboard for older ones.
  The admin screens now name the right one.
- Hostinger: nothing runs after the response and nothing uses proc_open; the existing store expiry
  cron (store:expire-unpaid-orders) is unchanged.
