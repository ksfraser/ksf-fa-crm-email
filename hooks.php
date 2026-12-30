<?php
declare(strict_types=1);
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) { require_once $autoload_path; }
require_once __DIR__ . '/includes/common.inc';
require_once __DIR__ . '/includes/events.inc';
use ksfraser\RelatedTo\DTO\RelatedRecordDto;
use ksfraser\FrontAccounting\Common\Traits\WorkflowHooksTrait;
if (!defined('SS_KSF_CRM')) {
    define('SS_KSF_CRM', 114 << 8);
}
if (!defined('SA_KSF_CRM_EMAIL_VIEW')) {
    define('SA_KSF_CRM_EMAIL_VIEW', SS_KSF_CRM | 39);
    define('SA_KSF_CRM_EMAIL_MANAGE', SS_KSF_CRM | 40);
    define('SA_KSF_CRM_EMAIL_ADMIN', SS_KSF_CRM | 41);
}
class hooks_ksf_FA_CRM_Email extends hooks {
    use WorkflowHooksTrait;
    const RESPONDERS = array('RELATED_TO_FIELDS', 'EMAIL_RESOLVE', 'EMAIL_FIELDS', 'EMAIL_LIST', 'authorize', 'email_before_save', 'email_after_save', 'email_before_delete', 'email_after_delete');
    var $module_name = 'ksf_FA_CRM_Email';
    var $version = '1.0.0';
    function __construct() {
        parent::__construct();
        $this->registerWorkflowType('email', 'ksf_fa_crm_email');
    }
    function install_tabs($app) { }
    function install_options($app) { }
    function install_access() {
        $security_sections[SS_KSF_CRM] = _("CRM Management");
        $security_areas['SA_KSF_CRM_EMAIL_VIEW'] = array(SA_KSF_CRM_EMAIL_VIEW, _("View email accounts"));
        $security_areas['SA_KSF_CRM_EMAIL_MANAGE'] = array(SA_KSF_CRM_EMAIL_MANAGE, _("Manage email accounts"));
        $security_areas['SA_KSF_CRM_EMAIL_ADMIN'] = array(SA_KSF_CRM_EMAIL_ADMIN, _("Administer email"));
        return array($security_areas, $security_sections);
    }
    function activate_extension($company, $check_only = true) {
        if ($check_only) { return true; }
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
        $this->update_databases($company, array(
            '0_ksf_crm_email_accounts.sql' => array('ksf_crm_email_accounts'),
        ), false);
        return true;
    }
    private function ensure_composer_dependencies() {
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
    }
    public function getModuleConstants(&$data, $opts = null) {
        $data['constants'] = array(
            'SS_KSF_CRM' => SS_KSF_CRM,
            'SA_KSF_CRM_EMAIL_VIEW' => SA_KSF_CRM_EMAIL_VIEW,
            'SA_KSF_CRM_EMAIL_MANAGE' => SA_KSF_CRM_EMAIL_MANAGE,
            'SA_KSF_CRM_EMAIL_ADMIN' => SA_KSF_CRM_EMAIL_ADMIN,
        );
        return true;
    }
    public function getModuleCapabilities(&$data, $opts = null) {
        $data['capabilities'] = self::RESPONDERS;
        return true;
    }
    public function hasCapability(&$data, $opts) {
        $capability = is_array($opts) && isset($opts['capability']) ? $opts['capability'] : null;
        if ($capability === null && isset($data['capability'])) { $capability = $data['capability']; }
        $data['has_capability'] = in_array($capability, self::RESPONDERS, true);
        return $data['has_capability'];
    }
    public function respondToCapabilityRequest(&$data, $opts = null) {
        $request = is_array($opts) && isset($opts['request']) ? $opts['request'] : (isset($data['request']) ? $data['request'] : 'capabilities');
        $data['request'] = $request;
        $data['module'] = $this->module_name;
        if (strpos($request, 'has:') === 0) { return $this->hasCapability($data, array('capability' => substr($request, 4))); }
        switch ($request) {
            case 'capabilities': return $this->getModuleCapabilities($data, $opts);
            case 'constants': return $this->getModuleConstants($data, $opts);
            default: $data['error'] = 'Unknown request type: ' . $request; return null;
        }
    }
    public function RELATED_TO_FIELDS(&$data, $opts = null) {
        if (!isset($data['module']) || !is_string($data['module'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[module]'; return null; }
        if (!isset($data['type']) || !is_string($data['type'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[type]'; return null; }
        if ($data['type'] !== 'ksf_crm_email_account') { return null; }
        if (!isset($data['fields']) || !is_array($data['fields'])) { $data['fields'] = array(); }
        $data['fields'] = array_merge($data['fields'], array(
            'account_id' => _('Account ID'),
            'name' => _('Account Name'),
            'email_address' => _('Email Address'),
            'smtp_host' => _('SMTP Host'),
            'smtp_port' => _('SMTP Port'),
            'is_default' => _('Default'),
        ));
        return null;
    }
    public function EMAIL_RESOLVE(&$data, $opts = null) {
        if (!isset($data['account_id']) || !is_numeric($data['account_id'])) { $data['error'] = 'EMAIL_RESOLVE requires data[account_id]'; return null; }
        if (!isset($data['dto']) || !$data['dto'] instanceof RelatedRecordDto) { $data['error'] = 'EMAIL_RESOLVE requires data[dto] as RelatedRecordDto'; return null; }
        $service = new \Ksfraser\FrontAccounting\CRM\Email\Service\EmailService();
        $data['result'] = $service->resolveById((int) $data['account_id'], $data['dto']);
        return null;
    }
    public function EMAIL_FIELDS(&$data, $opts = null) {
        $data['fields'] = array(
            'account_id' => _('Account ID'),
            'name' => _('Account Name'),
            'email_address' => _('Email Address'),
            'smtp_host' => _('SMTP Host'),
            'smtp_port' => _('SMTP Port'),
            'is_default' => _('Default'),
        );
        return null;
    }
    public function EMAIL_LIST(&$data, $opts = null) {
        $service = new \Ksfraser\FrontAccounting\CRM\Email\Service\EmailService();
        $data['result'] = $service->listAll();
        return null;
    }
    public function authorize(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'email') {
            return null;
        }
        if (!isset($data['action'])) {
            return null;
        }
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $action = (string) $data['action'];
        $resId  = isset($data['resource_id']) ? (int) $data['resource_id'] : null;
        if ($userId <= 0) {
            return null;
        }
        $this->logRbacCheck($userId, $action, 'email', $resId);
        if ($action === 'create') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_MANAGE');
        }
        if ($resId !== null) {
            return $this->checkRecordAccess($userId, $action, $resId);
        }
        if ($action === 'view' || $action === 'list') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_MANAGE');
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_ADMIN');
        }
        return null;
    }
    private function checkRecordAccess(int $userId, string $action, int $recordId) {
        global $db;
        if (!$db) {
            return null;
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_ADMIN');
        }
        $row = db_fetch_assoc(db_query(
            "SELECT owned_by_person_id FROM " . TB_PREF . "ksf_crm_email_accounts
             WHERE id = " . (int)$recordId,
            'Cannot read email account'
        ));
        if (!$row) {
            if ($action === 'delete') {
                return $this->userHasArea('SA_KSF_CRM_EMAIL_ADMIN');
            }
            return $this->userHasArea('SA_KSF_CRM_EMAIL_VIEW');
        }
        $ownerPersonId = $row['owned_by_person_id'] ?? null;
        if ($ownerPersonId && $ownerPersonId === $userId) {
            if ($action === 'view' || $action === 'edit') {
                return $this->userHasArea('SA_KSF_CRM_EMAIL_VIEW') ||
                       $this->userHasArea('SA_KSF_CRM_EMAIL_MANAGE');
            }
        }
        if ($action === 'view') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_EMAIL_MANAGE');
        }
        return null;
    }
    private function userHasArea(string $area): bool {
        return function_exists('can_access') && can_access($area);
    }
    private function logRbacCheck(int $userId, string $action, string $module, ?int $recordId) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'RBAC check: ' . $action . ' on ' . $module . ' for user ' . $userId,
            'context'  => array(
                'action'      => $action,
                'module'      => $module,
                'record_id'   => $recordId,
                'user_id'     => $userId,
            ),
            'user_id'  => $userId,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
    public function email_before_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'email') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('email', 'before_save', $payload);
        $this->logEmailAction('email_before_save', $data);
        return null;
    }
    public function email_after_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'email') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('email', 'after_save', $payload);
        $this->logEmailAction('email_after_save', $data);
        return null;
    }
    public function email_before_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'email') {
            return null;
        }
        $this->fireWorkflowHook('email', 'before_delete', $data);
        $this->logEmailAction('email_before_delete', $data);
        return null;
    }
    public function email_after_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'email') {
            return null;
        }
        $this->fireWorkflowHook('email', 'after_delete', $data);
        $this->logEmailAction('email_after_delete', $data);
        return null;
    }
    private function logEmailAction(string $action, array $data) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'Email action: ' . $action,
            'context'  => $data,
            'user_id'  => isset($data['user_id']) ? (int) $data['user_id'] : 0,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
}
