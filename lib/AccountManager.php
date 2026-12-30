<?php

class AccountManager{

	private $user_;
	private $datasource_;

	public static $INVALID_CODE = 1;
	public static $EXPIRED_CODE = 2;
	public static $VALID_CODE   = 4;


	public function __construct(User $u, \MySQLDataLoader $dl){
		$this->user_ = $u;
		$this->datasource_ = $dl;
	}

	public function recoveryPasswordViaEmail(){
		/*
	    * generate a cryptographically secure random token
		*/
		$uniqid = bin2hex(random_bytes(16));
		$tm = new \DateTime();
		$now = $tm->format("Y-m-d H:i:s");
		$due = $tm->add(new DateInterval('P1D'));

		$smt = $this->datasource_->prepare("INSERT INTO rb_password_recovery (user, token, request_date, token_due_date) VALUES (?, ?, ?, ?)");
		$id = (int) $this->user_->getUid();
		$dt = $due->format("Y-m-d H:i:s");
		$smt->bind_param("isss", $id, $uniqid, $now, $dt);
		$smt->execute();
		$smt->close();

		/*
		 * send email
		 */
		$to = $this->user_->getUsername();
		$subject = "Richiesta nuova password";
		$from = "e-librarys@rbachis.net";
		$headers = "From: {$from}\r\n"."Reply-To: {$from}\r\n" .'X-Mailer: PHP/' . phpversion();
		$message = "Gentile utente,\nabbiamo ricevuto la sua richiesta di una nuova password di accesso alla piattaforma.\n ";
		$message .= "Per modificare la password, clicchi sul link seguente entro 24 ore:\n\n";
		$message .= ROOT_SITE."/change_password.php?token=".$uniqid."\n";
		$message .= "Per qualunque problema, non esiti a contattarci.\n\n";
		$message .= "Si prega di non rispondere a questa mail, in quanto inviata da un programma automatico.\n\n";
		mail($to, $subject, $message, $headers);
	}

	public static function hashPassword($password) {
		$pwd = (string) $password;
		if (password_get_info($pwd)['algo'] !== null) {
			return $pwd;
		}
		return password_hash($pwd, PASSWORD_DEFAULT);
	}

	public function changePassword($newPwd) {
		$hashed = self::hashPassword($newPwd);
		$smt = $this->datasource_->prepare("UPDATE rb_users SET password = ? WHERE uid = ?");
		$uid = (int) $this->user_->getUid();
		$smt->bind_param("si", $hashed, $uid);
		$smt->execute();
		$smt->close();
	}

	public function changeUsername($newUsername) {
		$smt = $this->datasource_->prepare("UPDATE rb_users SET username = ? WHERE uid = ?");
		$id = (int) $this->user_->getUid();
		$smt->bind_param("si", $newUsername, $id);
		$smt->execute();
		$smt->close();
	}

	public function updateAccount($uname, $pwd) {
		$hashed = self::hashPassword($pwd);
		$smt = $this->datasource_->prepare("UPDATE rb_users SET username = ?, password = ? WHERE uid = ?");
		$uid = (int) $this->user_->getUid();
		$smt->bind_param("ssi", $uname, $hashed, $uid);
		$smt->execute();
		$smt->close();
	}

	public static function generatePassword($length=9, $strength=1) {
		$vowels = 'aeuy';
		$consonants = 'bcdghjmnpqrstvz';
		if ($strength & 1) {
			$consonants .= 'BCDGHJLMNPQRSTVWXZ';
		}
		if ($strength & 2) {
			$vowels .= "AEUY";
		}
		if ($strength & 4) {
			$consonants .= '23456789';
		}
		if ($strength & 8) {
			$consonants .= '@#$%';
		}

		$password = '';
		$alt = random_int(0, 1);
		$cLen = strlen($consonants);
		$vLen = strlen($vowels);
		for ($i = 0; $i < $length; $i++) {
			if ($alt == 1) {
				$password .= $consonants[random_int(0, $cLen - 1)];
				$alt = 0;
			} else {
				$password .= $vowels[random_int(0, $vLen - 1)];
				$alt = 1;
			}
		}
		$pwd = array();
		$pwd['c'] = $password;
		$pwd['e'] = self::hashPassword($password);
		return $pwd;
	}

	public static function generateCode() {
		return random_int(100000, 999999);
	}

