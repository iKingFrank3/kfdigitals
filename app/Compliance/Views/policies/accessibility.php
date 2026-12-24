<?php
/**
 * Accessibility Statement — v1 seed body. ATTORNEY REVIEW REQUIRED.
 */
return <<<'HTML'
<section>
  <h2>1. Our Commitment</h2>
  <p>{{entity}} is committed to making our website, website builder, customer dashboard, and the website templates we produce accessible to people with disabilities. We believe everyone should be able to access the services we build, and we treat accessibility as an engineering requirement rather than an afterthought.</p>
</section>
<section>
  <h2>2. Standards We Target</h2>
  <p>We develop against the <strong>Web Content Accessibility Guidelines (WCAG) 2.2, Level AA</strong> as our internal engineering standard. This includes, among other things:</p>
  <ul>
    <li>Alternative text for meaningful images in our templates and marketing pages</li>
    <li>Keyboard access to all interactive elements, including navigation menus, modals, and forms</li>
    <li>Sufficient color contrast for text and interface elements</li>
    <li>Labels and instructions on form inputs, with accessible error messages</li>
    <li>Semantic HTML structure and appropriate ARIA attributes for screen readers</li>
    <li>Focus management in dialogs, so keyboard users are never trapped or lost</li>
    <li>Layouts that remain usable when text is resized</li>
  </ul>
  <p>We run automated accessibility testing in our regression pipeline and supplement it with manual keyboard and screen-reader checks. Accessibility is an ongoing effort — no website is perfectly accessible at all times, and we treat gaps as bugs to fix.</p>
</section>
<section>
  <h2>3. Websites You Build on Our Platform</h2>
  <p>Our templates are designed for accessibility, but the final accessibility of your published website also depends on the content you add — for example, whether you supply alternative text for your images, sufficient contrast in custom colors, and captions for video. You are responsible for the accessibility of the content you publish, and we provide fields (such as image descriptions) to help you.</p>
</section>
<section>
  <h2>4. Known Limitations</h2>
  <p>Some third-party components — embedded payment widgets (Stripe) and externally hosted fonts or scripts — are outside our direct control. We select providers with strong accessibility practices and raise issues with them when we find them.</p>
</section>
<section>
  <h2>5. Report an Accessibility Problem</h2>
  <p>If you encounter an accessibility barrier on any KF Digitals page, dashboard, or template — or on a website we host — we want to know:</p>
  <ul>
    <li>Use our <a href="/report">report page</a> and choose the accessibility category, or</li>
    <li>Email <a href="mailto:{{email}}">{{email}}</a> with "Accessibility" in the subject line.</li>
  </ul>
  <p>Please include the page address, the assistive technology you use (if any), and what happened. We acknowledge reports within 3 business days and aim to resolve or work around verified barriers promptly. If you need any part of our services in an alternative format, contact us and we will work with you.</p>
</section>
<section>
  <h2>6. Contact</h2>
  <p>{{entity}}, {{address}} — <a href="mailto:{{email}}">{{email}}</a>.</p>
</section>
HTML;
