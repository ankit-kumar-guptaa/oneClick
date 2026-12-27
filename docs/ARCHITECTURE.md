# OneClick Insurance — Platform Architecture

**Status:** Decided, not yet built · **Date:** 2026-12-27 · **First insurer:** IndusInd General (IGICL)
**First product:** PA 360 Shield — product code `2957`

---

## 1. What we are building, and what we are deliberately not

OneClick is a web aggregator. A customer should be able to get a quote, fill a proposal,
pay, and receive a policy PDF — without a human touching it.

Today we have **one** insurer and **one** API shape. That single fact drives every decision below.

### Building now
- One customer buy-journey, end to end, for PA 360 Shield (2957).
- One insurer gateway **interface**, with exactly one implementation (IndusInd).
- A customer dashboard that lists policies and re-downloads the schedule PDF.
- Full audit log of every insurer API call.
- Payment reconciliation, because payment is a redirect we do not control.

### Explicitly NOT building (and why)
| Not building | Why not |
|---|---|
| Config-driven mapping engine / "any insurer" DSL | We have one API. Designing a generic mapper against imagined future APIs produces a wrong abstraction we then have to unpick. The interface is the seam; that is enough. |
| Insurer plugin registry, auto-discovery | Two insurers can be a `match` statement. Build the registry at insurer #4, not #1. |
| Framework rewrite (Laravel/Symfony) | Site runs on plain PHP 8.2 on shared Hostinger and works. A rewrite buys nothing for one product and costs weeks. We add a small PSR-4 namespace and keep going. |
| Redis / queues / microservices / K8s | Expected load is hundreds of quotes a day. MySQL + PHP handles that with room to spare. Our bottleneck is the insurer's API latency, not ours. |
| Separate SPA frontend (React/Vue) | Server-rendered PHP with progressive enhancement is faster to ship, faster to load on Indian 4G, and better for SEO on the pages that feed the funnel. |
| Microservice per product | Products differ by **field mapping**, not by behaviour. Same pipeline, different map. |
| Deleting the existing marketing site | 20+ indexed landing pages and a live lead funnel earn money today. The new journey lives at new routes and does not collide. |

> **Rule for this repo:** a new abstraction needs two real implementations before it exists.
> Until then, write the concrete thing.

---

## 2. The one insight the whole design rests on

IndusInd's API (iRPAS / SmartZone) uses **the same JSON envelope for request and response**,
for every step. Verified against the kit's own logs:

```
Premium Calculation IP  →  ClientDetails, InsuredDetailsList, lstChildDetails, Policy,
                           RiskDetails, PolicyDiscount, UserID, SourceSystemID, AuthToken
Premium Calculation OP  →  all of the above + Premium, CoverDetails, LstDiscount,
                           lstPlanWisePremium, ErrorMessages, TraceID
Proposal Creation IP    →  the premium OP, echoed back, plus NomineeDetails
Proposal Creation OP    →  same again, now with Policy.ProposalNo + Policy.QuoteNo
```

**Therefore:** we do not build 200 DTO classes per product. We keep **one canonical envelope
per quote**, stored as JSON, and enrich it step by step:

```
build envelope  →  premium call  →  store OP as the new envelope
                →  add nominee   →  proposal call  →  store OP as the new envelope
                →  read ProposalNo + FinalPremium from it  →  payment
```

This is the single biggest saving in the project. It removes roughly 2,000 lines of
hand-written mapping code and — more importantly — it means an insurer field we do not yet
understand is carried through untouched instead of being silently dropped.

We only read and write **specific paths** we care about. Everything else rides along.

---

## 3. Layers

Four layers, one direction of dependency. Nothing below knows about anything above.

