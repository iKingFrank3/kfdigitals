<?php
/**
 * Copyright & DMCA Policy — v1 seed body. ATTORNEY REVIEW REQUIRED.
 */
return <<<'HTML'
<section>
  <h2>1. Respect for Intellectual Property</h2>
  <p>{{entity}} respects the intellectual-property rights of others and expects our customers to do the same. This policy explains how to report copyright infringement on websites or content we host, how we respond, and what happens to repeat infringers. It is part of our Terms of Service.</p>
</section>
<section>
  <h2>2. Your Content Responsibilities</h2>
  <p>Customers may only publish content they own or have permission to use — photographs, logos, graphics, text, video, and music. By uploading content to our Services you confirm that you hold the necessary rights, including licenses for stock media and releases for recognizable people. Using content you found online without a license can expose you to copyright claims, and under your agreement with us the responsibility for your content is yours.</p>
</section>
<section>
  <h2>3. Filing a Copyright Complaint (DMCA Notice)</h2>
  <p>If you believe content hosted on our Services infringes your copyright, send a written notice to our designated agent containing all of the following (required by 17 U.S.C. § 512(c)(3)):</p>
  <ul>
    <li>Your physical or electronic signature (typing your full name counts)</li>
    <li>Identification of the copyrighted work you claim is infringed</li>
    <li>Identification of the material you claim is infringing, with the exact web address (URL) where it appears, enough for us to locate it</li>
    <li>Your name, mailing address, telephone number, and email address</li>
    <li>A statement that you have a good-faith belief the use is not authorized by the copyright owner, its agent, or the law</li>
    <li>A statement, under penalty of perjury, that the information in your notice is accurate and that you are the copyright owner or authorized to act for the owner</li>
  </ul>
  <p>Send notices through our <a href="/report">copyright report page</a> (which collects these elements) or directly to our designated agent:</p>
  <div class="glass rounded-xl p-4" style="margin:12px 0">
    <p><strong>DMCA Designated Agent:</strong> {{dmca_agent}}<br>
    {{address}}<br>
    Email: <a href="mailto:{{dmca_email}}">{{dmca_email}}</a></p>
  </div>
  <p>Incomplete notices cannot be processed. Knowingly misrepresenting that content is infringing may expose you to liability for damages under Section 512(f) — if you are unsure whether a use is lawful (for example, fair use), consider seeking legal advice first.</p>
</section>
<section>
  <h2>4. What Happens When We Receive a Valid Notice</h2>
  <ul>
    <li>We remove or disable access to the reported material promptly.</li>
    <li>We notify the customer who posted it and tell them why.</li>
    <li>The customer may submit a counter-notification if they believe the removal was a mistake (see Section 5).</li>
    <li>We document the complaint and the response in our records.</li>
  </ul>
</section>
<section>
  <h2>5. Counter-Notification</h2>
  <p>If your content was removed and you believe it was a mistake or misidentification, you may send a counter-notification to our designated agent containing:</p>
  <ul>
    <li>Your physical or electronic signature</li>
    <li>Identification of the material removed and where it appeared before removal</li>
    <li>A statement under penalty of perjury that you have a good-faith belief the material was removed by mistake or misidentification</li>
    <li>Your name, address, and telephone number, and a statement consenting to the jurisdiction of the federal district court for your address (or, if outside the U.S., for any judicial district where we may be found) and accepting service of process from the original complainant</li>
  </ul>
  <p>When we receive a valid counter-notification, we forward it to the original complainant. Unless the complainant files a court action within 10–14 business days, we may restore the material.</p>
</section>
<section>
  <h2>6. Repeat Infringers</h2>
  <p>In accordance with the DMCA, we terminate, in appropriate circumstances, the accounts and websites of customers who are repeat infringers. We track valid complaints per customer; multiple upheld complaints, or a single egregious case of infringement, may result in suspension or termination of access to the Services.</p>
</section>
<section>
  <h2>7. Trademark and Other Complaints</h2>
  <p>For trademark, publicity-rights, or other non-copyright complaints about hosted content, use the same <a href="/report">report page</a> and choose the appropriate category. We review and act on valid complaints as described in our Acceptable Use Policy.</p>
</section>
<section>
  <h2>8. Contact</h2>
  <p>{{entity}}, {{address}} — <a href="mailto:{{email}}">{{email}}</a>.</p>
</section>
HTML;
