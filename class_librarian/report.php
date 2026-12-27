<?php
require_once "_bootstrap.php";

$report = $loanManager->getClassLoansReport($managedCid);
$students = $report['students'];
$summary = $report['summary'];

$filter = isset($_GET['filter']) ? (string) $_GET['filter'] : 'all';
if (!in_array($filter, ['all', 'open', 'overdue'], true)) {
	$filter = 'all';
}

// Export CSV (UTF-8 con BOM, separatore ';', compatibile Excel in italiano)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
	$safeClass = preg_replace('/[^A-Za-z0-9_-]+/', '', $managedClassCode);
	if ($safeClass === '') {
		$safeClass = (string) $managedCid;
	}
	$filename = 'report_classe_' . $safeClass . '_' . date('Y-m-d') . '.csv';

	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="' . $filename . '"');
	header('Pragma: no-cache');
	header('Expires: 0');

	$out = fopen('php://output', 'w');
	// UTF-8 BOM
	fwrite($out, "\xEF\xBB\xBF");
	fputcsv($out, [
		'Classe',
		'Studente',
		'Stato',
		'Titolo',
		'Autore',
		'Inventario',
		'Data prestito / prenotazione',
		'Scadenza / Ritiro',
		'Giorni ritardo',
	], ';');

	foreach ($students as $st) {
		$fullName = trim((string) ($st['lastname'] ?? '') . ' ' . (string) ($st['firstname'] ?? ''));
		if ($fullName === '') {
			$fullName = 'Studente #' . (int) $st['uid'];
		}
		$openBooks = $st['open_books'] ?? [];
		if (empty($openBooks)) {
			if ($filter === 'all') {
				fputcsv($out, [
					$managedClassCode,
					$fullName,
					'Nessuno',
					'',
					'',
					'',
					'',
					'',
					'0',
				], ';');
			}
			continue;
		}
		foreach ($openBooks as $loan) {
			$isRes = ($loan['status'] === 'reserved');
			$isOd = !empty($loan['is_overdue']);
			if ($filter === 'overdue' && !$isOd) {
				continue;
			}
			$statusLabel = $isOd ? 'In ritardo' : ($isRes ? 'Prenotato' : 'In prestito');
			$startRaw = $isRes ? ($loan['reserved_at'] ?? '') : ($loan['loan_date'] ?? '');
			$endRaw = $isRes ? ($loan['expires_at'] ?? '') : ($loan['due_date'] ?? '');
			$startTs = $startRaw ? strtotime((string) $startRaw) : false;
			$endTs = $endRaw ? strtotime((string) $endRaw) : false;

			fputcsv($out, [
				$managedClassCode,
				$fullName,
				$statusLabel,
				(string) ($loan['title'] ?? ''),
				(string) ($loan['author'] ?? ''),
				(string) ($loan['inventory_code'] ?? ''),
				$startTs ? date('d/m/Y', $startTs) : '',
				$endTs ? date('d/m/Y', $endTs) : '',
				$isOd ? (string) (int) ($loan['days_overdue'] ?? 0) : '0',
			], ';');
		}
	}

	fclose($out);
	exit;
}

$generatedAt = date('d/m/Y H:i');
$drawer_label = "Report classe · " . $managedClassCode;

include "report.html.php";
