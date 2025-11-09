<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBrandingBundle\Controller;

use Mautic\CoreBundle\Controller\CommonController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class BrandingController extends CommonController
{
    private function getConfigPath(): string
    {
        $root = realpath(__DIR__.'/../../../'); // project root (/data/web/mautic)
        $media = $root.'/media';
        return $media.'/branding/config.json';
    }

    private function loadConfig(): array
    {
        $path = $this->getConfigPath();
        if (is_readable($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            return is_array($data) ? $data : [];
        }
        return [];
    }

    private function saveConfig(array $data): void
    {
        $path = $this->getConfigPath();
        $dir  = dirname($path);
        $fs   = new Filesystem();
        if (!$fs->exists($dir)) {
            $fs->mkdir($dir, 0775);
        }
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function moveUpload(?UploadedFile $file, string $prefix, string $basePath = ''): ?string
    {
        if (!$file) {
            return null;
        }
        if (!$file->isValid()) {
            return null;
        }
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $allowed = ['png','jpg','jpeg','svg','ico'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        $root = realpath(__DIR__.'/../../../');
        $mediaDir = $root.'/media';
        $targetDir = $mediaDir.'/branding';
        // Ensure the target directory exists (robustly create with proper permissions)
        if (!is_dir($targetDir)) {
            // Try native mkdir first (recursive)
            @mkdir($targetDir, 0775, true);
            // Fallback to Symfony Filesystem if still not present
            if (!is_dir($targetDir)) {
                $fs = new Filesystem();
                $fs->mkdir($targetDir, 0775);
            }
        }
        if (!is_dir($targetDir) || !is_writable($targetDir)) {
            // Cannot store file; abort
            return null;
        }
        $name = sprintf('%s_%s.%s', $prefix, date('Ymd_His'), $ext);
        try {
            $file->move($targetDir, $name);
        } catch (\Throwable $e) {
            return null;
        }
        // Ensure file is world-readable
        @chmod($targetDir.'/'.$name, 0664);
        // public URL under basePath + /media
        $bp = rtrim($basePath, '/');
        if ($bp === '/' || $bp === '') {
            $bp = '';
        }
        return $bp.'/media/branding/'.$name;
    }

    public function indexAction(Request $request): Response
    {
        $config = $this->loadConfig();

        if ($request->isMethod('POST')) {
            $input = $request->request;
            $files = $request->files;

            // Ensure media/branding directory exists before any upload attempts
            $root = realpath(__DIR__.'/../../../');
            $mediaDir = $root.'/media';
            $targetDir = $mediaDir.'/branding';
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0775, true);
            }
            if (!is_dir($targetDir)) {
                $fs = new Filesystem();
                try { $fs->mkdir($targetDir, 0775); } catch (\Throwable $e) {}
            }
            if (!is_dir($targetDir) || !is_writable($targetDir)) {
                $this->addFlash('warning', sprintf('Branding media folder not writable: %s', $targetDir));
            }

            // Reset all settings to defaults
            if ($input->has('reset')) {
                $fs = new Filesystem();
                $path = $this->getConfigPath();
                if ($fs->exists($path)) {
                    $fs->remove($path);
                }
                $this->addFlash('notice', 'Branding settings have been reset to defaults.');

                return $this->redirect($this->generateUrl('mautic_branding_index'));
            }

            $config['company_name']   = trim((string) $input->get('company_name', $config['company_name'] ?? ''));
            $config['footer_prefix']  = trim((string) $input->get('footer_prefix', $config['footer_prefix'] ?? ''));
            $config['footer_suffix']  = trim((string) $input->get('footer_suffix', $config['footer_suffix'] ?? ''));
            $config['footer_text']    = trim((string) $input->get('footer_text', $config['footer_text'] ?? ''));

            // Login-specific colors
            $config['login_text_color']             = trim((string) $input->get('login_text_color', $config['login_text_color'] ?? ''));
            $config['login_link_color']             = trim((string) $input->get('login_link_color', $config['login_link_color'] ?? ''));
            $config['login_link_hover_color']       = trim((string) $input->get('login_link_hover_color', $config['login_link_hover_color'] ?? ''));
            $config['login_button_text_color']      = trim((string) $input->get('login_button_text_color', $config['login_button_text_color'] ?? ''));
            $config['login_button_text_hover_color']= trim((string) $input->get('login_button_text_hover_color', $config['login_button_text_hover_color'] ?? ''));

            $config['primary_color']  = trim((string) $input->get('primary_color', $config['primary_color'] ?? ''));
            $config['primary_hover']  = trim((string) $input->get('primary_hover', $config['primary_hover'] ?? ''));

            $config['sidebar_logo_bg']     = trim((string) $input->get('sidebar_logo_bg', $config['sidebar_logo_bg'] ?? ''));
            $config['sidebar_bg']          = trim((string) $input->get('sidebar_bg', $config['sidebar_bg'] ?? ''));
            $config['submenu_bg']          = trim((string) $input->get('submenu_bg', $config['submenu_bg'] ?? ''));
            $config['submenu_hover_bg']    = trim((string) $input->get('submenu_hover_bg', $config['submenu_hover_bg'] ?? ''));
            // Submenu-specific link colors (override sidebar link colors within submenu only)
            $config['submenu_link_color']  = trim((string) $input->get('submenu_link_color', $config['submenu_link_color'] ?? ''));
            $config['submenu_link_hover']  = trim((string) $input->get('submenu_link_hover', $config['submenu_link_hover'] ?? ''));
            $config['submenu_link_active'] = trim((string) $input->get('submenu_link_active', $config['submenu_link_active'] ?? ''));

            $config['link_text_color']     = trim((string) $input->get('link_text_color', $config['link_text_color'] ?? ''));
            $config['link_hover_color']    = trim((string) $input->get('link_hover_color', $config['link_hover_color'] ?? ''));
            $config['link_active_color']   = trim((string) $input->get('link_active_color', $config['link_active_color'] ?? ''));
            $config['divider_color']       = trim((string) $input->get('divider_color', $config['divider_color'] ?? ''));
            $config['submenu_bullet_bg']   = trim((string) $input->get('submenu_bullet_bg', $config['submenu_bullet_bg'] ?? ''));
            $config['submenu_bullet_shadow'] = trim((string) $input->get('submenu_bullet_shadow', $config['submenu_bullet_shadow'] ?? ''));
            $config['provider_left']       = (string) $input->get('provider_left', $config['provider_left'] ?? '');

            // Top navbar dropdown (submenu) colors
            $config['topmenu_bg']            = trim((string) $input->get('topmenu_bg', $config['topmenu_bg'] ?? ''));
            $config['topmenu_hover_bg']      = trim((string) $input->get('topmenu_hover_bg', $config['topmenu_hover_bg'] ?? ''));
            $config['topmenu_link_color']    = trim((string) $input->get('topmenu_link_color', $config['topmenu_link_color'] ?? ''));
            $config['topmenu_link_hover']    = trim((string) $input->get('topmenu_link_hover', $config['topmenu_link_hover'] ?? ''));
            $config['topmenu_link_active']   = trim((string) $input->get('topmenu_link_active', $config['topmenu_link_active'] ?? ''));
            $config['topmenu_notification_text'] = trim((string) $input->get('topmenu_notification_text', $config['topmenu_notification_text'] ?? ''));

            // Normalize primary defaults only: keep sidebar-specific values even if they equal theme defaults.
            // This prevents stripping user choices like #111214 for sidebar background.
            $primaryDefaults = [
                'primary_color' => '#3b82f6',
                'primary_hover' => '#1d4ed8',
            ];
            foreach ($primaryDefaults as $k => $def) {
                if (isset($config[$k]) && strtolower((string)$config[$k]) === strtolower($def)) {
                    $config[$k] = '';
                }
            }

            foreach (['sidebar_logo','login_logo'] as $key) {
                $config[$key.'_width']  = (string) $input->get($key.'_width', $config[$key.'_width'] ?? '');
                $config[$key.'_height'] = (string) $input->get($key.'_height', $config[$key.'_height'] ?? '');
                $config[$key.'_margin_top'] = (string) $input->get($key.'_margin_top', $config[$key.'_margin_top'] ?? '');
                $config[$key.'_margin_bottom'] = (string) $input->get($key.'_margin_bottom', $config[$key.'_margin_bottom'] ?? '');
            }

            // Handle uploads
            $basePath = $request->getBasePath();
            $sf = $files->get('sidebar_logo_file');
            $sidebarLogo = $this->moveUpload($sf, 'sidebar_logo', $basePath);
            if ($sidebarLogo) {
                $config['sidebar_logo_url'] = $sidebarLogo;
            } elseif ($sf instanceof UploadedFile) {
                $this->addFlash('warning', 'Sidebar logo upload failed or file type not allowed.');
            } else {
                // No new file uploaded: keep existing value if provided via hidden field
                $existingSidebarLogo = trim((string) $input->get('sidebar_logo_url_current', ''));
                if ($existingSidebarLogo !== '') {
                    $config['sidebar_logo_url'] = $existingSidebarLogo;
                }
            }
            $lf = $files->get('login_logo_file');
            $loginLogo = $this->moveUpload($lf, 'login_logo', $basePath);
            if ($loginLogo) {
                $config['login_logo_url'] = $loginLogo;
            } elseif ($lf instanceof UploadedFile) {
                $this->addFlash('warning', 'Login logo upload failed or file type not allowed.');
            }
            $ff = $files->get('favicon_file');
            $favicon = $this->moveUpload($ff, 'favicon', $basePath);
            if ($favicon) {
                $config['favicon_url'] = $favicon;
            } elseif ($ff instanceof UploadedFile) {
                $this->addFlash('warning', 'Favicon upload failed or file type not allowed.');
            }

            $this->saveConfig($config);
            $this->addFlash('notice', $this->translator->trans('mautic.core.notice.updated', ['%name%' => 'Branding']));

            // Redirect to avoid resubmission
            return $this->redirect($this->generateUrl('mautic_branding_index'));
        }

        $viewParams = [
            'title'   => 'Mautic Branding',
            'config'  => $config,
        ];

        return $this->delegateView([
            'viewParameters'  => $viewParams,
            'contentTemplate' => '@MauticBranding/Branding/index.html.twig',
            'passthroughVars' => [
                'activeLink'    => '#mautic_branding_index',
                'mauticContent' => 'branding',
            ],
        ]);
    }
}
