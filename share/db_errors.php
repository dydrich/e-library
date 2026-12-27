<?php
/**
 * Standalone database error page.
 * Intentionally does NOT include lib/start.php or lib/conn.php to prevent
 * redirect loops when the database connection is unavailable or misconfigured.
 */
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once "../lib/define.php";
require_once "../lib/I18n.php";
I18n::setInstance(new I18n(I18n::normalizeLanguage($_SESSION['__lang__'] ?? SITE_LANGUAGE)));

http_response_code(500);

$debug = (defined('APP_DEBUG') && APP_DEBUG) || !empty($_SESSION['__config__']['debug']);
$connectErrno = $_SESSION['connect_errno'] ?? null;
$connectError = $_SESSION['connect_error'] ?? null;
$mysqlError = is_array($_SESSION['__mysql_error__'] ?? null) ? $_SESSION['__mysql_error__'] : null;

$referer = ROOT_SITE;
if ($mysqlError && !empty($mysqlError['referer'])) {
	$referer = (string) $mysqlError['referer'];
}
$envMissing = (env_value('DB_USER', '') === '' || env_value('DB_NAME', '') === '');
?>
<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
	<meta http-equiv="content-type" content="text/html;charset=utf-8" />
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Errore di connessione al database</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
</head>
<body>
<main style="max-width: 720px; margin: 60px auto; padding: 24px; font-family: sans-serif;">
	<div class="mdc-elevation--z5" style="padding: 24px; background: #fff; border-radius: 4px;">
		<h2 style="display: flex; align-items: center; gap: 10px; margin-top: 0;">
			<i class="material-icons attention">warning</i>
			<span>Errore di accesso al database</span>
		</h2>
		<p>Non è stato possibile connettersi all'archivio dati o completare la query richiesta.</p>
		<?php if ($envMissing): ?>
			<p><strong>Configurazione incompleta:</strong> verifica che il file <code>.env</code> sia presente nella root del sito con i parametri <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code> e <code>DB_PASS</code>.</p>
		<?php else: ?>
			<p>Se il problema persiste, contatta l'amministratore del sito.</p>
		<?php endif; ?>

		<?php if ($debug): ?>
			<div style="margin-top: 20px; padding: 12px; background: #f8f9fa; border: 1px solid #ddd; overflow-x: auto;">
				<h4 style="margin-top: 0;">Dettagli tecnici (APP_DEBUG attivo)</h4>
				<?php if ($connectError): ?>
					<p><strong>Codice connessione:</strong> <?php echo htmlspecialchars((string) $connectErrno, ENT_QUOTES, 'UTF-8'); ?></p>
					<p><strong>Errore connessione:</strong> <?php echo htmlspecialchars((string) $connectError, ENT_QUOTES, 'UTF-8'); ?></p>
				<?php endif; ?>
				<?php if ($mysqlError): ?>
					<table style="width: 100%; border-collapse: collapse;">
						<?php foreach ($mysqlError as $k => $v): ?>
							<tr>
								<td style="padding: 6px; font-weight: bold; border-bottom: 1px solid #e0e0e0;"><?php echo htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8'); ?></td>
								<td style="padding: 6px; border-bottom: 1px solid #e0e0e0;"><?php echo htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div style="margin-top: 24px;">
			<a href="<?php echo htmlspecialchars($referer, ENT_QUOTES, 'UTF-8'); ?>" class="material_link">Torna alla pagina principale</a>
		</div>
	</div>
</main>
</body>
</html>