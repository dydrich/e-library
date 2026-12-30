<?php
/**
 * Zero-dependency CLI unit & integrity test suite for e-Library.
 * Run with: php tests/run_tests.php
 */

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit("CLI only.\n");
}

$root = dirname(__DIR__);
$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $name, string $detail = ''): void {
	global $passed, $failed;
	if ($condition) {
		$passed++;
		echo "  [PASS] {$name}\n";
	} else {
		$failed++;
		echo "  [FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
	}
}

function assertSame($expected, $actual, string $name): void {
	$ok = ($expected === $actual);
	$detail = $ok ? '' : ('expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
	assertTrue($ok, $name, $detail);
}

echo "=== e-Library Automated Test Suite ===\n\n";

// -------------------------------------------------------------------------
// 1. Archive helpers
// -------------------------------------------------------------------------
echo "1) Archive helpers\n";
require_once $root . '/lib/Archive.php';

assertSame('LIB-00001', \elibrary\Archive::formatInventoryCode(1), 'formatInventoryCode(1)');
assertSame('LIB-00042', \elibrary\Archive::formatInventoryCode(42), 'formatInventoryCode(42)');
assertSame('LIB-12345', \elibrary\Archive::formatInventoryCode(12345), 'formatInventoryCode(12345)');
assertSame('LIB-123456', \elibrary\Archive::formatInventoryCode(123456), 'formatInventoryCode(123456)');
assertTrue(method_exists(\elibrary\Archive::class, 'formatShelfmark'), 'Archive::formatShelfmark exists');
assertSame([['bid' => 1]], \elibrary\Archive::normalizeRows(['bid' => 1]), 'normalizeRows wraps single assoc row');
assertSame([['bid' => 1], ['bid' => 2]], \elibrary\Archive::normalizeRows([['bid' => 1], ['bid' => 2]]), 'normalizeRows preserves row list');
assertSame(['bid' => 5], \elibrary\Archive::normalizeSingleRow(['bid' => 5]), 'normalizeSingleRow handles assoc row');
assertSame(['bid' => 5], \elibrary\Archive::normalizeSingleRow([['bid' => 5], ['bid' => 6]]), 'normalizeSingleRow picks first row');
assertSame(null, \elibrary\Archive::normalizeSingleRow([]), 'normalizeSingleRow handles empty array');

// -------------------------------------------------------------------------
// 2. Book metadata & ISBN normalization
// -------------------------------------------------------------------------
echo "\n2) Book metadata helpers\n";
require_once $root . '/lib/Book.php';

assertSame('9788845292613', \elibrary\Book::normalizeIsbn('978-88-452-9261-3'), 'normalizeIsbn strips hyphens');
assertSame('9788845292613', \elibrary\Book::normalizeIsbn(' 978 88 452 9261 3 '), 'normalizeIsbn strips spaces');
assertSame('030640615X', \elibrary\Book::normalizeIsbn('0-306-40615-x'), 'normalizeIsbn uppercases ISBN-10 X');

$conditions = \elibrary\Book::getConditions();
assertTrue(is_array($conditions) && isset($conditions['good'], $conditions['worn'], $conditions['damaged'], $conditions['lost']), 'Book::getConditions() contains all 4 states');

$bookRef = new ReflectionClass(\elibrary\Book::class);
foreach (['ensureSchema', 'insert', 'update', 'delete', 'getCopiesByBookId', 'duplicateAsCopy', 'isAvailable', 'setAvailable', 'isAvalaible', 'setAvalaible'] as $m) {
	assertTrue($bookRef->hasMethod($m), "Book::{$m}() exists");
}

// -------------------------------------------------------------------------
// 3. LoanManager, NotificationManager, StatsService, ApiManager contracts
// -------------------------------------------------------------------------
echo "\n3) Manager & Service contracts\n";
require_once $root . '/lib/LoanManager.php';
require_once $root . '/lib/NotificationManager.php';
require_once $root . '/lib/StatsService.php';
require_once $root . '/lib/ApiManager.php';

$loanRef = new ReflectionClass(\elibrary\LoanManager::class);
foreach ([
	'ensureSchema', 'expireStaleReservations', 'getBookAvailabilityByIds',
	'createReservation', 'confirmLoan', 'returnLoan', 'renewLoan',
	'cancelReservation', 'createHold', 'cancelHold', 'getWaitingHoldsCount', 'getHoldsList',
	'getLoanById', 'getStudentLoans', 'getClassStudentsWithLoanStatus'
] as $m) {
	assertTrue($loanRef->hasMethod($m), "LoanManager::{$m}() exists");
}

$notifLabels = \elibrary\NotificationManager::getTypeLabels();
assertTrue(isset($notifLabels['due_soon'], $notifLabels['overdue'], $notifLabels['reservation_ready'], $notifLabels['hold_promoted']), 'NotificationManager::getTypeLabels() complete');
$notifStatus = \elibrary\NotificationManager::getStatusLabels();
assertTrue(isset($notifStatus['sent'], $notifStatus['skipped'], $notifStatus['failed']), 'NotificationManager::getStatusLabels() complete');

$statsRef = new ReflectionClass(\elibrary\StatsService::class);
foreach (['getSummary', 'getMonthlyTrend', 'getTopBooks', 'getTopCategories', 'getTopTags', 'getTopClasses', 'getNeverLoanedBooks'] as $m) {
	assertTrue($statsRef->hasMethod($m), "StatsService::{$m}() exists");
}

$apiRef = new ReflectionClass(\elibrary\ApiManager::class);
foreach (['authenticate', 'checkRateLimit', 'createBookRequest', 'listBookRequests', 'updateBookRequestStatus'] as $m) {
	assertTrue($apiRef->hasMethod($m), "ApiManager::{$m}() exists");
}

// -------------------------------------------------------------------------
// 4. Base SQL schema integrity
// -------------------------------------------------------------------------
echo "\n4) SQL base schema integrity\n";
$baseSqlPath = $root . '/sql/000_base_schema.sql';
assertTrue(is_file($baseSqlPath), 'sql/000_base_schema.sql exists');
$baseSql = (string) @file_get_contents($baseSqlPath);
$requiredTables = [
	'rb_years', 'rb_roles', 'rb_themes', 'rb_settings',
	'rb_venues', 'rb_rooms', 'rb_bookcases', 'rb_classes',
	'rb_users', 'rb_user_roles', 'rb_categories', 'rb_books',
	'rb_categories_book', 'rb_tags', 'rb_books_tags',
	'rb_loans', 'rb_holds', 'rb_notifications',
	'rb_api_clients', 'rb_api_logs', 'rb_api_rate_limits', 'rb_book_requests',
];
foreach ($requiredTables as $tbl) {
	assertTrue(strpos($baseSql, "CREATE TABLE IF NOT EXISTS `{$tbl}`") !== false, "Schema defines {$tbl}");
}
assertTrue(strpos($baseSql, '`renewals_count`') !== false, 'rb_loans includes renewals_count');
assertTrue(strpos($baseSql, '`work_id`') !== false, 'rb_books includes work_id');
assertTrue(strpos($baseSql, '`book_condition`') !== false, 'rb_books includes book_condition');
assertTrue(strpos($baseSql, "'student_can_reserve'") !== false, 'rb_settings seeds student_can_reserve');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_reviews`') !== false, 'Schema defines rb_reviews');
assertTrue(is_file($root . '/student/reservation_manager.php'), 'student/reservation_manager.php exists');
require_once $root . '/lib/ReviewManager.php';
$revRef = new ReflectionClass(\elibrary\ReviewManager::class);
foreach (['ensureSchema', 'canStudentReview', 'submitReview', 'getStudentReviewsMap', 'getRatingSummaryByBookIds', 'getApprovedReviewsForBook', 'moderate', 'deleteReview'] as $m) {
	assertTrue($revRef->hasMethod($m), "ReviewManager::{$m}() exists");
}
assertSame('★★★★☆', \elibrary\ReviewManager::renderStarsText(4), 'ReviewManager::renderStarsText(4)');
assertSame(600, \elibrary\ReviewManager::MAX_STANDARD_LENGTH, 'ReviewManager::MAX_STANDARD_LENGTH = 600');
assertSame(3000, \elibrary\ReviewManager::MAX_EXPERT_LENGTH, 'ReviewManager::MAX_EXPERT_LENGTH = 3000');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_user_badges`') !== false, 'Schema defines rb_user_badges');
assertTrue(strpos($baseSql, "'expert_reviews_auto_approve'") !== false, 'rb_settings seeds expert_reviews_auto_approve');
require_once $root . '/lib/BadgeManager.php';
$badgeDefs = \elibrary\BadgeManager::getBadgeDefinitions();
assertTrue(isset($badgeDefs['first_loan'], $badgeDefs['reader_10'], $badgeDefs['expert_reviewer']), 'BadgeManager definitions include auto & expert_reviewer');
$bmRef = new ReflectionClass(\elibrary\BadgeManager::class);
foreach (['ensureSchema', 'hasBadge', 'isExpertReviewer', 'awardBadge', 'revokeBadge', 'getStudentBadges', 'getStudentsWithExpertStatus'] as $m) {
	assertTrue($bmRef->hasMethod($m), "BadgeManager::{$m}() exists");
}
assertTrue(is_file($root . '/bin/migrate.php'), 'bin/migrate.php exists');
$envEx = (string) @file_get_contents($root . '/.env.example');
assertTrue(strpos($envEx, 'AUTO_MIGRATE_SCHEMA=') !== false, '.env.example documents AUTO_MIGRATE_SCHEMA');
assertTrue(strpos($envEx, 'LOAN_EXPIRE_THROTTLE_SECONDS=') !== false, '.env.example documents LOAN_EXPIRE_THROTTLE_SECONDS');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_login_attempts`') !== false, 'Schema defines rb_login_attempts');
require_once $root . '/lib/LoginSecurityManager.php';
$lsRef = new ReflectionClass(\elibrary\LoginSecurityManager::class);
foreach (['ensureSchema', 'checkRateLimit', 'recordAttempt', 'getCounts', 'getAttempts', 'purgeOlderThanDays'] as $m) {
	assertTrue($lsRef->hasMethod($m), "LoginSecurityManager::{$m}() exists");
}
assertSame(5, \elibrary\LoginSecurityManager::MAX_FAILED_PER_USERNAME, 'LoginSecurityManager MAX_FAILED_PER_USERNAME = 5');
assertSame(10, \elibrary\LoginSecurityManager::MAX_FAILED_PER_IP, 'LoginSecurityManager MAX_FAILED_PER_IP = 10');
assertTrue(is_file($root . '/admin/backup.php'), 'admin/backup.php exists');
assertTrue(is_file($root . '/admin/backup.html.php'), 'admin/backup.html.php exists');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_reading_lists`') !== false, 'Schema defines rb_reading_lists');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_reading_list_items`') !== false, 'Schema defines rb_reading_list_items');
require_once $root . '/lib/ReadingListManager.php';
$rlmRef = new ReflectionClass(\elibrary\ReadingListManager::class);
foreach (['ensureSchema', 'ensureDefaultList', 'getUserLists', 'getFavoriteBookIdsMap', 'toggleFavorite', 'createList', 'renameList', 'deleteList', 'addBookToList', 'addExternalBookToList', 'removeItemFromList', 'removeBookFromList', 'getListBooks', 'findCatalogMatchesByIsbn', 'linkExternalItemToBook'] as $m) {
	assertTrue($rlmRef->hasMethod($m), "ReadingListManager::{$m}() exists");
}
assertSame('9788845292613', \elibrary\ReadingListManager::normalizeIsbn('978-88 452-9261-3'), 'ReadingListManager::normalizeIsbn strips separators');
assertTrue(strpos($baseSql, '`ext_title`') !== false, 'rb_reading_list_items includes ext_title');
require_once $root . '/lib/User.php';
assertSame(5, User::$TEACHER, 'User::$TEACHER = 5');
assertSame('Docente', User::getHumanReadableRole(5), 'User::getHumanReadableRole(5) = Docente');
assertSame('Bibliotecario di classe', User::getHumanReadableRole(4), 'User::getHumanReadableRole(4) = Bibliotecario di classe');
require_once $root . '/lib/functions.lib.php';
assertSame('cyan', getTheme('teacher'), "getTheme('teacher') = cyan");
assertTrue(strpos($baseSql, "(5, 'teacher')") !== false, "Schema seeds rb_roles (5, 'teacher')");
assertTrue(is_file($root . '/sql/014_add_teacher_role.sql'), 'sql/014_add_teacher_role.sql exists');
foreach (['teacher/_bootstrap.php', 'teacher/menu.php', 'teacher/index.php', 'teacher/index.html.php', 'teacher/books.php', 'teacher/books.html.php', 'teacher/book_requests.php', 'teacher/book_requests.html.php', 'teacher/book_request_manager.php', 'teacher/lists.php', 'teacher/lists.html.php', 'teacher/list_manager.php', 'teacher/class_loans.php', 'teacher/class_loans.html.php'] as $tf) {
	assertTrue(is_file($root . '/' . $tf), "{$tf} exists");
}
assertTrue($loanRef->hasMethod('getClassLoansReport'), 'LoanManager::getClassLoansReport() exists');
assertTrue(is_file($root . '/class_librarian/report.php'), 'class_librarian/report.php exists');
assertTrue(is_file($root . '/class_librarian/report.html.php'), 'class_librarian/report.html.php exists');
foreach (['createTeacherList', 'updateListSharing', 'getSharedListsForStudent', 'getSharedListBooks'] as $m) {
	assertTrue($rlmRef->hasMethod($m), "ReadingListManager::{$m}() exists");
}
assertTrue(strpos($baseSql, '`is_shared`') !== false, 'rb_reading_lists includes is_shared');
assertTrue(strpos($baseSql, '`target_class_id`') !== false, 'rb_reading_lists includes target_class_id');
assertTrue(is_file($root . '/sql/015_reading_lists_sharing.sql'), 'sql/015_reading_lists_sharing.sql exists');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_reading_list_targets`') !== false, 'Schema defines rb_reading_list_targets');
assertTrue(is_file($root . '/sql/016_reading_list_targets.sql'), 'sql/016_reading_list_targets.sql exists');
assertTrue($rlmRef->hasMethod('getTargetsForLists'), 'ReadingListManager::getTargetsForLists() exists');
assertSame('Classi prime', \elibrary\ReadingListManager::formatYearLabel(1), 'formatYearLabel(1) = Classi prime');
assertSame('Classi seconde', \elibrary\ReadingListManager::formatYearLabel(2), 'formatYearLabel(2) = Classi seconde');
assertSame('Classi terze', \elibrary\ReadingListManager::formatYearLabel(3), 'formatYearLabel(3) = Classi terze');
assertTrue(strpos($baseSql, '`is_teacher`') !== false, 'rb_reviews includes is_teacher');
assertTrue(strpos($baseSql, "('teacher_reviews_auto_approve', '1', 0)") !== false, 'rb_settings seeds teacher_reviews_auto_approve = 1');
assertTrue(is_file($root . '/sql/017_teacher_reviews.sql'), 'sql/017_teacher_reviews.sql exists');
assertTrue(is_file($root . '/teacher/review_manager.php'), 'teacher/review_manager.php exists');
assertTrue($revRef->hasMethod('isTeacherAutoApproveEnabled'), 'ReviewManager::isTeacherAutoApproveEnabled() exists');
assertTrue($revRef->hasMethod('submitTeacherReview'), 'ReviewManager::submitTeacherReview() exists');
assertTrue(!is_file($root . '/login.php'), 'legacy login.php removed');
assertTrue(!is_file($root . '/login.html.php'), 'legacy login.html.php removed');
require_once $root . '/lib/Venue.php';
$venueRef = new ReflectionClass(\elibrary\Venue::class);
assertTrue($venueRef->hasMethod('getRoomsNumber'), 'Venue::getRoomsNumber() exists');
assertTrue($venueRef->hasMethod('getRooomsNumber'), 'Venue::getRooomsNumber() deprecated alias kept');
assertTrue(is_file($root . '/share/view_mode_toggle.php'), 'share/view_mode_toggle.php exists');
assertTrue(is_file($root . '/sql/018_create_two_factor.sql'), 'sql/018_create_two_factor.sql exists');
assertTrue(is_file($root . '/bin/reset_2fa.php'), 'bin/reset_2fa.php exists');
assertTrue(strpos($baseSql, "('two_factor_mode', 'optional', 0)") !== false, "rb_settings seeds two_factor_mode = 'optional'");
require_once $root . '/lib/TwoFactorManager.php';
$tfaRef = new ReflectionClass(\elibrary\TwoFactorManager::class);
foreach (['ensureSchema', 'getPolicyMode', 'isPolicyRequiredForRoles', 'startEnrollment', 'confirmEnrollment', 'disable', 'verifyLoginTotp', 'generateRecoveryCodes', 'verifyAndConsumeRecoveryCode', 'sendEmailOtp', 'verifyEmailOtp'] as $m) {
	assertTrue($tfaRef->hasMethod($m), "TwoFactorManager::{$m}() exists");
}
// RFC 6238 SHA-1 test vectors for ASCII secret "12345678901234567890"
$rfcSecret = \elibrary\TwoFactorManager::base32Encode('12345678901234567890');
assertSame('12345678901234567890', \elibrary\TwoFactorManager::base32Decode($rfcSecret), 'Base32 round-trip');
assertSame('287082', \elibrary\TwoFactorManager::getTotpCode($rfcSecret, 59), 'RFC 6238 vector t=59');
assertSame('081804', \elibrary\TwoFactorManager::getTotpCode($rfcSecret, 1111111109), 'RFC 6238 vector t=1111111109');
assertTrue(\elibrary\TwoFactorManager::verifyTotpCode($rfcSecret, '287082', 0, 59), 'TOTP verify exact match');
assertTrue(!\elibrary\TwoFactorManager::verifyTotpCode($rfcSecret, '000000', 0, 59), 'TOTP rejects wrong code');
$encTest = \elibrary\TwoFactorManager::encryptSecret($rfcSecret);
assertSame($rfcSecret, \elibrary\TwoFactorManager::decryptSecret($encTest), 'AES-256-GCM secret round-trip');
assertTrue(is_file($root . '/do_login_2fa.php'), 'do_login_2fa.php exists');
assertTrue(is_file($root . '/account_2fa.php'), 'account_2fa.php exists');
assertTrue(is_file($root . '/account_2fa.html.php'), 'account_2fa.html.php exists');
assertTrue(is_file($root . '/account_2fa_manager.php'), 'account_2fa_manager.php exists');

// -------------------------------------------------------------------------
// 5. OpenAPI specification route coverage
// -------------------------------------------------------------------------
echo "\n5) OpenAPI route coverage\n";
$openapiPath = $root . '/openapi.yaml';
assertTrue(is_file($openapiPath), 'openapi.yaml exists');
$openapi = (string) @file_get_contents($openapiPath);
$expectedPaths = [
	'/v1/health:',
	'/v1/auth/login:',
	'/v1/auth/2fa/verify:',
	'/v1/auth/2fa/email-otp:',
	'/v1/auth/refresh:',
	'/v1/auth/logout:',
	'/v1/me:',
	'/v1/books:',
	'/v1/books/{bid}:',
	'/v1/books/by-inventory/{code}:',
	'/v1/categories:',
	'/v1/venues:',
	'/v1/stats/summary:',
	'/v1/loans/{id}:',
	'/v1/students/{student_uid}/loans:',
	'/v1/classes/{cid}/loans:',
	'/v1/reservations:',
	'/v1/reservations/{id}:',
	'/v1/book-requests:',
];
foreach ($expectedPaths as $ep) {
	assertTrue(strpos($openapi, $ep) !== false, "openapi.yaml documents {$ep}");
}

// -------------------------------------------------------------------------
// 6. Mobile stateless auth (v1.1.1)
// -------------------------------------------------------------------------
echo "\n6) Mobile stateless auth\n";
assertTrue(is_file($root . '/sql/019_create_api_tokens.sql'), 'sql/019_create_api_tokens.sql exists');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_api_tokens`') !== false, 'Schema defines rb_api_tokens');
assertTrue(strpos($baseSql, 'CREATE TABLE IF NOT EXISTS `rb_api_2fa_challenges`') !== false, 'Schema defines rb_api_2fa_challenges');
require_once $root . '/lib/MobileAuthManager.php';
$maRef = new ReflectionClass(\elibrary\MobileAuthManager::class);
foreach (['ensureSchema', 'generateOpaqueToken', 'hashToken', 'isUserAccessToken', 'extractBearerToken', 'verifyCredentials', 'createTokenPair', 'authenticateAccessToken', 'refreshTokenPair', 'revokeByTokenId', 'revokeAllForUser', 'createTwoFactorChallenge', 'getValidChallenge', 'buildUserProfile'] as $m) {
	assertTrue($maRef->hasMethod($m), "MobileAuthManager::{$m}() exists");
}
$sampleTok = \elibrary\MobileAuthManager::generateOpaqueToken(\elibrary\MobileAuthManager::ACCESS_PREFIX, 16);
assertTrue(\elibrary\MobileAuthManager::isUserAccessToken($sampleTok), 'isUserAccessToken accepts elat_ prefix');
assertTrue(!\elibrary\MobileAuthManager::isUserAccessToken('elrt_invalid'), 'isUserAccessToken rejects elrt_ prefix');
assertSame(64, strlen(\elibrary\MobileAuthManager::hashToken($sampleTok)), 'hashToken returns 64-char SHA-256 hex');
assertSame(['admin', 'teacher'], \elibrary\MobileAuthManager::mapRoleKeys([1, 5]), 'mapRoleKeys maps [1,5] to [admin,teacher]');
assertTrue(is_file($root . '/api/_mobile_routes.php'), 'api/_mobile_routes.php exists');
foreach ([
	'/v1/tags:',
	'/v1/books/{bid}/reviews:',
	'/v1/me/loans:',
	'/v1/me/reservations:',
	'/v1/me/holds:',
	'/v1/me/badges:',
	'/v1/me/reviews:',
	'/v1/me/favorites/toggle:',
	'/v1/me/lists:',
	'/v1/me/shared-lists:',
	'/v1/classes:',
	'/v1/classes/{cid}/report:',
	'/v1/classes/{cid}/reservations:',
] as $mp) {
	assertTrue(strpos($openapi, $mp) !== false, "openapi.yaml documents {$mp}");
}
assertTrue(is_file($root . '/api/_staff_routes.php'), 'api/_staff_routes.php exists');
foreach ([
	'/v1/staff/loans:',
	'/v1/staff/loans/{id}/confirm:',
	'/v1/staff/loans/{id}/return:',
	'/v1/staff/loans/{id}/renew:',
	'/v1/staff/holds:',
	'/v1/staff/reviews:',
	'/v1/staff/reviews/{id}:',
	'/v1/staff/book-requests:',
	'/v1/staff/book-requests/{id}:',
	'/v1/staff/students/expert:',
	'/v1/staff/users/{uid}/badges:',
	'/v1/staff/users/{uid}/badges/{code}:',
	'/v1/staff/stats:',
	'/v1/admin/settings:',
] as $sp) {
	assertTrue(strpos($openapi, $sp) !== false, "openapi.yaml documents {$sp}");
}
assertTrue(strpos($openapi, '/v1/me/book-requests:') !== false, 'openapi.yaml documents /v1/me/book-requests:');
assertTrue(strpos($openapi, '/v1/auth/activate/students:') !== false, 'openapi.yaml documents /v1/auth/activate/students:');
assertTrue(strpos($openapi, '/v1/auth/activate/request:') !== false, 'openapi.yaml documents /v1/auth/activate/request:');
assertTrue(strpos($openapi, '/v1/auth/activate/confirm:') !== false, 'openapi.yaml documents /v1/auth/activate/confirm:');
assertTrue(is_file($root . '/API_SPEC.md'), 'API_SPEC.md exists');

// -------------------------------------------------------------------------
// Summary
// -------------------------------------------------------------------------
echo "\n=== Result: {$passed} passed, {$failed} failed ===\n";
exit($failed === 0 ? 0 : 1);
