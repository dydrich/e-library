var selected_doc = 0;
var selected_list = 'highlight';
var doc_type = 0;

document.addEventListener("DOMContentLoaded", function () {
    var signInForm = document.getElementById('signinform');
    if (signInForm) {
        signInForm.addEventListener('submit', function (event) {
            submit_login(event);
        }, false);
    } else {
        var loginBtn = document.getElementById('login_button');
        if (loginBtn) {
            loginBtn.addEventListener('click', function (event) {
                submit_login(event);
            }, false);
        }
    }

    var reqBtn = document.getElementById('req_button');
    if (reqBtn) {
        reqBtn.addEventListener('click', function (event) {
            request_password(event);
        }, false);
    }

    var closeReq = document.getElementById('closereq');
    if (closeReq) {
        closeReq.addEventListener('click', function (event) {
            show_sign_menu(event, 'reqpwd', 320);
        }, false);
    }

    var pwdToggles = document.querySelectorAll('[data-toggle-pwd]');
    for (var i = 0; i < pwdToggles.length; i++) {
        pwdToggles[i].addEventListener('click', function () {
            var targetId = this.getAttribute('data-toggle-pwd');
            var input = document.getElementById(targetId);
            if (!input) return;
            var icon = this.querySelector('i.material-icons');
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.textContent = 'visibility_off';
                this.setAttribute('aria-label', 'Nascondi password');
            } else {
                input.type = 'password';
                if (icon) icon.textContent = 'visibility';
                this.setAttribute('aria-label', 'Mostra password');
            }
        });
    }
});

var show_login_error = function (message) {
    var box = document.getElementById('login_error');
    var text = document.getElementById('login_error_text');
    if (box && text) {
        text.textContent = message;
        box.hidden = false;
    } else if (typeof j_alert === 'function') {
        j_alert("error", message);
    }
};

var clear_login_error = function () {
    var box = document.getElementById('login_error');
    if (box) {
        box.hidden = true;
    }
};

var submit_login = function (ev) {
    ev.preventDefault();
    clear_login_error();

    var formElement = document.getElementById('signinform');
    if (!formElement) return;

    var btn = document.getElementById('login_button');
    var btnSpan = btn ? btn.querySelector('span') : null;
    var originalLabel = btnSpan ? btnSpan.textContent : (btn ? btn.textContent : 'Accedi');

    var resetButton = function () {
        if (btn) {
            btn.disabled = false;
            if (btnSpan) {
                btnSpan.textContent = originalLabel;
            } else {
                btn.textContent = originalLabel;
            }
        }
    };

    if (btn) {
        btn.disabled = true;
        if (btnSpan) {
            btnSpan.textContent = 'Accesso in corso...';
        } else {
            btn.textContent = 'Accesso in corso...';
        }
    }

    var xhr = new XMLHttpRequest();
    var formData = new FormData(formElement);

    xhr.open('post', 'do_login.php');
    xhr.responseType = 'json';
    xhr.onerror = function () {
        resetButton();
        show_login_error('Errore di rete: impossibile contattare il server.');
    };
    xhr.onreadystatechange = function () {
        var DONE = 4;
        var OK = 200;
        if (xhr.readyState === DONE) {
            if (xhr.status === OK && xhr.response) {
                if (xhr.response.status === 'ok') {
                    document.location.href = 'welcome.php';
                    return;
                }
                resetButton();
                show_login_error(xhr.response.message || 'Username o password errata');
            } else {
                resetButton();
                var errMsg = (xhr.response && xhr.response.message)
                    ? xhr.response.message
                    : ('Errore di comunicazione (' + xhr.status + ')');
                show_login_error(errMsg);
            }
        }
    };
    xhr.send(formData);
};

var request_password = function () {
    var mailInput = document.getElementById('my-email');
    if (!mailInput) return;
    var mail = mailInput.value;

    var xhr = new XMLHttpRequest();
    var formData = new FormData();

    xhr.open('post', 'password_manager.php');
    formData.append('email', mail);
    formData.append('action', 'sendmail');
    xhr.responseType = 'json';
    xhr.onreadystatechange = function () {
        var DONE = 4;
        var OK = 200;
        if (xhr.readyState === DONE) {
            if (xhr.status === OK && xhr.response) {
                if (xhr.response.status === 'ok') {
                    j_alert('alert', xhr.response.message);
                } else {
                    j_alert("error", xhr.response.message || "Operazione non completata");
                }
                fade('reqpwd', 'out', 200, 0);
            } else {
                var errMsg = (xhr.response && xhr.response.message)
                    ? xhr.response.message
                    : ("Errore di comunicazione (" + xhr.status + ")");
                j_alert("error", errMsg);
            }
        }
    };
    xhr.send(formData);
};
