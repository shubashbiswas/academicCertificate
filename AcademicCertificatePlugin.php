<?php
/**
 * @file plugins/generic/academicCertificate/AcademicCertificatePlugin.php
 *
 * Copyright (c) 2024
 * Distributed under the GNU GPL v3.
 *
 * @class AcademicCertificatePlugin
 * @ingroup plugins_generic_academicCertificate
 *
 * @brief Academic Certificate Manager for OJS — PDF certificates for reviewers, authors, and editors (OJS 3.5 LTS)
 */

namespace APP\plugins\generic\academicCertificate;

use PKP\plugins\GenericPlugin;
use PKP\db\DAORegistry;
use PKP\plugins\Hook;
use PKP\config\Config;
use APP\core\Application;
use APP\template\TemplateManager;
use Exception;
use Throwable;

class AcademicCertificatePlugin extends GenericPlugin {

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null) {
        $success = parent::register($category, $path, $mainContextId);

        if ($success) {
            $this->registerPluginRegistryHooks($category);
            $this->registerLegacyPluginAlias($category);
        }

        if ($success && $this->getEnabled($mainContextId)) {
            try {
                // OJS 3.3: migration runs only on fresh OJS install (Installer::postInstall),
                // not when enabling the plugin later — ensure tables exist.
                $this->ensurePluginSchema();
                $this->registerCertificateDao();
                $this->addLocaleData();
                require_once($this->getPluginPath() . '/classes/services/CertificateNavigationMenuService.php');
                \APP\plugins\generic\academicCertificate\classes\services\CertificateNavigationMenuService::registerHooks();

                // Register hooks - use Hook class for OJS 3.4+, HookRegistry for OJS 3.3
                if (class_exists('PKP\plugins\Hook')) {
                    Hook::register('LoadHandler', array($this, 'setupHandler'));
                    Hook::register('TemplateManager::display', array($this, 'addCertificateButton'));
                    Hook::register('TemplateManager::display', array($this, 'addProfileCertificatesLink'));
                    Hook::register('TemplateManager::setupBackendPage', array($this, 'addBackendMenuItem'));
                    // OJS 3.5+ review completion hook (ReviewAssignment::edit)
                    Hook::register('ReviewAssignment::edit', array($this, 'handleReviewAssignmentEdit'));
                    Hook::register('reviewassignmentdao::_updateobject', array($this, 'handleReviewComplete'));

                    // Register Mailable for OJS 3.5+ email system
                    if (class_exists('PKP\mail\Mailable')) {
                        Hook::register('Mailer::Mailables', array($this, 'addMailable'));
                    }
                } else {
                    \HookRegistry::register('LoadHandler', array($this, 'setupHandler'));
                    \HookRegistry::register('TemplateManager::display', array($this, 'addCertificateButton'));
                    \HookRegistry::register('TemplateManager::display', array($this, 'addProfileCertificatesLink'));
                    \HookRegistry::register('reviewassignmentdao::_updateobject', array($this, 'handleReviewComplete'));
                }
            } catch (\Throwable $e) {
                error_log('AcademicCertificate: Error during plugin registration: ' . $e->getMessage());
                // Still return $success — plugin is registered but may not be fully functional
            }
        }

        return $success;
    }

    /**
     * Map pre-rename plugin registry keys to this instance (admin settings URLs).
     */
    private function registerLegacyPluginAlias($category) {
        if ($category !== 'generic') {
            return;
        }
        $plugins =& $this->getPluginRegistryMap($category);
        $plugins['academiccertificateplugin'] = $this;
        $plugins['reviewercertificateplugin'] = $this;
    }

    /** @var bool */
    private static $registryHooksRegistered = false;

    /**
     * Drop legacy reviewerCertificate folders from scans; keep registry aliases fresh.
     */
    private function registerPluginRegistryHooks($category) {
        if ($category !== 'generic' || self::$registryHooksRegistered) {
            return;
        }
        self::$registryHooksRegistered = true;

        $loadCategoryHook = array($this, 'filterLegacyPluginFolders');
        $categoryLoadedHook = array($this, 'normalizePluginRegistry');

        if (class_exists('PKP\plugins\Hook')) {
            if (method_exists('PKP\plugins\Hook', 'add')) {
                Hook::add('PluginRegistry::loadCategory', $loadCategoryHook);
                Hook::add('PluginRegistry::categoryLoaded::generic', $categoryLoadedHook);
            } else {
                Hook::register('PluginRegistry::loadCategory', $loadCategoryHook);
                Hook::register('PluginRegistry::categoryLoaded::generic', $categoryLoadedHook);
            }
        } elseif (class_exists('HookRegistry', false)) {
            \HookRegistry::register('PluginRegistry::loadCategory', $loadCategoryHook);
            \HookRegistry::register('PluginRegistry::categoryLoaded::generic', $categoryLoadedHook);
        }
    }

    /**
     * @param string $hookName
     * @param array $params
     * @return bool
     */
    public function filterLegacyPluginFolders($hookName, $params) {
        if ($params[0] !== 'generic') {
            return false;
        }
        $plugins =& $params[1];
        foreach ($plugins as $seq => $entries) {
            foreach ($entries as $path => $plugin) {
                if ($this->isLegacyCertificatePluginPath($path)) {
                    unset($plugins[$seq][$path]);
                }
            }
        }
        return false;
    }

    /**
     * @param string $hookName
     * @param array $args Hook arguments wrapping [&$plugins]
     * @return bool
     */
    public function normalizePluginRegistry($hookName, $args = array()) {
        $plugins =& $this->getPluginRegistryMap('generic');
        if (is_array($args) && isset($args[0]) && is_array($args[0])) {
            $plugins =& $args[0];
        }
        if (is_array($plugins)) {
            foreach ($plugins as $name => $plugin) {
                if (!is_object($plugin) || !method_exists($plugin, 'getPluginPath')) {
                    continue;
                }
                if ($this->isLegacyCertificatePluginPath($plugin->getPluginPath())) {
                    unset($plugins[$name]);
                }
            }
            $plugins['academiccertificateplugin'] = $this;
            $plugins['reviewercertificateplugin'] = $this;
        }
        return false;
    }

    /**
     * @param string $path
     * @return bool
     */
    private function isLegacyCertificatePluginPath($path) {
        $folder = basename(str_replace('\\', '/', $path));
        return (bool) preg_match('/^reviewerCertificate(\.|$)/i', $folder);
    }

    /**
     * @param string $category
     * @return array
     */
    private function &getPluginRegistryMap($category) {
        if (class_exists('PKP\plugins\PluginRegistry')) {
            return \PKP\plugins\PluginRegistry::getPlugins($category);
        }
        return \PluginRegistry::getPlugins($category);
    }

    /**
     * Always use the academicCertificate plugin instance for settings UI.
     * @return self
     */
    private function resolveSettingsPlugin() {
        if (stripos($this->getPluginPath(), 'academicCertificate') !== false) {
            return $this;
        }
        $plugins =& $this->getPluginRegistryMap('generic');
        if (isset($plugins['academiccertificateplugin'])) {
            return $plugins['academiccertificateplugin'];
        }
        if (isset($plugins['reviewercertificateplugin'])
            && stripos($plugins['reviewercertificateplugin']->getPluginPath(), 'academicCertificate') !== false) {
            return $plugins['reviewercertificateplugin'];
        }
        return $this;
    }

    /**
     * Manager-only access for certificate designer assets.
     *
     * @param \PKP\request\Request $request
     * @param \Context $context
     * @return bool
     */
    private function userCanManageCertificateSettings($request, $context) {
        $user = $request->getUser();
        if (!$user) {
            return false;
        }
        $contextId = (int) $context->getId();
        if (class_exists('PKP\security\Role')) {
            $roleId = \PKP\security\Role::ROLE_ID_MANAGER;
        } else {
            import('lib.pkp.classes.security.Role');
            $roleId = ROLE_ID_MANAGER;
        }
        $roleDao = DAORegistry::getDAO('RoleDAO');
        if ($roleDao && method_exists($roleDao, 'userHasRole')) {
            return $roleDao->userHasRole($contextId, $user->getId(), $roleId);
        }
        return false;
    }

    /**
     * Register Mailable with OJS 3.5+ email system
     */
    public function addMailable(string $hookName, array $args): void {
        require_once($this->getPluginPath() . '/classes/AcademicCertificateMailable.php');
        $args[0]->push(\APP\plugins\generic\academicCertificate\classes\AcademicCertificateMailable::class);
    }

    /**
     * Get the display name of this plugin
     * @return string
     */
    public function getDisplayName() {
        return __('plugins.generic.academicCertificate.displayName');
    }

    /**
     * Get the description of this plugin
     * @return string
     */
    public function getDescription() {
        return __('plugins.generic.academicCertificate.description');
    }

    /**
     * @copydoc Plugin::getName()
     *
     * Returns a simple name without namespace backslashes.
     * OJS 3.3's base getName() returns strtolower(get_class($this)) which
     * includes the full namespace with backslashes, breaking jQuery selectors
     * in the plugin grid and preventing enable/disable (Issue #65).
     */
    public function getName() {
        return 'academiccertificateplugin';
    }

    /**
     * @copydoc Plugin::getInstallEmailTemplatesFile()
     */
    public function getInstallEmailTemplatesFile() {
        return ($this->getPluginPath() . DIRECTORY_SEPARATOR . 'emailTemplates.xml');
    }

    /**
     * @copydoc Plugin::getCanEnable()
     */
    public function getCanEnable() {
        return true;
    }

    /**
     * @copydoc Plugin::getCanDisable()
     */
    public function getCanDisable() {
        return true;
    }

    /**
     * @copydoc Plugin::getActions()
     */
    public function getActions($request, $verb) {
        $dispatcher = $request->getDispatcher();

        $linkAction = new \PKP\linkAction\LinkAction(
            'settings',
            new \PKP\linkAction\request\RedirectAction(
                $dispatcher->url($request, \PKP\core\PKPApplication::ROUTE_PAGE, null, 'certificateStudio')
            ),
            __('manager.plugins.settings'),
            null
        );

        return array_merge(
            $this->getEnabled() ? array($linkAction) : array(),
            parent::getActions($request, $verb)
        );
    }

    /**
     * Add Certificate Studio entry to OJS 3.5 backend sidebar menu for managers/admins.
     *
     * @param string $hookName
     * @param array $params
     * @return bool
     */
    public function addBackendMenuItem($hookName, $params) {
        $request = Application::get()->getRequest();
        $context = $request ? $request->getContext() : null;
        $user = $request ? $request->getUser() : null;
        if (!$context || !$user) {
            return false;
        }

        $router = $request->getRouter();
        if (!$router || !method_exists($router, 'getHandler')) {
            return false;
        }
        $handler = $router->getHandler();
        if (!$handler || !method_exists($handler, 'getAuthorizedContextObject')) {
            return false;
        }

        $userRoles = (array) $handler->getAuthorizedContextObject(Application::ASSOC_TYPE_USER_ROLES);
        if (!count(array_intersect(array(\PKP\security\Role::ROLE_ID_MANAGER, \PKP\security\Role::ROLE_ID_SITE_ADMIN), $userRoles))) {
            return false;
        }

        $this->ensurePluginLocaleLoaded();
        $templateMgr = TemplateManager::getManager($request);
        $menu = (array) $templateMgr->getState('menu');
        if (isset($menu['certificates'])) {
            return false;
        }

        $dispatcher = $request->getDispatcher();
        $certLink = array(
            'name' => __('plugins.generic.academicCertificate.studio.navLabel'),
            'url' => $dispatcher->url($request, \PKP\core\PKPApplication::ROUTE_PAGE, null, 'certificateStudio'),
            'isCurrent' => method_exists($request, 'getRequestedPage') && $request->getRequestedPage() === 'certificateStudio',
            'icon' => 'Tools',
        );

        $settingsIndex = array_search('settings', array_keys($menu));
        if ($settingsIndex === false) {
            $menu['certificates'] = $certLink;
        } else {
            $menu = array_slice($menu, 0, $settingsIndex, true)
                + array('certificates' => $certLink)
                + array_slice($menu, $settingsIndex, null, true);
        }

        $templateMgr->setState(array('menu' => $menu));
        return false;
    }

    /**
     * @copydoc Plugin::manage()
     */
    public function manage($args, $request) {
        $verb = $request->getUserVar('verb');

        switch ($verb) {
            case 'settings':
                try {
                    $plugin = $this->resolveSettingsPlugin();
                    $this->addLocaleData();
                    $this->ensurePluginSchema();
                    $this->registerCertificateDao();

                    $context = $request->getContext();

                    // Validate context
                    if (!$context) {
                        error_log('AcademicCertificate: No context available for settings');
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.noContext'));
                    }

                    require_once(__DIR__ . '/classes/CertificateLayout.php');
                    require_once(__DIR__ . '/classes/form/CertificateSettingsForm.php');
                    $form = new \APP\plugins\generic\academicCertificate\classes\form\CertificateSettingsForm($plugin, $context->getId());

                    if ($request->getUserVar('save')) {
                        $form->readInputData();
                        if ($form->validate()) {
                            $form->execute();

                            // Redirect after file upload (multipart form, not AJAX)
                            $backgroundFields = array(
                                'backgroundImage',
                                'reviewerBackgroundImage',
                                'acceptanceBackgroundImage',
                                'authorBackgroundImage',
                                'editorBackgroundImage',
                                'signatureImage',
                                'sealImage',
                            );
                            foreach ($backgroundFields as $field) {
                                if (isset($_FILES[$field]) && $_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                                    $request->redirect(null, 'management', 'settings', array('website'));
                                    break;
                                }
                            }

                            return $this->createJSONMessage(true);
                        }
                    } else {
                        $form->initData();
                    }

                    return $this->createJSONMessage(true, $form->fetch($request));
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate: Settings form error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, $e->getMessage());
                }

            case 'backgroundPreview':
                $context = $request->getContext();
                if (!$context || !$this->userCanManageCertificateSettings($request, $context)) {
                    http_response_code(403);
                    exit;
                }
                $allowedFields = array(
                    'backgroundImage',
                    'reviewerBackgroundImage',
                    'acceptanceBackgroundImage',
                    'authorBackgroundImage',
                    'editorBackgroundImage',
                    'signatureImage',
                    'sealImage',
                );
                $field = (string) $request->getUserVar('field');
                if (!in_array($field, $allowedFields, true)) {
                    http_response_code(400);
                    exit;
                }
                $path = $this->getSetting($context->getId(), $field);
                if (!$path || !file_exists($path)) {
                    http_response_code(404);
                    exit;
                }
                if (class_exists('PKP\core\Core')) {
                    $baseDir = \PKP\core\Core::getBaseDir();
                } else {
                    $baseDir = \Core::getBaseDir();
                }
                $allowedDir = realpath($baseDir . '/files/journals/');
                $realPath = realpath($path);
                if ($realPath === false || $allowedDir === false || strpos($realPath, $allowedDir) !== 0) {
                    http_response_code(403);
                    exit;
                }
                $mime = preg_match('/\.png$/i', $realPath) ? 'image/png' : 'image/jpeg';
                header('Content-Type: ' . $mime);
                header('Content-Length: ' . filesize($realPath));
                readfile($realPath);
                exit;

            case 'preview':
                $context = $request->getContext();

                // Validate context
                if (!$context) {
                    error_log('AcademicCertificate: No context available for preview');
                    http_response_code(400);
                    echo 'Error: No context available';
                    exit;
                }

                require_once($this->getPluginPath() . '/classes/CertificateGenerator.php');
                require_once($this->getPluginPath() . '/classes/CertificateTemplatePresets.php');
                require_once($this->getPluginPath() . '/classes/CertificateLayout.php');

                // Create a sample certificate for preview
                $generator = new \APP\plugins\generic\academicCertificate\classes\CertificateGenerator();

                // Get current settings (with optional ?preset=... override for live preview)
                $templateSettings = array(
                    'templatePreset' => $this->getSetting($context->getId(), 'templatePreset') ?: 'custom',
                    'backgroundImage' => $this->getSetting($context->getId(), 'backgroundImage'),
                    'reviewerBackgroundImage' => $this->getSetting($context->getId(), 'reviewerBackgroundImage'),
                    'acceptanceBackgroundImage' => $this->getSetting($context->getId(), 'acceptanceBackgroundImage'),
                    'authorBackgroundImage' => $this->getSetting($context->getId(), 'authorBackgroundImage'),
                    'editorBackgroundImage' => $this->getSetting($context->getId(), 'editorBackgroundImage'),
                    'signatureImage' => $this->getSetting($context->getId(), 'signatureImage'),
                    'sealImage' => $this->getSetting($context->getId(), 'sealImage'),
                    'headerText' => $this->getSetting($context->getId(), 'headerText') ?: 'Certificate of Recognition',
                    'bodyTemplate' => $this->getSetting($context->getId(), 'bodyTemplate') ?: \APP\plugins\generic\academicCertificate\classes\CertificateGenerator::getDefaultBodyTemplate(),
                    'footerText' => $this->getSetting($context->getId(), 'footerText') ?: '',
                    'acceptanceHeaderText' => $this->getSetting($context->getId(), 'acceptanceHeaderText') ?: '',
                    'acceptanceBodyTemplate' => $this->getSetting($context->getId(), 'acceptanceBodyTemplate') ?: '',
                    'acceptanceFooterText' => $this->getSetting($context->getId(), 'acceptanceFooterText') ?: '',
                    'authorHeaderText' => $this->getSetting($context->getId(), 'authorHeaderText') ?: '',
                    'authorBodyTemplate' => $this->getSetting($context->getId(), 'authorBodyTemplate') ?: '',
                    'authorFooterText' => $this->getSetting($context->getId(), 'authorFooterText') ?: '',
                    'editorHeaderText' => $this->getSetting($context->getId(), 'editorHeaderText') ?: '',
                    'editorBodyTemplate' => $this->getSetting($context->getId(), 'editorBodyTemplate') ?: '',
                    'editorFooterText' => $this->getSetting($context->getId(), 'editorFooterText') ?: '',
                    'layoutReviewer' => $this->getSetting($context->getId(), 'layoutReviewer') ?: '',
                    'layoutAcceptance' => $this->getSetting($context->getId(), 'layoutAcceptance') ?: '',
                    'layoutAuthor' => $this->getSetting($context->getId(), 'layoutAuthor') ?: '',
                    'layoutEditor' => $this->getSetting($context->getId(), 'layoutEditor') ?: '',
                    'fontFamily' => $this->getSetting($context->getId(), 'fontFamily') ?: 'helvetica',
                    'fontSize' => $this->getSetting($context->getId(), 'fontSize') ?: 12,
                    'textColorR' => $this->getSetting($context->getId(), 'textColorR') ?: 0,
                    'textColorG' => $this->getSetting($context->getId(), 'textColorG') ?: 0,
                    'textColorB' => $this->getSetting($context->getId(), 'textColorB') ?: 0,
                    'includeQRCode' => $this->getSetting($context->getId(), 'includeQRCode') ?: false,
                    'pageOrientation' => $this->getSetting($context->getId(), 'pageOrientation') ?: 'L',
                );

                $requestedPreset = $request->getUserVar('preset');
                if ($requestedPreset) {
                    $presetDef = \APP\plugins\generic\academicCertificate\classes\CertificateTemplatePresets::getPreset($requestedPreset);
                    if ($presetDef) {
                        $templateSettings['templatePreset'] = $presetDef['id'];
                        $templateSettings['pageOrientation'] = $presetDef['pageOrientation'];
                        $templateSettings['fontFamily'] = $presetDef['fontFamily'];
                        $templateSettings['fontSize'] = $presetDef['fontSize'];
                        $templateSettings['textColorR'] = $presetDef['textColor'][0];
                        $templateSettings['textColorG'] = $presetDef['textColor'][1];
                        $templateSettings['textColorB'] = $presetDef['textColor'][2];
                        $templateSettings['layoutReviewer'] = \APP\plugins\generic\academicCertificate\classes\CertificateLayout::encode($presetDef['layouts']);
                        $templateSettings['headerText'] = $presetDef['texts']['reviewer']['header'];
                        $templateSettings['bodyTemplate'] = $presetDef['texts']['reviewer']['body'];
                        $templateSettings['footerText'] = $presetDef['texts']['reviewer']['footer'];
                        $templateSettings['includeQRCode'] = true;
                        $templateSettings['backgroundImage'] = '';
                        $templateSettings['reviewerBackgroundImage'] = '';
                    }
                }

                $generator->setContext($context);
                $generator->setTemplateSettings($templateSettings);
                $generator->setPreviewMode(true); // Enable preview mode with sample data

                // Generate and output PDF
                try {
                    $pdfContent = $generator->generatePDF();
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate: Preview PDF generation failed: ' . $e->getMessage());
                    http_response_code(500);
                    echo 'An error occurred generating the preview. Please try again later.';
                    exit;
                }

                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="certificate-preview.pdf"');
                header('Content-Length: ' . strlen($pdfContent));
                echo $pdfContent;
                exit;

            case 'generateBatch':
                $originalTimeLimit = (int) ini_get('max_execution_time');
                set_time_limit(300);

                try {
                    $guard = $this->requireManagerContext($request);
                    if ($guard['error']) {
                        return $guard['error'];
                    }
                    $context = $guard['context'];
                    $certificateDao = $guard['dao'];

                    $reviewerIds = $request->getUserVar('reviewerIds');
                    if (!is_array($reviewerIds) || empty($reviewerIds)) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.batch.noSelection'));
                    }

                    $notify = (bool) $request->getUserVar('notify');
                    require_once($this->getPluginPath() . '/classes/Certificate.php');
                    require_once($this->getPluginPath() . '/classes/services/CertificateRecordService.php');
                    if ($notify) {
                        require_once($this->getPluginPath() . '/classes/services/CertificateNotificationService.php');
                    }

                    $generated = 0;
                    $notified = 0;
                    $locale = $context->getPrimaryLocale();

                    foreach ($reviewerIds as $reviewerId) {
                        $result = $certificateDao->retrieve(
                            'SELECT ra.review_id, ra.reviewer_id, ra.submission_id
                             FROM review_assignments ra
                             INNER JOIN submissions s ON ra.submission_id = s.submission_id
                             LEFT JOIN reviewer_certificates rc ON ra.review_id = rc.review_id AND rc.certificate_type = ?
                             WHERE ra.reviewer_id = ?
                                   AND s.context_id = ?
                                   AND ra.date_completed IS NOT NULL
                                   AND rc.certificate_id IS NULL
                             LIMIT 500',
                            array('reviewer', (int) $reviewerId, (int) $context->getId())
                        );

                        if (!$result) {
                            continue;
                        }

                        foreach ($result as $row) {
                            $certificate = \APP\plugins\generic\academicCertificate\classes\services\CertificateRecordService::createReviewerCertificate(
                                $this,
                                (int) $row->reviewer_id,
                                (int) $row->submission_id,
                                (int) $row->review_id,
                                (int) $context->getId(),
                                $locale
                            );
                            try {
                                $certificateDao->insertObject($certificate);
                                $generated++;
                                if ($notify) {
                                    try {
                                        if (\APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService::sendForCertificate($this, $certificate, $context, $request)) {
                                            $notified++;
                                        }
                                    } catch (\Throwable $mailErr) {
                                        error_log('AcademicCertificate batch notify error: ' . $mailErr->getMessage());
                                    }
                                }
                            } catch (\Throwable $insertError) {
                                if (strpos($insertError->getMessage(), 'Duplicate') === false) {
                                    error_log('AcademicCertificate batch insert error: ' . $insertError->getMessage());
                                }
                            }
                        }
                    }

                    $response = $this->createJSONMessage(true);
                    $response->setContent(array('generated' => $generated, 'notified' => $notified));
                    return $response;
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate batch generation error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, 'An error occurred during batch generation. Please check the server logs.');
                } finally {
                    set_time_limit($originalTimeLimit);
                }

            case 'issueAcceptance':
                try {
                    $guard = $this->requireManagerContext($request);
                    if ($guard['error']) {
                        return $guard['error'];
                    }
                    $context = $guard['context'];
                    $certificateDao = $guard['dao'];

                    $submissionId = (int) $request->getUserVar('submissionId');
                    if ($submissionId < 1) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.invalidSubmissionId'));
                    }

                    $subResult = $certificateDao->retrieve(
                        'SELECT submission_id FROM submissions WHERE submission_id = ? AND context_id = ? LIMIT 1',
                        array($submissionId, (int) $context->getId())
                    );
                    if (!$subResult || !$subResult->current()) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.invalidSubmissionId'));
                    }

                    require_once($this->getPluginPath() . '/classes/Certificate.php');
                    require_once($this->getPluginPath() . '/classes/services/AcceptanceEligibilityService.php');
                    require_once($this->getPluginPath() . '/classes/services/CertificateRecordService.php');

                    $existing = $certificateDao->getBySubmissionIdAndType(
                        $submissionId,
                        (int) $context->getId(),
                        \APP\plugins\generic\academicCertificate\classes\Certificate::TYPE_ACCEPTANCE
                    );
                    if ($existing) {
                        return $this->createJSONMessage(true, array(
                            'certificateId' => (int) $existing->getCertificateId(),
                            'message' => __('plugins.generic.academicCertificate.issueAcceptance.alreadyExists'),
                        ));
                    }

                    $authorUserId = \APP\plugins\generic\academicCertificate\classes\services\AcceptanceEligibilityService::resolveAuthorUserIdForSubmission(
                        $submissionId,
                        (int) $context->getId(),
                        $certificateDao
                    );
                    if (!$authorUserId) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.noAuthorForSubmission'));
                    }

                    $acceptanceDate = \APP\plugins\generic\academicCertificate\classes\services\AcceptanceEligibilityService::getAcceptanceDateForSubmission(
                        $submissionId,
                        (int) $context->getId(),
                        $certificateDao
                    );

                    $locale = $this->resolveCurrentLocale($context);
                    $certificate = \APP\plugins\generic\academicCertificate\classes\services\CertificateRecordService::createAcceptanceCertificate(
                        $this,
                        $authorUserId,
                        $submissionId,
                        (int) $context->getId(),
                        $locale,
                        $acceptanceDate
                    );
                    $certificateDao->insertObject($certificate);

                    if ($request->getUserVar('notify')) {
                        try {
                            require_once($this->getPluginPath() . '/classes/services/CertificateNotificationService.php');
                            \APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService::sendForCertificate($this, $certificate, $context, $request);
                        } catch (\Throwable $mailErr) {
                            error_log('AcademicCertificate acceptance notify error: ' . $mailErr->getMessage());
                        }
                    }

                    return $this->createJSONMessage(true, array(
                        'certificateId' => (int) $certificate->getCertificateId(),
                        'message' => __('plugins.generic.academicCertificate.issueAcceptance.success'),
                    ));
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate issueAcceptance error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, $e->getMessage());
                }

            case 'issueEditor':
                try {
                    $guard = $this->requireManagerContext($request);
                    if ($guard['error']) {
                        return $guard['error'];
                    }
                    $context = $guard['context'];
                    $certificateDao = $guard['dao'];

                    $editorUserId = (int) $request->getUserVar('userId');
                    if ($editorUserId < 1) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.issueEditor.noSelection'));
                    }

                    require_once($this->getPluginPath() . '/classes/Certificate.php');
                    require_once($this->getPluginPath() . '/classes/services/EditorEligibilityService.php');
                    require_once($this->getPluginPath() . '/classes/services/CertificateRecordService.php');

                    if (!\APP\plugins\generic\academicCertificate\classes\services\EditorEligibilityService::userExists($editorUserId, $certificateDao)) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.issueEditor.invalidUser'));
                    }

                    $submissionId = max(0, (int) $request->getUserVar('submissionId'));
                    if ($submissionId > 0) {
                        $subResult = $certificateDao->retrieve(
                            'SELECT submission_id FROM submissions WHERE submission_id = ? AND context_id = ? LIMIT 1',
                            array($submissionId, (int) $context->getId())
                        );
                        if (!$subResult || !$subResult->current()) {
                            return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.invalidSubmissionId'));
                        }
                    }

                    $storageReviewId = $submissionId > 0
                        ? \APP\plugins\generic\academicCertificate\classes\Certificate::getStorageReviewId(
                            $submissionId,
                            \APP\plugins\generic\academicCertificate\classes\Certificate::TYPE_EDITOR
                        )
                        : -abs($editorUserId);

                    $existing = $certificateDao->getByReviewIdAndContext(
                        $storageReviewId,
                        (int) $context->getId(),
                        \APP\plugins\generic\academicCertificate\classes\Certificate::TYPE_EDITOR
                    );
                    if ($existing) {
                        return $this->createJSONMessage(true, array(
                            'certificateId' => (int) $existing->getCertificateId(),
                            'message' => __('plugins.generic.academicCertificate.issueEditor.alreadyExists'),
                        ));
                    }

                    $roleType = trim((string) $request->getUserVar('roleType'));
                    if ($roleType === '') {
                        $roleType = \APP\plugins\generic\academicCertificate\classes\services\EditorEligibilityService::resolveEditorRoleForUser(
                            $editorUserId,
                            (int) $context->getId(),
                            $certificateDao
                        );
                    }

                    $certificate = \APP\plugins\generic\academicCertificate\classes\services\CertificateRecordService::createEditorCertificate(
                        $this,
                        $editorUserId,
                        $submissionId,
                        (int) $context->getId(),
                        $this->resolveCurrentLocale($context),
                        $roleType
                    );
                    $certificateDao->insertObject($certificate);

                    if ($request->getUserVar('notify')) {
                        try {
                            require_once($this->getPluginPath() . '/classes/services/CertificateNotificationService.php');
                            \APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService::sendForCertificate($this, $certificate, $context, $request);
                        } catch (\Throwable $mailErr) {
                            error_log('AcademicCertificate editor notify error: ' . $mailErr->getMessage());
                        }
                    }

                    return $this->createJSONMessage(true, array(
                        'certificateId' => (int) $certificate->getCertificateId(),
                        'message' => __('plugins.generic.academicCertificate.issueEditor.success'),
                    ));
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate issueEditor error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, $e->getMessage());
                }

            case 'listCertificates':
                try {
                    $guard = $this->requireManagerContext($request, false);
                    if ($guard['error']) {
                        return $guard['error'];
                    }
                    $context = $guard['context'];
                    $certificateDao = $guard['dao'];

                    $filters = array(
                        'type' => (string) $request->getUserVar('type'),
                        'status' => (string) $request->getUserVar('status'),
                        'search' => (string) $request->getUserVar('search'),
                    );
                    $certs = $certificateDao->getByContextFiltered((int) $context->getId(), $filters, 100, 0);
                    $items = array();
                    foreach ($certs as $cert) {
                        $items[] = $this->serializeCertificateForRegistry($cert, $request);
                    }
                    return $this->createJSONMessage(true, array('items' => $items));
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate listCertificates error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, $e->getMessage());
                }

            case 'revokeCertificate':
                return $this->updateCertificateRegistryStatus($request, \APP\plugins\generic\academicCertificate\classes\Certificate::STATUS_REVOKED);

            case 'reinstateCertificate':
                return $this->updateCertificateRegistryStatus($request, \APP\plugins\generic\academicCertificate\classes\Certificate::STATUS_VALID);

            case 'sendNotification':
                try {
                    $guard = $this->requireManagerContext($request);
                    if ($guard['error']) {
                        return $guard['error'];
                    }
                    $context = $guard['context'];
                    $certificateDao = $guard['dao'];
                    $certId = (int) $request->getUserVar('certificateId');
                    $cert = $certId > 0 ? $certificateDao->getById($certId) : null;
                    if (!$cert || (int) $cert->getContextId() !== (int) $context->getId()) {
                        return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.certificateNotFound'));
                    }
                    require_once($this->getPluginPath() . '/classes/services/CertificateNotificationService.php');
                    $sent = \APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService::sendForCertificate($this, $cert, $context, $request);
                    return $this->createJSONMessage($sent, array(
                        'message' => $sent
                            ? __('plugins.generic.academicCertificate.registry.emailSent')
                            : __('plugins.generic.academicCertificate.registry.emailFailed'),
                    ));
                } catch (\Throwable $e) {
                    error_log('AcademicCertificate sendNotification error: ' . $e->getMessage());
                    return $this->createJSONMessage(false, $e->getMessage());
                }

            case 'exportCertificatesCsv':
                $guard = $this->requireManagerContext($request, false);
                if ($guard['error']) {
                    http_response_code(403);
                    exit;
                }
                $context = $guard['context'];
                $certificateDao = $guard['dao'];
                $certs = $certificateDao->getByContextFiltered((int) $context->getId(), array(
                    'type' => (string) $request->getUserVar('type'),
                    'status' => (string) $request->getUserVar('status'),
                    'search' => (string) $request->getUserVar('search'),
                ), 1000, 0);

                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="certificates_' . date('Y-m-d') . '.csv"');
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array('Certificate ID', 'Number', 'Code', 'Type', 'Recipient', 'Submission ID', 'Date Issued', 'Status', 'Downloads', 'Notification Sent'));
                foreach ($certs as $cert) {
                    $row = $this->serializeCertificateForRegistry($cert, $request);
                    fputcsv($out, array(
                        $row['certificateId'],
                        $this->escapeCsvCell($row['certificateNumber']),
                        $this->escapeCsvCell($row['certificateCode']),
                        $this->escapeCsvCell($row['typeLabel']),
                        $this->escapeCsvCell($row['recipientName']),
                        $cert->getSubmissionId(),
                        $this->escapeCsvCell($row['dateIssued']),
                        $this->escapeCsvCell($row['status']),
                        $cert->getDownloadCount(),
                        $this->escapeCsvCell($row['notificationSentAt'] ?: ''),
                    ));
                }
                fclose($out);
                exit;

            default:
                return parent::manage($args, $request);
        }
    }

    /**
     * Setup custom handlers
     */
    public function setupHandler($hookName, $params) {
        $page = $params[0];

        if ($page == 'certificateStudio') {
            $this->ensurePluginLocaleLoaded();
            require_once($this->getPluginPath() . '/controllers/CertificateStudioHandler.php');

            if (array_key_exists(3, $params)) {
                $handler =& $params[3];
                $handler = new \APP\plugins\generic\academicCertificate\controllers\CertificateStudioHandler();
                $handler->setPlugin($this);
            }
            return true;
        }

        if ($page == 'certificate') {
            // OJS 3.3 compatibility: re-load locale data for handler rendering.
            // Plugin locale may not be usable on public pages if the lazy-loaded
            // locale file was registered with a relative path before the working
            // directory or locale context was finalized.
            $this->ensurePluginLocaleLoaded();

            require_once($this->getPluginPath() . '/controllers/CertificateHandler.php');

            // Check if handler class file was loaded (use FQN for namespaced class)
            $handlerClass = 'APP\\plugins\\generic\\academicCertificate\\controllers\\CertificateHandler';
            if (!class_exists($handlerClass)) {
                error_log('AcademicCertificate: ERROR - CertificateHandler class not found after import!');
                return false;
            }

            // OJS 3.5+ uses direct handler assignment; OJS 3.3/3.4 use HANDLER_CLASS constant
            // Use array_key_exists() because isset() returns false for null values
            // In OJS 3.5, $params[3] exists but is null initially
            if (array_key_exists(3, $params)) {
                // OJS 3.5+ pattern: assign handler via reference (per PKP Plugin Guide)
                // Must use =& to get reference, then assign to modify original
                $handler =& $params[3];
                $handler = new \APP\plugins\generic\academicCertificate\controllers\CertificateHandler();
                $handler->setPlugin($this);
            } else {
                // OJS 3.3/3.4 pattern: use HANDLER_CLASS constant (must be FQN)
                \APP\plugins\generic\academicCertificate\controllers\CertificateHandler::setPluginInstance($this);
                if (!defined('HANDLER_CLASS')) {
                    define('HANDLER_CLASS', 'APP\\plugins\\generic\\academicCertificate\\controllers\\CertificateHandler');
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Add My Certificates link to the user profile page.
     * @param string $hookName
     * @param array $params
     * @return bool
     */
    public function addProfileCertificatesLink($hookName, $params) {
        $this->ensurePluginLocaleLoaded();

        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context || !$request->getUser()) {
            return false;
        }

        $template = $params[1];
        if (strpos($template, 'user/profile.tpl') === false) {
            return false;
        }

        $templateMgr = $params[0];
        $templateMgr->addStyleSheet(
            'acmTailwindCSS',
            $request->getBaseUrl() . '/' . str_replace('\\', '/', $this->getPluginPath()) . '/css/acm-tailwind.css',
            array('contexts' => array('frontend', 'backend'))
        );
        $linkHtml = $templateMgr->fetch($this->getTemplateResource('profileMyCertificates.tpl'));

        if (isset($params[2]) && is_string($params[2])) {
            $needle = '<div id="profileTabs"';
            $pos = strpos($params[2], $needle);
            if ($pos !== false) {
                $params[2] = substr($params[2], 0, $pos) . $linkHtml . "\n" . substr($params[2], $pos);
            } else {
                $params[2] .= "\n" . $linkHtml;
            }
        } else {
            echo "\n" . $linkHtml;
        }

        return false;
    }

    /**
     * Add certificate download button to reviewer dashboard
     */
    public function addCertificateButton($hookName, $params) {
        // Ensure locale is loaded for non-English UIs (fixes ##key## display in uk_UA etc.)
        $this->ensurePluginLocaleLoaded();

        $request = Application::get()->getRequest();
        $templateMgr = $params[0];
        $template = $params[1];

        // Exclude our own templates to prevent interference with Smarty path resolution
        if (strpos($template, 'verify.tpl') !== false || strpos($template, 'myCertificates.tpl') !== false) {
            return false;
        }

        // Check if this is the reviewer dashboard - support multiple template patterns
        // Different templates for different OJS versions and review states
        $reviewerTemplates = array(
            // OJS 3.3/3.4 templates
            'reviewer/review/reviewCompleted.tpl',
            'reviewer/review/step3.tpl',
            'reviewer/review/step4.tpl',
            'reviewer/review/reviewStepHeader.tpl',

            // OJS 3.5 templates - may use different paths
            'reviewer/review/step4.tpl',  // Review completion step
            'reviewer/review/complete.tpl',  // Potential OJS 3.5 completion template
            'reviewer/review/reviewStep4.tpl',  // Alternative naming
            'reviewer/review/reviewComplete.tpl',  // Alternative naming
        );

        if (!in_array($template, $reviewerTemplates)) {
            return false;
        }

        // Get template variable - might be ReviewAssignment or Submission object
        $templateVar = $templateMgr->getTemplateVars('reviewAssignment');
        if (!$templateVar) {
            $templateVar = $templateMgr->getTemplateVars('submission');
        }

        if (!$templateVar) {
            return false;
        }

        // Check the type of object we received
        $reviewAssignment = null;

        if ($templateVar instanceof \APP\submission\Submission) {
            // Template variable is a Submission - need to fetch ReviewAssignment from database

            // Get current user
            $user = $request->getUser();
            if (!$user) {
                return false;
            }

            // Fetch review assignment for this submission and user
            // Use direct SQL query for OJS 3.5 compatibility (ReviewAssignmentDAO not available)
            $certificateDao = $this->getCertificateDao();
            if (!$certificateDao) {
                return false;
            }
            $result = $certificateDao->retrieve(
                'SELECT * FROM review_assignments WHERE submission_id = ? AND reviewer_id = ?',
                array((int) $templateVar->getId(), (int) $user->getId())
            );

            if ($result) {
                $row = $result->current();
                if ($row) {
                    $reviewAssignment = $certificateDao->reviewAssignmentFromRow($row);
                }
            }

            if (!$reviewAssignment) {
                return false;
            }
        } elseif (method_exists($templateVar, 'getDateCompleted') && method_exists($templateVar, 'getReviewerId')) {
            // Template variable is already a ReviewAssignment
            $reviewAssignment = $templateVar;
        } else {
            // Unknown object type
            return false;
        }

        // Now we have a valid ReviewAssignment object - check if review is completed

        if (!$reviewAssignment->getDateCompleted()) {
            return false;
        }

        // Check if certificate exists or if reviewer is eligible
        $certificateDao = $this->getCertificateDao();
        $certificate = $certificateDao->getByReviewId($reviewAssignment->getId());


        // Only show button if certificate exists or reviewer is eligible
        $isEligible = $this->isEligibleForCertificate($reviewAssignment);


        if ($certificate || $isEligible) {
            // Load CSS and JS assets
            $this->addScript($request);

            // Assign template variables
            $templateMgr->assign('showCertificateButton', true);
            $templateMgr->assign('certificateExists', (bool)$certificate);
            $templateMgr->assign('certificateUrl', self::buildPageUrl($request, 'certificate', 'download', array($reviewAssignment->getId())));
            $templateMgr->assign('reviewAssignmentId', $reviewAssignment->getId());
            $verifyUrl = '';
            $certCode = '';
            if ($certificate && !$certificate->isRevoked() && $certificate->getCertificateCode()) {
                $certCode = $certificate->getCertificateCode();
                $verifyUrl = self::buildPageUrl($request, 'certificate', 'verify', array($certCode));
            }
            $templateMgr->assign('certificateCode', $certCode);
            $templateMgr->assign('verifyUrl', $verifyUrl);

            // Fetch the button HTML
            $additionalContent = $templateMgr->fetch($this->getTemplateResource('reviewerDashboard.tpl'));

            // Store content in template variable for Smarty templates to include
            $templateMgr->assign('academicCertificateButtonHTML', $additionalContent);

            // Multiple injection strategies for maximum compatibility across OJS versions

            // Strategy 1: Try to modify output buffer (params[2])
            if (isset($params[2]) && is_string($params[2])) {
                $params[2] .= "\n" . $additionalContent;
            }
            // Strategy 2: Direct echo (works in most template hooks due to output buffering)
            else {
                echo "\n" . $additionalContent;
            }
        }

        return false;
    }

    /**
     * Ensure plugin locale data is loaded with absolute path fallback.
     * Required for OJS 3.3 where relative path locale registration
     * can fail on public pages and reviewer dashboard.
     */
    private function ensurePluginLocaleLoaded() {
        // Standard reload attempt
        $this->addLocaleData();

        // Check if translations are actually available
        $testKey = 'plugins.generic.academicCertificate.certificateAvailable';
        $translated = __($testKey);
        if ($translated === '##' . $testKey . '##') {
            // Translations still missing — manually register with absolute path.
            // OJS 3.3.0-22 uses .po files (via Gettext), not .xml.
            $localeDir = __DIR__ . '/locale';

            // Determine current locale
            $locale = 'en';
            if (class_exists('AppLocale', false)) {
                $currentLocale = \AppLocale::getLocale();
                if ($currentLocale) {
                    $locale = $currentLocale;
                }
            }

            // Register .po file with absolute path
            $localeFile = $localeDir . '/' . $locale . '/locale.po';
            if (file_exists($localeFile) && class_exists('AppLocale', false)) {
                \AppLocale::registerLocaleFile($locale, $localeFile);
            }

            // If locale was 'en', also try 'en_US' (or vice versa)
            if (strpos($locale, '_') === false) {
                $altLocale = $locale . '_US';
            } else {
                $altLocale = substr($locale, 0, 2);
            }
            $altFile = $localeDir . '/' . $altLocale . '/locale.po';
            if (file_exists($altFile) && class_exists('AppLocale', false)) {
                \AppLocale::registerLocaleFile($altLocale, $altFile);
            }
        }
    }

    /**
     * Handle OJS 3.5+ review assignment edit hook (ReviewAssignment::edit).
     */
    public function handleReviewAssignmentEdit(string $hookName, array $params): bool {
        $newReviewAssignment = $params[0] ?? null;
        $oldReviewAssignment = $params[1] ?? null;
        if (!$newReviewAssignment) {
            return false;
        }
        $wasCompleted = $oldReviewAssignment && method_exists($oldReviewAssignment, 'getDateCompleted')
            ? (bool) $oldReviewAssignment->getDateCompleted()
            : false;
        if ($newReviewAssignment->getDateCompleted() && !$wasCompleted) {
            if ($this->isEligibleForCertificate($newReviewAssignment)) {
                $certificate = $this->createCertificateRecord($newReviewAssignment);
                if ($certificate) {
                    $this->sendCertificateNotification($newReviewAssignment, $certificate);
                }
            }
        }
        return false;
    }

    /**
     * Handle review completion (legacy OJS 3.3/3.4 hook).
     */
    public function handleReviewComplete($hookName, $params) {
        $reviewAssignment = $params[0];

        // Check if review is newly completed
        if ($reviewAssignment->getDateCompleted() && !$reviewAssignment->getDateNotified()) {
            // Check eligibility
            if ($this->isEligibleForCertificate($reviewAssignment)) {
                $certificate = $this->createCertificateRecord($reviewAssignment);
                if ($certificate) {
                    $this->sendCertificateNotification($reviewAssignment, $certificate);
                }
            }
        }

        return false;
    }

    /**
     * Check if reviewer is eligible for certificate within the current context.
     */
    private function isEligibleForCertificate($reviewAssignment) {
        $context = Application::get()->getRequest()->getContext();
        if (!$context) {
            return false;
        }
        $minimumReviews = $this->getSetting($context->getId(), 'minimumReviews');

        if (!$minimumReviews) {
            $minimumReviews = 1;
        }

        // Count completed reviews for this reviewer within the current journal context
        $certificateDao = $this->getCertificateDao();
        if (!$certificateDao) {
            return false;
        }
        $result = $certificateDao->retrieve(
            'SELECT COUNT(*) AS cnt
             FROM review_assignments ra
             INNER JOIN submissions s ON ra.submission_id = s.submission_id
             WHERE ra.reviewer_id = ? AND s.context_id = ? AND ra.date_completed IS NOT NULL',
            array((int) $reviewAssignment->getReviewerId(), (int) $context->getId())
        );

        $row = $result ? $result->current() : null;
        $completedReviews = $row ? (int) $row->cnt : 0;

        return $completedReviews >= $minimumReviews;
    }

    /**
     * Create certificate record and return it (or existing).
     */
    private function createCertificateRecord($reviewAssignment) {
        $certificateDao = $this->getCertificateDao();
        if (!$certificateDao) {
            error_log('AcademicCertificate: CertificateDAO not available for certificate creation');
            return null;
        }

        $existing = $certificateDao->getByReviewId($reviewAssignment->getId());
        if ($existing) {
            return $existing;
        }

        require_once($this->getPluginPath() . '/classes/services/CertificateRecordService.php');
        $context = Application::get()->getRequest()->getContext();
        $contextId = $context ? (int) $context->getId() : 0;
        $certificate = \APP\plugins\generic\academicCertificate\classes\services\CertificateRecordService::createReviewerCertificate(
            $this,
            $reviewAssignment->getReviewerId(),
            $reviewAssignment->getSubmissionId(),
            $reviewAssignment->getId(),
            $contextId
        );

        try {
            $certificateDao->insertObject($certificate);
            return $certificate;
        } catch (\Throwable $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                return $certificateDao->getByReviewId($reviewAssignment->getId());
            }
            throw $e;
        }
    }

    /**
     * Send certificate notification email via OJS 3.5 CertificateNotificationService.
     */
    private function sendCertificateNotification($reviewAssignment, $certificate = null) {
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context) {
            return;
        }

        if (!$certificate) {
            $dao = $this->getCertificateDao();
            $certificate = $dao ? $dao->getByReviewId($reviewAssignment->getId()) : null;
        }
        if (!$certificate) {
            return;
        }

        try {
            require_once($this->getPluginPath() . '/classes/services/CertificateNotificationService.php');
            \APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService::sendForCertificate(
                $this,
                $certificate,
                $context,
                $request
            );
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: sendCertificateNotification failed: ' . $e->getMessage());
        }
    }

    /**
     * Validate manager access, context, DAO, and optional CSRF token for manage() actions.
     *
     * @return array{context:mixed,dao:mixed,error:mixed}
     */
    private function requireManagerContext($request, bool $checkCsrf = true): array {
        $this->addLocaleData();
        $this->ensurePluginSchema();
        $this->registerCertificateDao();

        $context = $request->getContext();
        if (!$context) {
            return array('context' => null, 'dao' => null, 'error' => $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.noContext')));
        }
        if (!$this->userCanManageCertificateSettings($request, $context)) {
            return array('context' => null, 'dao' => null, 'error' => $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.accessDenied')));
        }
        if ($checkCsrf && method_exists($request, 'checkCSRF') && !$request->checkCSRF()) {
            return array('context' => null, 'dao' => null, 'error' => $this->createJSONMessage(false, __('form.csrfInvalid')));
        }
        $dao = $this->getCertificateDao();
        if (!$dao) {
            return array('context' => null, 'dao' => null, 'error' => $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.daoNotAvailable')));
        }
        return array('context' => $context, 'dao' => $dao, 'error' => null);
    }

    /**
     * Resolve current locale cleanly on OJS 3.5.
     */
    private function resolveCurrentLocale($context = null): string {
        if (class_exists('PKP\facades\Locale')) {
            try {
                $locale = \PKP\facades\Locale::getLocale();
                if ($locale) {
                    return (string) $locale;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
        return $context ? (string) $context->getPrimaryLocale() : 'en';
    }

    /**
     * Update certificate status (revoke / reinstate) with context isolation.
     */
    private function updateCertificateRegistryStatus($request, string $status) {
        try {
            $guard = $this->requireManagerContext($request);
            if ($guard['error']) {
                return $guard['error'];
            }
            $context = $guard['context'];
            $dao = $guard['dao'];
            $certId = (int) $request->getUserVar('certificateId');
            $cert = $certId > 0 ? $dao->getById($certId) : null;
            if (!$cert || (int) $cert->getContextId() !== (int) $context->getId()) {
                return $this->createJSONMessage(false, __('plugins.generic.academicCertificate.error.certificateNotFound'));
            }
            $dao->updateStatus($certId, $status, (int) $context->getId());
            $msgKey = $status === \APP\plugins\generic\academicCertificate\classes\Certificate::STATUS_REVOKED
                ? 'plugins.generic.academicCertificate.registry.revokedSuccess'
                : 'plugins.generic.academicCertificate.registry.reinstatedSuccess';
            return $this->createJSONMessage(true, array('message' => __($msgKey)));
        } catch (\Throwable $e) {
            error_log('AcademicCertificate updateStatus error: ' . $e->getMessage());
            return $this->createJSONMessage(false, $e->getMessage());
        }
    }

    /**
     * Serialize a Certificate object for the Tools Registry table and CSV export.
     *
     * @return array<string,mixed>
     */
    private function serializeCertificateForRegistry($cert, $request): array {
        $userId = (int) ($cert->getUserId() ?: $cert->getReviewerId());
        $recipientName = 'User #' . $userId;
        if ($userId > 0 && class_exists('APP\facades\Repo')) {
            try {
                $user = \APP\facades\Repo::user()->get($userId);
                if ($user) {
                    $recipientName = trim((string) $user->getFullName()) ?: $recipientName;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $type = $cert->getCertificateType();
        $typeLabel = __('plugins.generic.academicCertificate.certificateType.' . ($type ?: 'reviewer'));
        $status = $cert->getStatus() ?: 'valid';
        $statusLabel = __('plugins.generic.academicCertificate.status.' . ($status === 'revoked' ? 'revoked' : 'valid'));
        $downloadUrl = $status !== 'revoked'
            ? ($type === 'reviewer' && $cert->getReviewId()
                ? self::buildPageUrl($request, 'certificate', 'download', array((int) $cert->getReviewId()))
                : self::buildPageUrl($request, 'certificate', 'downloadCertificate', array((int) $cert->getCertificateId())))
            : null;
        $verifyUrl = $cert->getCertificateCode()
            ? self::buildPageUrl($request, 'certificate', 'verify', array($cert->getCertificateCode()))
            : null;

        return array(
            'certificateId' => (int) $cert->getCertificateId(),
            'userId' => $userId,
            'recipientName' => $recipientName,
            'certificateType' => $type,
            'typeLabel' => $typeLabel,
            'certificateNumber' => $cert->getCertificateNumber() ?: '',
            'certificateCode' => $cert->getCertificateCode(),
            'dateIssued' => $cert->getDateIssued() ? date('Y-m-d', strtotime($cert->getDateIssued())) : '',
            'status' => $status,
            'statusLabel' => $statusLabel,
            'notificationSentAt' => $cert->getNotificationSentAt() ? date('Y-m-d', strtotime($cert->getNotificationSentAt())) : null,
            'downloadUrl' => $downloadUrl,
            'verifyUrl' => $verifyUrl,
        );
    }

    /**
     * Build an OJS page URL safely from any router context (including PKPComponentRouter).
     *
     * Calling $request->url() fails under PKPComponentRouter when $path is non-null.
     *
     * @param object|null $request
     * @param string $page
     * @param string $op
     * @param array<int,mixed> $path
     * @return string
     */
    public static function buildPageUrl($request, string $page, string $op, array $path = array()): string {
        if (!$request) {
            return '';
        }
        $normalizedPath = empty($path) ? null : $path;
        $dispatcher = method_exists($request, 'getDispatcher') ? $request->getDispatcher() : null;
        if ($dispatcher && method_exists($dispatcher, 'url') && class_exists('PKP\core\PKPApplication')) {
            return (string) $dispatcher->url(
                $request,
                \PKP\core\PKPApplication::ROUTE_PAGE,
                null,
                $page,
                $op,
                $normalizedPath
            );
        }
        if (method_exists($request, 'url')) {
            return (string) $request->url(null, $page, $op, $normalizedPath);
        }
        $baseUrl = method_exists($request, 'getBaseUrl') ? rtrim((string) $request->getBaseUrl(), '/') : '';
        $context = method_exists($request, 'getContext') ? $request->getContext() : null;
        $contextPath = ($context && method_exists($context, 'getPath')) ? trim((string) $context->getPath(), '/') : '';
        $suffix = $normalizedPath
            ? implode('/', array_map('rawurlencode', array_filter($normalizedPath, static fn ($v) => $v !== null && $v !== '')))
            : '';
        $url = $baseUrl . ($contextPath !== '' ? '/' . $contextPath : '') . '/' . trim($page, '/') . '/' . trim($op, '/');
        return $suffix !== '' ? $url . '/' . $suffix : $url;
    }

    /**
     * Neutralize spreadsheet formula prefixes in exported CSV values.
     */
    private function escapeCsvCell($value): string {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Add JavaScript to page
     */
    private function addScript($request) {
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->addJavaScript(
            'academicCertificateJS',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/certificate.js',
            array('contexts' => 'frontend')
        );

        $pluginBaseUrl = $request->getBaseUrl() . '/' . str_replace('\\', '/', $this->getPluginPath());
        $templateMgr->addStyleSheet(
            'acmTailwindCSS',
            $pluginBaseUrl . '/css/acm-tailwind.css',
            array('contexts' => array('frontend', 'backend'))
        );
        $templateMgr->addStyleSheet(
            'academicCertificateCSS',
            $pluginBaseUrl . '/css/certificate.css',
            array('contexts' => 'frontend')
        );
    }

    /**
     * Register CertificateDAO if not already registered.
     * OJS 3.3: never call getDAO() to probe — unknown names trigger fatalError().
     */
    public function registerCertificateDao() {
        if (class_exists('PKP\db\DAORegistry')) {
            $daos = DAORegistry::getDAOs();
        } else {
            $daos = \DAORegistry::getDAOs();
        }
        if (isset($daos['CertificateDAO'])) {
            return;
        }

        require_once($this->getPluginPath() . '/classes/CertificateDAO.php');
        $certificateDao = new \APP\plugins\generic\academicCertificate\classes\CertificateDAO();
        if (class_exists('PKP\db\DAORegistry')) {
            DAORegistry::registerDAO('CertificateDAO', $certificateDao);
        } else {
            \DAORegistry::registerDAO('CertificateDAO', $certificateDao);
        }
    }

    /**
     * Return CertificateDAO, registering it first if needed.
     * @return \APP\plugins\generic\academicCertificate\classes\CertificateDAO|null
     */
    public function getCertificateDao() {
        try {
            $this->registerCertificateDao();
            if (class_exists('PKP\db\DAORegistry')) {
                return DAORegistry::getDAO('CertificateDAO');
            }
            return \DAORegistry::getDAO('CertificateDAO');
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: getCertificateDao failed: ' . $e->getMessage());
            return null;
        }
    }

    /** @var bool Prevent redundant schema checks within the same request */
    private static $schemaEnsured = false;

    /**
     * Ensure plugin database tables exist (manual enable on existing OJS installs).
     */
    public function ensurePluginSchema() {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        try {
            if (class_exists('Illuminate\Support\Facades\Schema')) {
                try {
                    $schema = \Illuminate\Support\Facades\Schema::class;
                    if ($schema::hasTable('reviewer_certificates')) {
                        if (!$schema::hasColumn('reviewer_certificates', 'notification_sent_at')) {
                            $this->runUpgradeMigration();
                        }
                        return;
                    }
                    $migration = $this->getInstallMigration();
                    if ($migration) {
                        $migration->up();
                        error_log('AcademicCertificate: Database tables created via ensurePluginSchema()');
                    }
                    $this->runUpgradeMigration();
                    return;
                } catch (\Throwable $schemaErr) {
                    // Laravel Schema may not be bootstrapped in mocked test environments; fall back to CertificateDAO
                }
            }

            $dao = $this->getCertificateDao();
            if (!$dao) {
                return;
            }

            $result = $dao->retrieve(
                "SELECT COUNT(*) AS cnt FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = 'reviewer_certificates'"
            );
            $row = $result ? $result->current() : null;
            $cnt = 0;
            if ($row) {
                $cnt = is_array($row) ? (int) ($row['cnt'] ?? 0) : (int) ($row->cnt ?? 0);
            }
            if ($cnt > 0) {
                $this->runUpgradeMigration();
                return;
            }

            $migration = $this->getInstallMigration();
            if ($migration) {
                $migration->up();
                error_log('AcademicCertificate: Database tables created via ensurePluginSchema()');
            }
            $this->runUpgradeMigration();
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: ensurePluginSchema failed: ' . $e->getMessage());
        }
    }

    /**
     * Run Phase 1 schema upgrade (idempotent).
     */
    private function runUpgradeMigration() {
        try {
            require_once($this->getPluginPath() . '/classes/migration/AcademicCertificateUpgradeMigration.php');
            $upgrade = new \APP\plugins\generic\academicCertificate\classes\migration\AcademicCertificateUpgradeMigration();
            $upgrade->up();
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: runUpgradeMigration failed: ' . $e->getMessage());
        }
    }

    /**
     * Get the installation migration for this plugin
     * @return \Illuminate\Database\Migrations\Migration
     */
    public function getInstallMigration() {
        try {
            require_once($this->getPluginPath() . '/classes/migration/AcademicCertificateInstallMigration.php');
            return new \APP\plugins\generic\academicCertificate\classes\migration\AcademicCertificateInstallMigration();
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: Failed to load migration: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create JSONMessage - OJS 3.3 compatibility helper
     * @param $status bool
     * @param $content mixed
     * @return JSONMessage
     */
    public function createJSONMessage($status, $content = '') {
        if (class_exists('PKP\core\JSONMessage')) {
            return new \PKP\core\JSONMessage($status, $content);
        } else {
            import('lib.pkp.classes.core.JSONMessage');
            return new \JSONMessage($status, $content);
        }
    }
}
