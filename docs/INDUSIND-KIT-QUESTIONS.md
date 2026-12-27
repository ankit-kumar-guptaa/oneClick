# Questions for IndusInd before integration can go live

Contacts: Nikita Patil (+91 7208574766) · Rajitha Nair (+91 9136914873, leads integration)
Scope of this list: **PA 360 Shield, product code 2957** — our first product.
Everything below is a real gap in the supplied kit, not a formality.

---

## A. Blocking — nothing can be tested without these

1. **UAT credentials.** `SourceSystemID`, `AuthToken`, `UserID`, and the Azure APIM
   `subscription-key`. Please also confirm `Branch_Code` — the sample logs use `9202`;
   is that ours or the sample's?
2. **IP whitelisting.** Does APIM restrict by source IP? If yes, we will send our UAT and
   production egress IPs.
3. **UAT test data that actually passes.** A PAN, pincode, DOB, occupation and sum-insured
   combination known to return a premium, so we can tell "our mapping is wrong" apart from
   "this data is rejected".
4. **BillDesk UAT payment credentials** — test card or UPI handle for the sandbox gateway.

## B. Payment — this is where money gets lost

5. **Is there a server-to-server payment callback, or only the browser redirect?**
   The kit documents only a redirect to our `Responseurl` carrying
   `Output=1|policyNo|txnNo|0|Billdesk|proposalNo|Success|`.
   That is an unsigned query string in the customer's own browser, so we cannot treat it as
   proof of payment. If a webhook exists, please share its URL, payload and signing method.
6. **If there is no webhook, confirm the verification path.** We intend to call
   `ProposalStatusForEndorsement` server-to-server after the redirect and act only on that.
   Please confirm that is correct, and **how soon after a successful payment the status
   reflects it** — immediately, or after a delay?
7. **Which field confirms payment?** In the status response, is it `ProposalStatus`,
   `PolicyStageStatus`, or the presence of `PolicyNumber`? Please give the **full list of
   possible values** for each, including the failure and pending values.
8. **The payment URL carries `CKYC`, `PanNo`, `IsDocumentUpload` and `IsForm60`, none of
   which are documented.** When is each mandatory? Where does the `CKYC` value come from —
   is it returned by proposal creation, or must we run eKYC first?
9. **What happens if the customer abandons on the BillDesk page?** Does the proposal expire
   on its own, and after how long? Can we re-present payment for the same `ProposalNo`?
10. **Refunds.** If a payment succeeds but the policy is not issued, what is the process and
    the expected timeline?

## C. API behaviour we have to design around

11. **Is `PremiumCalulationForHealth` side-effect-free?** Our UI re-prices every time the
    customer toggles an add-on, which could mean 10–20 calls per customer. Each response
    carries a `QuoteNo`, which suggests something is being created server-side.
    Is that a problem? Is there a quick-quote mode we should use instead
    (`IsQuickquote: true`) while the customer is still exploring?
12. **Rate limits and concurrency** on the APIM subscription — per second, per day.
13. **Expected latency and your SLA** for premium and proposal creation, so we set timeouts
    correctly rather than guessing.
14. **Quote validity.** How long does a returned premium / `QuoteNo` stay honourable?
    We want to show the customer a price-valid-until time and mean it.
15. **Idempotency on proposal creation.** If our request times out and we retry, do we get
    two proposals? Is there a client-reference field we can send so you de-duplicate?
16. **The Coverage Service (Step 01) has no URL in the kit.** The spec lists it as step one,
    but only Premium, Proposal and Download URLs are given. Is coverage required for 2957,
    and if so, what is its endpoint?

## D. Referral and underwriting

17. **The sample proposal came back referred:**
    `"ReferalMessages": "Proposal is reffered to approver as Sum Insured is >=1 crores"`.
    What is the partner-side flow for a referred proposal? Can the customer still pay, or
    must they wait for approval? How are we notified of the outcome?
18. **Full error catalogue.** The complete list of `UserFriendlyErrorCode` /
    `UserFriendlyErrorMessage` values, so we can show the customer something useful instead
    of the raw insurer text.
19. **Which errors are retryable** versus terminal?

## E. Data and documents

20. **GST.** The sample returns a single `IGST` line. Which input field decides
    IGST versus CGST+SGST — `ClientDetails.StateID`, the communication address state, or
    the branch? We must get this right or every invoice is wrong.
21. **Policy schedule link lifetime.** How long does the `DownloadLink` from
    `DownloadScheduleLink` stay valid? Can we re-request it for an old policy at any time?
22. **Catalogue masters.** Is `PA Flexi Catalouge.xlsx` the authoritative master list for
    occupation, relationship, nationality, marital status, area and add-on codes, and how
    will you notify us when any of those IDs change?
23. **eKYC (`EKYCKit_Approach1`).** Is eKYC mandatory for PA 2957, or only above a premium
    or sum-insured threshold?
24. **PUC** — noted and confirmed: you do not require PUC tags, so we will not capture them.

## F. Process

25. **Certification / go-live checklist.** What must we demonstrate in UAT before production
    credentials are issued?
26. **Production endpoints** — are they the same `api.brobotinsurance.com` host with a
    different subscription key, or a different base URL?
27. **Support path once live** — who do we contact for a stuck proposal or a payment
    mismatch, and what is the response time?
28. **Renewal, endorsement and cancellation APIs** — are these available for 2957, and can we
    get those kits now so we plan for them rather than retrofitting?

---

## Our side — what we can tell them

- Timeline request: we can complete UAT integration for PA 2957 within **2–3 weeks of
  receiving credentials**, assuming section A and B are answered.
- We will want a **kit discussion call** covering sections B and D specifically, since
  those two decide the money-safety design and cannot be resolved from the documents.
