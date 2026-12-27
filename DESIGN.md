# DESIGN.md — OneClick Insurance

**World:** Ink & Paper · **Locked:** 2026-12-27
**Applies to:** `/buy/*`, `/account/*`. Marketing pages migrate later.
**Mode:** Operate. The customer has already decided to buy. Clarity and visible safety
outrank expression.

---

## 1. The idea in one line

A premium financial document, not a startup landing page. Ink on warm paper, hairline rules,
numbers that line up in columns. Premium comes from restraint and precision — never from
gradients, glass, glow, or a hero illustration.

**Anti-reference:** the category's sky-blue + yellow, rounded cards floating on a tinted
gradient, a smiling family stock photo, and a premium number that only appears at the end.
If a screen starts resembling that, it is wrong.

## 2. Composition — the running statement

**Locked:** every step of the buy journey carries a live statement of what the customer is
buying and what it costs. Each answer becomes a line in it. The total is never hidden and
never revealed as a surprise.

```
Desktop ≥1024px                       Mobile <768px
┌──────────┬──────────────┐           ┌────────────────┐
│ form     │ STATEMENT    │           │ form           │
│ (7 col)  │ (5 col,      │           │ (full width)   │
│          │  sticky)     │           │                │
│          │              │           ├────────────────┤
│          │              │           │ ₹3,98,162  ▲   │ ← sticky,
└──────────┴──────────────┘           └────────────────┘   expands
```

Rules for the statement:
- It itemises. Base premium, each add-on, each discount, GST, total — on separate lines.
  A single blended number is the thing we are specifically not doing.
- Lines appear as they become true. Nothing is pre-filled with zeros or placeholders.
- A line that changes animates its **value only** (160ms), never its position.
- On mobile it is a collapsed bar showing the total; tapping expands the full itemisation.
  The bar is always visible — it must never be the thing the customer has to scroll to find.
- Amounts the insurer has not yet priced show `—`, never `₹0`.

## 3. Tokens

Every contrast pair below was computed, not estimated. Text pairs meet 4.5:1,
interactive borders meet 3:1.

```css
:root {
  /* Surface */
  --paper:         #FAF8F5;   /* page */
  --card:          #FFFFFF;   /* raised sheet */
  --sunken:        #F2EFE9;   /* statement ground, table stripe */

  /* Ink */
  --ink:           #0C1116;   /* primary text      17.9:1 on paper */
  --ink-muted:     #5A6168;   /* secondary text     5.9:1 on paper */
  --ink-subtle:    #686F76;   /* tertiary, labels   4.8:1 on paper */

  /* Accent — deep teal. Trust + money, and unowned in Indian insurance. */
  --accent:        #0F5C56;   /*                    7.4:1 on paper */
  --accent-hover:  #0A4641;
  --accent-wash:   #ECF3F2;   /* selected row background */
  --on-accent:     #FFFFFF;   /*                    7.8:1 on accent */

  /* Status — restrained. A financial document does not shout. */
  --positive:      #1C6B3C;   /*                    6.2:1 on paper */
  --negative:      #A3231D;   /*                    7.0:1 on paper */
  --on-negative:   #FFFFFF;   /*                    7.5:1 on negative */
  --warning:       #8A5A00;

  /* Lines */
  --rule:          #E3DED6;   /* decorative hairline between rows */
  --rule-strong:   #0C1116;   /* the total rule, 2px */
  --border-input:  #8E887E;   /* control boundary   3.3:1 on paper */
  --focus:         #0F5C56;

  /* Type */
  --font-sans: 'IBM Plex Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
  --font-mono: 'IBM Plex Mono', ui-monospace, monospace;

  --text-xs:   0.75rem;   /* 12 — legal, footnote */
  --text-sm:   0.875rem;  /* 14 — labels, table body */
  --text-base: 1rem;      /* 16 — body. Never smaller for input text. */
  --text-lg:   1.125rem;  /* 18 — lead */
  --text-xl:   1.375rem;  /* 22 — section heading */
  --text-2xl:  1.75rem;   /* 28 — page heading */
  --text-3xl:  2.25rem;   /* 36 — the total */

  /* Space — 4px base */
  --s-1: 0.25rem; --s-2: 0.5rem;  --s-3: 0.75rem; --s-4: 1rem;
  --s-5: 1.5rem;  --s-6: 2rem;    --s-8: 3rem;    --s-10: 4rem;

  /* Form — flat. Roundness reads as consumer app, not document. */
  --radius:     4px;
  --radius-lg:  6px;   /* cards only */
  --shadow-sticky: 0 -1px 0 var(--rule), 0 -8px 24px rgb(12 17 22 / 0.06);

  --ease: cubic-bezier(0.2, 0, 0, 1);
  --dur:  180ms;
}
```

