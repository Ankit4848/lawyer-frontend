# Image assets — drop-in guide

The site is built and fully laid out. Every image slot currently renders an elegant
gold-framed placeholder showing the exact filename it expects. **Drop a file in with
the matching name and the placeholder disappears automatically** — no code changes,
no CSS edits.

That behaviour is handled by `assets/js/main.js` (`initImageFallbacks`): if the image
loads, the placeholder is removed; if it 404s, the broken image is hidden and the
placeholder stays, so the layout never collapses.

---

## Required files

### `logo/`

| Filename | Recommended size | Used on |
|---|---|---|
| `advocate-logo.png` | 200 × 200 px, transparent PNG | Header + footer emblem (every page) |
| `favicon.png` | 64 × 64 px | Browser tab icon |
| `apple-touch-icon.png` | 180 × 180 px | iOS home-screen icon |
| `og-cover.jpg` | 1200 × 630 px | Social share preview (Open Graph / Twitter) |

If `advocate-logo.png` is missing, the header falls back to an inline gold scales-of-
justice glyph, so the brand lockup still looks intentional.

### `advocates/`

| Filename | Recommended size | Crop guidance | Used on |
|---|---|---|---|
| `hero-portrait.jpg` | 1200 × 1600 px (3:4 portrait) | Head and upper body, centred, **leave headroom at the top** | Homepage hero |
| `about-portrait.jpg` | 1200 × 1600 px (3:4 portrait) | Chambers / desk context works well here | Homepage About + `about.html` |
| `adv-jay-tamakuwala.jpg` | 900 × 1100 px | Head-and-shoulders | Homepage team + `team.html` |
| `adv-sonal-hadiya.jpg` | 900 × 1100 px | Head-and-shoulders | Homepage team + `team.html` |

All portraits use `object-fit: cover` with `object-position: center top`, so faces are
never cropped from the top. Do not pre-crop to a circle or arc — the gold curved frame
is drawn in CSS over a rectangular image.

### `legal/`

| Filename | Recommended size | Used on |
|---|---|---|
| `gavel-scales.jpg` | 1200 × 1300 px | Featured Practice section (homepage + `practice-areas.html`) |

Gavel, scales or law-book still life. A darker image suits the navy/gold palette best.

### `articles/`

Legal-awareness thumbnails. **These are the slots for your supplied banner graphics.**
Because the banners already contain their own text, the card overlays only a small
category chip and a soft bottom gradient — the artwork is not covered.

| Filename | Recommended size | Article |
|---|---|---|
| `registered-document.jpg` | 1600 × 840 px (16:8.4) | What to check after registration — **lead card, wider crop** |
| `divorce-mistakes.jpg` | 1600 × 1000 px (16:10) | Planning Divorce? These 5 Mistakes… |
| `certified-copies.jpg` | 1600 × 1000 px | Why keeping certified copies matters |
| `property-documents.jpg` | 1600 × 1000 px | Documents every property owner should maintain |
| `criminal-law-action.jpg` | 1600 × 1000 px | Before taking legal action |
| `legal-notice.jpg` | 1600 × 1000 px | You have received a legal notice |

`divorce-mistakes.jpg` is also used full-width as the article hero on
`article-detail.html`, so supply the highest-resolution version you have.

### `icons/`

Intentionally empty. Every icon on the site is an inline SVG that inherits the gold
brand colour and animates on hover — no icon image files are needed or wanted.

---

## Still to be filled in (not images)

These are marked in the pages with gold dashed brackets so they are easy to find:

- **Office address** — `contact.html`, `index.html`
- **Working hours** — `contact.html`, `index.html`
- **Email address** — currently `advocate@example.com` throughout; replace with the
  real address from your artwork (appears in the header menu, contact, CTA and footer)
- **Qualifications / enrolment / experience** — `about.html` (Legal Journey timeline)
  and `team.html`. These were deliberately **not** invented.
- **Testimonials** — `testimonials.html` and the homepage. Placeholders only; publish
  genuine feedback with written consent.
- **Jurisdiction** — `disclaimer.html`, governing-law clause
- **Canonical URLs** — every page has `<link rel="canonical" href="https://www.example.com/…">`;
  swap `www.example.com` for the live domain before launch.

Phone numbers are already live and click-to-call:
Adv. Jay 95748 74946 · Adv. Sonal 84601 23124.
