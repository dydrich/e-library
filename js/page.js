var logged = false;

function include_dom(script_filename) {
    var html_doc = document.getElementsByTagName('head').item(0);
    var js = document.createElement('script');
    js.setAttribute('language', 'javascript');
    js.setAttribute('type', 'text/javascript');
    js.setAttribute('src', script_filename);
    html_doc.appendChild(js);
    return false;
}

function coming_soon(){
    alert('Coming soon');
}

function trim (str) {
	str = str.replace(/^\s+/, '');
	for (var i = str.length - 1; i >= 0; i--) {
		if (/\S/.test(str.charAt(i))) {
			str = str.substring(0, i + 1);
			break;
		}
	}
	return str;
}


function register(){
    coming_soon();
}

function do_logout(){
    document.location.href = "/logout.php";
}

function in_array(ar, val){
    //alert("==="+val+"===");
    for(var i = 0; i < ar.length; i++)
        if(ar[i] == val)
            return true;

    return false;
}

Array.prototype.remove_by_value = function(val) {
    for(var i=0; i<this.length; i++) {
        if (this[i] === val) {
            this.splice(i, 1);
            break;
        }
    }
};

window.sqlalert = function(){
	j_alert("error", "Si è verificato un errore. Si prega di contattare il responsabile del software per la risoluzione", 3);
};

function fade(id, io, tm, opacity) {
    var el = document.getElementById(id);
    if(io == "in"){
        el.style.opacity = opacity
    }
    else{
        el.style.opacity = 0
    }
    
    el.style.transition = "opacity " + tm + "ms";
    el.style.WebkitTransition = "opacity " + tm + "ms";
    if (io === 'out') {
        tm += 10;
        window.setTimeout(function () {
            el.style.display = 'none';
        }, tm);
    }
}

function slide(id, io, tm, opacity) {
    var el = document.getElementById(id);
    io === "in" ? el.style.opacity = opacity : el.style.opacity = 0;
    el.style.transition = "opacity " + tm + "ms";
    el.style.WebkitTransition = "opacity " + tm + "ms";
    if (io === 'out') {
        tm += 10;
        window.setTimeout(function () {
            el.style.display = 'none';
        }, tm);
    }
}

var load_jalert = function(){
    document.getElementById('nobutton').addEventListener('click', function (event) {
        event.preventDefault();
        fade('overlay', 'out', 100);
        fade('confirm', 'out', 300);
        return false;
    })
};

