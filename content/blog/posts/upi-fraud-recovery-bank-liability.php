<?php http_response_code(404); exit; ?>
<!--meta
{
  "slug": "upi-fraud-recovery-bank-liability",
  "title": "UPI Fraud: How to Report It and When the Bank Must Bear the Loss",
  "meta_title": "UPI Fraud Recovery and Bank Liability Under RBI Rules",
  "meta_description": "Common UPI scams, what to do after a fraudulent UPI debit, RBI customer liability rules (including the 2027 changes) and how to escalate to the RBI Ombudsman.",
  "keywords": ["UPI fraud", "UPI fraud refund", "RBI zero liability", "unauthorised transaction bank liability", "UPI complaint NPCI", "RBI Ombudsman complaint", "UPI scam QR code"],
  "category": "cyber-crime-law",
  "subcategory": "upi-fraud",
  "published": "2026-12-11",
  "featured": false,
  "excerpt": "How UPI scams work, the difference between a payment you approved and an unauthorised one, the RBI rules on when a bank must refund you, the changes from 1 January 2027 and how to complain to the Ombudsman.",
  "laws": [
    "RBI directions on limiting customer liability in unauthorised electronic banking transactions (circular dated 6 July 2017, as consolidated)",
    "RBI Responsible Business Conduct Amendment Directions, 2026 — fraudulent electronic banking transactions (from 1 January 2027)",
    "Reserve Bank – Integrated Ombudsman Scheme, 2026",
    "Information Technology Act, 2000 — Sections 66C and 66D",
    "Bharatiya Nyaya Sanhita, 2023 — Section 318"
  ],
  "faqs": [
    {"q": "Do I need to enter my UPI PIN to receive money?", "a": "No. A UPI PIN is needed only to send money or to check your balance. Anyone who asks you to enter your PIN or scan a QR code “to receive a payment” is trying to take money from you."},
    {"q": "The bank says I approved the transaction myself. Can I still claim?", "a": "Under the rules in force for transactions up to 31 December 2026, a payment you approved yourself after being deceived is usually treated as customer negligence, so bank liability is limited. For transactions from 1 January 2027 the RBI’s new framework expressly covers payments approved under fraud or coercion and offers a limited one-time compensation for small losses if reported in time. Every case still depends on its facts."},
    {"q": "Within how many days must I report a UPI fraud to the bank?", "a": "As soon as possible. Under the existing framework, zero liability for a third-party breach requires reporting within three working days of the bank’s alert; for transactions from 1 January 2027 the window is five calendar days from the transaction. Reporting on the same day is always best."},
    {"q": "Where do I complain if the bank rejects my claim?", "a": "You can approach the RBI Ombudsman through cms.rbi.org.in, free of charge, after the bank rejects your complaint or fails to reply within 30 days (or any longer period allowed for that type of complaint). Under the 2026 scheme the Ombudsman complaint should be filed within 90 days after that period or the bank’s last reply."},
    {"q": "Should I also file a police complaint?", "a": "Yes. Report on 1930 or cybercrime.gov.in immediately so that the money can be traced and possibly put on hold, and file an FIR. The bank complaint and the police complaint run side by side."},
    {"q": "Can the person who received the money be traced?", "a": "Often the receiving account belongs to a ‘mule’ — someone who lends or sells his account to fraudsters. The police can obtain account and KYC details from the bank, which helps the investigation even when the main fraudster is elsewhere."}
  ]
}
-->
<p class="lead">UPI has made payments effortless — and fraudsters have learnt to exploit that ease. Most UPI frauds do not involve “hacking” at all; they rely on persuading the user to approve a payment. This guide explains the common tricks, what to do after a fraudulent debit, and when the law places the loss on the bank instead of you.</p>

