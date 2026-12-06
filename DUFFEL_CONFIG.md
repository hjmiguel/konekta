# Konekta flights with Duffel (test phase)

This integration is deliberately locked to Duffel test mode. It rejects a live mode or a token without the `duffel_test_` prefix. Do not put API tokens in Git, source files, screenshots, or the admin panel.

## Server setup

1. Back up the database and deploy this branch's code.
2. Add these values to the server `.env` (the token is created in Duffel Developers > Access tokens):

   ```dotenv
   DUFFEL_MODE=test
   DUFFEL_ACCESS_TOKEN_TEST=duffel_test_REPLACE_ON_SERVER
   DUFFEL_WEBHOOK_SECRET=REPLACE_WITH_TEST_WEBHOOK_SECRET
   DUFFEL_SIMULATE_PAYMENTS=true
   ```

3. Keep the main currency set to AOA. With `DUFFEL_SIMULATE_PAYMENTS=true`, checkout shows a signed, short-lived test-only action that simulates the ProxyPay callback and creates no payment reference. Alternatively, configure ProxyPay sandbox and set `DUFFEL_SIMULATE_PAYMENTS=false`. Keep production ProxyPay credentials out of the test setup.
4. Run `php artisan migrate --force` (or import `database/migrations/2026_10_21_000001_create_duffel_flight_orders.sql` in phpMyAdmin), then clear Laravel config and view caches.
5. Register a Duffel test webhook at `https://YOUR_HOST/webhooks/duffel` with the secret stored in `DUFFEL_WEBHOOK_SECRET`. Register only test events.
6. In Flight Settings, set exchange rates and Konekta margins. Click **Test connection**. The public Flight search is now the Duffel search and visibly displays the test-mode banner.

The Duffel token is read only from the server environment. ProxyPay references are allowed only when the ProxyPay sandbox is enabled. The admin test settings do not allow switching to live.

When you add or replace `DUFFEL_ACCESS_TOKEN_TEST`, run `php artisan config:clear` from the Konekta application directory. If the deployment normally caches Laravel configuration, rebuild it with `php artisan config:cache`. Use **Test connection** in Flight Settings, then run a public search. HTTP 401 indicates Duffel rejected the configured token. For HTTP 403, verify the token's permissions in Duffel. The flight settings display these diagnostics to authorised administrators.

## What the flow does

- Searches Duffel offers and caches identical searches for five minutes.
- Re-fetches an offer before booking and asks the customer to review an updated amount if it changed.
- Creates a hold order when Duffel does not require instant payment, otherwise an instant order after ProxyPay sandbox callback.
- Stores encrypted passenger payloads, booking linkage, test order IDs, price and webhook event IDs in `bc_duffel_flight_orders`.
- Confirms a ticket in the booking history and emails the itinerary in the customer's locale. Email templates are signed “Equipa Mbanji”.
- Airline cancellations and schedule changes are surfaced to the customer/admin. Cancellation refund to the original Multicaixa payment remains a manual ProxyPay task after Duffel confirms its refund quote.

## Validation and test plan

Run `php artisan test --filter=DuffelClientTest` after dependencies are installed. Then, with a test token and ProxyPay sandbox configured, manually check:

1. Search LAD–LIS return, two adults and one child; verify Kz conversion/margins and filters.
2. Complete a hold booking and simulate a ProxyPay sandbox payment callback; verify the Duffel order issues and appears under Admin > Reservations and the customer's history.
3. Submit a stale offer and verify the customer sees the current quote before resubmitting.
4. Send a signed Duffel test webhook for an airline change and verify the event and notifications.
5. Quote then confirm a cancellation; verify the refund amount before confirmation and that the resulting ProxyPay refund is handled manually.

The local implementation cannot claim a successful API or payment test until run with the server's test credentials. Do not use real ProxyPay references during this phase.

## Rollback

Restore the previous code version, then import `database/migrations/2026_10_21_000001_create_duffel_flight_orders_rollback.sql` only if you also intend to remove the Duffel order/event records. Keep the tables if any test bookings must remain auditable. Remove the three `DUFFEL_*` test variables from `.env` after disabling the integration. The migration does not alter the existing Flight or Booking tables.

## Live launch boundary

Live is not implemented or enabled in this phase. A separate approved deployment must review live Duffel credentials, live ProxyPay references, production payment/expiry behavior, balance monitoring, cancellation/refund operations, and update the mode guard. Do not change `.env` to `DUFFEL_MODE=live` with this build: it intentionally refuses to call Duffel in live mode.