var j_alert = function(type, msg){
    var mtop = mleft = 0;
    mtop = (window.innerHeight - 300) / 2;
    mleft = (window.innerWidth - 500) / 2;
    console.log("top==>"+mtop+" su altezza screen="+screen.height+" e H browser="+window.innerHeight);
    console.log("left==>"+mleft+" su larghezza screen="+screen.width+" e L browser="+window.innerWidth);
    if (type === "alert") {
        document.getElementById('alertmessage').innerText = msg;
        var _alert = document.getElementById('alert');
        overlay = document.getElementById('overlay');
        overlay.style.opacity = 0;
        overlay.style.display = 'block';
        _alert.style.opacity = 0;
        _alert.style.display = 'grid';
        _alert.style.top = mtop+"px";
        _alert.style.left = mleft+"px";
        window.setTimeout(function(){
            fade('overlay', 'in', .1, .3);
            fade('alert', 'in', .3, 1);
        }, 10);
        window.setTimeout(function(){
            fade('alert', 'out', 500, 0);
            fade('overlay', 'out', 100, 0);
        }, 2500);
    }
    else if (type === "error") {
        document.getElementById('errormessage').innerHTML = msg;
        _alert = document.getElementById('error');
        overlay = document.getElementById('overlay');
        overlay.style.opacity = 0;
        overlay.style.display = 'block';
        _alert.style.opacity = 0;
        _alert.style.display = 'grid';
        _alert.style.top = mtop+"px";
        _alert.style.left = mleft+"px";
        window.setTimeout(function(){
            fade('overlay', 'in', .1, .3);
            fade('error', 'in', .3, 1);
        }, 10);
        window.setTimeout(function(){
            fade('error', 'out', 500, 0);
            fade('overlay', 'out', 100, 0);
        }, 2500);
    }
    else if (type === "information") {
        var field = msg.data_field;
        var infomessage = document.getElementById('infomessage');
        //infomessage.style.width = "500px";
        //infomessage.style.height = "300px";
        var _text = '';
        if (field === 'user') {
            // show user account data
            _text = 'Username: '+msg.user.login;
            _text += '<br>';
            _text += 'Password: '+msg.user.password;
        }
        else if (field === 'validation_data') {
            _text = msg.validation_message;
        }
        else if("warning") {
            _text = msg.warning_message;
        }
        infomessage.innerHTML = _text;
        document.getElementById("message_title").innerText = msg.message;
        //infomessage.style.height = '50px';
        var _info = document.getElementById('information');
        overlay = document.getElementById('overlay');
        _info.style.opacity = 0;
        
        _info.style.top = mtop+"px";
        _info.style.left = mleft+"px";
        
        document.getElementById("close_button").addEventListener('click', function (ev) {
            window.setTimeout(function () {
                fade('overlay', 'out', 100, .3);
                fade('information', 'out', 500, 1);
            }, 10);
            if(msg.focus != null) {
                document.getElementById(msg.focus).focus();
            }
            
        });
        overlay.style.opacity = 0;
        overlay.style.display = 'block';
        _info.style.display = 'grid';
        window.setTimeout(function () {
            fade('overlay', 'in', 100, .3);
            fade('information', 'in', 300, 1);
        }, 10);
    }
    else if (type === "confirm") {
        var confirmmessage = document.getElementById('confirmmessage');
        confirmmessage.innerHTML = msg;
        var _confirm = document.getElementById('confirm');
        overlay = document.getElementById('overlay');
        _confirm.style.opacity = 0;
        _confirm.style.display = 'grid';
        _confirm.style.top = mtop+"px";
        _confirm.style.left = mleft+"px";
        overlay.style.opacity = 0;
        overlay.style.display = 'block';
        window.setTimeout(function () {
            fade('overlay', 'in', 100, .3);
            fade('confirm', 'in', 300, 1);
        }, 10);

    }
    else if (type === 'working') {
        var _i = document.querySelector('#alert .alert_title i');
        _span = document.querySelector('#alert .alert_title span');
        _span.innerText = 'Attendi';
        document.getElementById('alertmessage').innerText = msg;
        _alert = document.getElementById('error');
        _alert.style.top = mtop;
        _alert.style.left = mleft;
        window.setTimeout(function () {
            fade('overlay', 'in', 100, .3);
            fade('confirm', 'in', 300, 1);
        }, 10);
    }
};

var show_user_menu = function (event, elem, right_offset) {
    event.preventDefault();
    var menu = document.getElementById(elem);
    if (menu.style.display === 'block') {
        window.setTimeout(function () {
            fade(elem, 'out', 500, 0);
        }, 10);
    }
    else {
        menu.style.opacity = 0;
        var arrow = document.getElementById('arrow');
        var header = document.getElementById('header');
        arrow_coord = arrow.getBoundingClientRect();
        header_coord = header.getBoundingClientRect();
        menu.style.top = parseInt(arrow_coord.bottom)+"px";
        menu.style.left = parseInt(header_coord.right - right_offset)+"px";
        menu.style.display = 'block';
        window.setTimeout(function () {
            fade(elem, 'in', 500, 1);
        }, 10);
    }
};

var show_context_menu = function (event, data, height, _menu) {
    event.preventDefault();
    var menu = document.getElementById(_menu);
    var x, y;
    if (menu.style.display === 'block') {
        x = event.clientX;
        y = event.pageY;

        menu.style.top = parseInt(y)+"px";
        menu.style.left = parseInt(x)+"px";
    }
    else {
        menu.style.opacity = 0;
        x = event.clientX;
        y = event.pageY;

        menu.style.height = parseInt(height)+'px !important';
        menu.style.top = parseInt(y)+"px";
        menu.style.left = parseInt(x)+"px";
        menu.style.display = 'block';
        menu.style.height = parseInt(height)+'px !important';
        window.setTimeout(function () {
            fade(_menu, 'in', 500, 1);
        }, 10);
    }
};

var clear_context_menu;
clear_context_menu = function (event, _menu) {
    event.preventDefault();
    var menu = document.getElementById(_menu);
    if (menu.style.display === 'block') {
        window.setTimeout(function () {
            fade(_menu, 'out', 500, 0);
        }, 10);
    }
    else {
        return false;
    }
};

var show_profile_menu = function (event) {
    event.preventDefault();
    var menu = document.getElementById("profile_menu");
    var x, y;
    var coords = document.getElementById("profile").getBoundingClientRect();
    var h_coords = document.getElementById("header").getBoundingClientRect();
    x = coords.left;
    y = h_coords.bottom;

    menu.style.opacity = 0;
    menu.style.position = "absolute";
    menu.style.top = parseInt(y)+"px";
    menu.style.left = parseInt(x)+"px";
    menu.style.display = 'block';
    window.setTimeout(function () {
        fade("profile_menu", 'in', 500, 1);
    }, 10);
};

