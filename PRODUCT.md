# PRODUCT.md — OneClick Insurance

## What it is
An Indian online insurance aggregator. A customer buys a real policy end to end — quote,
proposal, payment, policy PDF — without anyone phoning them. Comparable surface to
PolicyBazaar; deliberately not its visual language.

## Who uses it

**1. The buyer (public, mostly logged out).**
Indian, 25–50, buying for themselves and family. On a mid-range Android phone, on 4G,
often at night. They are not insurance-literate: they do not know what "sum insured",
"tenure" or a "PA cover" is until we tell them. They have been burned by insurance
websites before, so they are scanning for reasons to distrust us. The number on the
screen and the number they are charged must be identical, or we have lost them forever.

**2. The policyholder (logged in).**
Comes back rarely — to download a policy PDF, check an expiry date, or at claim time.
Every visit is a low-patience errand. Nothing here should feel like an app to explore.

**3. OneClick staff (admin).**
Watch for stuck money: proposals created but unpaid, payments in `unknown`. They need
to see a problem, not hunt for it.

## Surfaces
| Surface | Mode | Who |
|---|---|---|
| Marketing / landing pages (existing) | Persuade | Buyer, pre-intent |
| Buy journey `/buy/*` (new) | Operate | Buyer, mid-intent, high stakes |
| Customer dashboard `/account/*` (new) | Operate | Policyholder |
| Admin panel (existing) | Operate | Staff |

The buy journey is **Operate, not Persuade**. The customer has already decided to buy by
the time they reach it. Persuasion here reads as a sales trick and costs trust. The job is
clarity, momentum and visible safety.

## Product truth
- First insurer: IndusInd General (IGICL). First product: PA 360 Shield (2957).
- More insurers are coming, but the UI never becomes a comparison grid of one.
- Payment is a redirect to BillDesk. We lose control of the customer for 30–90 seconds
  and must handle them coming back wrong, late, or not at all.
- The insurer's API takes 10–20 seconds to price. Waiting is a designed state here, not an
  edge case.
- Regulated: IRDAI. Premium, cover and exclusions must be stated accurately and
  verifiably. No invented numbers, no invented claims, ever.

## Constraints
- PHP 8.2, server-rendered, vanilla CSS/JS. No build step, no SPA.
- Shared hosting (Hostinger). No Redis, no workers beyond cron.
- Must coexist with the existing marketing site on the same domain.
- Hindi/Devanagari likely later — the type stack must already support it.

## What success looks like
A first-time visitor completes a purchase on a phone, at night, on bad network,
without calling anyone — and never once wonders whether they have been charged correctly.
