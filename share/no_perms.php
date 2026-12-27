<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once "../lib/define.php";
require_once "../lib/I18n.php";
I18n::setInstance(new I18n(I18n::normalizeLanguage($_SESSION['__lang__'] ?? SITE_LANGUAGE)));
http_response_code(403);
?>
<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Accesso negato</title>
	<link rel="stylesheet" href="../css/general.css">
</head>
<body>
	<main style="max-width: 560px; margin: 60px auto; padding: 24px; font-family: sans-serif;">
		<h1>Accesso negato</h1>
		<p>Non disponi dei permessi necessari per accedere a questa risorsa.</p>
		<p><a href="<?php echo htmlspecialchars(ROOT_SITE, ENT_QUOTES, 'UTF-8'); ?>">Torna alla pagina principale</a></p>
	</main>
</body>
</html>