/*
codice per la visualizzazione dei processi in background

 */
var exec_code;
var bckg_timer;
var background_process = function(msg, tm, show_progress) {
    var bg = document.getElementById('background');
    if (!bg) return;
    var titleEl = bg.querySelector('.modern_modal_title') || bg.querySelector('.alert_title span');
    var iconEl = bg.querySelector('.modern_modal_badge i') || bg.querySelector('.alert_title i');
    var msgEl = document.getElementById('background_msg');
    if (iconEl) iconEl.innerText = 'hourglass_empty';
    if (titleEl) titleEl.innerText = "Attendi";
    if (msgEl) msgEl.innerText = (msg !== undefined && msg !== null) ? String(msg) : '';

    if (!bg.classList.contains('modern_modal')) {
        var mtop = screen.height / 3;
        var mleft = (screen.width - 300) / 2;
        bg.style.top = mtop + "px";
        bg.style.left = mleft + "px";
    }
    var overlay = document.getElementById('overlay');
    if (overlay) {
        overlay.style.display = 'block';
        fade('overlay', 'in', 300, 0.35);
    }
    bg.style.display = 'block';
    fade('background', 'in', 300, 1);

    timeout = (typeof tm === 'number' && tm > 0) ? tm : 30;
    clearTimeout(bckg_timer);
    bckg_timer = setTimeout(function() {
        background_progress(String(msg || ''), show_progress);
    }, 1000);
};

var background_progress = function(msg, show_progress) {
    timeout--;
    if (timeout > 0) {
        if (show_progress) {
            tm++;
            //alert(tm);
            if(tm > 5){
                tm = 0;
                msg = msg.substr(0, msg.length - 5);
                var msgEl = document.getElementById('background_msg');
                if (msgEl) msgEl.innerText = msg;
            }
            else {
                msg += ".";
                var msgEl = document.getElementById('background_msg');
                if (msgEl) msgEl.innerText = msg;
            }
        }
        bckg_timer = setTimeout(
            function() {
                background_progress(msg, show_progress);
            },
            1000
        );
    }
    else{
        loaded("Operazione completata");
    }
};

var loaded = function(txt) {
    clearTimeout(bckg_timer);
    var bg = document.getElementById('background');
    if (bg) {
        var iconEl = bg.querySelector('.modern_modal_badge i') || bg.querySelector('.alert_title i');
        var titleEl = bg.querySelector('.modern_modal_title') || bg.querySelector('.alert_title span');
        var msgEl = document.getElementById('background_msg');
        if (iconEl) iconEl.innerText = 'thumb_up';
        if (titleEl) titleEl.innerText = "Successo";
        if (msgEl) msgEl.innerText = txt;
    }
    window.setTimeout(function() {
        fade('overlay', 'out', 50, 0);
        fade('background', 'out', 50, 0);
    }, 1200);
};

var loaded_with_error = function(txt) {
    clearTimeout(bckg_timer);
    var bg = document.getElementById('background');
    if (bg) bg.style.display = 'none';
    var overlay = document.getElementById('overlay');
    if (overlay) overlay.style.display = 'none';
    j_alert("error", txt);
};

var loading = function(string, time){
    background_process(string, time);
};
var tm = 0;

var show_drawer = function(e) {
    if ($('#drawer').is(':visible')) {
        $('#drawer').hide('slide', 500);
        $('#overlay').hide();
        return false;
    }
    var offset = $('#main').offset();
    tempY = offset.top;
    tempX = offset.left;
    $('#drawer').css({top: parseInt(tempY)+"px"});
    $('#drawer').css({left: parseInt(tempX)+"px"});
    $('#overlay').show();
    $('#drawer').show('slide', 500);
    return false;
};

var setOverlayEvent = function() {
    $('#overlay').click(function(event) {
        if ($('#overlay').is(':visible')) {
            show_drawer(event);
        }
    });
    $('#open_drawer').click(function(event){
        show_drawer(event);
    });
};

var show_error = function(error) {
    j_alert("error", error);
};

