@php
  $containerFooter =
      isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
          ? 'container-xxl'
          : 'container-fluid';
@endphp

<!-- Footer-->
<footer class="content-footer footer bg-footer-theme">
  <div class="{{ $containerFooter }}">
    <div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
      <div class="mb-2 mb-md-0">
        &#169; <script>document.write(new Date().getFullYear());</script>, Made with ❤️ by <a href="{{ !empty(config('variables.creatorUrl')) ? config('variables.creatorUrl') : '#' }}"
          target="_blank"
          class="footer-link fw-medium">{{ !empty(config('variables.creatorName')) ? config('variables.creatorName') : 'Matsya Financial Services' }}</a>
      </div>
      <div class="d-none d-lg-inline-block">
        <a href="{{ route('crm.dashboard') }}" class="footer-link me-4">Dashboard</a>
        <a href="{{ route('crm.portfolio.index') }}" class="footer-link me-4">Portfolio</a>
        <a href="{{ route('pages-faq') }}" class="footer-link me-4">Help &amp; FAQ</a>
        <a href="mailto:{{ config('variables.support', 'support@matsyafinancial.com') }}"
          class="footer-link d-none d-sm-inline-block">Support</a>
      </div>
    </div>
  </div>
</footer>
<!-- / Footer -->
