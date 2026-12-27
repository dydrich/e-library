<?php
/**
 * I18n — minimal, dependency-free internationalisation for e-Library.
 *
 * Issue #7 ("i18n class") asked for a class to manage localized strings;
 * issue #6 ("default language") for managing the default site language;
 * issue #5 ("Internationalisation") for localising the site starting with
 * Italian and English.
 *
 * Design notes:
 *  - Zero dependencies, PHP 8.0+ compatible (the project targets PHP 8.0+).
 *  - Language packs live in lang/<code>.php and return a flat
 *    key => string array. The active language is resolved, in order:
 *      1. explicit ?lang= query parameter (validated against known packs),
 *      2. the SITE_LANGUAGE environment variable (see lib/define.php),
 *      3. the 'it' fallback (the project's original language).
 *  - t() / te() translate a key with optional sprintf-style placeholders.
 *  - getLanguage() exposes the active language code for <html lang="...">.
 *  - Missing keys fall back to the default language pack, then to the key
 *    itself, so a partially translated page still renders.
 */

class I18n {

	/** @var string Active language code, e.g. 'it' or 'en'. */
	private $language;

	/** @var string Fallback language code used when a key is missing. */
	private $fallback;

	/** @var array<string,string> Translations of the active language. */
	private $strings;

	/** @var array<string,string> Translations of the fallback language. */
	private $fallbackStrings;

	/** @var array<string,array<string,string>> Loaded language packs by code. */
	private static $packs = array();

	/** @var I18n|null Shared instance used by the global helpers. */
	private static $instance = null;

	/** @var array<string,string> Codes offered to ?lang= and SITE_LANGUAGE. */
	private static $supported = array('it' => 'Italiano', 'en' => 'English');

	/**
	 * @param string|null $language Active language code (defaults to SITE_LANGUAGE or 'it').
	 * @param string|null $fallback Fallback language code (defaults to 'it').
	 */
	public function __construct($language = null, $fallback = 'it') {
		$this->fallback = self::normalizeLanguage($fallback);
		$this->language = self::normalizeLanguage($language !== null ? $language : self::defaultLanguage());
		$this->strings = self::loadPack($this->language);
		$this->fallbackStrings = self::loadPack($this->fallback);
	}

	/**
	 * Shared instance (lazy). The constructor is cheap, but keeping one
	 * instance avoids re-reading language files on every t() call.
	 */
	public static function instance() {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Replaces the shared instance (used by bootstrap after resolving the
	 * active language from the request / environment).
	 */
	public static function setInstance(I18n $i18n) {
		self::$instance = $i18n;
	}

	/**
	 * Resolves the default site language from the environment
	 * (SITE_LANGUAGE, see lib/define.php), falling back to 'it'.
	 */
	public static function defaultLanguage() {
		$code = null;
		if (defined('SITE_LANGUAGE')) {
			$code = (string) SITE_LANGUAGE;
		}
		return self::normalizeLanguage($code !== '' ? $code : 'it');
	}

	/**
	 * Normalizes and validates a language code against the supported packs.
	 * Unknown codes fall back to 'it'.
	 */
	public static function normalizeLanguage($code) {
		$code = strtolower(trim((string) $code));
		// Accept both 'en' and 'en-US' style codes by matching the prefix.
		if ($code !== '' && !isset(self::$supported[$code])) {
			$prefix = substr($code, 0, 2);
			if (isset(self::$supported[$prefix])) {
				return $prefix;
			}
			return 'it';
		}
		return $code !== '' ? $code : 'it';
	}

	/**
	 * @return array<string,string> Supported language codes => display names.
	 */
	public static function supportedLanguages() {
		return self::$supported;
	}

	/**
	 * Loads (and caches) a language pack from lang/<code>.php.
	 *
	 * @param string $code Language code, e.g. 'it'.
	 * @return array<string,string>
	 */
	private static function loadPack($code) {
		if (isset(self::$packs[$code])) {
			return self::$packs[$code];
		}
		$file = dirname(__DIR__) . '/lang/' . $code . '.php';
		$pack = array();
		if (is_readable($file)) {
			$loaded = require $file;
			if (is_array($loaded)) {
				$pack = $loaded;
			}
		}
		self::$packs[$code] = $pack;
		return $pack;
	}

	/**
	 * @return string Active language code.
	 */
	public function getLanguage() {
		return $this->language;
	}

	/**
	 * @return string Fallback language code.
	 */
	public function getFallbackLanguage() {
		return $this->fallback;
	}

	/**
	 * @return string Display name of the active language (e.g. "Italiano").
	 */
	public function getLanguageName() {
		$name = self::$supported[$this->language] ?? null;
		return $name !== null ? $name : $this->language;
	}

	/**
	 * Translates a key.
	 *
	 * @param string $key Translation key (e.g. 'login.title').
	 * @param array  $params Optional sprintf-style placeholders, positional
	 *                       (%s, %d, ...) or named (['name' => 'x']).
	 * @return string Translated string, or the key itself when missing.
	 */
	public function t($key, $params = array()) {
		$value = $this->strings[$key] ?? ($this->fallbackStrings[$key] ?? null);
		if ($value === null) {
			return $key;
		}
		if ($params === array()) {
			return $value;
		}
		if (array_keys($params) === range(0, count($params) - 1)) {
			return vsprintf($value, $params);
		}
		// Named placeholders: replace {name} occurrences.
		$replace = array();
		foreach ($params as $name => $val) {
			$replace['{' . $name . '}'] = (string) $val;
		}
		return strtr($value, $replace);
	}

	/**
	 * Translates a key, escaping the result for safe HTML output.
	 *
	 * @param string $key Translation key.
	 * @param array  $params Optional placeholders (see t()).
	 * @return string Escaped translated string.
	 */
	public function te($key, $params = array()) {
		return htmlspecialchars($this->t($key, $params), ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Whether the given (or current) language has the key defined.
	 *
	 * @param string $key Translation key.
	 * @return bool
	 */
	public function has($key) {
		return isset($this->strings[$key]);
	}

	/**
	 * Global translation helper.
	 *
	 * @param string $key Translation key.
	 * @param array  $params Optional placeholders (see I18n::t()).
	 * @return string
	 */
	public static function translate($key, $params = array()) {
		return self::instance()->t($key, $params);
	}

	/**
	 * Global escaping translation helper.
	 *
	 * @param string $key Translation key.
	 * @param array  $params Optional placeholders (see I18n::t()).
	 * @return string
	 */
	public static function translateEscaped($key, $params = array()) {
		return self::instance()->te($key, $params);
	}

	/**
	 * Global accessor for the active language code (for <html lang="...">).
	 *
	 * @return string
	 */
	public static function language() {
		return self::instance()->getLanguage();
	}
}

/**
 * Global shorthand: t('key', [...]) — used across templates.
 *
 * @param string $key Translation key.
 * @param array  $params Optional placeholders.
 * @return string
 */
function t($key, $params = array()) {
	return I18n::translate($key, $params);
}

/**
 * Global shorthand: te('key', [...]) — escaping variant.
 *
 * @param string $key Translation key.
 * @param array  $params Optional placeholders.
 * @return string
 */
function te($key, $params = array()) {
	return I18n::translateEscaped($key, $params);
}

/**
 * Global shorthand for the active language code.
 *
 * @return string
 */
function site_language() {
	return I18n::language();
}