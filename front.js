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

    var tfaForm = document.getElementById('twofactorform');
    if (tfaForm) {
        tfaForm.addEventListener('submit', function (event) {
            submit_two_factor(event);
        }, false);
    }

    var tfaEmailBtn = document.getElementById('tfa_send_email_btn');
    if (tfaEmailBtn) {
        tfaEmailBtn.addEventListener('click', function () {
            send_two_factor_email_otp();
        }, false);
    }

    var tfaModeBtn = document.getElementById('tfa_mode_toggle_btn');
    if (tfaModeBtn) {
        tfaModeBtn.addEventListener('click', function () {
            toggle_two_factor_mode();
        }, false);
    }

    var tfaCancelBtn = document.getElementById('tfa_cancel_btn');
    if (tfaCancelBtn) {
        tfaCancelBtn.addEventListener('click', function () {
            cancel_two_factor();
        }, false);
    }
});

var tfa_mode = 'totp';

var show_login_error = function (message) {
    var infoBox = document.getElementById('login_info');
    if (infoBox) infoBox.hidden = true;
    var box = document.getElementById('login_error');
    var text = document.getElementById('login_error_text');
    if (box && text) {
        text.textContent = message;
        box.hidden = false;
    } else if (typeof j_alert === 'function') {
        j_alert("error", message);
    }
};

var show_login_info = function (message) {
    clear_login_error();
    var box = document.getElementById('login_info');
    var text = document.getElementById('login_info_text');
    if (box && text) {
        text.textContent = message;
        box.hidden = false;
    }
};

var clear_login_error = function () {
    var box = document.getElementById('login_error');
    if (box) {
        box.hidden = true;
    }
};

var show_two_factor_step = function (emailOtpAvailable) {
    tfa_mode = 'totp';
    var signInForm = document.getElementById('signinform');
    var pwdReq = document.getElementById('pwd_req');
    var tfaForm = document.getElementById('twofactorform');
    var tfaEmailBtn = document.getElementById('tfa_send_email_btn');
    var tfaCode = document.getElementById('tfa_code');
    var titleEl = document.querySelector('.auth_title');
    var subtitleEl = document.querySelector('.auth_subtitle');
    var iconEl = document.querySelector('.auth_icon_badge i.material-icons');

    if (signInForm) signInForm.hidden = true;
    if (pwdReq) pwdReq.hidden = true;
    if (tfaForm) tfaForm.hidden = false;
    if (tfaEmailBtn) tfaEmailBtn.hidden = !emailOtpAvailable;
    if (titleEl) titleEl.textContent = 'Verifica a due fattori';
    if (subtitleEl) subtitleEl.textContent = 'Inserisci il codice generato dalla tua app Authenticator o ricevuto via email';
    if (iconEl) iconEl.textContent = 'verified_user';
    if (tfaCode) {
        tfaCode.value = '';
        tfaCode.focus();
    }
};

var reset_to_login_step = function () {
    var signInForm = document.getElementById('signinform');
    var pwdReq = document.getElementById('pwd_req');
    var tfaForm = document.getElementById('twofactorform');
    var infoBox = document.getElementById('login_info');
    var btn = document.getElementById('login_button');
    var btnSpan = btn ? btn.querySelector('span') : null;
    var titleEl = document.querySelector('.auth_title');
    var subtitleEl = document.querySelector('.auth_subtitle');
    var iconEl = document.querySelector('.auth_icon_badge i.material-icons');

    if (tfaForm) tfaForm.hidden = true;
    if (signInForm) signInForm.hidden = false;
    if (pwdReq) pwdReq.hidden = false;
    if (infoBox) infoBox.hidden = true;
    if (btn) {
        btn.disabled = false;
        if (btnSpan) btnSpan.textContent = 'Accedi';
    }
    if (titleEl) titleEl.textContent = 'Accedi al sito';
    if (subtitleEl) subtitleEl.textContent = 'Inserisci le tue credenziali per entrare in biblioteca';
    if (iconEl) iconEl.textContent = 'lock_open';
};

