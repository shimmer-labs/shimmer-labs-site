<footer class="site-footer">
  <div class="container">
    <div class="footer-content">
      <div class="footer-brand">
        <a href="<?= $site->url() ?>" class="footer-logo">
          <img src="<?= url('assets/images/shimmer-labs-logo.png') ?>" alt="Shimmer Labs" width="1000" height="1000" loading="lazy">
        </a>
        <p class="footer-tagline">We run the office side with you.</p>
        <div google-add-preferred-source-btn data-theme="dark" class="footer-preferred-source"></div>
        <p class="footer-preferred-caption">One tap, and Google starts showing you more of our stuff.</p>
      </div>

      <div class="footer-links">
        <div class="footer-col">
          <h4>Services</h4>
          <ul>
            <li><a href="<?= url('services/assessment') ?>">Operations Assessment</a></li>
            <li><a href="<?= url('services/concierge') ?>">AI Concierge</a></li>
            <li><a href="<?= url('services/sidecar') ?>">Sidecar</a></li>
            <li><a href="<?= url('services/custom-apps') ?>">Custom Apps</a></li>
            <li><a href="<?= url('services/api-integrations') ?>">API Integrations</a></li>
            <li><a href="<?= url('event-video') ?>">Event Videos</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Company</h4>
          <ul>
            <li><a href="<?= url('about') ?>">About</a></li>
            <li><a href="<?= url('case-studies') ?>">Case Studies</a></li>
            <li><a href="<?= url('work') ?>">What We&rsquo;ve Shipped</a></li>
            <li><a href="<?= url('comparison') ?>">How We Compare</a></li>
            <li><a href="<?= url('stillwater-ai-consultant') ?>">Stillwater AI Consultant</a></li>
            <li><a href="<?= url('oklahoma-city-ai-consultant') ?>">Oklahoma City AI Consultant</a></li>
            <li><a href="<?= url('tulsa-ai-consultant') ?>">Tulsa AI Consultant</a></li>
            <li><a href="<?= url('office-hours') ?>">AI Office Hours</a></li>
            <li><a href="<?= url('ai-starter-kit') ?>">AI Starter Kit</a></li>
            <li><a href="<?= url('contact') ?>">Contact</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>For Your Trade</h4>
          <ul>
            <li><a href="<?= url('landscapers') ?>">Landscapers</a></li>
            <li><a href="<?= url('plumbers') ?>">Plumbers &amp; HVAC</a></li>
            <li><a href="<?= url('roofers') ?>">Roofers</a></li>
            <li><a href="<?= url('oklahoma-city-ai-consultant') ?>">Oklahoma City</a></li>
            <li><a href="<?= url('tulsa-ai-consultant') ?>">Tulsa</a></li>
            <li><a href="<?= url('automate-first') ?>">What to Automate First</a></li>
            <li><a href="<?= url('scan') ?>">Scan Your Website</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Free Guides</h4>
          <ul>
            <li><a href="<?= url('ai-agents-guide') ?>">AI Agents Guide</a></li>
            <li><a href="<?= url('ai-security-business') ?>">Security for Business</a></li>
            <li><a href="<?= url('ai-security-education') ?>">Security for Higher Ed</a></li>
            <li><a href="<?= url('notes') ?>">Notes</a></li>
            <li><a href="<?= url('presentations') ?>">Presentations</a></li>
            <li><a href="<?= url('sbu') ?>">Main Street AI</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Connect</h4>
          <ul>
            <li><a href="mailto:logan@shimmerlabs.co">logan@shimmerlabs.co</a></li>
            <li><a href="tel:+14058806674">(405) 880-6674</a></li>
            <li><a href="https://www.linkedin.com/in/loganshimmer/" target="_blank" rel="noopener">LinkedIn</a></li>
            <li><a href="https://www.instagram.com/shimmer.labs/" target="_blank" rel="noopener">Instagram</a></li>
            <li><a href="https://github.com/shimmer-labs" target="_blank" rel="noopener">GitHub</a></li>
          </ul>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> Shimmer Labs. All rights reserved.</p>
    </div>
  </div>
</footer>

<script async src="https://news.google.com/swg/js/v1/publisher.js"></script>
<script src="<?= url('assets/js/main.js') ?>?v=<?= substr(md5_file(kirby()->root('index') . '/assets/js/main.js'), 0, 8) ?>"></script>
</body>
</html>