<h2>Overview</h2>
<p>The Unified Payments Interface (UPI) lets money move instantly between bank accounts using a UPI ID, phone number or QR code. A payment leaves your account only when the UPI PIN is entered — which is why fraudsters work hard to make you enter it yourself.</p>
<p>The common UPI scams are:</p>
<ul>
<li><strong>Collect or payment requests</strong> disguised as “refunds” or “cashback”. NPCI stopped person-to-person collect requests from 1 October 2025, but merchant-style requests and payment links are still misused.</li>
<li><strong>QR code tricks</strong> — a “buyer” on a classifieds site sends a QR code and asks you to scan it to receive payment. Scanning and entering the PIN sends money instead.</li>
<li><strong>Fake “refund” links</strong> or fake customer-care numbers that lead to a payment page.</li>
<li><strong>Screen-sharing and remote-access apps</strong> installed at the caller’s request, which let the fraudster watch your screen and capture your PIN or OTP.</li>
<li><strong>“Wrong transfer” pressure</strong> — someone claims to have sent money to you by mistake and pressures you to “return” it.</li>
</ul>
<p>For the general first-hour steps common to every online fraud, see our <a href="legal-article.php?slug=online-fraud-what-to-do-cyber-complaint">main guide to online fraud complaints</a>. This article focuses on the banking side.</p>

<h2>The Law That Applies</h2>
<h3>Authorised and unauthorised transactions</h3>
<p>Your claim against the bank depends heavily on how the transaction happened:</p>
<ul>
<li>An <strong>unauthorised</strong> transaction is one you did not approve at all — for example, your phone was stolen or your account was accessed through a breach elsewhere in the system.</li>
<li>An <strong>authorised</strong> transaction is one you approved yourself by entering your PIN, even if you were tricked into doing so.</li>
</ul>
<p>Banks often reject claims in the second category on the ground that the customer shared credentials or approved the payment. This is where the RBI rules matter.</p>
<h3>The RBI framework for transactions up to 31 December 2026</h3>
<p>The RBI’s circular of 6 July 2017 on limiting customer liability in unauthorised electronic banking transactions (later carried into RBI’s consolidated directions) provides:</p>
<table>
<thead><tr><th>Situation</th><th>Customer’s liability</th></tr></thead>
<tbody>
<tr><td>Fraud due to the bank’s negligence or deficiency</td><td>Zero, whether or not reported</td></tr>
<tr><td>Third-party breach (fault neither of bank nor customer), reported within 3 working days of the bank’s alert</td><td>Zero</td></tr>
<tr><td>Third-party breach reported within 4 to 7 working days</td><td>Limited to the transaction value or a fixed cap (₹5,000 to ₹25,000 depending on the account type), whichever is lower</td></tr>
<tr><td>Reported after 7 working days</td><td>As per the bank’s board-approved policy</td></tr>
<tr><td>Loss due to the customer’s negligence, such as sharing PIN or OTP</td><td>Customer bears the loss until the fraud is reported; the bank bears losses after reporting</td></tr>
</tbody>
</table>
<p>The bank must give a provisional (“shadow”) credit within 10 working days of your report and resolve the complaint within 90 days. The burden of proving customer liability is on the bank.</p>
<p>In practice, the key question is usually whether the customer was “negligent”. A bank cannot simply assert this; it should be able to show, from its records, how the transaction was authenticated and why it believes the customer shared credentials. If its reply is vague, ask in writing for the basis of its decision.</p>
<h3>Changes from 1 January 2027</h3>
<p>In June 2026 the RBI issued amendment directions for banks that apply to electronic banking transactions made on or after 1 January 2027. In summary:</p>
<ul>
<li>They cover “fraudulent” transactions — including those executed with credentials obtained by fraud, or approved by the customer under coercion or duress — not only unauthorised ones.</li>
<li>Zero liability for a third-party breach requires reporting to the bank within <strong>five calendar days</strong> of the transaction.</li>
<li>Banks must decide complaints within 45 calendar days (60 for cross-border transactions).</li>
<li>A one-time compensation is introduced for individual victims whose loss arose from their own negligence: 85% of the net loss or ₹25,000, whichever is less, where the gross loss is up to ₹50,000 and the fraud is reported to 1930 or cybercrime.gov.in and to the bank within five calendar days. It is available once in a lifetime and applies to frauds within one year of the start date.</li>
</ul>
<p>These are summaries of detailed rules; the exact text for your type of bank should be checked for an actual claim.</p>
<h3>Criminal law</h3>
<p>The fraudster can be prosecuted for cheating under <strong>Section 318 BNS (formerly Section 420 IPC)</strong>, and under <strong>Sections 66C and 66D of the IT Act</strong> for misuse of credentials and cheating by personation.</p>

