<?php

require_once "../lib/start.php";
require_once "../lib/UploadManager.php";
require_once "../lib/MimeType.php";

check_session();
check_role($user, [User::$ADMIN, User::$LIBRARIAN]);

?>
<!DOCTYPE html>
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>File uploader</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" />
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
    <script type="text/javascript"></script>
    </head>
<body style="background-color: #FFF !important; background: none">
    <form action="upload_manager.php?action=upload" method="post" enctype="multipart/form-data" id="doc_form">
        <?php echo csrf_field(); ?>
        <div style="height: 45px; display: block" id="_div">
        <?php if (isset($_REQUEST['action'])){ ?>
            <div style="padding-left: 2px">
                <span style="font-weight: normal" id="_span"></span>
                <p>
                    <a href="#" onclick="parent.del_file(event);" class="material_link accent_color">Annulla upload</a>
                </p>
            </div>
        <?php
        }
        else{
        ?>
            <input class="file" type="file" name="fname" id="fname" style="width: 90%; border: 1px solid lightgray;" onchange="if (parent && typeof parent.loading === 'function') { parent.loading('Caricamento copertina...', 30); } document.forms[0].submit();" />
        <?php
        }
        ?>
        </div>
    </form>
</body>
</html>
<?php

if (isset($_REQUEST['action']) && $_REQUEST['action'] == "upload" && isset($_FILES['fname'])){
    verify_csrf_token(MAIN_WINDOW);
    $file_name = basename((string) $_FILES['fname']['name']);
	$file = preg_replace("/ /", "_", $file_name);
	$file = preg_replace("/'/", "", $file);
	$file = preg_replace("/\\\\/", "", $file);
	$upload_manager = new UploadManager($_FILES['fname'], $db, null);

    $ext = ['jpg', 'jpeg', 'gif', 'png'];
    $docRoot = trim((string) ($_SESSION['__config__']['document_root'] ?? ''));
    if ($docRoot === '') {
        $docRoot = dirname(__DIR__);
    }
    $dir = rtrim($docRoot, '/') . "/images/covers/";
	$ret = $upload_manager->upload($ext);
    $path = $dir.$ret;
    if(!$ret) {
        $errMsg = "Impossibile caricare la copertina: verifica che il file sia un'immagine valida (JPG, PNG, GIF) e che la cartella images/covers sia scrivibile.";
	    print("<script>if (parent && typeof parent.loaded_with_error === 'function') { parent.loaded_with_error(" . json_encode($errMsg) . "); } if (parent && typeof parent.reload_iframe === 'function') { parent.reload_iframe(''); }</script>");
        exit;
    }

	$fs = 0;
	$dati_file = MimeType::getMimeContentType($file);
	if (file_exists($path)) {
        $fs = filesize($path);
        $dati_file['size'] = formatBytes($fs, 2);
	}
    else {
        $dati_file['size'] = "non trovato";
    }

	$dati_file['encoded_name'] = $file;
	$safeName = htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8');
	$safeType = htmlspecialchars((string) ($dati_file['tipo'] ?? ''), ENT_QUOTES, 'UTF-8');
	$safeSize = htmlspecialchars((string) $dati_file['size'], ENT_QUOTES, 'UTF-8');
	$safeRet = htmlspecialchars((string) $ret, ENT_QUOTES, 'UTF-8');
	$html = "Nome file: {$safeName}<br />Tipo: {$safeType}<br />Size: {$safeSize}<br />Nome in archivio: {$safeRet}";
	print('<script>document.getElementById("_span").innerHTML = ' . json_encode($html) . '; parent.document.getElementById("server_file").value = ' . json_encode((string) $ret) . '; if (parent && typeof parent.loaded === "function") { parent.loaded("Copertina caricata"); }</script>');
}
