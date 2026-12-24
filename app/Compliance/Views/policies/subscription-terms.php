<?php
/**
 * Subscription Terms — v1 seed body for KF Digitals. ATTORNEY REVIEW REQUIRED.
 * Structured for Illinois Automatic Renewal Law-style compliance:
 * clear disclosure, affirmative consent, retainable acknowledgment,
 * simple online cancellation.
 */
return <<<'HTML'
<section>
  <h2>1. Recurring Billing — Please Read Carefully</h2>
  <p>These Subscription Terms govern every paid KF Digitals plan. They are part of our Terms of Service. When you purchase a paid plan, you are enrolling in a <strong>subscription that renews automatically</strong> until you cancel it. The price, billing interval (monthly or yearly), any free-trial period, and the date of your first recurring charge are all disclosed on the checkout page before you pay, and you must affirmatively authorize recurring charges by checking the recurring-payment authorization box at checkout.</p>
</section>
<section>
  <h2>2. What You Are Told Before You Pay</h2>
  <p>Before any charge, the checkout page shows you:</p>
  <ul>
    <li>The amount due today (one-time template and service fees)</li>
    <li>The recurring amount and interval (per month or per year)</li>
    <li>Any free-trial length and the calendar date of your first recurring payment</li>
    <li>How to cancel (online, self-service, at any time)</li>
  </ul>
  <p>Your checkout receipt and welcome email restate these terms in a form you can keep. A record of your authorization — the exact disclosure text you saw, the date, time, and technical details of acceptance — is retained as required by law.</p>
</section>
<section>
  <h2>3. How to Cancel</h2>
  <p>You may cancel at any time, online, without contacting us and without any retention steps or fees:</p>
  <ul>
    <li><strong>Account dashboard:</strong> sign in at kfdigitals.com, open Plan &amp; Billing, and choose Cancel subscription — cancellation is confirmed on screen and by email.</li>
    <li><strong>Billing portal:</strong> the Stripe billing portal linked from your dashboard can also manage or cancel your subscription.</li>
    <li><strong>Email:</strong> you may also email <a href="mailto:{{email}}">{{email}}</a> from your account address and we will cancel for you promptly.</li>
  </ul>
</section>
<section>
  <h2>4. Effect of Cancellation</h2>
  <p>Cancellation takes effect at the end of the billing period you have already paid for — you keep paid features until then, and we do not charge you again. When the paid period ends, your website downgrades to the free Starter plan: it stays live on its free kfdigitals.com address rather than going offline. Any custom domain or paid subdomain is released at downgrade. Re-upgrading later restores paid features at then-current prices.</p>
</section>
<section>
  <h2>5. Free Trials and Promotional Periods</h2>
  <p>If your plan includes a free trial or promotional period, your payment method is first charged when that period ends, at the disclosed recurring price, unless you cancel before the trial ends. We send a reminder email before your first charge. Trial eligibility may be limited to one per customer; promotional pricing converts to the standard recurring price disclosed at checkout unless stated otherwise.</p>
</section>
<section>
  <h2>6. Renewal Notices</h2>
  <p>We send advance notice before charging yearly-plan renewals. If you enrolled under a promotional or first-period rate, the renewal charge occurs at the standard rate disclosed at checkout or in the notice. Cancellation instructions accompany every renewal notice and receipt.</p>
</section>
<section>
  <h2>7. Price Changes</h2>
  <p>We may change subscription prices prospectively. We will notify you at the email address on your account at least 30 days before a price increase applies to your subscription, and the new price only takes effect on a renewal after that notice. If you do not agree, you may cancel before the renewal as described above — canceling is never harder than signing up was.</p>
</section>
<section>
  <h2>8. Failed Payments</h2>
  <p>If a renewal charge fails, Stripe retries the payment for a limited period and we or Stripe may email you to update your payment method. If payment cannot be collected, the subscription may end and your site downgrades as described in Section 4. You can update payment details any time in the billing portal.</p>
</section>
<section>
  <h2>9. Invoices and Records</h2>
  <p>A receipt is emailed for every payment, and your complete billing history is available in the Stripe billing portal from your dashboard. Your billing and authorization records are retained as required by tax and consumer-protection law.</p>
</section>
<section>
  <h2>10. Refunds</h2>
  <p>Refunds are governed by our <a href="/refund-policy">Refund &amp; Cancellation Policy</a>. Nothing in these Subscription Terms limits any refund right you have under that policy or under applicable law.</p>
</section>
<section>
  <h2>11. Contact</h2>
  <p>{{entity}}, {{address}} — <a href="mailto:{{email}}">{{email}}</a>.</p>
</section>
HTML;
