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
	$tokenJson = json_encode(csrf_token());
	$inlineHook = <<<'JS'
(function () {
    if (window.__CSRF_XHR_HOOKED__) {
        return;
    }
    window.__CSRF_XHR_HOOKED__ = true;

    function getCsrfToken() {
        if (window.__CSRF_TOKEN__) {
            return window.__CSRF_TOKEN__;
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            return meta.getAttribute('content') || '';
        }
        try {
            if (window.parent && window.parent !== window && window.parent.__CSRF_TOKEN__) {
                return window.parent.__CSRF_TOKEN__;
            }
        } catch (e) {
            // ignore cross-origin parent
        }
        return '';
    }

    function isSameOrigin(url) {
        if (!url) {
            return true;
        }
        try {
            var parsed = new URL(url, window.location.href);
            return parsed.origin === window.location.origin;
        } catch (e) {
            return !/^(?:[a-z]+:)?\/\//i.test(url);
        }
    }

    if (window.XMLHttpRequest && XMLHttpRequest.prototype) {
        var origOpen = XMLHttpRequest.prototype.open;
        var origSend = XMLHttpRequest.prototype.send;

        XMLHttpRequest.prototype.open = function (method, url) {
            this.__csrfMethod = (method || '').toUpperCase();
            this.__csrfUrl = url;
            return origOpen.apply(this, arguments);
        };

        XMLHttpRequest.prototype.send = function (body) {
            var method = this.__csrfMethod || '';
            if ((method === 'POST' || method === 'PUT' || method === 'DELETE' || method === 'PATCH') && isSameOrigin(this.__csrfUrl)) {
                var token = getCsrfToken();
                if (token) {
                    try {
                        this.setRequestHeader('X-CSRF-Token', token);
                    } catch (e) {
                        // ignore if headers cannot be set
                    }
                    try {
                        if (typeof FormData !== 'undefined' && body instanceof FormData) {
                            if (!body.has || !body.has('_csrf_token')) {
                                body.append('_csrf_token', token);
                            }
                        } else if (typeof URLSearchParams !== 'undefined' && body instanceof URLSearchParams) {
                            if (!body.has('_csrf_token')) {
                                body.append('_csrf_token', token);
                            }
                        } else if (typeof body === 'string' && body.indexOf('_csrf_token=') === -1 && body.trim().charAt(0) !== '{' && body.trim().charAt(0) !== '[') {
                            body = body.length > 0 ? (body + '&_csrf_token=' + encodeURIComponent(token)) : ('_csrf_token=' + encodeURIComponent(token));
                            return origSend.call(this, body);
                        }
                    } catch (e) {
                        // fallback to header-only
                    }
                }
            }
            return origSend.apply(this, arguments);
        };
    }

    function injectFormTokens() {
        var token = getCsrfToken();
        if (!token) {
            return;
        }
        var forms = document.querySelectorAll('form');
        for (var i = 0; i < forms.length; i++) {
            var form = forms[i];
            if ((form.getAttribute('method') || '').toLowerCase() === 'post' && !form.querySelector('input[name="_csrf_token"]')) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_csrf_token';
                input.value = token;
                form.appendChild(input);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectFormTokens);
    } else {
        injectFormTokens();
    }
})();
JS;
	return '<script type="application/javascript">window.__CSRF_TOKEN__ = ' . $tokenJson . ";\n" . $inlineHook . "\n</script>";
}

function verify_csrf_token($window = AJAX_CALL) {
	$submitted = '';
	if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
		$submitted = trim((string) $_SERVER['HTTP_X_CSRF_TOKEN']);
	}
	else if (function_exists('getallheaders')) {
		foreach (getallheaders() as $hName => $hVal) {
			if (strtolower((string) $hName) === 'x-csrf-token') {
				$submitted = trim((string) $hVal);
				break;
			}
		}
	}

	if ($submitted === '' && isset($_POST['_csrf_token'])) {
		$submitted = trim((string) $_POST['_csrf_token']);
	}
	else if ($submitted === '' && isset($_REQUEST['_csrf_token'])) {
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
