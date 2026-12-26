<?php

require_once 'data_source.php';
//error_reporting(E_ALL);
//ini_set('display_errors', 1);

class UploadManager {
	
	private $pathTo;
	private $file;
	private $datasource;
	
	const FILE_EXISTS = 1;
	const UPL_ERROR = 2;
	const UPL_OK = 3;
	const WRONG_FILE_EXT = 4;
	
	public function __construct($file, $db, $pt = 'upload'){
		$this->pathTo = $pt;
		$this->file = $file;
		$this->datasource = new MySQLDataLoader($db);
	}
	
	public function moveFile(){
		if (!isset($this->file['tmp_name']) || !isset($this->file['name'])) {
			return false;
		}
		if (isset($this->file['error']) && (int) $this->file['error'] !== UPLOAD_ERR_OK) {
			error_log("UploadManager: errore upload PHP codice " . (int) $this->file['error']);
			return false;
		}

		/**
		 * gestione del filesystem
		 */
		$file = basename((string) $this->file['name']);
		$file = preg_replace("/ /", "_", $file);
		$file = preg_replace("/'/", "", $file);
		$file = preg_replace("/\\\/", "", $file);
		if ($file === '' || $file === '.' || $file === '..') {
			return false;
		}

		/**
		 * gestione file nel filesystem
		 */
		$docRoot = trim((string) ($_SESSION['__config__']['document_root'] ?? ''));
		if ($docRoot === '') {
			$docRoot = dirname(__DIR__);
		}
		$dir = rtrim($docRoot, '/') . "/images/covers/";
		if (!is_dir($dir)) {
			if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
				error_log("UploadManager: impossibile creare la directory {$dir}");
				return false;
			}
		}

		$target_path = $dir . $file;

		if (!file_exists($target_path)) {
			if (move_uploaded_file($this->file['tmp_name'], $target_path)) {
				@chmod($target_path, 0644);
			}
			else {
				error_log("UploadManager: errore nello spostamento in {$target_path}");
				return false;
			}
		}
		return $file;
	}
	
	public function upload($ext = null){
		if($ext != null) {
			$file_ext = strtolower(pathinfo($this->file['name'], PATHINFO_EXTENSION));
			if (!in_array($file_ext, $ext)) {
				return false;
			}
		}
		return $this->uploadDocument();
	}
	
	private function uploadDocument(){
		$ret = $this->moveFile();
		return $ret;
	}
}
