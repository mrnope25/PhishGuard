<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

if ($a = auth()) { redirect($a['role'] === 'admin' ? 'admin' : 'dashboard'); }

page_start(['title' => 'Scan. Detect. Stay Safe.', 'nav' => 'home', 'main' => 'hero']);
?>
    <div class="hero-icon">
      <svg width="20" height="22" viewBox="0 0 24 26" fill="none" stroke="#5b9bff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 1.5 21.5 5v7.2c0 5.4-3.7 9.6-9.5 12.3C6.2 21.8 2.5 17.6 2.5 12.2V5L12 1.5Z"/>
        <rect x="8" y="11.5" width="8" height="5.5" rx="1.2"/>
        <path d="M9.8 11.5V9.8a2.2 2.2 0 0 1 4.4 0v1.7"/>
      </svg>
    </div>

    <h1>
      <span class="line l1"><span class="w">Scan.</span> <span class="w">Detect.</span></span>
      <span class="line l2"><span class="w grad">Stay Safe.</span></span>
    </h1>

    <p class="sub">PhishGuard checks suspicious links and message screenshots so you can spot scams before they get you.</p>

    <a class="cta" href="<?= h(url('register')) ?>">Create an account</a>

    <section class="cards">
      <article class="card glass-card">
        <div class="ico">
          <svg width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <defs><linearGradient id="g1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="i1a"/><stop offset="1" class="i1b"/></linearGradient></defs>
            <g class="link-a"><path d="M13.5 18.5 10 22a4.2 4.2 0 0 1-6-6l5-5a4.2 4.2 0 0 1 6 0" stroke="url(#g1)" stroke-width="3" stroke-linecap="round" transform="translate(1 1)"/></g>
            <g class="link-b"><path d="M18.5 13.5 22 10a4.2 4.2 0 0 1 6 6l-5 5a4.2 4.2 0 0 1-6 0" stroke="url(#g1)" stroke-width="3" stroke-linecap="round" transform="translate(-1 -1)"/></g>
            <path d="M12.5 19.5l7-7" stroke="url(#g1)" stroke-width="3" stroke-linecap="round"/>
          </svg>
        </div>
        <div><h3>Link Scanner</h3><p>Check if a link is safe or malicious.</p></div>
      </article>

      <article class="card glass-card">
        <div class="ico">
          <svg width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <defs><linearGradient id="g2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="i2a"/><stop offset="1" class="i2b"/></linearGradient></defs>
            <path d="M4 10V6a2 2 0 0 1 2-2h4M22 4h4a2 2 0 0 1 2 2v4M28 22v4a2 2 0 0 1-2 2h-4M10 28H6a2 2 0 0 1-2-2v-4" stroke="url(#g2)" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="9" y="9" width="14" height="5" rx="1.4" fill="url(#g2)"/>
            <rect x="9" y="18" width="14" height="5" rx="1.4" fill="url(#g2)" fill-opacity=".85"/>
            <rect class="scan-bar" x="6" y="15.2" width="20" height="1.8" rx=".9" fill="#fff"/>
          </svg>
        </div>
        <div><h3>Image Scanner</h3><p>Upload an SMS screenshot and look for scam signs.</p></div>
      </article>

      <article class="card glass-card">
        <div class="ico">
          <svg width="30" height="32" viewBox="0 0 30 32" fill="none" aria-hidden="true">
            <defs><linearGradient id="g3" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="i3a"/><stop offset="1" class="i3b"/></linearGradient></defs>
            <path d="M15 2 26 6.2v8.6c0 6.4-4.4 11.2-11 14C8.4 26 4 21.2 4 14.8V6.2L15 2Z" fill="url(#g3)"/>
            <path class="tick" d="M9.6 15.4l4 4 7-8" stroke="#0b1237" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div><h3>Secure Access</h3><p>Email OTP, CAPTCHA, lockout &amp; protect every account.</p></div>
      </article>
    </section>
<?php page_end(); ?>
