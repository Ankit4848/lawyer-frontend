# Legal Awareness articles — writing guide and file format

Each article is ONE file: `content/blog/posts/<slug>.php`. The website reads these files
(include/blog.php) and builds the listing (legal-awareness.php) and the article page
(legal-article.php?slug=<slug>). Categories and subcategories are defined in include/blog-data.php.
This folder is not reachable from the web (content/.htaccess).

## File format

The file starts with a metadata block (valid JSON inside an HTML comment that begins with `<!--meta`),
followed by the article body as plain HTML.

```html
<!--meta
{
  "slug": "mutual-consent-divorce-section-13b",
  "title": "Mutual Consent Divorce under Section 13B: Step-by-Step Guide",
  "meta_title": "Mutual Consent Divorce in India – Section 13B Process",
  "meta_description": "How mutual consent divorce works under Section 13B of the Hindu Marriage Act: eligibility, the two motions, the cooling-off period, documents and costs.",
  "keywords": ["mutual consent divorce", "section 13B", "divorce process India", "cooling off period", "family court Surat"],
  "category": "matrimonial-law",
  "subcategory": "mutual-consent-divorce",
  "published": "2026-12-11",
  "featured": false,
  "excerpt": "A plain-language guide to divorce by mutual consent: who can file, the first and second motion, whether the six-month wait can be waived, and what the settlement must cover.",
  "laws": [
    "Hindu Marriage Act, 1955 — Section 13B",
    "Special Marriage Act, 1954 — Section 28",
    "Family Courts Act, 1984"
  ],
  "faqs": [
    {"q": "Can the six-month waiting period be waived?", "a": "Yes, in suitable cases …"},
    {"q": "…", "a": "…"}
  ]
}
-->
<p class="lead">Opening paragraph …</p>

<h2>Overview</h2>
<p>…</p>
…
```

### Metadata rules
- `slug`: lowercase words joined by hyphens, unique, matches the file name.
- `title`: clear, professional, SEO-friendly (55–75 characters is ideal).
- `meta_title`: 50–60 characters, no site name (the site adds it).
- `meta_description`: 140–160 characters, plain sentence.
- `keywords`: 5–8 phrases people actually search for.
- `category` / `subcategory`: keys exactly as in include/blog-data.php.
- `published`: `2026-12-11`.
- `featured`: `true` only where the brief says so.
- `excerpt`: 25–45 words, no HTML.
- `laws`: 3–8 entries, "Act name, year — Section(s)", only provisions actually discussed.
- `faqs`: 5–7 questions; each answer 2–4 sentences, plain text (no HTML).
- JSON must be valid: double quotes, no trailing commas, escape `"` inside text as `\"`.
  Prefer typographic quotes “ ” ‘ ’ in prose to avoid escaping.

### Body rules (HTML)
Allowed tags only: `p`, `h2`, `h3`, `ul`, `ol`, `li`, `strong`, `em`, `blockquote`, `table`, `thead`,
`tbody`, `tr`, `th`, `td`, `a`, and `div class="note"` (a highlighted box). The first paragraph has
`class="lead"`. No `id`, `style`, `script`, images, or `h1` (the page adds the title, table of
contents, FAQs, call-to-action and disclaimer automatically).

Links: only to other articles, as `legal-article.php?slug=<slug>`, or to the original pages
(`article-divorce-mistakes.php`, `article-property-documents.php`, `article-check-after-registration.php`,
`article-certified-copies.php`, `article-before-legal-action.php`, `article-legal-notice-received.php`).
Official websites may be named in text (e.g. cybercrime.gov.in) but not linked.

Every article body must contain these `h2` sections, in this order (headings may be worded
naturally, e.g. "What the Law Says"):
1. Overview — what the issue is and who it affects (after the lead paragraph).
2. The law that applies — Acts and sections, explained simply.
3. Step-by-step procedure — an `ol` of practical steps (where to file, documents, timelines).
4. Rights and responsibilities — of each party involved.
5. Practical examples / common scenarios — 2–3 short, clearly illustrative situations
   ("Example: …"), fictional, no real names.
6. Remedies available — civil, criminal and administrative routes as relevant.
7. Practical tips / common mistakes (optional but encouraged).
8. Conclusion — 1–2 paragraphs, measured and professional.

Length: 1,300–1,900 words of body text (FAQs not counted). Write for ordinary readers: short
paragraphs, explain every legal term the first time it is used. Use Indian English and ₹.

## Legal accuracy — required
- Criminal law: since 1 July 2024 the IPC, CrPC and Evidence Act are replaced by the Bharatiya
  Nyaya Sanhita, 2023 (BNS), Bharatiya Nagarik Suraksha Sanhita, 2023 (BNSS) and Bharatiya Sakshya
  Adhiniyam, 2023 (BSA). Use the new sections, with the old section in brackets the first time,
  e.g. "Section 85 BNS (formerly Section 498A IPC)". Cases registered before 1 July 2024 may still
  be under the old codes — say so where relevant.