	public function sendActivationCode() {
		$code = (string) AccountManager::generateCode();
		$tm = new \DateTime();
		$now = $tm->format("Y-m-d H:i:s");
		$due = $tm->modify('+15 minutes');
		$smt = $this->datasource_->prepare("INSERT INTO rb_requests (uid, token, request_date, due_date) VALUES (?, ?, ?, ?)"); 
		$id = (int) $this->user_->getUid();
		$dt = $due->format("Y-m-d H:i:s");
		$smt->bind_param("isss", $id, $code, $now, $dt);
		$smt->execute();
		$smt->close();

		/*
		 * send email
		 */
		$to = $this->user_->getUsername();
		$subject = "Codice di attivazione";
		$from = "e-librarys@rbachis.net";
		$headers = "From: {$from}\r\n"."Reply-To: {$from}\r\n" .'X-Mailer: PHP/' . phpversion();
		$message = "Gentile utente,\nabbiamo ricevuto la tua richiesta di attivazione.\n ";
		$message .= "Il tuo codice di attivazione è:\n\n";
		$message .= $code."\n";
		$message .= "\nRicorda che il codice ha validità per 15 minuti.\n\n";
		$message .= "Si prega di non rispondere a questa mail, in quanto inviata da un programma automatico.\n\n";
		mail($to, $subject, $message, $headers);
	}

	public function checkActivationCode($code, string $newPassword = '') {
		$uid = (int) $this->user_->getUid();
		$codeStr = trim((string) $code);
		$stmt = $this->datasource_->prepare("SELECT _id, CASE WHEN due_date < NOW() THEN 'scaduto' ELSE 'valido' END AS validity FROM rb_requests WHERE uid = ? AND token = ? ORDER BY _id DESC LIMIT 1");
		$stmt->bind_param("is", $uid, $codeStr);
		$stmt->execute();
		$res = $stmt->get_result();
		$s = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$s) {
			return AccountManager::$INVALID_CODE;
		}
		
		if ($s['validity'] == 'scaduto') {
			$out = AccountManager::$EXPIRED_CODE;
		}
		else {
			if ($newPassword !== '') {
				$this->changePassword($newPassword);
			}
			$this->user_->restore();
			$reqId = (int) $s['_id'];
			$del = $this->datasource_->prepare("DELETE FROM rb_requests WHERE _id = ?");
			$del->bind_param("i", $reqId);
			$del->execute();
			$del->close();
			$out = AccountManager::$VALID_CODE;
		}
		return $out;
	}

	public static function generateLogin($names, $nome, $cognome) {
		if(preg_match("/ /", $nome)){
			$nomi = explode(" ", $nome);
		}
		else{
			$nomi[0] = $nome;
			$nomi[1] = "";
		}
		// elimino eventuali accenti (apostrofi) e spazi (solo dal cognome)
		$nm = strtolower(preg_replace("/'/", "", $nomi[0].$nomi[1]));
		$cm = strtolower(preg_replace("/'/", "", trim($cognome)));
		$cm = strtolower(preg_replace("/ /", "", $cm));
		// creo la login e verifico
		$login = $nm.".".$cm;
		$base_login = $login;
		$length = strlen($login);
		$ok = false;
		// valore numerico per la creazione di login univoche
		$index = 1;
		while(!$ok){
			if(!in_array($login, $names)){
				return $login;
			}
			else{
				$login = $base_login.$index;
				$index++;
			}
		}
		return null;
	}

	public function checkUsername($uname) {
		$uid = (int) $this->user_->getUid();
		$stmt = $this->datasource_->prepare("SELECT username FROM rb_users WHERE username = ? AND uid <> ? LIMIT 1");
		$stmt->bind_param("si", $uname, $uid);
		$stmt->execute();
		$res = $stmt->get_result();
		$found = ($res && $res->num_rows > 0);
		$stmt->close();
		return !$found;
	}

	public function createToken() {
		$token = bin2hex(random_bytes(16));
        $this->user_->setToken($token);

        $smt = $this->datasource_->prepare("UPDATE rb_users SET token = ? WHERE uid = ?");
        $uid = (int) $this->user_->getUid();
        $smt->bind_param("si", $token, $uid);
        $smt->execute();
        $smt->close();
        return $token;
    }

    public function checkToken() {

    }
}
