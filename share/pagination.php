<?php
/**
 * Shared accessible pagination bar.
 * Expected variables:
 *   $pgPage       (int)   Current 1-based page number
 *   $pgPerPage    (int)   Items per page
 *   $pgTotal      (int)   Total matching items
 *   $pgBaseParams (array) Optional query params to preserve (without 'page')
 */
$pgPage = max(1, (int) ($pgPage ?? 1));
$pgPerPage = max(1, (int) ($pgPerPage ?? 24));
$pgTotal = max(0, (int) ($pgTotal ?? 0));
$pgTotalPages = (int) ceil($pgTotal / $pgPerPage);
$pgBaseParams = isset($pgBaseParams) && is_array($pgBaseParams) ? $pgBaseParams : [];

if ($pgTotalPages > 1):
	$pgPage = min($pgPage, $pgTotalPages);
	$pgFrom = ($pgPage - 1) * $pgPerPage + 1;
	$pgTo = min($pgTotal, $pgPage * $pgPerPage);
	$pgUrl = function (int $targetPage) use ($pgBaseParams): string {
		$params = $pgBaseParams;
		if ($targetPage > 1) {
			$params['page'] = $targetPage;
		} else {
			unset($params['page']);
		}
		$qs = http_build_query($params);
		return $qs !== '' ? ('?' . $qs) : (basename($_SERVER['PHP_SELF'] ?? ''));
	};

	$pgWindow = 2;
	$pgStart = max(1, $pgPage - $pgWindow);
	$pgEnd = min($pgTotalPages, $pgPage + $pgWindow);
?>
<style>
	.elib_pagination_wrap {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		margin-top: 22px;
		padding-top: 14px;
		border-top: 1px solid #e2e8f0;
	}
	.elib_pagination_info {
		font-size: 13px;
		color: #475569;
	}
	.elib_pagination {
		display: inline-flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 6px;
	}
	.elib_page_link {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		min-width: 34px;
		height: 34px;
		padding: 0 10px;
		border-radius: 8px;
		border: 1px solid #cbd5e1;
		background: #fff;
		color: #1e293b;
		font-size: 13px;
		font-weight: 600;
		text-decoration: none;
		transition: background 0.15s, border-color 0.15s, color 0.15s;
	}
	.elib_page_link:hover {
		border-color: var(--main-500, #5e35b1);
		color: var(--main-700, #4527a0);
		background: var(--main-50, #ede7f6);
	}
	.elib_page_link.is_current {
		background: var(--main-600, #5e35b1);
		border-color: var(--main-600, #5e35b1);
		color: #fff;
		cursor: default;
	}
	.elib_page_link.is_disabled {
		opacity: 0.45;
		pointer-events: none;
	}
	.elib_page_ellipsis {
		padding: 0 4px;
		color: #64748b;
		font-size: 13px;
	}
</style>
<div class="elib_pagination_wrap">
	<div class="elib_pagination_info">
		<?php echo te('pagination.showing', ['from' => $pgFrom, 'to' => $pgTo, 'total' => $pgTotal]); ?>
	</div>
	<nav class="elib_pagination" aria-label="<?php echo te('pagination.aria_label'); ?>">
		<?php if ($pgPage > 1): ?>
			<a href="<?php echo htmlspecialchars($pgUrl($pgPage - 1), ENT_QUOTES, 'UTF-8'); ?>" class="elib_page_link" rel="prev">
				<i class="material-icons" aria-hidden="true" style="font-size:18px;">chevron_left</i>
				<span><?php echo te('pagination.previous'); ?></span>
			</a>
		<?php else: ?>
			<span class="elib_page_link is_disabled" aria-disabled="true">
				<i class="material-icons" aria-hidden="true" style="font-size:18px;">chevron_left</i>
				<span><?php echo te('pagination.previous'); ?></span>
			</span>
		<?php endif; ?>

		<?php if ($pgStart > 1): ?>
			<a href="<?php echo htmlspecialchars($pgUrl(1), ENT_QUOTES, 'UTF-8'); ?>" class="elib_page_link">1</a>
			<?php if ($pgStart > 2): ?>
				<span class="elib_page_ellipsis" aria-hidden="true">…</span>
			<?php endif; ?>
		<?php endif; ?>

		<?php for ($p = $pgStart; $p <= $pgEnd; $p++): ?>
			<?php if ($p === $pgPage): ?>
				<span class="elib_page_link is_current" aria-current="page"><?php echo $p; ?></span>
			<?php else: ?>
				<a href="<?php echo htmlspecialchars($pgUrl($p), ENT_QUOTES, 'UTF-8'); ?>" class="elib_page_link"><?php echo $p; ?></a>
			<?php endif; ?>
		<?php endfor; ?>

		<?php if ($pgEnd < $pgTotalPages): ?>
			<?php if ($pgEnd < $pgTotalPages - 1): ?>
				<span class="elib_page_ellipsis" aria-hidden="true">…</span>
			<?php endif; ?>
			<a href="<?php echo htmlspecialchars($pgUrl($pgTotalPages), ENT_QUOTES, 'UTF-8'); ?>" class="elib_page_link"><?php echo $pgTotalPages; ?></a>
		<?php endif; ?>

		<?php if ($pgPage < $pgTotalPages): ?>
			<a href="<?php echo htmlspecialchars($pgUrl($pgPage + 1), ENT_QUOTES, 'UTF-8'); ?>" class="elib_page_link" rel="next">
				<span><?php echo te('pagination.next'); ?></span>
				<i class="material-icons" aria-hidden="true" style="font-size:18px;">chevron_right</i>
			</a>
		<?php else: ?>
			<span class="elib_page_link is_disabled" aria-disabled="true">
				<span><?php echo te('pagination.next'); ?></span>
				<i class="material-icons" aria-hidden="true" style="font-size:18px;">chevron_right</i>
			</span>
		<?php endif; ?>
	</nav>
</div>
<?php endif; ?>
