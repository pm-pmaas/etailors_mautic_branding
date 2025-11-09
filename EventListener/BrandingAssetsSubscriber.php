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
  onReady(function(){
    try {
      // Only act on login pages
      var isLogin = document.body && (document.body.classList.contains('login') || document.querySelector('.login-page, .app-login, form[action*="login"], form[name*="login"]'));
      if (!isLogin) return;
      // Locate footer element that holds the copyright text
      var footerEl = document.querySelector('.app-login__copyright, .login .footer, .login footer, body.login .footer, .login-page .footer, .login-page footer, footer.footer, .login-footer, .text-secondary');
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
    } catch(e) { /* noop */ }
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

        if (!empty($config['favicon_url'])) {
            $link = sprintf('<link rel=\"icon\" type=\"image/x-icon\" href=\"%s\" />', htmlspecialchars($config['favicon_url'], ENT_QUOTES));
            // Inject favicon via app context; it renders on all pages
            $event->addCustomDeclaration($link, 'head', 'app');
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
                $lines[] = ".text-primary, a, .link-primary{color: {$p} !important;}";
                $lines[] = ".navbar-default, .page-header{border-bottom-color: {$p} !important;}";
            }
            if (!empty($c['primary_hover'])) {
                $ph = $c['primary_hover'];
                $lines[] = ".btn-primary:hover, a:hover{background-color: {$ph} !important; color: {$ph} !important; border-color: {$ph} !important;}";
            }
        }

        // Sidebar colors
        if (!empty($c['sidebar_bg'])) {
            $lines[] = ".app-sidebar, .sidebar, .mautic-sidebar{background: {$c['sidebar_bg']} !important;}";
        }
        if (!empty($c['sidebar_logo_bg'])) {
            $lines[] = ".sidebar .sidebar-brand, .app-sidebar .sidebar-brand{background: {$c['sidebar_logo_bg']} !important;}";
        }
        if (!empty($c['submenu_bg'])) {
            $lines[] = ".sidebar .nav .submenu, .sidebar .submenu{background: {$c['submenu_bg']} !important;}";
        }
        if (!empty($c['link_text_color'])) {
            $lines[] = ".sidebar a, .sidebar .nav > li > a{color: {$c['link_text_color']} !important;}";
        }
        if (!empty($c['link_hover_color'])) {
            $lines[] = ".sidebar a:hover, .sidebar .nav > li > a:hover{color: {$c['link_hover_color']} !important;}";
        }
        if (!empty($c['link_active_color'])) {
            $lines[] = ".sidebar .nav > li.active > a, .sidebar .nav > li > a.active{color: {$c['link_active_color']} !important;}";
        }
        if (!empty($c['divider_color'])) {
            $lines[] = ".sidebar hr, .sidebar .divider{border-color: {$c['divider_color']} !important;}";
        }
        if (!empty($c['submenu_bullet_bg'])) {
            $lines[] = ".sidebar .submenu .bullet{background: {$c['submenu_bullet_bg']} !important;}";
        }
        if (!empty($c['submenu_bullet_shadow'])) {
            $lines[] = ".sidebar .submenu .bullet{box-shadow: 0 0 0 3px {$c['submenu_bullet_shadow']} !important;}";
        }
        if (isset($c['provider_left']) && $c['provider_left'] !== '') {
            $val = (int) $c['provider_left'];
            $lines[] = ".sidebar .provider{left: {$val}px !important;}";
        }

        // Sidebar logo image and size
        if (!empty($c['sidebar_logo_url'])) {
            $w = isset($c['sidebar_logo_width']) && $c['sidebar_logo_width'] !== '' ? (int) $c['sidebar_logo_width'] : null;
            $h = isset($c['sidebar_logo_height']) && $c['sidebar_logo_height'] !== '' ? (int) $c['sidebar_logo_height'] : null;
            $mt = isset($c['sidebar_logo_margin_top']) ? (int) $c['sidebar_logo_margin_top'] : 0;
            $mb = isset($c['sidebar_logo_margin_bottom']) ? (int) $c['sidebar_logo_margin_bottom'] : 0;
            $size = '';
            if ($w) { $size .= "width: {$w}px;"; }
            if ($h) { $size .= "height: {$h}px;"; }
            $lines[] = ".sidebar .sidebar-brand img, .navbar-brand img{content: url('{$c['sidebar_logo_url']}'); {$size} margin-top: {$mt}px; margin-bottom: {$mb}px;}";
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