- Verified equivalents you may use:
  IPC 498A → BNS 85 (punishment) & 86 (meaning of cruelty) · IPC 304B → BNS 80 · IPC 406 → BNS 316 ·
  IPC 420 → BNS 318 · IPC 419 → BNS 319 · IPC 354A → BNS 75 · IPC 354C → BNS 77 · IPC 354D → BNS 78 ·
  IPC 509 → BNS 79 · IPC 503/506 → BNS 351 · IPC 383/384 → BNS 308 · IPC 499/500 → BNS 356 ·
  IPC 441/447 → BNS 329 · IPC 463/465 → BNS 336 · IPC 471 → BNS 340 · IPC 211 → BNS 248 ·
  IPC 376 → BNS 64 · CrPC 125 → BNSS 144 · CrPC 154 → BNSS 173 (also e-FIR and Zero FIR) ·
  CrPC 156(3) → BNSS 175(3) · CrPC 164 → BNSS 183 · CrPC 320 → BNSS 359 · CrPC 437 → BNSS 480 ·
  CrPC 438 → BNSS 482 · CrPC 439 → BNSS 483 · CrPC 482 → BNSS 528 · Evidence Act 65B → BSA 63.
- If you are not sure of a section number, time limit, amount or procedure, check it against an
  official or reliable source (India Code, RBI, Ministry/Department sites, the Act itself). If you
  still cannot confirm it, describe the rule without the number. Never guess.
- Court judgments: cite ONLY from this verified list, by name and year, and only for the point
  stated. Do not cite any other case.
  - Amardeep Singh v. Harveen Kaur (2017) — the six-month period in Section 13B(2) HMA is not mandatory; it can be waived in suitable cases.
  - Shilpa Sailesh v. Varun Sreenivasan (2023) — the Supreme Court can dissolve a marriage on irretrievable breakdown under Article 142 and waive the waiting period.
  - Rajnesh v. Neha (2020) — guidelines on maintenance: affidavits of assets and liabilities from both parties; maintenance from the date of application; adjustment of amounts under different laws.
  - Arnesh Kumar v. State of Bihar (2014) — no automatic arrest in Section 498A-type cases; police must follow the notice-of-appearance procedure.
  - Lalita Kumari v. Government of Uttar Pradesh (2013) — registration of an FIR is mandatory when information discloses a cognizable offence.
  - Satish Chander Ahuja v. Sneha Ahuja (2020) — "shared household" under the DV Act can include a house owned by in-laws.
  - Indra Sarma v. V.K.V. Sarma (2013) — relationships "in the nature of marriage" can fall under the DV Act.
  - Gaurav Nagpal v. Sumedha Nagpal (2009) — in custody matters the welfare of the child is the paramount consideration.
  - Vineeta Sharma v. Rakesh Sharma (2020) — daughters are coparceners by birth under the amended Section 6 HSA, whether or not the father was alive on 9 September 2005.
  - Suraj Lamp & Industries v. State of Haryana (2011) — "sales" through GPA / agreement to sell / will do not transfer ownership; title passes only by a registered conveyance.
  - Mardia Chemicals v. Union of India (2004) — the SARFAESI Act was upheld; the original pre-deposit condition for borrower challenges was struck down.
  - Rangappa v. Sri Mohan (2010) — the presumption under Section 139 NI Act includes the existence of a legally enforceable debt, and it can be rebutted.
  - Damodar S. Prabhu v. Sayed Babalal H. (2010) — guidelines encouraging early compounding of cheque cases, with graded costs at later stages.
  - Attorney General for India v. Satish (2021) — "skin-to-skin" contact is not required for sexual assault under Section 7 POCSO; the sexual intent is what matters.
  - Shreya Singhal v. Union of India (2015) — Section 66A of the IT Act was struck down.
  - Justice K.S. Puttaswamy v. Union of India (2017) — privacy is a fundamental right.
- No invented statistics, quotes, fees or success rates. Court fees and timelines vary; say so.
- Gujarat / Surat context is welcome where it is accurate (e.g. Family Court, Surat; GujRERA;
  e-Dhara / AnyRoR; Garvi portal), but keep the article useful anywhere in India.

## Tone
Professional, calm and neutral; never sensational. Do not promise outcomes. Do not advertise the
office or solicit work (Bar Council of India rules) — the page adds a standard consultation box.
For sensitive subjects (POCSO, domestic violence, blackmail) write in a supportive, non-graphic,
victim-centred way and include helplines where relevant: 112 (emergency), 1098 (children),
181 (women), 1930 (cyber fraud), cybercrime.gov.in.

Every file starts with the line `<?php http_response_code(404); exit; ?>` so it cannot be opened directly on a web server that ignores .htaccess.
