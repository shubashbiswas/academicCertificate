<?php
/**
 * @file plugins/generic/academicCertificate/controllers/CertificateStudioHandler.php
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * @class CertificateStudioHandler
 * @ingroup plugins_generic_academicCertificate
 *
 * @brief Dedicated backend management page for Academic Certificate Studio (OJS 3.5 LTS)
 */

namespace APP\plugins\generic\academicCertificate\controllers;

use APP\handler\Handler;
use APP\template\TemplateManager;
use PKP\plugins\PluginRegistry;
use PKP\security\Role;
use PKP\security\authorization\ContextAccessPolicy;

class CertificateStudioHandler extends Handler {

    /** @var bool Render inside the OJS 3.5 backend shell */
    public $_isBackendPage = true;

    /** @var object|null AcademicCertificatePlugin */
    private $plugin;

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        $this->addRoleAssignment(
            array(Role::ROLE_ID_MANAGER, Role::ROLE_ID_SITE_ADMIN),
            array('index', 'save')
        );
    }

    /**
     * @copydoc PKPHandler::authorize()
     */
    public function authorize($request, &$args, $roleAssignments) {
        $this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    /**
     * Inject plugin instance from LoadHandler.
     *
     * @param object $plugin
     */
    public function setPlugin($plugin) {
        $this->plugin = $plugin;
    }

    /**
     * Resolve plugin instance lazily if needed.
     *
     * @return object|null
     */
    private function getPlugin() {
        if ($this->plugin) {
            return $this->plugin;
        }
        foreach (array('academiccertificateplugin', 'academicCertificate') as $name) {
            $plugin = PluginRegistry::getPlugin('generic', $name);
            if ($plugin) {
                $this->plugin = $plugin;
                return $this->plugin;
            }
        }
        $this->plugin = PluginRegistry::loadPlugin('generic', 'academicCertificate');
        return $this->plugin;
    }

    /**
     * Display the dedicated Certificate Studio page.
     *
     * @param array $args
     * @param \APP\core\Request $request
     */
    public function index($args, $request) {
        $plugin = $this->getPlugin();
        $context = $request->getContext();
        if (!$plugin || !$context) {
            http_response_code(404);
            return;
        }

        $plugin->addLocaleData();
        $plugin->ensurePluginSchema();
        $plugin->registerCertificateDao();

        require_once(dirname(__DIR__) . '/classes/CertificateLayout.php');
        require_once(dirname(__DIR__) . '/classes/form/CertificateSettingsForm.php');

        $form = new \APP\plugins\generic\academicCertificate\classes\form\CertificateSettingsForm($plugin, (int) $context->getId());
        $form->initData();

        $saved = (string) $request->getUserVar('saved') === '1';
        $this->renderStudioPage($request, $plugin, $form, $saved, false);
    }

    /**
     * Handle POST submission (including background image uploads) and redirect back cleanly.
     *
     * @param array $args
     * @param \APP\core\Request $request
     */
    public function save($args, $request) {
        $plugin = $this->getPlugin();
        $context = $request->getContext();
        if (!$plugin || !$context) {
            http_response_code(404);
            return;
        }

        $plugin->addLocaleData();
        $plugin->ensurePluginSchema();
        $plugin->registerCertificateDao();

        require_once(dirname(__DIR__) . '/classes/CertificateLayout.php');
        require_once(dirname(__DIR__) . '/classes/form/CertificateSettingsForm.php');

        $form = new \APP\plugins\generic\academicCertificate\classes\form\CertificateSettingsForm($plugin, (int) $context->getId());
        $form->readInputData();

        if ($form->validate()) {
            $form->execute();
            $dispatcher = $request->getDispatcher();
            $request->redirectUrl(
                $dispatcher->url($request, \PKP\core\PKPApplication::ROUTE_PAGE, null, 'certificateStudio', 'index', null, array('saved' => '1'))
            );
            return;
        }

        $this->renderStudioPage($request, $plugin, $form, false, true);
    }

    /**
     * Render the Certificate Studio template inside OJS's backend layout.
     *
     * @param \APP\core\Request $request
     * @param object $plugin
     * @param \APP\plugins\generic\academicCertificate\classes\form\CertificateSettingsForm $form
     * @param bool $saved
     * @param bool $hasValidationErrors
     */
    private function renderStudioPage($request, $plugin, $form, bool $saved, bool $hasValidationErrors) {
        $this->setupTemplate($request);

        $templateMgr = TemplateManager::getManager($request);
        $dispatcher = $request->getDispatcher();
        $pluginUrl = $request->getBaseUrl() . '/' . str_replace('\\', '/', $plugin->getPluginPath());

        $templateMgr->addStyleSheet(
            'acmTailwind',
            $pluginUrl . '/css/acm-tailwind.css',
            array('contexts' => array('backend'))
        );
        $templateMgr->addStyleSheet(
            'acmCertificateDesigner',
            $pluginUrl . '/css/certificateDesigner.css',
            array('contexts' => array('backend'))
        );
        $templateMgr->addJavaScript(
            'acmCertificateDesigner',
            $pluginUrl . '/js/certificateDesigner.js',
            array('contexts' => array('backend'))
        );

        $templateMgr->assign(array(
            'isStandaloneStudio' => true,
            'studioSaved' => $saved,
            'studioValidationError' => $hasValidationErrors,
            'studioFormAction' => $dispatcher->url($request, \PKP\core\PKPApplication::ROUTE_PAGE, null, 'certificateStudio', 'save'),
        ));

        $studioContent = $form->fetch($request);

        $templateMgr->assign(array(
            'pageTitle' => __('plugins.generic.academicCertificate.studio.title'),
            'pageWidth' => 'wide',
            'breadcrumbs' => array(
                array(
                    'id' => 'plugins',
                    'name' => __('plugins.generic.academicCertificate.studio.backToPlugins'),
                    'url' => $dispatcher->url($request, \PKP\core\PKPApplication::ROUTE_PAGE, null, 'management', 'settings', array('website'), null, 'plugins'),
                ),
                array(
                    'id' => 'certificateStudio',
                    'name' => __('plugins.generic.academicCertificate.studio.title'),
                ),
            ),
            'studioContent' => $studioContent,
        ));

        $templateFile = dirname(__DIR__) . '/templates/certificateStudio.tpl';
        try {
            $templateMgr->display($plugin->getTemplateResource('certificateStudio.tpl'));
        } catch (\Throwable $e) {
            $templateMgr->display('file:' . $templateFile);
        }
    }
}
