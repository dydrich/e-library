<?php
require_once "lib/start.php";
require_once "lib/TwoFactorManager.php";

check_session(MAIN_WINDOW);

$uid = (int) $user->getUid();
$tfa = new \elibrary\TwoFactorManager($db);
$tfa->ensureSchema();

$policyMode = $tfa->getPolicyMode();
$rec = $tfa->getUserRecord($uid);
$isEnabled = (bool) ($rec && (int) ($rec['enabled'] ?? 0) === 1);
$confirmedAt = $isEnabled && !empty($rec['confirmed_at']) ? date('d/m/Y H:i', strtotime((string) $rec['confirmed_at'])) : '';
$unusedRecoveryCount = $isEnabled ? $tfa->countUnusedRecoveryCodes($uid) : 0;

$mailEnabled = function_exists('env_value')
	? in_array(strtolower(trim((string) env_value('MAIL_ENABLED', 'false'))), ['1', 'true', 'yes', 'on'], true)
	: false;

$policyLabels = [
	'off' => 'Disattivata a livello di sistema',
	'optional' => 'Opzionale per tutti gli utenti',
	'admin_librarian' => 'Obbligatoria per Amministratori e Bibliotecari',
	'all' => 'Obbligatoria per tutti gli utenti',
];
$policyLabel = $policyLabels[$policyMode] ?? 'Opzionale per tutti gli utenti';

include "account_2fa.html.php";