```
┌──────────────────────────────────────────────────────────────────┐
│  1. SURFACE          buy/*.php, account/*.php, admin/*.php       │
│                      thin: read request → call service → render  │
│                      no SQL, no HTTP, no business rules          │
├──────────────────────────────────────────────────────────────────┤
│  2. SERVICE          QuoteService, ProposalService,              │
│                      PaymentService, PolicyService               │
│                      owns the business rules, the DB writes,     │
│                      and the state machine                       │
├──────────────────────────────────────────────────────────────────┤
│  3. INSURER GATEWAY  InsurerGateway (interface)                  │
│                      IndusInd\Gateway (the one implementation)   │
│                      speaks the insurer's dialect, nothing else  │
├──────────────────────────────────────────────────────────────────┤
│  4. SUPPORT          Env, Db, ApiLogger, Idempotency, Crypto,    │
│                      Validator, Money, Masker                    │
└──────────────────────────────────────────────────────────────────┘
```

### Why the boundary sits between 2 and 3
Layer 3 knows words like `SourceSystemID`, `RiskDetails`, `PlanID`, `2957`.
Layer 2 knows words like quote, premium, proposal, policy.
When insurer #2 arrives, only layer 3 gets a sibling. If an insurer term ever leaks into
layer 2, the boundary has been broken — that is the review check.

### Directory layout

```
oneClick/
├── index.php, car-insurance.php, …        ← existing marketing site, UNTOUCHED
├── admin/                                 ← existing admin panel, UNTOUCHED
├── includes/                              ← existing shared includes, kept
│
├── buy/                                   ← NEW: the customer buy-journey
│   ├── pa/start.php  plan.php  proposal.php  review.php
│   ├── pa/return.php                      ← payment gateway lands here
│   └── pa/policy.php
├── account/                               ← NEW: logged-in customer dashboard
│   ├── index.php  policies.php  policy.php  download.php
│
├── app/                                   ← NEW: all PHP classes (PSR-4: OneClick\)
│   ├── Insurer/
│   │   ├── InsurerGateway.php             ← the interface
│   │   ├── Envelope.php                   ← JSON path get/set helper
│   │   ├── GatewayException.php
│   │   └── IndusInd/
│   │       ├── Gateway.php                ← implements InsurerGateway
│   │       ├── HttpClient.php             ← curl, auth, timeouts, retry, logging
│   │       ├── Masters.php                ← catalogue IDs from the kit
│   │       └── Product/PaFlexi2957.php    ← envelope build + parse for 2957
│   ├── Service/
│   │   ├── QuoteService.php  ProposalService.php
│   │   ├── PaymentService.php  PolicyService.php
│   ├── Support/
│   │   ├── Env.php  Db.php  ApiLogger.php  Idempotency.php
│   │   ├── Crypto.php  Masker.php  Validator.php  Money.php  RateLimiter.php
│   └── Http/Csrf.php
│
├── db/migrations/                         ← NEW: plain .sql files, numbered
├── storage/                               ← NEW: NOT web-accessible
│   ├── logs/   mock/                      ← kit sample payloads for offline dev
├── docs/
├── .env                                   ← NEVER committed
└── .env.example                           ← committed
```

`storage/` and `app/` are denied in `.htaccess`. On a real deploy they belong outside the
web root; on shared Hostinger a deny rule is the realistic version.

---

## 4. The insurer gateway interface

Five methods. That is the whole seam.

```php
namespace OneClick\Insurer;

interface InsurerGateway
{
    /** Eligible covers/addons for the given inputs. Safe to retry. */
    public function coverage(string $productCode, array $input): Envelope;

    /** Premium for a filled envelope. Safe to retry. Must NOT create anything. */
    public function premium(string $productCode, Envelope $envelope): Envelope;

    /** Creates a proposal. NOT safe to retry blindly — needs an idempotency key. */
    public function createProposal(string $productCode, Envelope $envelope, string $idempotencyKey): Envelope;

    /** The URL to send the customer to for payment. */
    public function paymentUrl(string $proposalNo, string $amount, string $returnUrl, array $extra = []): string;

    /** Authoritative server-side status of a proposal. The source of truth for payment. */
    public function proposalStatus(string $proposalNo): ProposalStatus;

    /** A short-lived link to the policy schedule PDF. */
    public function scheduleLink(string $policyNo): string;
}
```

Notes that matter:
- `premium()` is declared side-effect-free, so the service layer may retry it on timeout.
  `createProposal()` is not, so it never auto-retries — see §7.
