# Practice area pages — writing guide and file format

Each practice area has ONE default content file: `content/practice-areas/<slug>.php`. The page
(e.g. `criminal-law.php`) shows this content unless the admin has replaced it in
admin → Practice Areas → (area) → Page content. Title, summary, bullet points and icon come from
the practice area record in the database. This folder is not reachable from the web.

## File format

```html
<!--meta
{
  "slug": "criminal-law",
  "meta_title": "Criminal Lawyer in Surat – Bail, FIR & Trial",
  "meta_description": "Advice and representation in criminal matters in Surat: FIRs and complaints, bail and anticipatory bail, quashing petitions, trials and appeals.",
  "keywords": ["criminal lawyer Surat", "bail lawyer Surat", "anticipatory bail", "FIR quashing", "criminal defence advocate"],
  "related": ["cyber-crime-law", "cheque-bounce"],
  "faqs": [
    {"q": "…", "a": "…"}
  ]
}
-->
<p class="lead">…</p>
<h2>What this practice area covers</h2>
…
```

- `meta_title`: 45–60 characters, no site name (the site adds it). A location ("in Surat") may appear
  ONCE, in the meta title only — never repeated through the body.
- `meta_description`: 140–160 characters.
- `keywords`: 5–8 natural search phrases (service, long-tail and question style).
- `related`: Legal Awareness category keys whose articles are shown as "Related reading"
  (from: matrimonial-law, property-law, cyber-crime-law, loans-banking-law, pocso-act,
  cheque-bounce, general-legal-guidance). Use [] if none fit.
- `faqs`: 4–6 questions a client genuinely asks; answers 2–4 sentences, plain text.
- JSON must be valid (double quotes, no trailing commas). Use typographic quotes “ ” ’ in prose.

## Body (HTML)
Allowed tags: `p`, `h2`, `h3`, `ul`, `ol`, `li`, `strong`, `em`, `blockquote`, `table`, `thead`, `tbody`,
`tr`, `th`, `td`, `a`, `div class="note"`. First paragraph `<p class="lead">`. No ids, styles, images,
scripts or h1. Links only to `legal-article.php?slug=<slug>` (existing articles — check
content/blog/posts/), `legal-awareness.php?cat=<category>`, `contact.php`, `consulting-form.php`.

Required `h2` sections, in this order (natural wording allowed):
1. What this practice area covers — the kinds of matters, in plain language.
2. How the office can assist — advice, drafting, notices, representation, at which stages. Factual
   and modest; no claims of results, experience, rankings, "best", "expert", "specialist".
3. How a matter usually proceeds — an `ol` of realistic stages.
4. The law that applies — main Acts/sections, briefly (accurate; see rules below).
5. Courts and forums — where such matters are heard (Surat/Gujarat where accurate, e.g. the courts
   at Surat, Family Court, Consumer Commission, DRT/DRAT, NCLT Ahmedabad Bench, Gujarat High Court).
6. Documents to keep ready — a `ul`.
7. Time limits and practical points — limitation and early-action points, stated carefully.
Optionally one more section where genuinely useful (e.g. "Settlement and alternatives").

Length: 800–1,300 words of body text. Calm, clear, professional Indian English for ordinary readers.

## Accuracy and professional-conduct rules
- Same legal-accuracy rules as content/blog/README.md: BNS/BNSS/BSA with old sections in brackets
  the first time; verify any section number, limit or forum you are not certain of against an
  official or reliable source; if still unsure, describe without the number. Cite judgments ONLY
  from the verified list in content/blog/README.md (it is fine to cite none).
- Bar Council of India rules: advocates may publish factual information about their areas of
  practice, but must not solicit work or advertise. So: no testimonials, no success rates, no
  promises, no comparisons, no "call now" pressure, no claims about years, wins or fees. Describe
  what the area involves and how matters are handled. The page adds a neutral consultation box.
- Do not describe services the office does not list. Stay within the practice area's own scope and
  bullet points (given in your brief).

Every file starts with the line `<?php http_response_code(404); exit; ?>` so it cannot be opened directly on a web server that ignores .htaccess.
