<?php

namespace REDCapEntity;

use HtmlPage;
use REDCap;
use RCView;

abstract class Page {
    protected $jsFiles = [];
    protected $jsSettings = [];
    protected $cssFiles = [];

    abstract protected function renderPageBody();

    function render($context, $title, $icon) {
        if (
            !in_array($context, $this->getValidContexts(), true) ||
            ($context === 'project' && !defined('PROJECT_ID')) ||
            !$this->checkPermissions($context)
        ) {
            redirect(APP_PATH_WEBROOT_PARENT);
            return;
        }

        $title = RCView::img(['src' => APP_PATH_IMAGES . $icon . '.png']) . ' ' . REDCap::escapeHtml($title);

        switch ($context) {
            case 'control_center':
                $title = RCView::h4([], $title);
                $header_path = 'ControlCenter/header.php';
                $footer_path = 'ControlCenter/footer.php';

                break;

            case 'project':
                $title = RCView::div(['class' => 'projhdr'], $title);
                $header_path = 'ProjectGeneral/header.php';
                $footer_path = 'ProjectGeneral/footer.php';

                break;

            case 'global':
                $objHtmlPage = new HtmlPage();
                $objHtmlPage->addExternalJS(APP_PATH_JS . 'base.js');
                $objHtmlPage->addStylesheet('jquery-ui.min.css', 'screen,print');
                $objHtmlPage->addStylesheet('style.css', 'screen,print');
                $objHtmlPage->addStylesheet('home.css', 'screen,print');
                $objHtmlPage->PrintHeader();

                $title =  RCView::div(['class' => 'projhdr'], $title);
                $header_path =  'Views' . DS . 'HomeTabs.php';

                break;

            default:
                return;
        }

        extract($GLOBALS);

        include_once APP_PATH_DOCROOT . $header_path;
        echo $title;

        $this->renderPageBody();
        $this->loadPageScripts();
        $this->loadPageStyles();

        if ($context == 'global') {
            $objHtmlPage->PrintFooter();
        }
        else {
            include_once APP_PATH_DOCROOT . $footer_path;
        }
    }

    protected function checkPermissions($context) {
        return defined('SUPER_USER') && SUPER_USER;
    }

    protected function getValidContexts() {
        return ['project', 'global', 'control_center'];
    }

    protected function getEntityCsrfToken() {
        if (empty($_SESSION['redcap_entity_csrf_token']) || !is_string($_SESSION['redcap_entity_csrf_token'])) {
            $_SESSION['redcap_entity_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['redcap_entity_csrf_token'];
    }

    protected function getCsrfTokenInput() {
        return RCView::hidden([
            'name' => 'redcap_entity_csrf_token',
            'value' => $this->getEntityCsrfToken(),
        ]);
    }

    protected function checkCsrfToken() {
        // Use a module-owned session token because REDCap 17.6.7+ rotates and unsets
        // $_POST['redcap_csrf_token'] / $_GET['redcap_csrf_token'] before EM pages run.
        $submitted = $_POST['redcap_entity_csrf_token'] ?? '';
        $expected = $_SESSION['redcap_entity_csrf_token'] ?? '';
        if (!is_string($submitted) || $submitted === '' || !is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, $submitted);
    }

    protected function getSafeReturnUrl($url) {
        if (!is_string($url) || $url === '') {
            return null;
        }

        // Reject control characters (including CR/LF and NUL) and backslashes.
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return null;
        }

        // Allow same-origin relative paths starting with a single '/'.
        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            return $url;
        }

        // Allow absolute URLs strictly matching APP_PATH_WEBROOT_FULL scheme + host (+ port).
        if (defined('APP_PATH_WEBROOT_FULL')) {
            $target = parse_url($url);
            $base = parse_url(APP_PATH_WEBROOT_FULL);
            if (
                is_array($target) &&
                is_array($base) &&
                !empty($target['scheme']) &&
                !empty($target['host']) &&
                !empty($base['scheme']) &&
                !empty($base['host']) &&
                empty($target['user']) &&
                empty($target['pass']) &&
                in_array(strtolower($target['scheme']), ['http', 'https'], true) &&
                strtolower($target['scheme']) === strtolower($base['scheme']) &&
                strtolower($target['host']) === strtolower($base['host']) &&
                ($target['port'] ?? null) === ($base['port'] ?? null)
            ) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Includes JS files and settings.
     */
    protected function loadPageScripts() {
        foreach ($this->jsSettings as $key => $setting) {
            echo '<script>' . $key . ' = ' . json_encode($setting, JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS) . ';</script>';
        }

        foreach ($this->jsFiles as $path) {
            echo '<script src="' . $path . '"></script>';
        }

        $this->jsFiles = [];
        $this->jsSettings = [];
    }

    /**
     * Includes CSS files.
     */
    protected function loadPageStyles() {
        foreach ($this->cssFiles as $path) {
            echo '<link rel="stylesheet" href="' . $path . '">';
        }

        $this->cssFiles = [];
    }
}