### Dark mode
Not in v1. The journey is a daytime financial errand and a half-built dark mode is worse
than none. Tokens are already indirected, so adding it later is a token swap, not a rewrite.

## 4. Type rules

- **IBM Plex Sans.** A real financial typeface, open-licensed, and it ships Devanagari —
  so Hindi later needs no new font decision. Weights 400/500/600 only. No 300: it goes
  thin and cheap on Android.
- **All money and all policy numbers get `font-variant-numeric: tabular-nums`.** Non-aligning
  digits in a premium breakdown is the single clearest tell of an amateur financial UI.
- Policy numbers, proposal numbers and transaction ids use `--font-mono` — they are
  identifiers to be read character by character and compared, not prose.
- Indian digit grouping throughout: `₹3,98,162` (lakh/crore), never `₹398,162`.
- Body copy `max-inline-size: 68ch`. Labels sentence case, never ALL CAPS except the
  statement's own column header.
- Line height: 1.5 body, 1.25 headings, 1.4 table rows.

## 5. Components

| Component | The rule that matters |
|---|---|
| Statement | Itemised rows, `--rule` hairline between, `--rule-strong` 2px above the total. Total at `--text-3xl`, tabular. |
| Field | Label above, always visible, `for`/`id` bound. Never placeholder-as-label. Help text below label, error below field. Min 16px input text (stops iOS zoom). |
| Error | Lives in a slot that is always present in the layout, so validation never shifts the page. Icon + text, `--negative`. Names the fix, not the failure. |
| Step indicator | `Step 2 of 4` as text, plus dots. The text is what a screen reader gets. Completed steps are links back; future steps are not. |
| Button | Primary: `--accent` fill, `--on-accent`. One per screen. Secondary: ink text, `--border-input` hairline. Min 44×44 touch. Disabled state never hides *why*. |
| Plan / cover card | Hairline border; selected gets `--accent-wash` + 2px `--accent` left edge, **not** a shadow lift. Radio semantics underneath. |
| Waiting state | See §6 — the insurer takes 10–20s and this is a designed screen, not a spinner. |
| Policy card (dashboard) | Policy no in mono, insured name in ink, expiry with days-remaining, one primary action: Download. |

## 6. The wait is a designed state

The premium call takes 10–20 seconds. A spinner for 20 seconds reads as broken and is the
most likely place the customer leaves.

- Show what is happening in words, advancing: `Sending your details to IndusInd` →
  `Calculating your premium` → `Almost there`. Each line is real, tied to an actual stage.
- Keep the statement on screen while waiting, with the premium rows showing `—`.
  The customer keeps seeing what they are buying.
- The submit button becomes a labelled busy state in place — it does not disappear, and
  the layout does not move.
- Past 25s, offer `Email me the quote instead` rather than continuing to spin.
- On failure: say the insurer did not respond, keep every entered value, and offer Retry.
  Never make them re-enter a form because an upstream call timed out.
- `aria-live="polite"` on the status line. `aria-busy` on the region.

## 7. Motion

Motion confirms, it never performs.

- Transitions 180ms, `--ease`. Nothing over 240ms.
- Allowed: value counting on a changed amount, a row fading in as it becomes true, focus
  ring, button busy state, statement expanding on mobile.
- Not allowed: page transitions, parallax, scroll-triggered reveals, staggered card
  entrances, anything decorative on a payment screen.
- `@media (prefers-reduced-motion: reduce)` — all of the above become instant state changes.
  Not merely faster: instant.

## 8. Non-negotiable floor

Shipping without any of these is shipping broken.

- [ ] Every input has a real `<label>`. No placeholder-only fields.
- [ ] Visible focus ring, 2px `--focus` + 2px offset, on every interactive element.
- [ ] Full keyboard path through the entire purchase. Tested with the mouse unplugged.
- [ ] Touch targets ≥ 44×44.
- [ ] Renders correctly at 375 / 768 / 1024 / 1440.
- [ ] Zero layout shift from validation, badges, or async content.
- [ ] `prefers-reduced-motion` respected.
- [ ] No emoji used as an icon. Inline SVG only (Lucide/Heroicons geometry).
- [ ] Works with JavaScript off through to a submitted quote — enhancement, not dependency.
- [ ] Every amount shown to the customer comes from the server, never computed in JS.

## 9. Trust, honestly

Trust is earned with facts, not badges.

- Show the insurer's name and the IRDAI product code on the plan screen. We are an
  aggregator; hiding who underwrites the policy is the opposite of trustworthy.
- Show the premium breakdown before payment, not after.
- State the price-validity window where it is true, and honour it.
- **No fabricated proof.** No invented customer counts, no fake ratings, no "10,000+ families
  protected" unless someone can produce the number. A real IRDAI registration number beats
  every invented statistic, and a fake one is a regulatory problem, not a design choice.