- `proposalStatus()` exists *because* the payment return is untrustworthy (§6).
- `Envelope` is a thin wrapper over the decoded JSON array with `get('Policy.ProposalNo')`
  and `set(...)` on dotted paths. It is not a model. It does not validate. It carries.

### IndusInd endpoints (UAT, from the kit)

| Step | Method | URL |
|---|---|---|
| 2 | Premium | `https://api.brobotinsurance.com/smartzone-health1/api/Services/PremiumCalulationForHealth` |
| 3 | Proposal | `https://api.brobotinsurance.com/smartzone-health1/api/Services/ProposalCreationForHealth` |
| 4 | Payment | `https://api.brobotinsurance.com/common/PaymentIntegration/PaymentIntegration` |
| 5 | Status | `https://api.brobotinsurance.com/common/API/Service/ProposalStatusForEndorsement` |
| 6 | Schedule PDF | `https://api.brobotinsurance.com/common/api/service/DownloadScheduleLink` |

> `PremiumCalulation` is spelled that way by IndusInd. Do not "fix" it.
> Quote and premium are the same service for this product; there is no separate quote call.

Auth on every call: `SourceSystemID`, `AuthToken`, `UserID` inside the body, plus an Azure APIM
`subscription-key`. All six come from `.env`, never from code, never from the database.

---

## 5. The journey, step by step

```
  ┌─ 1 START ────────────────────────────────────────────────────────┐
  │ Who's covered, DOB(s), sum insured, tenure, pincode              │
  │ → create `quotes` row (status: draft), build envelope            │
  └──────────────────────────────┬───────────────────────────────────┘
                                 ▼
  ┌─ 2 PLAN ─────────────────────────────────────────────────────────┐
  │ POST premium → store OP as envelope, premium_final               │
  │ Show plan + addons. Each addon toggle re-calls premium.          │
  │ status: quoted                                                   │
  └──────────────────────────────┬───────────────────────────────────┘
                                 ▼
  ┌─ 3 PROPOSAL ─────────────────────────────────────────────────────┐
  │ Proposer KYC, address, nominee. Validate server-side.            │
  │ status: proposal_pending                                         │
  └──────────────────────────────┬───────────────────────────────────┘
                                 ▼
  ┌─ 4 REVIEW & PAY ─────────────────────────────────────────────────┐
  │ Re-call premium → if it changed, STOP and show the new number.   │
  │ Customer confirms → createProposal(idempotency_key)              │
  │ → ProposalNo + FinalPremium. status: proposal_created            │
  │ → `payments` row (status: initiated) → redirect to BillDesk      │
  └──────────────────────────────┬───────────────────────────────────┘
                                 ▼
  ┌─ 5 RETURN ───────────────────────────────────────────────────────┐
  │ Gateway lands on buy/pa/return.php with a pipe-delimited string. │
  │ TREAT AS A HINT ONLY. Call proposalStatus() and believe that.    │
  │ status: paid | failed | pending                                  │
  └──────────────────────────────┬───────────────────────────────────┘
                                 ▼
  ┌─ 6 POLICY ───────────────────────────────────────────────────────┐
  │ `policies` row. scheduleLink() → PDF. Email it. Show it.         │
  └──────────────────────────────────────────────────────────────────┘
```

**Why premium is re-called at step 4:** between the plan screen and the pay click the customer
may have sat for twenty minutes, and the insurer's rates or their own entered DOB may now price
differently. Charging a number we no longer believe is how aggregators end up eating the
difference. If it moved, we show it and make them confirm again.

**Where the customer may abandon and come back:** every step writes to `quotes`, so a
resumable link is almost free. Steps 1–3 are resumable. After step 4 the proposal exists at
the insurer and the only safe forward path is payment or expiry.

---

## 6. Security

### Fix before anything else
1. **`includes/database.php` had live Hostinger DB credentials in plain text, committed to
   git.** The same password was also in `includes/mailer.php` and
   `includes/process-partner.php` — and it is the mailbox password as well as the database
   password. Git history still holds it, so rotation is the only real fix.
   See [DEVELOPMENT.md](DEVELOPMENT.md) for the exact steps.
