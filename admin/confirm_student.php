<?php
/**
 * Created by VSCode.
 * User: riccardo
 * Date: 08/10/23
 * Time: 11:20
 */

require_once "../lib/start.php";
require_once "../lib/load_env.php";
require_once "../lib/Mobile_Detect.php";

$drawer_label = "Conferma la richiesta";
$detect = new Mobile_Detect;

/**
* attiva l'utente a seguito della conferma
* segue il link della mail
*/
$token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$id_valid = true;
$background_color = "white";
$response = array("status" => "ok", "message" => "Operazione completata");
try {
    $stmt = $db->prepare("SELECT _id, uid, state, due_date FROM rb_requests WHERE token = ? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();
    $vals = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$vals) {
        $response['message'] = "Token non valido";
        $response['error_code'] = "TK2";
        $response['status'] = "ko";
        $id_valid = false;
        $background_color = "rgba(200, 6, 6, .2)";
    }
    else if ($vals['state'] == "completed") {
        $response['message'] = "Token già utilizzato: il tuo account è già attivo";
        $response['error_code'] = "TK1";
        $response['status'] = "ko";
        $id_valid = false;
        $background_color = "rgba(242, 186, 29, .2)";
    }
    else {
        $tm = new DateTime();
        $now = $tm->format("Y-m-d H:i:s");
        $due_date = $vals['due_date'];
        if ($now > $due_date) {
            $response['message'] = "Il token è scaduto: ripeti la procedura e richiedine un altro";
            $response['error_code'] = "TK3";
            $response['status'] = "ko";
            $id_valid = false;
            $background_color = "rgba(200, 6, 6, .2)";
        }
        else {
            $reqId = (int) $vals['_id'];
            $uid = (int) $vals['uid'];
            $updReq = $db->prepare("UPDATE rb_requests SET state = 'completed' WHERE _id = ?");
            $updReq->bind_param("i", $reqId);
            $updReq->execute();
            $updReq->close();

            $updUser = $db->prepare("UPDATE rb_users SET active = 1 WHERE uid = ?");
            $updUser->bind_param("i", $uid);
            $updUser->execute();
            $updUser->close();

            $response['message'] = "Il tuo account è stato attivato: per completare l'operazione, inserisci una password per l'accesso";
        }
    }
} catch (MySQLException $ex) {
    $response['status'] = "kosql";
    $response['message'] = "Operazione non completata a causa di un errore SQL nel recupero dati token";
    if (APP_DEBUG) {
        $response['dbg_message'] = $ex->getMessage();
    }
}

include "confirm_student.html.php";