<?php
/**
 * Compact grid/list view mode toggle partial.
 * Expected optional vars:
 *   $viewToggleKey    (string) per-view localStorage key
 *   $viewToggleTarget (string) DOM id of the grid container (default: 'books_grid')
 */
$__vtKey = (string) ($viewToggleKey ?? 'elibrary_view_default');
$__vtTarget = (string) ($viewToggleTarget ?? 'books_grid');
$__vtAttr = htmlspecialchars($__vtKey, ENT_QUOTES, 'UTF-8');
?>
<div class="view_mode_toggle" role="group" aria-label="Modalità di visualizzazione" data-view-key="<?php echo $__vtAttr; ?>">
	<button type="button" class="view_mode_btn is_active" data-view-mode="grid" data-view-for="<?php echo $__vtAttr; ?>" title="Vista a schede" aria-label="Vista a schede" aria-pressed="true">
		<i class="material-icons" aria-hidden="true">grid_view</i>
	</button>
	<button type="button" class="view_mode_btn" data-view-mode="compact" data-view-for="<?php echo $__vtAttr; ?>" title="Vista compatta (elenco)" aria-label="Vista compatta" aria-pressed="false">
		<i class="material-icons" aria-hidden="true">view_list</i>
	</button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
	if (typeof window.initViewModeToggle === 'function') {
		window.initViewModeToggle({
			targetId: <?php echo json_encode($__vtTarget); ?>,
			storageKey: <?php echo json_encode($__vtKey); ?>,
			toggleSelector: '.view_mode_btn[data-view-for="' + <?php echo json_encode($__vtKey); ?> + '"]'
		});
	}
});
</script>
