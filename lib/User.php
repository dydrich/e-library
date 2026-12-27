<?php

require_once "AccountManager.php";

class User {
	protected $uid;
	protected $firstName;
	protected $lastName;
	protected $username;
	protected $roles;
	protected $currentRole;
	protected $pwd;
	protected $accesses;
	protected $datasource;
	protected $active;

    /**
     * token for authentication from mobile devices
     * @var $token string
     */
    protected $token;

    public static $ADMIN = 1;
    public static $LIBRARIAN = 2;
    public static $STUDENT = 3;
    public static $TEACHER = 5;

	public static $NO_EMAIL = 0;
	public static $ACTIVATION_EMAIL = 1;
	public static $DATA_EMAIL = 2;

	public function __construct($u, $fn, $ln, $un, $pwd, $rl, $dl){
		$this->uid = $u;
		$this->firstName = $fn;
		$this->lastName = $ln;
		$this->username = $un;
		$this->roles = $rl;

		$this->currentRole = null;
		if($rl != null) {
			if (count($this->roles) == 1) {
				$this->currentRole = $this->roles[0];
			}
		}
		
		if ($dl instanceof \MySQLDataLoader) {
			$this->datasource = $dl;
		}
		else {
			$this->datasource = new \MySQLDataLoader($dl);
		}
		if ($pwd == null) {
			$pass = AccountManager::generatePassword();
			$this->pwd = $pass;
		}
		else {
			$this->pwd = $pwd;
		}
		$this->active = true;
	}
	
	public function setFirstName($fn){
		$this->firstName = $fn;
	}

	public function getFirstName(){
		return $this->firstName;
	}

	public function setLastName($ln){
		$this->lastName = $ln;
	}

	public function getLastName(){
		return $this->lastName;
	}

	/**
	 * @return mixed
	 */
	public function isActive() {
		return $this->active;
	}

	/**
	 * @param mixed $active
	 */
	public function setActive($active) {
		$this->active = $active;
		if ($active == false) {
			$this->delete(false);
		}
		else {
			$this->restore();
		}
	}

	/**
	 * @param mixed $accesses
	 */
	public function setAccesses($accesses) {
		$this->accesses = $accesses;
	}

	/**
	 * @return mixed
	 */
	public function getAccesses() {
		return $this->accesses;
	}

	/**
	 * @return null
	 */
	public function getCurrentRole() {
		return $this->currentRole;
	}

	/**
	 * @param string $currentRole
	 */
	public function setCurrentRole($currentRole) {
		$this->currentRole = $currentRole;
	}
	
	/**
	 * 
	 * @param number $order: the order of printing
	 * @param number $full: unused (@see ParentBean::getFullName)
	 * @return string
	 */
	public function getFullName($order = 1, $full = 0){
		($order == 1) ? ($ret = $this->firstName." ".$this->lastName) : ($ret = $this->lastName." ".$this->firstName);
		return $ret;
	}

	/**
	 * print name's initials
	 * @param number $order: the order of printing
	 * @param number $dot: print a dot after every initial
	 * @return string
	 */
	public function getInitials($order = 1, $dot = 0) {
		$fn_init = $ln_init = "";
		$fname = explode(" ", $this->firstName);
		foreach ($fname as $item) {
			$fn_init .= substr($item, 0, 1);
			if ($dot) {
				$fn_init .= ".";
			}
		}
		$lname = explode(" ", $this->lastName);
		foreach ($lname as $item) {
			$ln_init .= substr($item, 0, 1);
			if ($dot) {
				$ln_init .= ".";
			}
		}
		if ($dot) {
			($order == 1) ? ($ret = $fn_init." ".$ln_init) : ($ret = $ln_init." ".$fn_init);
		}
		else {
			($order == 1) ? ($ret = $fn_init.$ln_init) : ($ret = $ln_init.$fn_init);
		}
		return $ret;
	}

	public function getRoles(){
		return $this->roles;
	}

	public function setRoles($roles = null){
		if ($roles == null) {
			$uid = (int) $this->uid;
			$this->roles = $this->datasource->executeQuery("SELECT rid FROM rb_user_roles WHERE uid = ".$uid);
		}
		else {
			$this->roles = $roles;
		}
	}

	protected function updateRoles() {
		$uid = (int) $this->uid;
		$del = $this->datasource->prepare("DELETE FROM rb_user_roles WHERE uid = ?");
		$del->bind_param("i", $uid);
		$del->execute();
		$del->close();

		$ins = $this->datasource->prepare("INSERT INTO rb_user_roles (uid, rid) VALUES (?, ?)");
		foreach ((array) $this->roles as $role) {
			$rid = (int) $role;
			$ins->bind_param("ii", $uid, $rid);
			$ins->execute();
		}
		$ins->close();
	}

	public function getUid(){
		return $this->uid;
	}

	public function getUsername(){
		return $this->username;
	}

	public function setPwd(array $p){
		$this->pwd = $p;
	}
	
	public function getPwd(){
		return $this->pwd;
	}

	/**
     * @return string
     */
    public function getToken() {
        return $this->token;
    }

    /**
     * @param string $token
     */
    public function setToken($token) {
        $this->token = $token;
    }

    /**
     * return an array of data in json string format
     * @return array
     */
    public function toJSON() {
        $json_array = [];
        $json_array['uid'] = $this->uid;
        $json_array['fname'] = $this->firstName;
        $json_array['lname'] = $this->lastName;
        $json_array['username'] = $this->username;
        $json_array['token'] = $this->token;
        return $json_array;
    }