var toggle_two_factor_mode = function () {
    var label = document.getElementById('tfa_label');
    var input = document.getElementById('tfa_code');
    var btnSpan = document.querySelector('#tfa_mode_toggle_btn span');
    if (tfa_mode === 'recovery') {
        tfa_mode = 'totp';
        if (label) label.textContent = 'Codice a 6 cifre (app Authenticator o email)';
        if (input) { input.placeholder = '123456'; input.value = ''; input.focus(); }
        if (btnSpan) btnSpan.textContent = 'Usa un codice di recupero';
    } else {
        tfa_mode = 'recovery';
        if (label) label.textContent = 'Codice di recupero monouso (es. A1B2C-3D4E5)';
        if (input) { input.placeholder = 'XXXXX-XXXXX'; input.value = ''; input.focus(); }
        if (btnSpan) btnSpan.textContent = 'Usa codice Authenticator / email';
    }
};

var submit_two_factor = function (ev) {
    ev.preventDefault();
    clear_login_error();
    var codeInput = document.getElementById('tfa_code');
    var code = codeInput ? codeInput.value.trim() : '';
    if (!code) {
        show_login_error('Inserisci il codice di verifica.');
        return;
    }

    var verifyBtn = document.getElementById('tfa_verify_btn');
    var verifySpan = verifyBtn ? verifyBtn.querySelector('span') : null;
    if (verifyBtn) verifyBtn.disabled = true;
    if (verifySpan) verifySpan.textContent = 'Verifica in corso...';

    var xhr = new XMLHttpRequest();
    var fd = new FormData();
    fd.append('action', 'verify');
    fd.append('mode', tfa_mode);
    fd.append('code', code);

    xhr.open('post', 'do_login_2fa.php');
    xhr.responseType = 'json';
    xhr.onerror = function () {
        if (verifyBtn) verifyBtn.disabled = false;
        if (verifySpan) verifySpan.textContent = 'Verifica e accedi';
        show_login_error('Errore di rete: impossibile contattare il server.');
    };
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        var resp = xhr.response || {};
        if (xhr.status === 200 && resp.status === 'ok') {
            document.location.href = 'welcome.php';
            return;
        }
        if (verifyBtn) verifyBtn.disabled = false;
        if (verifySpan) verifySpan.textContent = 'Verifica e accedi';
        if (resp.status === 'session_expired' || resp.status === 'locked') {
            reset_to_login_step();
        }
        show_login_error(resp.message || 'Codice di verifica non valido.');
    };
    xhr.send(fd);
};

var send_two_factor_email_otp = function () {
    var btn = document.getElementById('tfa_send_email_btn');
    if (btn) btn.disabled = true;
    var xhr = new XMLHttpRequest();
    var fd = new FormData();
    fd.append('action', 'send_email_otp');
    xhr.open('post', 'do_login_2fa.php');
    xhr.responseType = 'json';
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        if (btn) btn.disabled = false;
        var resp = xhr.response || {};
        if (xhr.status === 200 && resp.status === 'ok') {
            tfa_mode = 'email';
            show_login_info(resp.message || 'Codice inviato via email.');
            var codeInput = document.getElementById('tfa_code');
            if (codeInput) codeInput.focus();
        } else {
            show_login_error(resp.message || 'Impossibile inviare il codice via email.');
        }
    };
    xhr.send(fd);
};

var cancel_two_factor = function () {
    var xhr = new XMLHttpRequest();
    var fd = new FormData();
    fd.append('action', 'cancel');
    xhr.open('post', 'do_login_2fa.php');
    xhr.responseType = 'json';
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            clear_login_error();
            reset_to_login_step();
        }
    };
    xhr.send(fd);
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
                if (xhr.response.status === '2fa_required') {
                    resetButton();
                    show_two_factor_step(!!xhr.response.email_otp_available);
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
