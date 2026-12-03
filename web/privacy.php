<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = auth();
page_start(['title' => 'Privacy Notice', 'nav' => $a ? 'app' : 'public', 'main' => 'scroll', 'protected' => (bool)$a]);
?>
<article class="glass doc-card" aria-labelledby="t">
  <h2 id="t">Privacy Notice</h2>
  <p class="muted">In accordance with Republic Act No. 10173, the Data Privacy Act of 2012 of the Philippines.</p>

  <h3>1. What we collect</h3>
  <p>When you register, PhishGuard collects your ID Number, full name, birthdate and age, complete address, email address,
     mobile number, username, a one-way hash of your password, hashed answers to your security questions, your preferred scan type, your most
     common scam channel, and how you plan to use PhishGuard. We also record security events (such as log-in attempts) with
     the date and time, IP address and browser/device information.</p>

  <h3>2. Why we collect it</h3>
  <p>We use your data only to create and protect your account, verify your email address, detect suspicious activity such as
     repeated failed log-ins, and send you security-related emails (one-time codes and alerts). We do not sell your data.</p>

  <h3>3. How we protect it</h3>
  <p>Passwords, security answers and one-time codes are stored only as one-way hashes. Your mobile number is encrypted at rest
     with AES-256. Access to the system is protected by CAPTCHA, email OTP, account lockout and IP blocking.</p>

  <h3>4. Who can see it</h3>
  <p>Only you can see your profile. Authorized administrators can see security logs to keep the system safe. Your data is not
     shared with third parties, except the email delivery service needed to send your codes and alerts.</p>

  <h3>5. How long we keep it</h3>
  <p>Account data is kept for as long as the account exists. The system does not delete data automatically. Records are removed 
   only by the administrator, directly from the database, upon the account owner's request. Security logs are kept for security monitoring for the duration of the project.</p>

  <h3>6. Your rights</h3>
  <p>Under RA 10173 you have the right to be informed, to access your data, to object, to correct inaccurate data, to request
     erasure or blocking, to data portability, and to file a complaint with the National Privacy Commission (privacy.gov.ph).</p>

  <h3>7. Your consent</h3>
  <p>By ticking the consent box during registration you confirm that you have read this notice and agree to the processing
     of your personal data described above. The date and time of your consent are recorded.</p>
  </article>
<?php page_end(); ?>
