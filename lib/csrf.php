<?php

/**
 * Session-based CSRF protection helpers.
 */
function csrf_token() {
	if (empty($_SESSION['__csrf_token__']) || !is_string($_SESSION['__csrf_token__'])) {
		$_SESSION['__csrf_token__'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['__csrf_token__'];
}

function csrf_regenerate_token() {
	$_SESSION['__csrf_token__'] = bin2hex(random_bytes(32));
	return $_SESSION['__csrf_token__'];
}

function csrf_field() {
	$token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
	return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
}

function csrf_script() {
	$token = json_encode(csrf_token());
	return '<script type="application/javascript">window.__CSRF_TOKEN__ = ' . $token . ';</script>';
}

function verify_csrf_token($window = AJAX_CALL) {
	$submitted = '';
	if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
		$submitted = trim((string) $_SERVER['HTTP_X_CSRF_TOKEN']);
	}
	else if (isset($_POST['_csrf_token'])) {
		$submitted = trim((string) $_POST['_csrf_token']);
	}
	else if (isset($_REQUEST['_csrf_token'])) {
		$submitted = trim((string) $_REQUEST['_csrf_token']);
	}

	$expected = csrf_token();
	if ($submitted === '' || !hash_equals($expected, $submitted)) {
		http_response_code(403);
		if ($window == AJAX_CALL) {
			header("Content-type: application/json");
			echo json_encode(array(
				"status" => "ko",
				"message" => "Token di sicurezza CSRF non valido o scaduto. Ricarica la pagina e riprova."
			));
		}
		else {
			header("Content-type: text/plain; charset=utf-8");
			echo "Token di sicurezza CSRF non valido o scaduto. Torna indietro, ricarica la pagina e riprova.";
		}
		exit;
	}
	return true;
}