2. `includes/config.php` sets `display_errors = 1`. Off in production; log instead.
3. `routes/web.php` walks the whole directory tree and auto-routes every `.php` file it finds,
   including `test_error.php` and `debug_error.php`. Auto-routing arbitrary files is an
   enumeration surface. Replace with an explicit route map.

### The payment return is the single most dangerous surface
The gateway returns to us as a redirect carrying:

```
Output=1|920222529570003209|C514081505462|0|Billdesk|R311027381|Success|
```

That is **an unsigned query parameter in the customer's own browser**. Anyone can type it.
If we mark a policy paid on the strength of that string, we hand out free insurance.

**Rule, no exceptions:** `return.php` records the string for audit, then calls
`proposalStatus(proposalNo)` server-to-server and acts only on that answer. The
`policy_no` we store comes from the insurer's response, never from the query string.

The same rule covers amount: the amount sent to the gateway comes from the stored
`proposals.final_premium`, never from a form field or query param.

### PII
PAN, Aadhaar, DOB, address and mobile all pass through. Therefore:
- `Crypto` (AES-256-GCM, key from `.env`) encrypts PAN and Aadhaar at rest.
- `Masker` runs over **every** payload before it reaches `insurer_api_calls` or any log file.
  PAN → `AWCPT****E`, Aadhaar → `XXXX XXXX 1234`, mobile → `98XXXXXX10`, email → `s***n@…`.
  Masking is applied in `ApiLogger`, not at call sites, so a new call site cannot forget it.
- `storage/` is denied in `.htaccess`, and log files get a `.htaccess` deny of their own.

### Rest of the floor
- CSRF token on every POST. The project already has `generate_csrf_token()`; the new code uses it.
- Every DB access through prepared statements. No string-built SQL anywhere.
- Rate limit: premium calls per IP and per session, because each one costs an upstream call.
- Session: `httponly`, `secure`, `samesite=Lax`, regenerate id on login and after payment.
- Output escaping at render time with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
  Note the existing `sanitize_input()` escapes on *input*, which double-escapes and corrupts
  stored data — new code escapes on output only.
- The policy PDF link is short-lived and fetched fresh each time; never stored as a public URL.

---

## 7. Reliability

The insurer's API is slow and occasionally silent. Design for that, not for our own load.

| Concern | Decision |
|---|---|
| Timeouts | connect 10s, read 60s. Insurer premium calls routinely take 10–20s. |
| Retry — premium / coverage / status | Up to 2 retries, exponential backoff. Declared side-effect-free. |
| Retry — proposal creation | **Never automatic.** A timeout may mean the proposal was created and we lost the reply. Mark `unknown`, then resolve with `proposalStatus()`. |
| Idempotency | `proposals.idempotency_key` is UNIQUE. A double-submit returns the existing proposal instead of creating a second one. |
| Payment reconciliation | Cron every 5 min: for `payments` stuck in `initiated` for more than 10 minutes, call `proposalStatus()` and settle. This is what catches the customer whose browser died after paying. |
| Audit | Every single upstream call writes to `insurer_api_calls`: endpoint, masked request, masked response, HTTP status, duration, insurer `TraceID`. When IndusInd asks "what did you send us", this is the answer. |
| Partial failure visible to staff | An admin screen lists quotes in `proposal_created` with no `paid` payment, and payments in `unknown`. Someone must be able to see stuck money. |
| Graceful degradation | If the insurer is down, the quote form still accepts and stores the lead, and tells the customer we will call. A dead API should not cost us the lead. |

### Performance, honestly
Nothing here needs a cache tier. Two cheap things do matter:
- The catalogue masters (occupations, relationships, states, addon codes) are static — ship them
  as a PHP array in `Masters.php`, not DB lookups per request.
- The quote form is the funnel's front door. It must render in one request with inlined
  critical CSS and no blocking JS. That is a bigger real-world win than any backend tuning.

---

## 8. Data model

