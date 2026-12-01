# Checkout, cancellations and refunds

The Agent cart now links to `GET /agent/checkout`. Opening checkout does not reserve stock or create an order. Place Order validates recipient details, calculates prices and delivery charges on the server, creates the order and items atomically, clears the cart and redirects to My Orders. The existing quick-order entry point also continues through checkout.

Checkout uses a session-issued UUID, a unique database key and a user-row transaction lock. Repeating a successful submission returns the original order without consuming a newly filled cart. Stock is rechecked at placement. Product names, recipient details and delivery charges are saved with the order.

## Delivery fees

Couriers are configured in `config/checkout.php`. J&T Express and Ninja Van default to RM 0, preserving the previous order totals. Set these environment values to the business's actual MYR rates:

```dotenv
CHECKOUT_JT_FEE=0
CHECKOUT_NINJA_FEE=0
```

If configuration is cached, run `php artisan config:clear` after changing rates. These are configured flat delivery charges, not live courier quotations or booking integrations.

## Cancellation and refund review

- Agents open **My Orders → Delivery & cancellation**, optionally enter a reason and confirm **Cancel Order**. Orders can only be cancelled before shipping/completion, including checking past tracking history. Repeated cancellation restores stock only once.
- Staff/Admin see the reason in Order Tracking. Existing order assignment restrictions also apply to refund review.
- Unpaid orders require no refund. Each confirmed payment on a cancelled order gets one refund request, including partial payments. Pending payment proofs remain reviewable; confirmation after cancellation automatically creates a refund request.
- Refunds move from **Pending → Approved → Refunded**, or **Pending → Rejected**. Rejection requires a reason. Staff/Admin return the funds outside AIS, then use **Mark Refunded** with a transaction or cash voucher reference. AIS does not execute a bank transfer.
- Agents see refund amount, original payment method, request date, status and history in My Orders. Payments & PayLater links to cancelled orders for refund review.
- Payment records stay confirmed as historical receipts of funds; `refunded_amount` records money returned. Original receipts are retained. Refund events record each transition, actor, timestamp and note/reference. Sales subtract processed refunds; cancelled payments cannot offset another order's outstanding balance.

## Verification

All 51 PHPUnit tests passed (466 assertions), including checkout validation, server-calculated charges, duplicate submissions, stock rollback/restoration, role and assignment boundaries, shipping restrictions, partial payments, post-cancellation proof review and refund audit preservation.

The additive migration is `2026_09_21_150000_add_checkout_and_refunds.php`. A SQLite backup was saved under `storage/app/private/backups/` before applying it locally. No reference image was attached; the checkout reuses the existing theme and responsive Bootstrap grid. Browser visual/interaction inspection was unavailable because no browser was connected.
