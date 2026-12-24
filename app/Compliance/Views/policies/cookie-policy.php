<?php
/**
 * Cookie Policy — v1 seed body. ATTORNEY REVIEW REQUIRED.
 */
return <<<'HTML'
<section>
  <h2>1. What Are Cookies</h2>
  <p>Cookies are small text files stored on your device when you visit a website. They help websites remember your preferences, keep you signed in, and understand how the site is used. Similar technologies (pixels, local storage, session storage) work in comparable ways — this policy covers all of them.</p>
</section>
<section>
  <h2>2. Cookies We Use</h2>
  <div class="glass rounded-xl p-4" style="margin:0 0 12px">
    <h3>Strictly necessary cookies — always on</h3>
    <p>Required for the Services to function: session and sign-in cookies, security tokens that protect forms against forgery, load-balancer routing, and your builder progress. The site cannot work without these, and they are not used for advertising.</p>
  </div>
  <div class="glass rounded-xl p-4" style="margin:0 0 12px">
    <h3>Preference cookies — always on</h3>
    <p>Remember choices you make — template customization progress, builder variant assignment, and interface preferences — so the product works the way you left it.</p>
  </div>
  <div class="glass rounded-xl p-4" style="margin:0 0 12px">
    <h3>Analytics cookies — optional</h3>
    <p>Help us understand which pages are visited and how the builder is used, in aggregate, so we can improve the product. These load only if you allow them on the <a href="/privacy/preferences">privacy preferences page</a>, and we honor the Global Privacy Control (GPC) browser signal as a refusal.</p>
  </div>
</section>
<section>
  <h2>3. Third-Party Cookies</h2>
  <p>Some cookies are placed by third-party services we use to operate the site:</p>
  <ul>
    <li><strong>Stripe</strong> — fraud prevention and secure payment processing on checkout pages</li>
    <li><strong>Hosting/CDN providers</strong> — security, caching, and traffic delivery</li>
  </ul>
  <p>We do not currently use advertising trackers or sell data to ad networks. If that ever changes, this policy will be updated before any such technology activates, and non-essential trackers will remain behind your preferences.</p>
</section>
<section>
  <h2>4. Your Choices</h2>
  <ul>
    <li><strong>Privacy preferences:</strong> manage optional analytics cookies any time on the <a href="/privacy/preferences">privacy preferences page</a>.</li>
    <li><strong>Browser settings:</strong> most browsers let you view, delete, or block cookies. Blocking strictly necessary cookies will break sign-in and checkout.</li>
    <li><strong>Global Privacy Control:</strong> we treat a GPC signal as an opt-out of optional tracking, no clicks required.</li>
  </ul>
</section>
<section>
  <h2>5. Cookies on Your KF Digitals Website</h2>
  <p>Websites built on our platform set strictly necessary cookies for their own visitors (form security, booking sessions). If you enable visitor-facing features that add optional tracking, you are responsible for disclosing that to your visitors and obtaining any consent their locations require.</p>
</section>
<section>
  <h2>6. Updates to This Policy</h2>
  <p>We may update this policy as our use of cookies evolves. Changes are posted here with a revised date; material changes are announced before they take effect.</p>
</section>
<section>
  <h2>7. Contact</h2>
  <p>{{entity}}, {{address}} — <a href="mailto:{{email}}">{{email}}</a>.</p>
</section>
HTML;
