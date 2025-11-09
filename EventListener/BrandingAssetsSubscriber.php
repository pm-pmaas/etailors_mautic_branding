<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBrandingBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomAssetsEvent;
use Mautic\CoreBundle\Twig\Helper\AssetsHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BrandingAssetsSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_ASSETS => ['injectAssets', 0],
        ];
    }

    private function buildFooterText(array $c): string
    {
        // Build the copyright line replacement as: "<prefix> <company> <suffix>"
        $parts = [];
        if (!empty($c['footer_prefix'])) {
            $parts[] = (string) $c['footer_prefix'];
        }
        if (!empty($c['company_name'])) {
            $parts[] = (string) $c['company_name'];
        }
        if (!empty($c['footer_suffix'])) {
            $parts[] = (string) $c['footer_suffix'];
        }
        return trim(implode(' ', $parts));
    }

    private function getFooterExtraText(array $c): string
    {
        // Separate extra text shown below the copyright line
        return !empty($c['footer_text']) ? (string) $c['footer_text'] : '';
    }

    public function injectAssets(CustomAssetsEvent $event): void
    {
        // Reload config on each main request to reflect latest saved settings without cache clear
        $config = $this->loadConfig();
        if (empty($config)) {
            return;
        }

        $css = $this->buildCss($config);
        if ($css) {
            // Inject styles into default app context so they render on all pages including login
            $event->addStyleDeclaration($css, 'app');
        }

        // Ensure login text/link colors win CSS cascade by appending a <style> tag at runtime
        $lt  = (string)($config['login_text_color'] ?? '');
        $ll  = (string)($config['login_link_color'] ?? '');
        $lh  = (string)($config['login_link_hover_color'] ?? '');
        $btnTxt  = (string)($config['login_button_text_color'] ?? '');
        $btnTxtH = (string)($config['login_button_text_hover_color'] ?? '');
        if ($lt !== '' || $ll !== '' || $lh !== '' || $btnTxt !== '' || $btnTxtH !== '') {
            $containers = "body.login, body[class*='login'], .login-page, .app-login, .auth, .authentication, .auth-page, .mautic-login";
            $runtimeCss = [];
            if ($lt !== '') {
                $runtimeCss[] = $containers."{color: ".$lt." !important;}";
                $runtimeCss[] = $containers." *:not(a):not(.btn):not(button){color: ".$lt." !important;}";
                $runtimeCss[] = $containers." h1, " . $containers . " h2, " . $containers . " h3, " . $containers . " h4, " . $containers . " h5, " . $containers . " h6, " . $containers . " p, " . $containers . " label, " . $containers . " span, " . $containers . " small{color: ".$lt." !important;}";
                $runtimeCss[] = ".login input, .login-page input, .app-login input, .auth input{color: ".$lt." !important;}";
                $runtimeCss[] = ".login input::placeholder, .login-page input::placeholder, .app-login input::placeholder, .auth input::placeholder{color: ".$lt." !important; opacity: 0.8;}";
                $runtimeCss[] = ".login input::-webkit-input-placeholder, .login-page input::-webkit-input-placeholder, .app-login input::-webkit-input-placeholder, .auth input::-webkit-input-placeholder{color: ".$lt." !important; opacity: 0.8;}";
                $runtimeCss[] = ".login input::-moz-placeholder, .login-page input::-moz-placeholder, .app-login input::-moz-placeholder, .auth input::-moz-placeholder{color: ".$lt." !important; opacity: 0.8;}";
                $runtimeCss[] = ".login input:-ms-input-placeholder, .login-page input:-ms-input-placeholder, .app-login input:-ms-input-placeholder, .auth input:-ms-input-placeholder{color: ".$lt." !important; opacity: 0.8;}";
            }
            if ($ll !== '') {
                $runtimeCss[] = ".login a, .login-page a, body.login a, .app-login a, .auth a{color: ".$ll." !important;}";
                $runtimeCss[] = ".login a:link, .login a:visited, .login-page a:link, .login-page a:visited, body.login a:link, body.login a:visited, .app-login a:link, .app-login a:visited, .auth a:link, .auth a:visited{color: ".$ll." !important;}";
                $runtimeCss[] = ".login a:focus, .login a:active, .login-page a:focus, .login-page a:active, body.login a:focus, body.login a:active, .app-login a:focus, .app-login a:active, .auth a:focus, .auth a:active{color: ".$ll." !important; outline: none;}";
            }
            if ($lh !== '') {
                $runtimeCss[] = ".login a:hover, .login-page a:hover, body.login a:hover, .app-login a:hover, .auth a:hover, .login a:focus:hover, .login-page a:focus:hover{color: ".$lh." !important;}";
            }
            // Button text color overrides if provided
            if ($btnTxt !== '') {
                $runtimeCss[] = ".login .btn, .login button[type=submit], .login input[type=submit], .login-page .btn, .login-page button[type=submit], .login-page input[type=submit], body.login .btn, body.login button[type=submit], body.login input[type=submit], .app-login .btn, .auth .btn{color: ".$btnTxt." !important;}";
            }
            if ($btnTxtH !== '') {
                $runtimeCss[] = ".login .btn:hover, .login button[type=submit]:hover, .login input[type=submit]:hover, .login-page .btn:hover, .login-page button[type=submit]:hover, .login-page input[type=submit]:hover, body.login .btn:hover, body.login button[type=submit]:hover, body.login input[type=submit]:hover, .app-login .btn:hover, .auth .btn:hover, .login .btn:focus, .login .btn:active{color: ".$btnTxtH." !important;}";
            }
            $cssString = implode("\n", $runtimeCss);
            $jsAppend = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  onReady(function(){
    try{
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, .auth, .authentication, .auth-page, body[class*="login"], form[action*="login"], form[name*="login"]'));
      if (!isLogin) return;
      var css = __CSS__;
      // Map configured colors to CSS variables used by theme on login page and hard-override body color
      try {
        var root = document.body;
        var LT = __LOGIN_TEXT_COLOR__;
        var LL = __LOGIN_LINK_COLOR__;
        var LH = __LOGIN_LINK_HOVER__;
        if (root) {
          if (LT) {
            root.style.setProperty('--text-primary', LT, 'important');
            root.style.setProperty('--text-secondary', LT, 'important');
            root.style.setProperty('--text-muted', LT, 'important');
            // Ensure body text color wins over later CSS
            root.style.setProperty('color', LT, 'important');
          }
          if (LL) {
            root.style.setProperty('--link-color', LL, 'important');
            root.style.setProperty('--link', LL, 'important');
          }
          if (LH) {
            root.style.setProperty('--link-hover', LH, 'important');
          }
        }
      } catch(e) { /* ignore */ }
      if (css) {
        var style = document.getElementById('branding-login-color-styles');
        if (!style) {
          style = document.createElement('style');
          style.id = 'branding-login-color-styles';
          document.head.appendChild(style);
        }
        if (style.textContent !== css) { style.textContent = css; }
      }
    }catch(e){}
  });
})();
JS;
            $jsAppend = str_replace('__CSS__', json_encode($cssString), $jsAppend);
            $jsAppend = str_replace('__LOGIN_TEXT_COLOR__', json_encode($lt), $jsAppend);
            $jsAppend = str_replace('__LOGIN_LINK_COLOR__', json_encode($ll), $jsAppend);
            $jsAppend = str_replace('__LOGIN_LINK_HOVER__', json_encode($lh), $jsAppend);
            $event->addScriptDeclaration($jsAppend, 'head', 'app');
            // Final-enforcer: add a marker class and inject last-in-cascade styles for links and buttons on login
            $finalCssParts = [];
            if ($ll !== '') {
                $finalCssParts[] = ".branding-login-active a, .branding-login-active a:link, .branding-login-active a:visited{color: ".$ll." !important;}";
            }
            if ($lh !== '') {
                $finalCssParts[] = ".branding-login-active a:hover, .branding-login-active a:focus, .branding-login-active a:active{color: ".$lh." !important; outline: none;}";
            }
            // Ensure plain text links never look like buttons
            $finalCssParts[] = ".branding-login-active a:not(.btn):not([class*='btn-']){background:none !important;border:0 !important;box-shadow:none !important;padding:0 !important;}";
            $finalCssParts[] = ".branding-login-active a:not(.btn):not([class*='btn-']):hover, .branding-login-active a:not(.btn):not([class*='btn-']):focus, .branding-login-active a:not(.btn):not([class*='btn-']):active{background:none !important;border:0 !important;box-shadow:none !important;}";
            if ($btnTxt !== '') {
                $finalCssParts[] = ".branding-login-active .btn, .branding-login-active .btn-primary, .branding-login-active button[type=submit], .branding-login-active input[type=submit]{color: ".$btnTxt." !important;}";
            }
            if ($btnTxtH !== '') {
                $finalCssParts[] = ".branding-login-active .btn:hover, .branding-login-active .btn:focus, .branding-login-active .btn:active, .branding-login-active button[type=submit]:hover, .branding-login-active button[type=submit]:focus, .branding-login-active button[type=submit]:active, .branding-login-active input[type=submit]:hover, .branding-login-active input[type=submit]:focus, .branding-login-active input[type=submit]:active{color: ".$btnTxtH." !important;}";
            }
            $finalCssJson = json_encode(implode("\n", $finalCssParts));
            $finalJs = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  onReady(function(){
    try{
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, .auth, .authentication, .auth-page, body[class*="login"], form[action*="login"], form[name*="login"]'));
      if (!isLogin) return;
      // Mark body so our selectors can win by specificity
      if (document.body && !document.body.classList.contains('branding-login-active')) {
        document.body.classList.add('branding-login-active');
      }
      // Also set variables on :root to cover var() based themes
      try{
        var root = document.documentElement;
        var LT = __LOGIN_TEXT_COLOR__;
        var LL = __LOGIN_LINK_COLOR__;
        var LH = __LOGIN_LINK_HOVER__;
        if (root){
          if (LT) {
            root.style.setProperty('--text-primary', LT);
            root.style.setProperty('--text-secondary', LT);
            root.style.setProperty('--text-muted', LT);
          }
          if (LL) {
            root.style.setProperty('--link', LL);
            root.style.setProperty('--link-color', LL);
          }
          if (LH) {
            root.style.setProperty('--link-hover', LH);
          }
        }
      }catch(e){}
      var css = __FINAL_CSS__;
      if (css){
        var style = document.getElementById('branding-login-final');
        if (!style){ style = document.createElement('style'); style.id = 'branding-login-final'; document.head.appendChild(style); }
        if (style.textContent !== css){ style.textContent = css; }
      }
    }catch(e){}
  });
})();
JS;
            $finalJs = str_replace('__FINAL_CSS__', $finalCssJson, $finalJs);
            $finalJs = str_replace('__LOGIN_TEXT_COLOR__', json_encode($lt), $finalJs);
            $finalJs = str_replace('__LOGIN_LINK_COLOR__', json_encode($ll), $finalJs);
            $finalJs = str_replace('__LOGIN_LINK_HOVER__', json_encode($lh), $finalJs);
            $event->addScriptDeclaration($finalJs, 'head', 'app');
        }

        // Inject login footer manipulation: replace main copyright line and add extra text below
        $footerPrefix = (string) ($config['footer_prefix'] ?? '');
        $footerCompany = (string) ($config['company_name'] ?? '');
        $footerSuffix = (string) ($config['footer_suffix'] ?? '');
        $footerExtra = $this->getFooterExtraText($config);
        $hasAnyFooterPart = ($footerPrefix !== '' || $footerCompany !== '' || $footerSuffix !== '' || $footerExtra !== '');
        if ($hasAnyFooterPart) {
            $js = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  function replaceLoginFooter(){
    try {
      // Only act on login pages
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, form[action*="login"], form[name*="login"]'));
      if (!isLogin) return true; // no need to block retries if not login
      // Locate footer element that holds the copyright text
      var footerEl = document.querySelector('.app-login__copyright, .login .footer, .login footer, body.login .footer, .login-page .footer, .login-page footer, footer.footer, .login-footer, .col-xs-6.text-secondary, .text-secondary');
      if (!footerEl || !/^\s*copyright\b/i.test((footerEl.textContent||'').trim())) {
        // Fallback: search entire document for an element whose text starts with "Copyright"
        var all = document.querySelectorAll('body *');
        for (var i=all.length-1; i>=0; i--) { // search from bottom up
          var t = (all[i].textContent||'').trim();
          if (/^copyright\b/i.test(t)) { footerEl = all[i]; break; }
        }
      }
      var conf = {
        prefix: __FOOTER_PREFIX__,
        company: __FOOTER_COMPANY__,
        suffix: __FOOTER_SUFFIX__
      };
      var provided = [conf.prefix, conf.company, conf.suffix]
        .map(function(x){ return (x||'').toString().trim(); })
        .filter(function(x){ return x !== ''; });
      if (footerEl && provided.length) {
        if (!footerEl.dataset.brandingReplaced) {
          footerEl.innerHTML = provided.join(' '); // Use HTML so entities like &copy; render
          footerEl.dataset.brandingReplaced = '1';
        }
      }
      // Append extra text below (separate element) and allow HTML
      var extra = __FOOTER_EXTRA__;
      if (extra) {
        var existing = document.getElementById('branding-login-extra');
        if (!existing) {
          var extraEl = document.createElement('div');
          extraEl.id = 'branding-login-extra';
          extraEl.className = 'text-center';
          extraEl.style.opacity = '0.85';
          extraEl.style.marginTop = '10px';
          extraEl.innerHTML = extra; // render as HTML as requested
          if (footerEl && footerEl.parentElement) {
            footerEl.parentElement.appendChild(extraEl);
          } else if (document.body) {
            document.body.appendChild(extraEl);
          }
        }
      }
      return !!footerEl;
    } catch(e) { return false; }
  }
  onReady(function(){
    var ok = replaceLoginFooter();
    if (!ok){
      var tries = 0;
      var iv = setInterval(function(){ tries++; if (replaceLoginFooter() || tries>20){ clearInterval(iv); } }, 150);
      try {
        var obs = new MutationObserver(function(){ replaceLoginFooter(); });
        obs.observe(document.body, {childList:true, subtree:true});
        setTimeout(function(){ try{obs.disconnect();}catch(e){} }, 5000);
      } catch(e){}
    }
  });
})();
JS;
            $js = str_replace('__FOOTER_PREFIX__', json_encode($footerPrefix), $js);
            $js = str_replace('__FOOTER_COMPANY__', json_encode($footerCompany), $js);
            $js = str_replace('__FOOTER_SUFFIX__', json_encode($footerSuffix), $js);
            $js = str_replace('__FOOTER_EXTRA__', json_encode($footerExtra), $js);
            // Inject script into default app context so it renders on all pages; runtime guards restrict to login
            $event->addScriptDeclaration($js, 'head', 'app');
        }

        // Also show the same footer (prefix company suffix + extra HTML text) on authenticated app pages (non-login)
        if ($hasAnyFooterPart) {
            $jsAppFooter = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  function replaceAppFooter(){
    try {
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, .auth, .authentication, .auth-page, body[class*="login"], form[action*="login"], form[name*="login"]'));
      if (isLogin) return true; // nothing to do on login here
      var footer = document.querySelector('.app-footer, footer.footer, footer, .page-footer');
      if (!footer) return false;
      var mainLineParts = [__FOOTER_PREFIX__, __FOOTER_COMPANY__, __FOOTER_SUFFIX__]
        .map(function(x){ return (x||'').toString().trim(); }).filter(Boolean);
      var line = mainLineParts.join(' ');
      // Try to find existing copyright element and replace its contents
      var candidates = footer.querySelectorAll('.text-secondary, .text-muted, .small, div, span, p');
      var replaced = false;
      for (var i=0; i<candidates.length; i++){
        var el = candidates[i];
        var txt = (el.textContent||'').trim();
        if (/^copyright\b/i.test(txt)){
          if (line){ el.innerHTML = line; replaced = true; }
          else { el.innerHTML = ''; replaced = true; }
          el.dataset.brandingReplaced = '1';
          break;
        }
      }
      // If not found, append our own container (idempotent)
      if (line || __FOOTER_EXTRA__) {
        var wrap = document.getElementById('branding-app-footer');
        if (!wrap) {
          wrap = document.createElement('div');
          wrap.id = 'branding-app-footer';
          wrap.className = 'text-center small mt-md';
          footer.appendChild(wrap);
        }
        var html = '';
        if (line) { html += '<div class="branding-app-footer-line">'+line+'</div>'; }
        if (__FOOTER_EXTRA__) { html += '<div class="branding-app-footer-extra">'+__FOOTER_EXTRA__+'</div>'; }
        if (wrap.innerHTML !== html) { wrap.innerHTML = html; }
      }
      return replaced || !!document.getElementById('branding-app-footer');
    } catch(e) { return false; }
  }
  onReady(function(){
    var tries = 0; var ok = replaceAppFooter();
    if (!ok){
      var iv = setInterval(function(){ tries++; if (replaceAppFooter() || tries>20){ clearInterval(iv); } }, 150);
      try {
        var obs = new MutationObserver(function(){ replaceAppFooter(); });
        obs.observe(document.body, {childList:true, subtree:true});
        setTimeout(function(){ try{obs.disconnect();}catch(e){} }, 5000);
      } catch(e){}
    }
  });
})();
JS;
            $jsAppFooter = str_replace('__FOOTER_PREFIX__', json_encode($footerPrefix), $jsAppFooter);
            $jsAppFooter = str_replace('__FOOTER_COMPANY__', json_encode($footerCompany), $jsAppFooter);
            $jsAppFooter = str_replace('__FOOTER_SUFFIX__', json_encode($footerSuffix), $jsAppFooter);
            $jsAppFooter = str_replace('__FOOTER_EXTRA__', json_encode($footerExtra), $jsAppFooter);
            $event->addScriptDeclaration($jsAppFooter, 'head', 'app');
        }

        if (!empty($config['favicon_url'])) {
            $link = sprintf('<link rel=\"icon\" type=\"image/x-icon\" href=\"%s\" />', htmlspecialchars($config['favicon_url'], ENT_QUOTES));
            // Inject favicon via app context; it renders on all pages
            $event->addCustomDeclaration($link, 'head', 'app');
        }

        // Apply configured theme variables to authenticated (post-login) pages
        {
            $primary   = (string)($config['primary_color'] ?? '');
            $primaryH  = (string)($config['primary_hover'] ?? '');
            $linkC     = (string)($config['link_text_color'] ?? '');
            $linkHover = (string)($config['link_hover_color'] ?? '');
            $linkActive= (string)($config['link_active_color'] ?? '');
            $topBg     = (string)($config['topmenu_bg'] ?? '');
            $topHoverBg= (string)($config['topmenu_hover_bg'] ?? '');
            $topLink   = (string)($config['topmenu_link_color'] ?? '');
            $topHover  = (string)($config['topmenu_link_hover'] ?? '');
            $topActive = (string)($config['topmenu_link_active'] ?? '');
            $submenuHoverBg = (string)($config['submenu_hover_bg'] ?? '');
            $notifText = (string)($config['topmenu_notification_text'] ?? '');
            if ($primary !== '' || $primaryH !== '' || $linkC !== '' || $linkHover !== '' || $linkActive !== '' || $topBg !== '' || $topHoverBg !== '' || $topLink !== '' || $topHover !== '' || $topActive !== '' || !empty($config['submenu_link_color']) || !empty($config['submenu_link_hover']) || !empty($config['submenu_link_active']) || $submenuHoverBg !== '' || $notifText !== '') {
                $js = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  onReady(function(){
    try{
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, .auth, .authentication, .auth-page, body[class*="login"], form[action*="login"], form[name*="login"]'));
      if (isLogin) return; // only affect authenticated area
      var root = document.documentElement;
      var body = document.body;
      if (body && !body.classList.contains('branding-app-active')) body.classList.add('branding-app-active');
      var P  = __PRIMARY__;
      var PH = __PRIMARY_HOVER__;
      var LC = __LINK_COLOR__;
      var LH = __LINK_HOVER__;
      var LA = __LINK_ACTIVE__;
      var SLC = __SUBMENU_LINK__;
      var SLH = __SUBMENU_LINK_HOVER__;
      var SLA = __SUBMENU_LINK_ACTIVE__;
      var DVC = __DIVIDER_COLOR__;
      var SBG  = __SIDEBAR_BG__;
      var SLBG = __SIDEBAR_LOGO_BG__;
      var SMG  = __SUBMENU_BG__;
      var TBG  = __TOPMENU_BG__;
      var THB  = __TOPMENU_HOVER_BG__;
      var TL   = __TOPMENU_LINK__;
      var TLH  = __TOPMENU_HOVER__;
      var TLA  = __TOPMENU_ACTIVE__;
      var SMHB = __SUBMENU_HOVER_BG__;
      var NTC  = __NOTIFICATION_TEXT__;
      // Provide safe fallbacks if config values are empty so we still paint dark sidebar by default
      if (!SBG) SBG = '#111214';
      if (!SLBG) SLBG = '#141414';
      if (!SMG) SMG = '#0d0d0d';
      if (root){
        if (P){
          root.style.setProperty('--primary', P);
          root.style.setProperty('--brand-primary', P);
          root.style.setProperty('--btn-primary-bg', P);
          root.style.setProperty('--btn-primary-border', P);
          root.style.setProperty('--accent', P);
        }
        if (PH){
          root.style.setProperty('--primary-hover', PH);
        }
        // Also expose sidebar-related variables for themes that read CSS vars
        if (SBG){
          root.style.setProperty('--sidebar-bg', SBG);
          root.style.setProperty('--sidebar-background', SBG);
          root.style.setProperty('--sidebar-menu-bg', SBG);
        }
        if (SLBG){
          root.style.setProperty('--sidebar-logo-bg', SLBG);
        }
        if (SMG){
          root.style.setProperty('--sidebar-submenu-bg', SMG);
          root.style.setProperty('--submenu-bg', SMG);
        }
        // Do NOT set global link variables from sidebar-specific colors to avoid impacting non-sidebar links
      }
      // Apply same variables directly on the sidebar element if present
      try{
        var sidebarEl = document.querySelector('aside.app-sidebar.sidebar-left, .app-sidebar.sidebar-left, .app-sidebar');
        if (sidebarEl){
          if (SBG){ sidebarEl.style.setProperty('--sidebar-bg', SBG); }
          if (SLBG){ sidebarEl.style.setProperty('--sidebar-logo-bg', SLBG); }
          if (SMG){ sidebarEl.style.setProperty('--sidebar-submenu-bg', SMG); }
        }
      }catch(e){}

      // Runtime enforcer: directly paint backgrounds on actual DOM nodes (covers high-specificity theme rules)
      function applyBg(selectors, color){
        if (!color) return;
        try {
          var nodeList = document.querySelectorAll(selectors);
          nodeList.forEach(function(el){
            try { el.style.setProperty('background-color', color, 'important'); } catch(e){ el.style.backgroundColor = color; }
            try { el.style.setProperty('background', color, 'important'); } catch(e){ el.style.background = color; }
            try { el.style.setProperty('background-image', 'none', 'important'); } catch(e){ el.style.backgroundImage = 'none'; }
          });
        } catch(e){}
      }
      function applyDivider(selectors, color){
        if (!color) return;
        try {
          var nodeList = document.querySelectorAll(selectors);
          nodeList.forEach(function(el){
            try { el.style.setProperty('border-color', color, 'important'); } catch(e){ el.style.borderColor = color; }
            try { el.style.setProperty('border-bottom-color', color, 'important'); } catch(e){ el.style.borderBottomColor = color; }
          });
        } catch(e){}
      }
      // Sidebar main column and scrollable area
      applyBg('aside.app-sidebar.sidebar-left, .app-sidebar, .sidebar, .sidebar-left, .sidebar-content, .scroll-content, .scroll-content.slimscroll, nav.nav-sidebar, .nav-sidebar, .nav.mt-10, .sidebar-left-dark', SBG);
      // Also paint link rows inside the sidebar to cover full-width backgrounds used by some themes
      applyBg('.app-sidebar .nav > li > a, .sidebar .nav > li > a, .nav.mt-10 > li > a', SBG);
      // Logo brand area (header/sidebar brand blocks)
      applyBg('#app-header.navbar, #app-header.navbar .navbar-nocollapse, .navbar, .navbar-default, .navbar-nocollapse, .navbar-nocollapse .mautic-brand, #app-header .mautic-brand, .sidebar .sidebar-brand, .app-sidebar .sidebar-brand, .mautic-brand', SLBG);
      // Submenu containers and items
      applyBg('.nav-submenu, .nav-submenu.collapse, .nav-submenu.in, .nav-submenu > li, .nav-submenu > li > a, .sidebar .nav .submenu, .sidebar .submenu, .nav-sidebar .nav-treeview, .sidebar-menu .nav-treeview', SMG);
      // Also paint submenu anchor rows
      applyBg('.nav-submenu > li > a, .sidebar .nav .nav-submenu > li > a', SMG);
      // Top navbar dropdown menus (notifications/help/account)
      applyBg('.navbar .dropdown-menu, .dropdown-menu, .dropdown-menu .panel, .dropdown-menu .panel-heading, .dropdown-menu .panel-body, .dropdown-menu .scroll-content.slimscroll', TBG || SMG);
      // Top dropdown link colors + notification text color + hover background
      if (TL || TLH || TLA || NTC || THB){
        var topCss = '';
        if (TL){ topCss += '.navbar .dropdown-menu a, .dropdown-menu a{color:'+TL+' !important;}'; }
        if (TLH){ topCss += '.navbar .dropdown-menu a:hover, .dropdown-menu a:hover, .navbar .dropdown-menu a:focus, .dropdown-menu a:focus{color:'+TLH+' !important;}'; }
        if (TLA){ topCss += '.navbar .dropdown-menu a.active, .dropdown-menu .active > a{color:'+TLA+' !important;}'; }
        if (NTC){ topCss += '#notifications, #notifications .text-secondary, #notifications .notification, #notifications .panel, #notifications .panel *{color:'+NTC+' !important;}'; }
        if (THB){
          topCss += ''+
            '.navbar .dropdown-menu > li > a:hover, .dropdown-menu > li > a:hover,'+
            '.navbar .dropdown-menu > li > a:focus, .dropdown-menu > li > a:focus,'+
            '.navbar .dropdown-menu > li > a:active, .dropdown-menu > li > a:active,'+
            '.navbar .dropdown-menu > li:hover > a, .dropdown-menu > li:hover > a,'+
            '.navbar .dropdown-menu > li:hover, .dropdown-menu > li:hover,'+
            '.navbar .dropdown-menu > li:focus, .dropdown-menu > li:focus,'+
            '.navbar .dropdown-menu > li.active > a, .dropdown-menu > li.active > a,'+
            '.navbar .dropdown-menu .dropdown-item:hover, .dropdown-menu .dropdown-item:hover,'+
            '.navbar .dropdown-menu .dropdown-item:focus, .dropdown-menu .dropdown-item:focus,'+
            '.navbar .dropdown-menu a[role=menuitem]:hover, .dropdown-menu a[role=menuitem]:hover,'+
            '.navbar .dropdown-menu a[role=menuitem]:focus, .dropdown-menu a[role=menuitem]:focus' +
            '{background:'+THB+' !important; background-color:'+THB+' !important;}';
        }
        var s = document.getElementById('branding-topmenu-final');
        if (!s){ s = document.createElement('style'); s.id = 'branding-topmenu-final'; document.head.appendChild(s); }
        if (s.textContent !== topCss){ s.textContent = topCss; }
      }
      // Divider colors (header and dropdown headings)
      applyDivider('#app-header.navbar, .navbar, .navbar-default, .dropdown-menu .panel-heading, .dropdown-menu hr', DVC);

      // Re-apply on dynamic app content changes (SPA navigation)
      try{
        var obs = new MutationObserver(function(){
          applyBg('aside.app-sidebar.sidebar-left, .app-sidebar, .sidebar, .sidebar-left, .sidebar-content, .scroll-content, .scroll-content.slimscroll, nav.nav-sidebar, .nav-sidebar, .nav.mt-10, .sidebar-left-dark', SBG);
          applyBg('.navbar-nocollapse, .navbar-nocollapse .mautic-brand, .sidebar .sidebar-brand, .app-sidebar .sidebar-brand, .mautic-brand', SLBG);
          applyBg('.nav-submenu, .nav-submenu.collapse, .nav-submenu.in, .nav-submenu > li, .nav-submenu > li > a, .sidebar .nav .submenu, .sidebar .submenu, .nav-sidebar .nav-treeview, .sidebar-menu .nav-treeview', SMG);
        });
        obs.observe(document.body, {childList:true, subtree:true});
        setTimeout(function(){ try{obs.disconnect();}catch(e){} }, 5000);
      }catch(e){}

      // Last-in-cascade adjustments to ensure links/buttons adopt configured colors (scoped to sidebar only)
      var css = '';
      if (P){ css += '.branding-app-active .btn-primary{background-color:'+P+' !important;border-color:'+P+' !important;}'; }
      if (PH){ css += '.branding-app-active .btn-primary:hover,.branding-app-active .btn-primary:focus{background-color:'+PH+' !important;border-color:'+PH+' !important;}'; }
      if (LC){ css += '.sidebar .nav.mt-10 > li > a, .app-sidebar .nav.mt-10 > li > a, .nav-sidebar > .nav > li > a, .sidebar-menu > .nav > li > a, .app-menu > .nav > li > a, .sidebar .nav.mt-10 > li > a .text, .sidebar .nav.mt-10 > li > a .nav-item-name, .app-sidebar .nav.mt-10 > li > a .text, .app-sidebar .nav.mt-10 > li > a .nav-item-name{color:'+LC+' !important;}'; }
      if (LH){ css += '.sidebar .nav.mt-10 > li > a:hover, .app-sidebar .nav.mt-10 > li > a:hover, .nav-sidebar > .nav > li > a:hover, .sidebar-menu > .nav > li > a:hover, .app-menu > .nav > li > a:hover, .sidebar .nav.mt-10 > li > a:focus, .app-sidebar .nav.mt-10 > li > a:focus, .nav-sidebar > .nav > li > a:focus, .sidebar-menu > .nav > li > a:focus, .app-menu > .nav > li > a:focus, .sidebar .nav.mt-10 > li > a:hover .text, .sidebar .nav.mt-10 > li > a:hover .nav-item-name, .app-sidebar .nav.mt-10 > li > a:hover .text, .app-sidebar .nav.mt-10 > li > a:hover .nav-item-name{color:'+LH+' !important;}'; }
      if (LA){ css += '.sidebar .nav.mt-10 > li.active > a, .app-sidebar .nav.mt-10 > li.active > a, .nav-sidebar > .nav > li.active > a, .sidebar-menu > .nav > li.active > a, .app-menu > .nav > li.active > a, .sidebar .nav.mt-10 > li > a.active, .app-sidebar .nav.mt-10 > li > a.active{color:'+LA+' !important;}'; }
      // Submenu-specific link overrides (win over sidebar link colors)
      if (SLC){ css += '.nav-submenu a, .nav-submenu > li > a, .sidebar .submenu a, .sidebar .nav .submenu a, .nav-sidebar .nav-treeview a, .nav-submenu a .text, .nav-submenu > li > a .text, .nav-submenu a .nav-item-name, .nav-sidebar .nav-treeview a .text, .nav-sidebar .nav-treeview a .nav-item-name, .sidebar .submenu a .text, .sidebar .submenu a .nav-item-name{color:'+SLC+' !important;}'; }
      if (SLH){ css += '.nav-submenu a:hover, .nav-submenu > li > a:hover, .sidebar .submenu a:hover, .nav-sidebar .nav-treeview a:hover, .nav-submenu a:focus, .nav-submenu a:hover .text, .nav-submenu > li > a:hover .text, .nav-submenu a:hover .nav-item-name, .nav-sidebar .nav-treeview a:hover .text, .nav-sidebar .nav-treeview a:hover .nav-item-name, .sidebar .submenu a:hover .text, .sidebar .submenu a:hover .nav-item-name{color:'+SLH+' !important;}'; }
      if (SLA){ css += '.nav-submenu .active > a, .nav-submenu a.active, .sidebar .submenu .active > a, .nav-sidebar .nav-treeview .active > a, .nav-submenu .active > a .text, .nav-submenu a.active .text, .nav-submenu .active > a .nav-item-name, .nav-sidebar .nav-treeview .active > a .text, .nav-sidebar .nav-treeview .active > a .nav-item-name, .sidebar .submenu .active > a .text, .sidebar .submenu .active > a .nav-item-name{color:'+SLA+' !important;}'; }
      // Submenu hover background color (separate from link color)
      if (SMHB){ css += '.nav-submenu > li > a:hover, .nav-submenu > li > a:focus, .nav-submenu > li > a:active, .sidebar .submenu a:hover, .nav-sidebar .nav-treeview a:hover{background:'+SMHB+' !important; background-color:'+SMHB+' !important;}';
        // LI-level hover background (separate hover layer behind text items)
        css += '.nav-submenu > li:hover, .nav-submenu > li:focus, .nav-submenu > li:active, .nav-sidebar .nav-treeview > li:hover, .sidebar .submenu > li:hover{background:'+SMHB+' !important; background-color:'+SMHB+' !important;}'; }
      // Content area links should follow the Primary color, but exclude buttons and sidebar/nav links
      if (P){ css += '.branding-app-active #app-content a:not(.btn):not([class*="btn-"]){color:'+P+' !important;}'; }
      if (PH){ css += '.branding-app-active #app-content a:not(.btn):not([class*="btn-"]):hover,.branding-app-active #app-content a:not(.btn):not([class*="btn-"]):focus{color:'+PH+' !important;}'; }
      if (css){
        var style = document.getElementById('branding-app-final');
        if (!style){ style = document.createElement('style'); style.id = 'branding-app-final'; document.head.appendChild(style); }
        if (style.textContent !== css){ style.textContent = css; }
      }
    }catch(e){}
  });
})();
JS;
                $js = str_replace('__PRIMARY__', json_encode($primary), $js);
                $js = str_replace('__PRIMARY_HOVER__', json_encode($primaryH), $js);
                $js = str_replace('__LINK_COLOR__', json_encode($linkC), $js);
                $js = str_replace('__LINK_HOVER__', json_encode($linkHover), $js);
                $js = str_replace('__LINK_ACTIVE__', json_encode($linkActive), $js);
                $js = str_replace('__SUBMENU_LINK__', json_encode((string)($config['submenu_link_color'] ?? '')), $js);
                $js = str_replace('__SUBMENU_LINK_HOVER__', json_encode((string)($config['submenu_link_hover'] ?? '')), $js);
                $js = str_replace('__SUBMENU_LINK_ACTIVE__', json_encode((string)($config['submenu_link_active'] ?? '')), $js);
                $js = str_replace('__SIDEBAR_BG__', json_encode((string)($config['sidebar_bg'] ?? '')), $js);
                $js = str_replace('__SIDEBAR_LOGO_BG__', json_encode((string)($config['sidebar_logo_bg'] ?? '')), $js);
                $js = str_replace('__SUBMENU_BG__', json_encode((string)($config['submenu_bg'] ?? '')), $js);
                $js = str_replace('__SUBMENU_HOVER_BG__', json_encode((string)($config['submenu_hover_bg'] ?? '')), $js);
                $js = str_replace('__TOPMENU_HOVER_BG__', json_encode((string)($config['topmenu_hover_bg'] ?? '')), $js);
                $js = str_replace('__NOTIFICATION_TEXT__', json_encode((string)($config['topmenu_notification_text'] ?? '')), $js);
                $js = str_replace('__DIVIDER_COLOR__', json_encode((string)($config['divider_color'] ?? '')), $js);
                $event->addScriptDeclaration($js, 'head', 'app');
            }
        }

        // Ensure login logo replaces existing one (do not append new elements)
        if (!empty($config['login_logo_url'])) {
            $logoUrl = (string) $config['login_logo_url'];
            $jsLogo = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  onReady(function(){
    try {
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, form[action*="login"], form[name*="login"]'));
      if (!isLogin) return;
      var url = __LOGIN_LOGO_URL__;
      var w  = __LOGIN_LOGO_W__;
      var h  = __LOGIN_LOGO_H__;
      var mt = __LOGIN_LOGO_MT__;
      var mb = __LOGIN_LOGO_MB__;
      if (!url) return;
      // Try common image locations used by Mautic login templates
      var img = document.querySelector('.app-login__brand img, .login .brand img, .login .logo img, .login-page .brand img, .login-page .logo img, .login .navbar-brand img, .mautic-logo img');
      if (img) {
        if (img.getAttribute('src') !== url) { img.setAttribute('src', url); }
        // Ensure it is visible
        img.style.display = 'inline-block';
      } else {
        // No existing <img>; create one inside a known logo container
        var container = document.querySelector('.app-login__brand, .login .brand, .login .logo, .login-page .brand, .login-page .logo, .login .navbar-brand, .mautic-logo');
        if (container) {
          container.innerHTML = '';
          var newImg = document.createElement('img');
          newImg.setAttribute('src', url);
          newImg.setAttribute('alt', 'logo');
          newImg.style.display = 'inline-block';
          img = newImg;
          container.appendChild(newImg);
        }
      }
      // Apply dimensions and margins if provided
      if (img) {
        var toPx = function(v){ v = parseInt(v, 10); return isNaN(v) ? null : Math.max(v, 0) + 'px'; };
        if (w !== null && w !== '' && !isNaN(parseInt(w,10))) img.style.width  = toPx(w);
        if (h !== null && h !== '' && !isNaN(parseInt(h,10))) img.style.height = toPx(h);
        if (mt !== null && mt !== '' && !isNaN(parseInt(mt,10))) img.style.marginTop    = toPx(mt);
        if (mb !== null && mb !== '' && !isNaN(parseInt(mb,10))) img.style.marginBottom = toPx(mb);
      }
      // If an SVG or background is used for the default logo, hide it via CSS classes the page likely has
      var svg = document.querySelector('.login .brand svg, .login .logo svg, .app-login__brand svg, .mautic-logo svg');
      if (svg) { svg.style.display = 'none'; }
      var logoBlocks = document.querySelectorAll('.login .logo, .login-page .logo, .app-login__brand');
      logoBlocks.forEach(function(el){ el.style.backgroundImage = 'none'; });
    } catch(e) { /* noop */ }
  });
})();
JS;
            $jsLogo = str_replace('__LOGIN_LOGO_URL__', json_encode($logoUrl), $jsLogo);
            $jsLogo = str_replace('__LOGIN_LOGO_W__', json_encode($config['login_logo_width'] ?? ''), $jsLogo);
            $jsLogo = str_replace('__LOGIN_LOGO_H__', json_encode($config['login_logo_height'] ?? ''), $jsLogo);
            $jsLogo = str_replace('__LOGIN_LOGO_MT__', json_encode($config['login_logo_margin_top'] ?? ''), $jsLogo);
            $jsLogo = str_replace('__LOGIN_LOGO_MB__', json_encode($config['login_logo_margin_bottom'] ?? ''), $jsLogo);
            // Inject into app context; runtime guard ensures it runs only on login page
            $event->addScriptDeclaration($jsLogo, 'head', 'app');
        }

        // Replace sidebar logo on authenticated app pages (not on login)
        if (!empty($config['sidebar_logo_url'])) {
            $sUrl = (string) $config['sidebar_logo_url'];
            $sW = json_encode($config['sidebar_logo_width'] ?? '');
            $sH = json_encode($config['sidebar_logo_height'] ?? '');
            $sMT = json_encode($config['sidebar_logo_margin_top'] ?? '');
            $sMB = json_encode($config['sidebar_logo_margin_bottom'] ?? '');
            $jsSidebar = <<<'JS'
(function(){
  function onReady(fn){ if(document.readyState!=='loading'){ fn(); } else { document.addEventListener('DOMContentLoaded', fn); } }
  function applySidebarLogo(){
    try{
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, .auth, .authentication, .auth-page, body[class*="login"], form[action*="login"], form[name*="login"]'));
      if (isLogin) return true; // not applicable on login
      var url = __SIDEBAR_LOGO_URL__;
      if (!url) return false;
      // Common brand containers/images in app UI
      var img = document.querySelector('.app-sidebar .sidebar-brand img, .app-sidebar__brand img, .sidebar .sidebar-brand img, .navbar-brand img, .brand-logo img, .mautic-brand img');
      if (!img){
        var container = document.querySelector('.app-sidebar .sidebar-brand, .app-sidebar__brand, .sidebar .sidebar-brand, .navbar-brand, .brand-logo, a.mautic-brand, .mautic-brand');
        if (container){
          container.innerHTML = '';
          var newImg = document.createElement('img');
          newImg.setAttribute('src', url);
          newImg.setAttribute('alt', 'logo');
          newImg.style.display = 'inline-block';
          img = newImg;
          container.appendChild(newImg);
        }
      } else {
        if (img.getAttribute('src') !== url) img.setAttribute('src', url);
        img.style.display = 'inline-block';
      }
      if (img){
        var toPx = function(v){ v = parseInt(v,10); return isNaN(v) ? null : Math.max(v,0)+'px'; };
        var w = __SIDEBAR_W__, h = __SIDEBAR_H__, mt = __SIDEBAR_MT__, mb = __SIDEBAR_MB__;
        if (w !== null && w !== '' && !isNaN(parseInt(w,10))) img.style.width = toPx(w);
        if (h !== null && h !== '' && !isNaN(parseInt(h,10))) img.style.height = toPx(h);
        if (mt !== null && mt !== '' && !isNaN(parseInt(mt,10))) img.style.marginTop = toPx(mt);
        if (mb !== null && mb !== '' && !isNaN(parseInt(mb,10))) img.style.marginBottom = toPx(mb);
      }
      // Hide any default SVG/logo backgrounds
      var svg = document.querySelector('.app-sidebar .sidebar-brand svg, .app-sidebar__brand svg, .sidebar .sidebar-brand svg, .navbar-brand svg, .mautic-brand svg, .mautic-brand .mautic-logo-figure, .mautic-brand .mautic-logo-text');
      if (svg){ svg.style.display = 'none'; }
      var logoBlocks = document.querySelectorAll('.app-sidebar .sidebar-brand, .app-sidebar__brand, .sidebar .sidebar-brand, .navbar-brand');
      logoBlocks.forEach(function(el){ el.style.backgroundImage = 'none'; });
      return !!img;
    }catch(e){ return false; }
  }
  onReady(function(){
    var ok = applySidebarLogo();
    if (!ok){
      var tries = 0;
      var iv = setInterval(function(){ tries++; if (applySidebarLogo() || tries>20){ clearInterval(iv); } }, 150);
      try{
        var obs = new MutationObserver(function(){ applySidebarLogo(); });
        obs.observe(document.body, {childList:true, subtree:true});
        setTimeout(function(){ try{obs.disconnect();}catch(e){} }, 5000);
      }catch(e){}
    }
  });
})();
JS;
            $jsSidebar = str_replace('__SIDEBAR_LOGO_URL__', json_encode($sUrl), $jsSidebar);
            $jsSidebar = str_replace('__SIDEBAR_W__', $sW, $jsSidebar);
            $jsSidebar = str_replace('__SIDEBAR_H__', $sH, $jsSidebar);
            $jsSidebar = str_replace('__SIDEBAR_MT__', $sMT, $jsSidebar);
            $jsSidebar = str_replace('__SIDEBAR_MB__', $sMB, $jsSidebar);
            $event->addScriptDeclaration($jsSidebar, 'head', 'app');
        }
    }

    private function buildCss(array $c): string
    {
        $lines = [];

        // Determine if user intended to style beyond login page
        $defaultPrimary = '#3b82f6';
        $defaultHover   = '#1d4ed8';
        $hasSidebar = !empty($c['sidebar_bg']) || !empty($c['sidebar_logo_bg']) || !empty($c['submenu_bg']) || !empty($c['link_text_color']) || !empty($c['link_hover_color']) || !empty($c['link_active_color']) || !empty($c['divider_color']) || !empty($c['submenu_bullet_bg']) || !empty($c['submenu_bullet_shadow']) || !empty($c['provider_left']) || !empty($c['sidebar_logo_url']);
        $hasPrimary = (!empty($c['primary_color']) && strtolower($c['primary_color']) !== $defaultPrimary)
            || (!empty($c['primary_hover']) && strtolower($c['primary_hover']) !== $defaultHover);

        // Primary color overrides (apply only if explicitly set by user OR if sidebar/admin styling exists)
        if ($hasPrimary || $hasSidebar) {
            if (!empty($c['primary_color'])) {
                $p = $c['primary_color'];
                $lines[] = ".btn-primary, .label-primary, .progress-bar-primary{background-color: {$p} !important; border-color: {$p} !important;}";
                // Do not set global anchor color to primary; respect sidebar/link-specific colors
                $lines[] = ".text-primary, .link-primary{color: {$p} !important;}";
                $lines[] = ".navbar-default, .page-header{border-bottom-color: {$p} !important;}";
            }
            if (!empty($c['primary_hover'])) {
                $ph = $c['primary_hover'];
                // Limit hover effects to primary buttons and explicit .link-primary elements
                $lines[] = ".btn-primary:hover{background-color: {$ph} !important; border-color: {$ph} !important;}";
                $lines[] = ".link-primary:hover{color: {$ph} !important;}";
            }
        }

        // Sidebar colors (authenticated UI)
        if (!empty($c['sidebar_bg'])) {
            $bg = $c['sidebar_bg'];
            $targets = implode(', ', [
                '.app-sidebar', '.sidebar', '.mautic-sidebar', '.main-sidebar', '.sidebar-menu', '.app-layout__sidebar',
                '.app-sidebar.sidebar-left', '.sidebar-left', '.sidebar-left .sidebar-content', '.sidebar-content', '.scroll-content', '.scroll-content.slimscroll',
                'nav.nav-sidebar', '.nav-sidebar', '.nav.mt-10', '.sidebar-left-dark', 'aside.app-sidebar.sidebar-left'
            ]);
            $lines[] = "$targets{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            // Stronger specificity and pseudo-elements to defeat theme overlays
            $lines[] = "body.branding-app-active $targets{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = "$targets::before, $targets::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = "body.branding-app-active $targets::before, body.branding-app-active $targets::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            // Cover themes that paint the sidebar via app wrapper pseudo elements
            $lines[] = "#app-wrapper::before, #app-wrapper::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = "body.branding-app-active #app-wrapper::before, body.branding-app-active #app-wrapper::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = ".sidebar-left::before, .sidebar-left::after, .app-sidebar::before, .app-sidebar::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
        }
        if (!empty($c['sidebar_logo_bg'])) {
            $bg = $c['sidebar_logo_bg'];
            $logoTargets = implode(', ', [
                '.sidebar .sidebar-brand', '.app-sidebar .sidebar-brand', '.app-brand', '.sidebar__brand', '.main-sidebar .brand-link',
                '.mautic-brand', '.navbar .mautic-brand', '.navbar-nocollapse .mautic-brand', '.navbar-nocollapse', '#app-header.navbar', '.navbar', '.navbar-default'
            ]);
            $lines[] = "$logoTargets{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = "$logoTargets::before, $logoTargets::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
        }
        if (!empty($c['submenu_bg'])) {
            $bg = $c['submenu_bg'];
            $submenuTargets = implode(', ', [
                '.sidebar .nav .submenu', '.sidebar .submenu', '.nav-sidebar .nav-treeview', '.sidebar-menu .nav-treeview', '.app-sidebar .submenu',
                '.nav-submenu', '.nav-submenu.collapse', '.nav-submenu.in', '.nav-submenu.show', '.sidebar-left .nav-submenu'
            ]);
            $lines[] = "$submenuTargets{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
            $lines[] = ".nav-submenu > li, .nav-submenu.collapse > li, .nav-submenu.show > li{background: {$bg} !important; background-color: {$bg} !important;}";
            $lines[] = ".nav-submenu > li > a, .nav-submenu.collapse > li > a, .nav-submenu.show > li > a{background: {$bg} !important; background-color: {$bg} !important;}";
            $lines[] = "$submenuTargets::before, $submenuTargets::after{background: {$bg} !important; background-color: {$bg} !important; background-image: none !important;}";
        }
        // Submenu hover background (distinct from link color)
        if (!empty($c['submenu_hover_bg'])) {
            $hb = $c['submenu_hover_bg'];
            $lines[] = ".nav-submenu > li > a:hover, .nav-submenu > li > a:focus, .nav-submenu > li > a:active, .nav-submenu .active > a:hover, .sidebar .submenu a:hover, .nav-sidebar .nav-treeview a:hover{background: {$hb} !important; background-color: {$hb} !important;}";
            // Also apply the hover background at LI level (separate hover effect behind the text items)
            $lines[] = ".nav-submenu > li:hover, .nav-submenu > li:focus, .nav-submenu > li:active, .nav-sidebar .nav-treeview > li:hover, .sidebar .submenu > li:hover{background: {$hb} !important; background-color: {$hb} !important;}";
        }
        // Top navbar dropdown backgrounds (separate from sidebar submenu background)
        if (!empty($c['topmenu_bg'])) {
            $tbg = $c['topmenu_bg'];
            $topTargets = implode(', ', [
                '.navbar .dropdown-menu', '.dropdown-menu', '.dropdown-menu .panel', '.dropdown-menu .panel-heading', '.dropdown-menu .panel-body', '.dropdown-menu .scroll-content.slimscroll'
            ]);
            $lines[] = "$topTargets{background: {$tbg} !important; background-color: {$tbg} !important; background-image: none !important;}";
            $lines[] = "$topTargets::before, $topTargets::after{background: {$tbg} !important; background-color: {$tbg} !important; background-image: none !important;}";
        }
        if (!empty($c['topmenu_hover_bg'])) {
            $thb = $c['topmenu_hover_bg'];
            $lines[] = 
                ".navbar .dropdown-menu > li > a:hover, .dropdown-menu > li > a:hover, " .
                ".navbar .dropdown-menu > li > a:focus, .dropdown-menu > li > a:focus, " .
                ".navbar .dropdown-menu > li > a:active, .dropdown-menu > li > a:active, " .
                ".navbar .dropdown-menu > li:hover > a, .dropdown-menu > li:hover > a, " .
                ".navbar .dropdown-menu > li:hover, .dropdown-menu > li:hover, " .
                ".navbar .dropdown-menu > li:focus, .dropdown-menu > li:focus, " .
                ".navbar .dropdown-menu > li.active > a, .dropdown-menu > li.active > a, " .
                ".navbar .dropdown-menu .dropdown-item:hover, .dropdown-menu .dropdown-item:hover, " .
                ".navbar .dropdown-menu .dropdown-item:focus, .dropdown-menu .dropdown-item:focus, " .
                ".navbar .dropdown-menu a[role=menuitem]:hover, .dropdown-menu a[role=menuitem]:hover, " .
                ".navbar .dropdown-menu a[role=menuitem]:focus, .dropdown-menu a[role=menuitem]:focus " .
                "{background: {$thb} !important; background-color: {$thb} !important;}";
        }
        // Top navbar dropdown link colors
        if (!empty($c['topmenu_link_color'])) {
            $tl = $c['topmenu_link_color'];
            $lines[] = ".navbar .dropdown-menu a, .dropdown-menu a{color: {$tl} !important;}";
        }
        if (!empty($c['topmenu_link_hover'])) {
            $tlh = $c['topmenu_link_hover'];
            $lines[] = ".navbar .dropdown-menu a:hover, .dropdown-menu a:hover, .navbar .dropdown-menu a:focus, .dropdown-menu a:focus{color: {$tlh} !important;}";
        }
        if (!empty($c['topmenu_link_active'])) {
            $tla = $c['topmenu_link_active'];
            $lines[] = ".navbar .dropdown-menu a.active, .dropdown-menu .active > a{color: {$tla} !important;}";
        }
        // Top navbar notifications text color
        if (!empty($c['topmenu_notification_text'])) {
            $nt = $c['topmenu_notification_text'];
            $lines[] = "#notifications, #notifications .text-secondary, #notifications .notification, #notifications .panel, #notifications .panel *{color: {$nt} !important;}";
        }
        if (!empty($c['link_text_color'])) {
            $lc = $c['link_text_color'];
            // Scope to top-level sidebar items only; do not affect submenu links
            $lines[] = ".sidebar .nav.mt-10 > li > a, .app-sidebar .nav.mt-10 > li > a, .nav-sidebar > .nav > li > a, .sidebar-menu > .nav > li > a, .app-menu > .nav > li > a, .sidebar .nav.mt-10 > li > a .text, .sidebar .nav.mt-10 > li > a .nav-item-name, .app-sidebar .nav.mt-10 > li > a .text, .app-sidebar .nav.mt-10 > li > a .nav-item-name{color: {$lc} !important;}";
        }
        if (!empty($c['link_hover_color'])) {
            $lhc = $c['link_hover_color'];
            $lines[] = ".sidebar .nav.mt-10 > li > a:hover, .app-sidebar .nav.mt-10 > li > a:hover, .nav-sidebar > .nav > li > a:hover, .sidebar-menu > .nav > li > a:hover, .app-menu > .nav > li > a:hover, .sidebar .nav.mt-10 > li > a:focus, .app-sidebar .nav.mt-10 > li > a:focus, .nav-sidebar > .nav > li > a:focus, .sidebar-menu > .nav > li > a:focus, .app-menu > .nav > li > a:focus, .sidebar .nav.mt-10 > li > a:hover .text, .sidebar .nav.mt-10 > li > a:hover .nav-item-name, .app-sidebar .nav.mt-10 > li > a:hover .text, .app-sidebar .nav.mt-10 > li > a:hover .nav-item-name{color: {$lhc} !important;}";
        }
        if (!empty($c['link_active_color'])) {
            $lac = $c['link_active_color'];
            $lines[] = ".sidebar .nav.mt-10 > li.active > a, .app-sidebar .nav.mt-10 > li.active > a, .nav-sidebar > .nav > li.active > a, .sidebar-menu > .nav > li.active > a, .app-menu > .nav > li.active > a, .sidebar .nav.mt-10 > li > a.active, .app-sidebar .nav.mt-10 > li > a.active{color: {$lac} !important;}";
        }
        // Submenu-specific link colors (override sidebar link colors within submenu only)
        if (!empty($c['submenu_link_color'])) {
            $sml = $c['submenu_link_color'];
            $lines[] = ".nav-submenu a, .nav-submenu > li > a, .sidebar .submenu a, .sidebar .nav .submenu a, .nav-sidebar .nav-treeview a, .nav-submenu a .text, .nav-submenu > li > a .text, .nav-submenu a .nav-item-name, .nav-sidebar .nav-treeview a .text, .nav-sidebar .nav-treeview a .nav-item-name, .sidebar .submenu a .text, .sidebar .submenu a .nav-item-name{color: {$sml} !important;}";
        }
        if (!empty($c['submenu_link_hover'])) {
            $smlh = $c['submenu_link_hover'];
            $lines[] = ".nav-submenu a:hover, .nav-submenu > li > a:hover, .sidebar .submenu a:hover, .nav-sidebar .nav-treeview a:hover, .nav-submenu a:focus, .nav-submenu a:hover .text, .nav-submenu > li > a:hover .text, .nav-submenu a:hover .nav-item-name, .nav-sidebar .nav-treeview a:hover .text, .nav-sidebar .nav-treeview a:hover .nav-item-name, .sidebar .submenu a:hover .text, .sidebar .submenu a:hover .nav-item-name{color: {$smlh} !important;}";
        }
        if (!empty($c['submenu_link_active'])) {
            $smla = $c['submenu_link_active'];
            $lines[] = ".nav-submenu .active > a, .nav-submenu a.active, .sidebar .submenu .active > a, .nav-sidebar .nav-treeview .active > a, .nav-submenu .active > a .text, .nav-submenu a.active .text, .nav-submenu .active > a .nav-item-name, .nav-sidebar .nav-treeview .active > a .text, .nav-sidebar .nav-treeview .active > a .nav-item-name, .sidebar .submenu .active > a .text, .sidebar .submenu .active > a .nav-item-name{color: {$smla} !important;}";
        }
        if (!empty($c['divider_color'])) {
            $dc = $c['divider_color'];
            $lines[] = ".sidebar hr, .sidebar .divider, .nav-sidebar .divider, .sidebar-menu .divider, hr.sidebar-divider{border-color: {$dc} !important;}";
            // Top header and dropdown separators
            $lines[] = "#app-header.navbar, .navbar, .navbar-default{border-bottom-color: {$dc} !important;}";
            $lines[] = ".dropdown-menu hr, .navbar .dropdown-menu hr, .dropdown-menu .panel-heading{border-color: {$dc} !important;}";
        }
        if (!empty($c['submenu_bullet_bg'])) {
            $bbg = $c['submenu_bullet_bg'];
            $lines[] = ".sidebar .submenu .bullet, .nav-sidebar .nav-bullet, .sidebar-menu .nav-bullet{background: {$bbg} !important;}";
        }
        if (!empty($c['submenu_bullet_shadow'])) {
            $bbs = $c['submenu_bullet_shadow'];
            $lines[] = ".sidebar .submenu .bullet, .nav-sidebar .nav-bullet, .sidebar-menu .nav-bullet{box-shadow: 0 0 0 3px {$bbs} !important;}";
        }
        if (isset($c['provider_left']) && $c['provider_left'] !== '') {
            $val = (int) $c['provider_left'];
            $lines[] = ".sidebar .provider, .app-sidebar .provider{left: {$val}px !important;}";
        }

        // Sidebar logo image and size (fallback via CSS in case JS replacement misses)
        if (!empty($c['sidebar_logo_url'])) {
            $w = isset($c['sidebar_logo_width']) && $c['sidebar_logo_width'] !== '' ? (int) $c['sidebar_logo_width'] : null;
            $h = isset($c['sidebar_logo_height']) && $c['sidebar_logo_height'] !== '' ? (int) $c['sidebar_logo_height'] : null;
            $mt = isset($c['sidebar_logo_margin_top']) ? (int) $c['sidebar_logo_margin_top'] : 0;
            $mb = isset($c['sidebar_logo_margin_bottom']) ? (int) $c['sidebar_logo_margin_bottom'] : 0;
            $size = '';
            if ($w) { $size .= "width: {$w}px;"; }
            if ($h) { $size .= "height: {$h}px;"; }
            $lines[] = ".sidebar .sidebar-brand img, .navbar-brand img, .app-brand img, .sidebar__brand img, .main-sidebar .brand-link img, .mautic-brand img{content: url('{$c['sidebar_logo_url']}'); {$size} margin-top: {$mt}px; margin-bottom: {$mb}px;}";
            $lines[] = ".sidebar .sidebar-brand svg, .navbar-brand svg, .app-brand svg, .sidebar__brand svg, .main-sidebar .brand-link svg, .mautic-brand svg, .mautic-brand .mautic-logo-figure, .mautic-brand .mautic-logo-text{display:none !important;}";
        }

        // Login logo image and size
        if (!empty($c['login_logo_url'])) {
            $w = isset($c['login_logo_width']) && $c['login_logo_width'] !== '' ? (int) $c['login_logo_width'] : null;
            $h = isset($c['login_logo_height']) && $c['login_logo_height'] !== '' ? (int) $c['login_logo_height'] : null;
            $mt = isset($c['login_logo_margin_top']) ? (int) $c['login_logo_margin_top'] : 0;
            $mb = isset($c['login_logo_margin_bottom']) ? (int) $c['login_logo_margin_bottom'] : 0;
            $size = '';
            if ($w) { $size .= "width: {$w}px;"; }
            if ($h) { $size .= "height: {$h}px;"; }
            $lines[] = ".login .brand img, .login .logo img{content: url('{$c['login_logo_url']}'); {$size} margin-top: {$mt}px; margin-bottom: {$mb}px;}";
        }

        // Login-specific text and link colors
        if (!empty($c['login_text_color'])) {
            $lt = $c['login_text_color'];
            $containers = "body.login, body[class*='login'], .login-page, .app-login, .auth, .authentication, .auth-page, .mautic-login";
            // Base containers
            $lines[] = "{$containers}{color: {$lt} !important;}";
            // Apply to most descendants except links/buttons (links have their own rules)
            $desc = "{$containers} *:not(a):not(.btn):not(button)";
            $lines[] = "{$desc}{color: {$lt} !important;}";
            // Headings and paragraphs often have their own styles; override explicitly
            $lines[] = "{$containers} h1, {$containers} h2, {$containers} h3, {$containers} h4, {$containers} h5, {$containers} h6, {$containers} p, {$containers} label, {$containers} span, {$containers} small{color: {$lt} !important;}";
            // Common labels/help/help-block/small text on login forms
            $lines[] = ".login .form-group label, .login .help-block, .login small, .login .text-muted, .login .text-secondary, .login-page .form-group label, .app-login .form-group label, .auth .form-group label{color: {$lt} !important;}";
            // Inputs text and placeholders
            $lines[] = ".login input, .login-page input, .app-login input, .auth input{color: {$lt} !important;}";
            $lines[] = ".login input::placeholder, .login-page input::placeholder, .app-login input::placeholder, .auth input::placeholder{color: {$lt} !important; opacity: 0.8;}";
            $lines[] = ".login input::-webkit-input-placeholder, .login-page input::-webkit-input-placeholder, .app-login input::-webkit-input-placeholder, .auth input::-webkit-input-placeholder{color: {$lt} !important; opacity: 0.8;}";
            $lines[] = ".login input::-moz-placeholder, .login-page input::-moz-placeholder, .app-login input::-moz-placeholder, .auth input::-moz-placeholder{color: {$lt} !important; opacity: 0.8;}";
            $lines[] = ".login input:-ms-input-placeholder, .login-page input:-ms-input-placeholder, .app-login input:-ms-input-placeholder, .auth input:-ms-input-placeholder{color: {$lt} !important; opacity: 0.8;}";
        }
        if (!empty($c['login_link_color'])) {
            $ll = $c['login_link_color'];
            $lines[] = ".login a:link, .login a:visited, .login-page a:link, .login-page a:visited, body.login a:link, body.login a:visited, .app-login a:link, .app-login a:visited, .auth a:link, .auth a:visited{color: {$ll} !important;}";
        }
        if (!empty($c['login_link_hover_color'])) {
            $lh = $c['login_link_hover_color'];
            $lines[] = ".login a:hover, .login-page a:hover, body.login a:hover, .app-login a:hover, .auth a:hover{color: {$lh} !important;}";
        }

        return implode("\n", $lines);
    }

    private function loadConfig(): array
    {
        // Read the saved JSON under <projectRoot>/media/branding/config.json
        // __DIR__ = /data/web/mautic/plugins/MauticBrandingBundle/EventListener
        // Going up 3 levels gets us to project root: /data/web/mautic
        $root = realpath(__DIR__.'/../../../') ?: __DIR__.'/../../../';
        $jsonPath = rtrim($root, '/').'/media/branding/config.json';
        if (is_readable($jsonPath)) {
            $data = json_decode((string) file_get_contents($jsonPath), true);
            return is_array($data) ? $data : [];
        }
        return [];
    }
}
