<?php $cta = $GLOBALS['__cta'] ?? []; $ctaTitle = $cta['title'] ?? 'Get online today. Pay the same next year.'; $ctaHref = $cta['href'] ?? 'shared-hosting.php#plans'; $ctaLabel = $cta['label'] ?? 'Start building'; ?>
</main>
<footer class="site-footer">
  <div class="footer-cta">
    <div class="wrap band">
      <h2><?= e($ctaTitle) ?></h2>
      <a class="btn btn-dark btn-arrow" href="<?= e($ctaHref) ?>"><?= e($ctaLabel) ?><span class="dot"><?= icon('arrow', '#0F1A16', 16) ?></span></a>
    </div>
  </div>
  <div class="wrap footer-main">
    <div class="footer-brand">
      <a class="footer-logo" href="index.php" aria-label="EnergyHost home">
        <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><circle cx="17" cy="17" r="17" fill="#D5F26B"/><path d="M19 6 9 19h7l-2 9 10-13h-7l2-9z" fill="#0F1A16"/></svg>
        <span>EnergyHost</span>
      </a>
      <p class="footer-pitch">Hosting without the fine print. The price you join at is the price you renew at, this year, next year and every year after.</p>
      <div class="footer-help">
        <a class="btn btn-lime" href="contact.php" data-open-chat><span class="ehc-dot"></span>Live chat, day and night</a>
      </div>
    </div>
    <div class="footer-cols">
      <nav aria-label="Hosting">
        <p class="h">Hosting</p>
        <a href="shared-hosting.php">Shared Hosting</a>
        <a href="cloud-hosting.php">Cloud Hosting</a>
        <a href="vps-hosting.php">VPS Hosting</a>
        <a href="domains.php">Domains</a>
        <a href="domain-transfer.php">Domain Transfer</a>
      </nav>
      <nav aria-label="AI agents">
        <p class="h">AI Agents</p>
        <a href="ai-agents.php">All AI agents</a>
        <a href="n8n-hosting.php">n8n VPS</a>
        <a href="hermes-hosting.php">Hermes Agent VPS</a>
        <a href="openclaw-hosting.php">OpenClaw VPS</a>
      </nav>
      <nav aria-label="Help">
        <p class="h">Help</p>
        <a href="contact.php" data-open-chat>Live chat</a>
        <a href="contact.php" data-open-tickets>Open a ticket</a>
        <a href="<?= current_customer() ? 'account.php' : 'login.php' ?>">My account</a>
        <a href="contact.php">Contact</a>
      </nav>
      <nav aria-label="Legal">
        <p class="h">Legal</p>
        <a href="legal.php?p=terms">Terms of Service</a>
        <a href="legal.php?p=privacy">Privacy Policy</a>
        <a href="legal.php?p=refund">Refund Policy</a>
        <a href="legal.php?p=aup">Acceptable Use</a>
      </nav>
    </div>
  </div>
  <div class="wrap footer-pay" aria-label="Payment methods">
    <span class="lbl">Pay your way</span>
    <span class="pchip">UPI</span><span class="pchip">Cards</span><span class="pchip">Net banking</span><span class="pchip">Wallets</span><span class="pchip">USDT · TRC20 / BEP20</span>
    <span class="lbl lbl-r">Payments by Razorpay. Crypto checked on-chain.</span>
  </div>
  <div class="wrap footer-bottom">
    <span>© <?= date('Y') ?> EnergyHost · Built in Jaipur, India</span>
    <span>Prices in INR per month, excluding GST, unless stated.</span>
  </div>
</footer>
<script src="assets/js/app.js?v=2" defer></script>
<script src="assets/js/chat.js?v=3" data-csrf="<?= e(csrf_token()) ?>" defer></script>
</body>
</html>