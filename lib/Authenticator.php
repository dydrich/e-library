<?php

require_once 'User.php';
require_once 'RBUtilities.php';
require_once "CustomException.php";

class Authenticator {
	
	private $datasource;
	private $response;

    public function __construct(MySQLDataLoader $dl){
		$this->datasource = $dl;
		$this->response = array();
	}
	
	/**
	 * @return array
	 */
	public function getResponse() {
		return $this->response;
	}
	
	public function login($username, $password){
		$stmt = $this->datasource->prepare("SELECT uid, password FROM rb_users WHERE username = ? LIMIT 1");
		$uname = trim((string) $username);
		$stmt->bind_param("s", $uname);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		$provided = (string) $password;
		$valid = false;
		$needsUpgrade = false;
		if ($row && isset($row['password'])) {
			$stored = (string) $row['password'];
			if (password_get_info($stored)['algo'] !== null) {
				$valid = password_verify($provided, $stored);
				if ($valid && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
					$needsUpgrade = true;
				}
			} else if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
				// Transparent migration for legacy MD5 passwords
				$valid = hash_equals(strtolower($stored), md5($provided));
				if ($valid) {
					$needsUpgrade = true;
				}
			}
		}

		if (!$valid) {
			throw new CustomException("Username o password errata", CustomException::$LOGIN_ERROR_CODE);
		}

		$uid = (int) $row['uid'];
		$rb = RBUtilities::getInstance($this->datasource->getSource());
		$user = $rb->loadUserFromUid($uid);

		if (!$user->isActive()) {
			throw new CustomException("Utente non attivo", CustomException::$USER_NOT_ACTIVE_CODE);
		}

		if ($needsUpgrade) {
			$newHash = password_hash($provided, PASSWORD_DEFAULT);
			$rehash = $this->datasource->prepare("UPDATE rb_users SET password = ? WHERE uid = ?");
			$rehash->bind_param("si", $newHash, $uid);
			$rehash->execute();
			$rehash->close();
		}

		$upd = $this->datasource->prepare("UPDATE rb_users SET accesses_count = (rb_users.accesses_count + 1), previous_access = last_access, last_access = NOW() WHERE uid = ?");
		$upd->bind_param("i", $uid);
		$upd->execute();
		$upd->close();

		$this->response['name'] = $user->getFullName();
		$this->response['role'] = $user->getCurrentRole();
		return $user;
	}

	public function loginWithToken($token, $area) {
	    /*
		$sel_user = "SELECT uid FROM rb_users WHERE token = '{$token}'";
        $uid = $this->datasource->executeCount($sel_user);
        if ($uid == null || $uid == false) {
            return false;
        }
        $rb = RBUtilities::getInstance($this->datasource->getSource());
        $user = $rb->loadUserFromUid($uid);

        $smt = $this->datasource->prepare("UPDATE rb_users SET accesses_count = (rb_users.accesses_count + 1), previous_access = last_access, last_access = NOW() WHERE uid = ?");

        $smt->bind_param("i", $uid);
        $smt->execute();

        return $user;
	    */
    }
}
