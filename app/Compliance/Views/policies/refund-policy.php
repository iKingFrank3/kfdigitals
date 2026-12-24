<?php
/**
 * Refund & Cancellation Policy — v1 seed body. ATTORNEY REVIEW REQUIRED.
 */
return <<<'HTML'
<section>
  <h2>1. Overview</h2>
  <p>This policy explains refund eligibility for KF Digitals purchases: one-time template licenses, one-time done-for-you services, and recurring hosting plans. It is part of our Terms of Service. Nothing in this policy limits rights you have under applicable consumer-protection law.</p>
</section>
<section>
  <h2>2. One-Time Template Purchases</h2>
  <ul>
    <li><strong>Before your site is provisioned:</strong> if we have not yet created your account or published your site, you may cancel for a full refund — contact us promptly at {{email}}.</li>
    <li><strong>After provisioning:</strong> template licenses are digital goods delivered immediately. Because the template is accessible to you in full once your account is created, template fees are generally <strong>non-refundable</strong> after provisioning.</li>
    <li><strong>Defects:</strong> if your template or website does not work as described and we cannot fix it within a reasonable time after you report it, we will refund the template fee. Report problems to {{email}}.</li>
  </ul>
</section>
<section>
  <h2>3. Done-For-You Services</h2>
  <ul>
    <li><strong>Before work begins:</strong> cancel any time before we start work for a full refund.</li>
    <li><strong>Work in progress:</strong> once work has begun, service fees are refundable pro-rata at our discretion based on work completed.</li>
    <li><strong>Completed work:</strong> fees for delivered services (content writing, branding assets, domain setup) are non-refundable once delivered, except where the deliverable materially fails to match the agreed brief and we cannot correct it.</li>
  </ul>
</section>
<section>
  <h2>4. Recurring Plan Payments</h2>
  <ul>
    <li>You may cancel your subscription at any time as described in our <a href="/subscription-terms">Subscription Terms</a>; cancellation stops future charges.</li>
    <li>Recurring payments are <strong>non-refundable for partial periods</strong> — when you cancel, you keep paid access until the end of the period already paid for, and no prorated refund is owed.</li>
    <li><strong>Free trials:</strong> cancel before your trial ends and you are never charged. If you are charged because a cancellation was not processed, contact us and we will refund the erroneous charge.</li>
    <li><strong>Duplicate or incorrect charges:</strong> always refunded in full.</li>
    <li><strong>Renewal just charged?</strong> If you meant to cancel before a renewal and contact us within 7 days of the charge without having used paid features since the renewal, we will refund that renewal payment as a courtesy.</li>
  </ul>
</section>
<section>
  <h2>5. How to Request a Refund</h2>
  <p>Email <a href="mailto:{{email}}">{{email}}</a> from the address on your account with "Refund request" in the subject, including your website address and the charge date. We respond within 5 business days. Approved refunds return to your original payment method through Stripe; banks typically post them within 5–10 business days. You may also dispute a charge with your card issuer, but contacting us first is faster — and fraudulent chargebacks for services actually received may result in account suspension.</p>
</section>
<section>
  <h2>6. Cancellation Summary</h2>
  <ul>
    <li>Cancel online any time: dashboard → Plan &amp; Billing → Cancel subscription.</li>
    <li>No cancellation fees, no minimum terms, no requirement to call or write.</li>
    <li>Your site stays live on the free Starter plan after cancellation instead of being deleted.</li>
    <li>Cancellation is confirmed on screen and by email — keep the confirmation for your records.</li>
  </ul>
</section>
<section>
  <h2>7. Contact</h2>
  <p>{{entity}}, {{address}} — <a href="mailto:{{email}}">{{email}}</a>.</p>
</section>
HTML;