New tables only. Nothing existing is altered.

```sql
quotes              id, uuid, user_id NULL, product_code, insurer, status,
                    envelope JSON, premium_final DECIMAL(12,2),
                    customer_snapshot JSON, source, ip, created_at, updated_at
                    INDEX (uuid), (user_id), (status, created_at)

proposals           id, quote_id, proposal_no, quote_no, final_premium,
                    idempotency_key UNIQUE, envelope JSON, status, created_at
                    INDEX (proposal_no)

payments            id, proposal_id, amount, gateway, gateway_txn_no,
                    policy_no, status, raw_return TEXT, verified_at, created_at
                    INDEX (status, created_at), (gateway_txn_no)

policies            id, user_id NULL, proposal_id, policy_no UNIQUE, product_code,
                    insured_name, start_date, end_date, premium, created_at
                    INDEX (user_id), (policy_no)

insurer_api_calls   id, quote_id NULL, insurer, endpoint, http_status,
                    request_masked JSON, response_masked JSON, duration_ms,
                    trace_id, created_at
                    INDEX (quote_id), (created_at)
```

`envelope JSON` is deliberately schemaless. Fighting IndusInd's 200-field envelope into
normalised columns costs weeks and breaks on their next version. The columns we pull out are
only the ones we query or display.

Customer login reuses the existing `users` table. A policy bought while logged out attaches by
mobile/email on next login.

### State machines, written down
```
quote:     draft → quoted → proposal_pending → proposal_created → completed
                                             ↘ abandoned (TTL 7 days)
payment:   initiated → paid
                     → failed
                     → unknown → (reconciler) → paid | failed
```
A `payment` in `unknown` is an alarm, not a state we tolerate.

---

## 9. Configuration

Everything that differs between laptop, UAT and production is an env var. No `if (server == …)`.

```ini
APP_ENV=local|uat|production
APP_URL=
APP_DEBUG=false

DB_HOST=  DB_NAME=  DB_USER=  DB_PASS=

CRYPTO_KEY=                      # 32 bytes, base64

INDUSIND_MODE=mock|live          # mock replays kit samples from storage/mock/
INDUSIND_BASE_URL=https://api.brobotinsurance.com
INDUSIND_SOURCE_SYSTEM_ID=
INDUSIND_AUTH_TOKEN=
INDUSIND_USER_ID=
INDUSIND_SUBSCRIPTION_KEY=
INDUSIND_BRANCH_CODE=9202
```

`INDUSIND_MODE=mock` is why we can build the entire journey today with no credentials.
The mock replays the kit's own recorded request/response pairs, so the shapes are real, not
invented. When the credentials arrive, one env value changes and nothing else does.

---

## 10. Build order

Each step ends with something that actually runs.

1. **Security fixes + `.env`** — rotate DB password, kill `display_errors`, explicit routes,
   delete dead test files. Nothing new works better, but the leak stops.
2. **Support layer + migrations + mock gateway** — `php tools/smoke.php` runs the whole PA
   journey headlessly against the mock and prints a ProposalNo. This is the self-check.
3. **Design system** — tokens, base CSS, the shared shell for `buy/` and `account/`.
4. **Journey screens 1–4** — start, plan, proposal, review. Against the mock.
5. **Payment + return + reconciler** — including a forged-return test that must be rejected.
6. **Policy + dashboard + PDF + email.**
7. **Switch `INDUSIND_MODE=live`**, fix what the real UAT disagrees with.
8. **Then, and only then,** the second product — reusing this pipeline with a new map.

---

## 11. Open items

- IndusInd UAT credentials not yet received (all five values). Blocks step 7 only.
- Payment `CKYC` / `IsDocumentUpload` / `IsForm60` parameters are in the payment URL but
  undocumented in the kit — on the question list for IndusInd.
- eKYC kit (`EKYCKit_Approach1`) not yet reviewed; out of scope for product one.
- PUC tags: IndusInd confirmed they do not require them. We store nothing.
- `storage/` outside web root is the correct answer; shared hosting may force the deny-rule
  version. Revisit if we move to a VPS.