<h2>Step-by-Step Procedure</h2>
<ol>
<li><strong>Report to 1930 or cybercrime.gov.in immediately</strong>, with the UTR (transaction reference) number, amount, time and the recipient’s UPI ID.</li>
<li><strong>Report to your bank</strong> on its official 24x7 channel and block UPI on the affected account. Write down the complaint number.</li>
<li><strong>Raise a dispute in the UPI app</strong> you used, under the transaction’s “help” or “raise complaint” option.</li>
<li><strong>Follow with a written complaint</strong> to the bank stating that the transaction was fraudulent, attaching the 1930 or portal reference and asking for reversal under the RBI customer liability rules.</li>
<li><strong>File an FIR</strong> at the cyber crime police station or any police station.</li>
<li><strong>Escalate if needed.</strong> If the bank does not respond within 30 days (or any longer time allowed for that complaint type), or rejects your claim, file with the RBI Ombudsman at cms.rbi.org.in within 90 days. Complaints can also be raised with NPCI through its website.</li>
</ol>

<h2>Rights and Responsibilities</h2>
<p><strong>The customer</strong> has the right to an acknowledgement, a reasoned decision, and reversal where the rules provide zero liability. The customer must keep the PIN secret, keep the registered mobile number updated, report promptly and cooperate with the bank’s enquiry.</p>
<p><strong>The bank</strong> must offer round-the-clock reporting channels, send transaction alerts, act quickly on reports, prove customer liability if it claims it, and give reasons when it rejects a complaint. A bank that ignores RBI directions risks being directed by the Ombudsman to compensate the customer.</p>
<p><strong>The UPI app provider</strong> must provide a grievance mechanism and assist in tracing transactions.</p>
<p><strong>The receiving bank</strong> — where the fraud money landed — must act on alerts from the reporting system, hold suspect funds where possible and share account details with the police. Account holders who let fraudsters use their accounts (“money mules”) can themselves face criminal action.</p>

<h2>Practical Examples</h2>
<p><strong>Example 1:</strong> Ms A receives an alert for a UPI debit of ₹30,000 that she never made; her phone was with her throughout and she had shared no PIN or OTP with anyone. She reports to the bank within the hour. If the bank cannot show that she was at fault, this is an unauthorised transaction and she has a strong case for zero liability.</p>
<p><strong>Example 2:</strong> Mr B, selling a sofa online, scans a “payment” QR code from a buyer and enters his PIN. ₹20,000 is debited. Under the current rules the bank will probably treat this as customer negligence. If the same thing happened after 1 January 2027 and he reported within five days, he might qualify for the small-value compensation — but only once in his life.</p>
<p><strong>Example 3:</strong> A small business owner installs a screen-sharing app at the request of a fake “bank executive”. She reports after ten days. The delay itself weakens her claim against the bank, though the criminal complaint can still proceed.</p>

<h2>Remedies Available</h2>
<ul>
<li><strong>Banking:</strong> reversal or compensation under the RBI framework; complaint to the RBI Ombudsman, which can also award compensation for consequential loss and harassment within the scheme’s limits.</li>
<li><strong>Criminal:</strong> FIR; tracing and freezing of money in recipient accounts; release of held money through the court.</li>
<li><strong>Civil and consumer:</strong> a complaint before the Consumer Commission for deficiency in service by the bank, or an IT Act compensation claim, in appropriate cases.</li>
</ul>

<h2>Practical Tips and Common Mistakes</h2>
<ul>
<li>Remember the rule: <strong>PIN means paying</strong>. You never need it to receive money.</li>
<li>Never install an app because a caller asks you to.</li>
<li>Find customer-care numbers only in the official app or on the bank’s own website.</li>
<li>Set a sensible daily UPI limit in your app.</li>
<li>Do not “refund” money claimed to have been sent by mistake; ask the sender to approach his own bank.</li>
<li>Keep the bank’s written rejection — the Ombudsman will need it.</li>
</ul>

<h2>Conclusion</h2>
<p>Whether the bank must make good a UPI loss depends on how the fraud happened and how quickly it was reported. The RBI rules protect customers who are not at fault and who report promptly, and the framework applying from 1 January 2027 extends some protection even where the customer was deceived into approving the payment.</p>
<p>Report the same day, put everything in writing and use the escalation routes if the bank is unhelpful. Where a significant amount is at stake, an advocate can help you frame the claim correctly under the applicable RBI directions.</p>
