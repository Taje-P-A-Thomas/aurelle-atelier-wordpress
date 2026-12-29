# PayPal test checkout (sandbox)

A small WordPress plugin that adds **PayPal sandbox test payments** to Taje Thomas's concept sites. No real money moves: the plugin only ever talks to PayPal's sandbox (`api-m.sandbox.paypal.com`), and every payment box says "Test only: PayPal sandbox, no real money."

Built by Taje Thomas. GPL-2.0-or-later. PHP 7.4 to 8.4, WordPress 6.4 and later (tested on 7.1).


**This copy** is the one for Aurelle Atelier (WooCommerce). It holds only the parts that site uses; the other sites' parts are in their own repos, and the plugin loads whichever adapters are present.

## What it does

- **Nothing shows until both keys are saved** under **Settings > PayPal test checkout** (sandbox Client ID and secret). The secret is a password field and is never shown again once saved.
- **Check connection** on the same screen asks PayPal's sandbox for an access token, so you can see straight away whether the host lets the site call PayPal.
- **WooCommerce:** a payment method, "PayPal (test sandbox)", for the classic checkout and the Checkout block. The order is placed as pending, the next page (order-pay) shows the PayPal test buttons for the order total, and a captured payment completes the order with PayPal's order id as the transaction id and an order note "PayPal sandbox test payment, no real money".
- **The sites' own booking and order pages** (each loads only on the site whose code is there):
  - Island Pulse: "Pay now with PayPal (test)" after a General or VIP ticket request (group bundles and VIP tables stay quote-first).
  - Driftwood Cove: the 30% deposit after a stay enquiry; a paid deposit holds the dates.
  - Willowmere Gardens: a 25% hire deposit after a booking enquiry.
  - Ironridge: a 25% booking deposit after a haulage booking.
  - Solenne's Kitchen: "Or pay now with PayPal (test)" on the "Order placed!" card.
  - Donations: "Give with PayPal (test)" with set amounts (J$1,000 to J$10,000) on any page whose address starts with "donate", or anywhere with `[paypal_sandbox_donate]`.
  - Events (The Events Calendar): "Book a place with PayPal (test)" under the price of each upcoming paid event; free events that welcome donations show the donation box.
  - Car rentals (VikRentCar, Ironridge): "Pay for this rental with PayPal (test)" on the rental order page for the order total; a paid rental gets the amount paid and an admin note in VikRentCar.
- **Amounts are always worked out on the server** from the site's own records (order, booking or request); the browser only says what is being paid for. J$ prices are charged in US$ at a fixed demo rate, US$1 = J$155 (filter `paypal_sandbox_checkout_jmd_per_usd`), and both amounts are shown.
- **Checks at capture:** PayPal must say COMPLETED, in US$, for exactly the amount and reference the site created; each PayPal order id is used once; if PayPal can't be reached the visitor is told "PayPal couldn't be reached from this host" and nothing is marked paid.

## Install

1. Zip this folder (or use `paypal-sandbox-checkout.zip`), then **Plugins > Add New Plugin > Upload Plugin**, choose the zip, **Install Now**, **Activate**.
2. In the PayPal developer site (developer.paypal.com), open **Apps & Credentials**, choose **Sandbox**, and open (or create) an app. Copy its Client ID and secret.
3. **Settings > PayPal test checkout**: paste both, **Save keys**, then **Check connection**.
4. WooCommerce sites only: **WooCommerce > Settings > Payments**, turn on **PayPal (test sandbox)**.
5. Pay with a **sandbox buyer (personal) account** from **Testing Tools > Sandbox Accounts** on developer.paypal.com.

## For developers

- REST routes under `/wp-json/paypal-sandbox/v1`: `POST orders {kind, ref, token}` and `POST capture {id}`.
- `paypal_sandbox_checkout_amount` (filter): adapters return `array( 'amount' => …, 'currency' => 'USD'|'JMD', 'description' => … )` or a `WP_Error` for their `kind`.
- `paypal_sandbox_checkout_paid` (action): `( $kind, $ref, $usd, $paypal_order_id, $record )` after a checked capture.
- A box on the page: `PayPal_Sandbox_Checkout_Buttons::box( $kind, $ref, $title )`, or any element with `data-paypal-sandbox-kind`, `-ref` and `-token`.
- Tests in this repo: `tests/paypal-sandbox-checkout-test.php` (money, the J$ to US$ demo rate and the capture check), `tests/paypal-sandbox-checkout-flow-test.php` (starting and capturing a payment against a fake PayPal: server amounts, tokens, one use per order, refusals, rate limits) and `tests/paypal-sandbox-checkout-load-test.php` (this copy loads with its own adapters). Run `php tests/run.php`.