var getFileName;
getFileName = function (fileID, action, path) {
    var xhr = new XMLHttpRequest();
    var formData = new FormData();
    xhr.open('post', path+'share/get_file_name.php');

    formData.append('doc_id', fileID);
    xhr.responseType = 'json';
    xhr.send(formData);
    xhr.onreadystatechange = function () {
        var DONE = 4; // readyState 4 means the request is done.
        var OK = 200; // status 200 is a successful return.
        console.log(xhr);
        if (xhr.readyState === DONE) {
            if (xhr.status === OK) {
                filename = xhr.response.file;
                type = xhr.response.type;
                link = xhr.response.res_link;

                if(action === 'open_in_browser') {
                    if(type === '1') {
                        document.location.href = path+'library/'+filename;
                    }
                    else {
                        window.open(link, '_blank');
                    }
                }
                else if(action === 'download') {
                    document.location.href = path+'share/download_manager.php'+filename;
                }
            }
        } else {
            console.log('Error: ' + xhr.status);
            return false;
        }
    }
};


var toggle_fixed_drawer;
toggle_fixed_drawer = function(e) {
    var fdrawer = document.getElementById('menu');
    var content = document.getElementById('content');
    if (fdrawer.style.display === 'block') {
        fdrawer.style.display = 'none';
        content.style.width = '100%';
        return false;
    }
    fdrawer.style.display = 'block';
    fdrawer.style.width = '20%';
    content.style.width = '80%';
    fdrawer.style.overflow = 'auto';
    return false;
};

var toggle_mobile_drawer;
toggle_mobile_drawer = function(e) {
    var fdrawer = document.getElementById('menu');
    if (fdrawer.style.display === 'block') {
        fdrawer.style.display = 'none';
        return false;
    }
    fdrawer.style.display = 'block';
    if (window.screen.width < 641) {
        fdrawer.style.width = '100%';
        document.getElementById('menuspacer').style.display = 'none';
    }
    else {
        fdrawer.style.width = '30%';
    }

    return false;
};

var show_sign_menu = function (event, elem, right_offset) {
    event.preventDefault();
    var menu = document.getElementById(elem);
    if (menu.style.display === 'block') {
        window.setTimeout(function () {
            fade(elem, 'out', 500, 0);
        }, 10);
    }
    else {
        menu.style.opacity = 0;
        var arrow = document.getElementById('arrow');
        var header = document.getElementById('header');
        header_coord = header.getBoundingClientRect();
        menu.style.top = parseInt(header_coord.bottom - 15)+"px";
        menu.style.left = parseInt(header_coord.right - right_offset)+"px";
        menu.style.display = 'block';
        window.setTimeout(function () {
            fade(elem, 'in', 500, 1);
        }, 10);
    }
};

var do_nothing = function () {
    return false;
};

var scroll_button = function (btn) {
    var usedHeight = 0;
    var heightMain = document.getElementById('main').clientHeight;
    var heightScreen = window.screen.height;
    if (heightMain > heightScreen) {
        usedHeight = heightScreen - 200;
    }
    else {
        usedHeight = heightMain - 50;
    }
    var screenW = screen.width;
    var bodyW = document.body.clientWidth;
    var right_offset = (bodyW - document.getElementById('main').clientWidth) / 2;
    right_offset += document.getElementById('right_col').clientWidth;
    right_offset -= 18;

    return [usedHeight, right_offset];
};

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
            // cross-origin parent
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

    document.addEventListener('DOMContentLoaded', function () {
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
    });
})();

/**
 * Shared grid/compact view mode toggle with per-view localStorage persistence.
 * Default is always 'grid' (existing card layout).
 */
window.initViewModeToggle = function (options) {
    if (!options || !options.targetId || !options.storageKey) {
        return;
    }
    var target = document.getElementById(options.targetId);
    if (!target) {
        return;
    }
    var storageKey = String(options.storageKey);
    var buttons = options.toggleSelector
        ? document.querySelectorAll(options.toggleSelector)
        : [];

    function applyMode(mode) {
        var isCompact = (mode === 'compact');
        target.classList.toggle('is_compact', isCompact);
        for (var i = 0; i < buttons.length; i++) {
            var b = buttons[i];
            var active = (b.getAttribute('data-view-mode') === (isCompact ? 'compact' : 'grid'));
            b.classList.toggle('is_active', active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        }
    }

    var saved = 'grid';
    try {
        var raw = window.localStorage.getItem(storageKey);
        if (raw === 'compact' || raw === 'grid') {
            saved = raw;
        }
    } catch (e) {}
    applyMode(saved);

    for (var j = 0; j < buttons.length; j++) {
        buttons[j].addEventListener('click', function (ev) {
            ev.preventDefault();
            var mode = this.getAttribute('data-view-mode') === 'compact' ? 'compact' : 'grid';
            applyMode(mode);
            try {
                window.localStorage.setItem(storageKey, mode);
            } catch (e) {}
        });
    }
};
