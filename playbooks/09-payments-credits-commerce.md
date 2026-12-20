# 09 · Payments, credits and commerce

> From adding PayPal/card checkout to a custom store add-on, a crypto payment
> provider, discount codes, and a site-credit wallet with an append-only
> ledger.

## Work with XenForo's payment system, not around it

XenForo already has the pieces: **payment providers** (`XF\Payment\…`),
**payment profiles** (a provider plus its credentials, stored in the
database), **purchasables** (`XF\Purchasable\…`: what is being bought) and
**purchase requests** (one checkout attempt).

Every provider callback goes through the same pipeline in
`payment_callback.php`:

```
validateCallback → validateTransaction
→ validatePurchaseRequest → validatePurchasableHandler
→ validatePaymentProfile → validatePurchaser
→ validatePurchasableData → validateCost
→ setProviderMetadata → getPaymentResult → completeTransaction → log
```

Build a custom provider by extending `XF\Payment\AbstractProvider` (or the
bundled PayPal REST provider) and a custom product as a purchasable. Then
user upgrades, logs and refunds all behave like core.

## Credentials live in payment profiles

- Client IDs, secrets and webhook IDs go **only** in the Admin CP payment
  profile. They're never in code, `_data`, the zip or the README.
- **Never ask for secrets in chat or tickets.** The add-on doesn't need them to
  be built. The admin pastes them into the profile after installing.
- **Webhook URLs contain the domain.** If the forum moves domain, update them
  in every provider dashboard, or payments complete but never deliver.

## Price changes happen at order creation

Providers check the amount paid against the **cost stored on the purchase
request**. So:

- **Apply discounts when the order is created,** and store the discount on
  the order. Every payment method and the callback validation then follow
  automatically, including a provider's retry after a declined card.
- **"Once per account" codes need a table** and a check that runs inside the
  same transaction that records the redemption. A cookie alone doesn't make
  anything once-per-account.
- **Don't print the code in the UI hint** ("enter the coupon code"), and give
  codes a hard end time in UTC.

## A wallet that can't be cheated

For site credits (or any balance), each of these rules fixed a real race
found in review:

- **One transaction per operation.** Lock the wallet row first (`SELECT … FOR
  UPDATE`, creating it with `INSERT IGNORE` if it doesn't exist), then read,
  decide, write.
- **Conditional debit:** `UPDATE … SET balance = balance - ? WHERE user_id = ?
  AND balance >= ?`, then check the affected row count. A balance must never
  go negative, whatever two tabs do at once.
- **Append-only ledger with a unique reference key** per event (`bet:123`,
  `purchase:abc`, `purchase_reversal:abc`). The unique index makes crediting a
  payment idempotent. A provider retrying its webhook can't credit twice.
- **Check-then-act inside the lock.** "You already own this item" checked
  *outside* the lock let two quick clicks charge twice.
- **Consistent lock order** (wallet first, then everything else) and deadlock
  retry **only at the outermost** transaction.
- **Refunds and disputes** become reversal entries, not deletes.

## Testing payments safely

- **Never trigger a live provider from tests.** If a dev board has a profile
  with live credentials, build a `CallbackState` by hand and call the
  provider's `completeTransaction()` / `log()` to simulate the callback.
- Use sandbox accounts for one end-to-end run, and refund that run's
  test order.
- Test the odd paths: a declined card then a retry, a webhook that arrives
  twice, a webhook that arrives before the buyer returns to the site, a
  refund after delivery, a dispute.
- Verify webhook signatures. Provider SDKs and docs spell out the signed
  fields, and a provider that refuses unsigned events is worth enabling.

## Mapping provider states

Providers have many states. Map them to a few outcomes your store
understands (pending, completed, failed, refunded) and log the raw provider
status next to yours. "Capture pending" and "capture denied" events are easy
to miss when you only handle "completed".

## Things the owner must decide

Raise these instead of guessing:

- **Selling credits used for games of chance** can fall under gambling law,
  and payment providers generally don't allow gambling payments without
  explicit approval. Flag it before switching such packs on.
- What a refund does to things already delivered (credits spent, a
  username style granted).
- Whether discounts apply to gifts and upgrades as well as products.