    public static function getHumanReadableRole($r) {
    	switch ((int) $r) {
			case 1:
				return "Amministratore";
			case 2:
				return "Bibliotecario";
			case 3:
				return "Studente";
			case 4:
				return "Bibliotecario di classe";
			case 5:
				return "Docente";
			default:
				return "Studente";
		}
	}

	public static function generatePassword() {

	}

	public function insert ($sendEmail) {
    	$active = 1;
    	$stmt = $this->datasource->prepare(
			"INSERT INTO rb_users (username, password, firstname, lastname, accesses_count, last_access, previous_access, active, registration_date)
			 VALUES (?, ?, ?, ?, 0, NULL, NULL, ?, NOW())"
		);
		$pwdEnc = $this->pwd['e'];
		$stmt->bind_param("ssssi", $this->username, $pwdEnc, $this->firstName, $this->lastName, $active);
		$stmt->execute();
		$this->uid = $stmt->insert_id;
		$stmt->close();

    	if ($sendEmail === User::$ACTIVATION_EMAIL) {
			$this->sendActivationEmail();
		}
		else if($sendEmail === User::$DATA_EMAIL) {
			$this->sendEmailAccessData();
		}
		$this->updateRoles();
    	return ['login' => $this->username, 'password' => $this->pwd['c']];
	}

	public function update () {
		$uid = (int) $this->uid;
    	if ($this->username == null) {
			$stmt = $this->datasource->prepare("UPDATE rb_users SET firstname = ?, lastname = ? WHERE uid = ?");
			$stmt->bind_param("ssi", $this->firstName, $this->lastName, $uid);
		}
		else {
			$stmt = $this->datasource->prepare("UPDATE rb_users SET username = ?, firstname = ?, lastname = ? WHERE uid = ?");
			$stmt->bind_param("sssi", $this->username, $this->firstName, $this->lastName, $uid);
		}
		$stmt->execute();
		$stmt->close();
		$this->updateRoles();
	}

	public function delete ($deleteFromDB) {
    	/* TODO: check for books before delete */
		$uid = (int) $this->uid;
    	if ($deleteFromDB) {
    		$stmt = $this->datasource->prepare("DELETE FROM rb_users WHERE uid = ?");
		}
		else {
    		$stmt = $this->datasource->prepare("UPDATE rb_users SET active = 0 WHERE uid = ?");
		}
		$stmt->bind_param("i", $uid);
		$stmt->execute();
		$stmt->close();
	}

	public function restore () {
		$uid = (int) $this->uid;
		$stmt = $this->datasource->prepare("UPDATE rb_users SET active = 1 WHERE uid = ?");
		$stmt->bind_param("i", $uid);
		$stmt->execute();
		$stmt->close();
	}

	protected function sendEmailAccessData() {
    	$pwd = $this->pwd;
		$to = $this->username;
		$from = "e-librarys@rbachis.net";
		$subject = "Piattaforma E-Library";
		$headers = "From: {$from}\r\n"."Reply-To: {$from}\r\n" .'X-Mailer: PHP/' . phpversion();
		$message = "Gentile utente,\nil suo account per l'utilizzo della piattaforma E-Library è stato attivato.\n ";
		$message .= "Di seguito troverà i dati di accesso:\n\n";
		$message .= "username: {$this->username}\npassword: ".$pwd['c']."\n";
		$message .= "Per un corretto funzionamento del software, si raccomanda di NON utilizzare il browser Internet Explorer, ma una versione aggiornata di Firefox, Google Chrome, Opera o Safari.\n";
		$message .= "Per qualunque problema, non esiti a contattarci.";
		mail($to, $subject, $message, $headers);
	}

	public function sendActivationEmail(){
		/*
	    * generate a cryptographically secure random token
		*/
		$uniqid = bin2hex(random_bytes(16));
		$tm = new \DateTime();
		$due = $tm->add(new \DateInterval('P1D'));
		$dt = $due->format("Y-m-d H:i:s");

		/*
		 * send email
		 */
		$to = $this->username;
		$subject = "Attivazione nuovo account";
		$from = "e-librarys@rbachis.net";
		$headers = "From: {$from}\r\n"."Reply-To: {$from}\r\n" .'X-Mailer: PHP/' . phpversion();
		$message = "Gentile utente,\nabbiamo ricevuto la tua richiesta di accesso alla piattaforma.\n ";
		$message .= "Per completare la procedura, clicca sul link seguente entro 24 ore:\n\n";
		$message .= ROOT_SITE."/activate.php?token=".$uniqid."&chk=".$this->uid."\n";
		$message .= "Per qualunque problema, non esitare a contattarci.\n\n";
		$message .= "Si prega di non rispondere a questa mail, in quanto inviata da un programma automatico.\n\n";
		mail($to, $subject, $message, $headers);
	}

	/**
	 * @param MySQLDataLoader $datasource
	 */
	public function setDatasource($datasource) {
		if ($datasource instanceof \MySQLDataLoader) {
			$this->datasource = $datasource;
		}
		else {
			$this->datasource = new \MySQLDataLoader($datasource);
		}
	}

	public function checkRole($admitted) {
		$userRoles = is_array($this->roles) ? $this->roles : [];
		if (is_array($admitted)) {
			foreach ($admitted as $role) {
				if (in_array($role, $userRoles)) {
					return true;
				}
			}
			return false;
		}
		if (in_array($admitted, $userRoles)) {
			if ($this->currentRole === null || $admitted == $this->currentRole) {
				return true;
			}
		}
		return false;
	}
}