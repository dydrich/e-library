<?php

namespace elibrary;

/**
 * Read-only analytics service for library usage statistics.
 */
class StatsService {
	private $db;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Returns SQL date filter clause and bound start date for rb_loans.requested_at.
	 */
	private function periodFilter(int $months, string $alias = 'l'): array {
		if ($months <= 0) {
			return ['sql' => '', 'start' => null];
		}
		$months = max(1, min(60, $months));
		$start = date('Y-m-d 00:00:00', strtotime("-{$months} months"));
		return [
			'sql' => " AND COALESCE({$alias}.loaned_at, {$alias}.requested_at) >= ? ",
			'start' => $start,
		];
	}

	/**
	 * Fetches KPI summary cards for the selected period.
	 */
	public function getSummary(int $months = 12): array {
		$pf = $this->periodFilter($months, 'l');
		$summary = [
			'total_books' => 0,
			'total_works' => 0,
			'never_loaned' => 0,
			'period_loans' => 0,
			'active_loans' => 0,
			'overdue_loans' => 0,
			'returned_loans' => 0,
			'unique_readers' => 0,
			'avg_loan_days' => null,
		];

		try {
			$summary['total_books'] = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_books");
		} catch (\Throwable $e) {}

		try {
			$summary['total_works'] = (int) $this->db->executeCount("SELECT COUNT(DISTINCT COALESCE(work_id, bid)) FROM rb_books");
		} catch (\Throwable $e) {
			$summary['total_works'] = $summary['total_books'];
		}

		try {
			$summary['never_loaned'] = (int) $this->db->executeCount("
				SELECT COUNT(*)
				FROM rb_books b
				WHERE NOT EXISTS (
					SELECT 1 FROM rb_loans l WHERE l.bid = b.bid AND l.status IN ('active', 'returned', 'reserved')
				)
			");
		} catch (\Throwable $e) {}

		try {
			$summary['active_loans'] = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_loans WHERE status = 'active'");
			$summary['overdue_loans'] = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_loans WHERE status = 'active' AND due_date IS NOT NULL AND due_date < NOW()");
		} catch (\Throwable $e) {}

		try {
			$sql = "
				SELECT
					COUNT(*) AS period_loans,
					SUM(CASE WHEN l.status = 'returned' THEN 1 ELSE 0 END) AS returned_loans,
					COUNT(DISTINCT l.student_uid) AS unique_readers,
					AVG(CASE WHEN l.status = 'returned' AND l.loaned_at IS NOT NULL AND l.returned_at IS NOT NULL
					         THEN DATEDIFF(l.returned_at, l.loaned_at) ELSE NULL END) AS avg_days
				FROM rb_loans l
				WHERE l.status IN ('active', 'returned', 'reserved')
				{$pf['sql']}
			";
			$stmt = $this->db->prepare($sql);
			if ($pf['start'] !== null) {
				$stmt->bind_param("s", $pf['start']);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res && ($row = $res->fetch_assoc())) {
				$summary['period_loans'] = (int) ($row['period_loans'] ?? 0);
				$summary['returned_loans'] = (int) ($row['returned_loans'] ?? 0);
				$summary['unique_readers'] = (int) ($row['unique_readers'] ?? 0);
				$summary['avg_loan_days'] = $row['avg_days'] !== null ? round((float) $row['avg_days'], 1) : null;
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		return $summary;
	}

	/**
	 * Returns monthly loan counts (started and returned) for the last N months.
	 */
	public function getMonthlyTrend(int $months = 12): array {
		$months = $months <= 0 ? 12 : max(1, min(24, $months));
		$series = [];
		$monthNames = [
			1 => 'Gen', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
			5 => 'Mag', 6 => 'Giu', 7 => 'Lug', 8 => 'Ago',
			9 => 'Set', 10 => 'Ott', 11 => 'Nov', 12 => 'Dic',
		];

		$firstMonthTs = strtotime(date('Y-m-01') . " -" . ($months - 1) . " months");
		for ($i = 0; $i < $months; $i++) {
			$ts = strtotime("+{$i} months", $firstMonthTs);
			$key = date('Y-m', $ts);
			$mNum = (int) date('n', $ts);
			$yShort = date('y', $ts);
			$series[$key] = [
				'key' => $key,
				'label' => $monthNames[$mNum] . " '" . $yShort,
				'started' => 0,
				'returned' => 0,
			];
		}

		$startSql = date('Y-m-01 00:00:00', $firstMonthTs);
		try {
			$stmt = $this->db->prepare("
				SELECT DATE_FORMAT(COALESCE(loaned_at, requested_at), '%Y-%m') AS ym, COUNT(*) AS cnt
				FROM rb_loans
				WHERE status IN ('active', 'returned', 'reserved')
				  AND COALESCE(loaned_at, requested_at) >= ?
				GROUP BY ym
			");
			$stmt->bind_param("s", $startSql);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$k = (string) ($r['ym'] ?? '');
					if (isset($series[$k])) {
						$series[$k]['started'] = (int) ($r['cnt'] ?? 0);
					}
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		try {
			$stmt = $this->db->prepare("
				SELECT DATE_FORMAT(returned_at, '%Y-%m') AS ym, COUNT(*) AS cnt
				FROM rb_loans
				WHERE status = 'returned'
				  AND returned_at IS NOT NULL
				  AND returned_at >= ?
				GROUP BY ym
			");
			$stmt->bind_param("s", $startSql);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$k = (string) ($r['ym'] ?? '');
					if (isset($series[$k])) {
						$series[$k]['returned'] = (int) ($r['cnt'] ?? 0);
					}
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		return array_values($series);
	}

	/**
	 * Most loaned books in the selected period.
	 */
	public function getTopBooks(int $limit = 10, int $months = 12): array {
		$limit = max(1, min(50, $limit));
		$pf = $this->periodFilter($months, 'l');
		$rows = [];
		try {
			$sql = "
				SELECT b.bid, b.title, b.author, b.inventory, COUNT(l.id) AS loans_count
				FROM rb_loans l
				INNER JOIN rb_books b ON b.bid = l.bid
				WHERE l.status IN ('active', 'returned', 'reserved')
				{$pf['sql']}
				GROUP BY b.bid, b.title, b.author, b.inventory
				ORDER BY loans_count DESC, b.title ASC
				LIMIT ?
			";
			$stmt = $this->db->prepare($sql);
			if ($pf['start'] !== null) {
				$stmt->bind_param("si", $pf['start'], $limit);
			} else {
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}

	/**
	 * Most loaned categories in the selected period.
	 */
	public function getTopCategories(int $limit = 10, int $months = 12): array {
		$limit = max(1, min(50, $limit));
		$pf = $this->periodFilter($months, 'l');
		$rows = [];
		try {
			$sql = "
				SELECT c.cid, c.category, COUNT(l.id) AS loans_count
				FROM rb_loans l
				INNER JOIN rb_categories_book cb ON cb.bid = l.bid
				INNER JOIN rb_categories c ON c.cid = cb.cid
				WHERE l.status IN ('active', 'returned', 'reserved')
				{$pf['sql']}
				GROUP BY c.cid, c.category
				ORDER BY loans_count DESC, c.category ASC
				LIMIT ?
			";
			$stmt = $this->db->prepare($sql);
			if ($pf['start'] !== null) {
				$stmt->bind_param("si", $pf['start'], $limit);
			} else {
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}

	/**
	 * Most loaned tags in the selected period.
	 */
	public function getTopTags(int $limit = 10, int $months = 12): array {
		$limit = max(1, min(50, $limit));
		$pf = $this->periodFilter($months, 'l');
		$rows = [];
		try {
			$sql = "
				SELECT t.tid, t.name, t.color, COUNT(l.id) AS loans_count
				FROM rb_loans l
				INNER JOIN rb_books_tags bt ON bt.bid = l.bid
				INNER JOIN rb_tags t ON t.tid = bt.tid
				WHERE l.status IN ('active', 'returned', 'reserved')
				{$pf['sql']}
				GROUP BY t.tid, t.name, t.color
				ORDER BY loans_count DESC, t.name ASC
				LIMIT ?
			";
			$stmt = $this->db->prepare($sql);
			if ($pf['start'] !== null) {
				$stmt->bind_param("si", $pf['start'], $limit);
			} else {
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}

	/**
	 * Most active school classes in the selected period.
	 */
	public function getTopClasses(int $limit = 12, int $months = 12): array {
		$limit = max(1, min(50, $limit));
		$pf = $this->periodFilter($months, 'l');
		$rows = [];
		try {
			$sql = "
				SELECT c.cid, CONCAT(c.year, c.section) AS class_label, c.active,
				       COUNT(l.id) AS loans_count,
				       COUNT(DISTINCT l.student_uid) AS readers_count
				FROM rb_loans l
				INNER JOIN rb_users u ON u.uid = l.student_uid
				INNER JOIN rb_classes c ON c.cid = u.class
				WHERE l.status IN ('active', 'returned', 'reserved')
				{$pf['sql']}
				GROUP BY c.cid, c.year, c.section, c.active
				ORDER BY loans_count DESC, c.year ASC, c.section ASC
				LIMIT ?
			";
			$stmt = $this->db->prepare($sql);
			if ($pf['start'] !== null) {
				$stmt->bind_param("si", $pf['start'], $limit);
			} else {
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}

	/**
	 * Sample of books that have never been loaned.
	 */
	public function getNeverLoanedBooks(int $limit = 15): array {
		$limit = max(1, min(50, $limit));
		$rows = [];
		try {
			$stmt = $this->db->prepare("
				SELECT b.bid, b.title, b.author, b.inventory
				FROM rb_books b
				WHERE NOT EXISTS (
					SELECT 1 FROM rb_loans l WHERE l.bid = b.bid AND l.status IN ('active', 'returned', 'reserved')
				)
				ORDER BY b.bid ASC
				LIMIT ?
			");
			$stmt->bind_param("i", $limit);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}
}
