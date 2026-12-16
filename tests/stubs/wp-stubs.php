<?php
/**
 * Stubs minimos para exercitar helpers CCD sem bootstrap completo do WP.
 */

declare(strict_types=1);

/**
 * Estado mutável para testes de contrato (migrações SEO, etc.).
 *
 * @var array{
 *   options: array<string, mixed>,
 *   transients: array<string, mixed>,
 *   post_meta: array<string, mixed>,
 *   is_admin: bool,
 *   is_user_logged_in: bool,
 *   is_feed: bool,
 *   is_search: bool,
 *   is_404: bool,
 *   doing_cron: bool,
 *   doing_ajax: bool,
 *   update_post_calls: int,
 *   update_post_meta_calls: int,
 *   update_option_log: list<string>,
 *   update_term_calls: int,
 *   editorial_writes_allow: bool,
 *   posts: array<int, WP_Post>
 * }
 */
$GLOBALS['ccd_test'] = array(
	'options'                 => array(),
	'transients'              => array(),
	'post_meta'               => array(),
	'is_admin'                => false,
	'is_user_logged_in'       => false,
	'is_feed'                 => false,
	'is_search'               => false,
	'is_404'                  => false,
	'doing_cron'              => false,
	'doing_ajax'              => false,
	'update_post_calls'       => 0,
	'update_post_meta_calls'  => 0,
	'update_option_log'       => array(),
	'update_term_calls'       => 0,
	'editorial_writes_allow'  => false,
	'posts'                   => array(),
	'activation_hooks'        => array(),
	'deactivation_hooks'      => array(),
	'hooks'                   => array(),
	'filters'                 => array(),
	'capabilities'            => array(),
	'cron'                    => array(),
	'drive_http'              => null,
);

/**
 * @return void
 */
function ccd_test_reset_state(): void {
	$preserve_activation   = $GLOBALS['ccd_test']['activation_hooks'] ?? array();
	$preserve_deactivation = $GLOBALS['ccd_test']['deactivation_hooks'] ?? array();
	$preserve_hooks        = $GLOBALS['ccd_test']['hooks'] ?? array();
	$preserve_filters      = $GLOBALS['ccd_test']['filters'] ?? array();
	$GLOBALS['ccd_test'] = array(
		'options'                => array(),
		'transients'             => array(),
		'post_meta'              => array(),
		'is_admin'               => false,
		'is_user_logged_in'      => false,
		'is_feed'                => false,
		'is_search'              => false,
		'is_404'                 => false,
		'doing_cron'             => false,
		'doing_ajax'             => false,
		'update_post_calls'      => 0,
		'update_post_meta_calls' => 0,
		'update_option_log'      => array(),
		'update_term_calls'      => 0,
		'editorial_writes_allow' => false,
		'posts'                  => array(),
		'activation_hooks'       => $preserve_activation,
		'deactivation_hooks'     => $preserve_deactivation,
		'hooks'                  => $preserve_hooks,
		'filters'                => $preserve_filters,
		'capabilities'           => array(),
		'cron'                   => array(),
		'drive_http'             => null,
		'backup_dir'             => null,
	);
	if (isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb']) && property_exists($GLOBALS['wpdb'], 'db_options')) {
		$GLOBALS['wpdb']->db_options = array();
	}
	if (defined('WP_CLI') && WP_CLI) {
		// Constante nao pode ser unset; testes usam is_admin/cron.
	}
}

if (!function_exists('add_rewrite_rule')) {
	function add_rewrite_rule($regex, $query, $after = 'bottom') {
		unset($regex, $query, $after);
	}
}
if (!function_exists('flush_rewrite_rules')) {
	function flush_rewrite_rules($hard = true) {
		unset($hard);
	}
}
if (!function_exists('add_action')) {
	function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
		$hook = (string) $hook;
		$GLOBALS['ccd_test']['hooks'][$hook][] = array(
			'callback' => $callback,
			'priority' => (int) $priority,
			'args'     => (int) $accepted_args,
		);
	}
}
if (!function_exists('add_filter')) {
	function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) {
		$hook = (string) $hook;
		$GLOBALS['ccd_test']['filters'][$hook][] = array(
			'callback' => $callback,
			'priority' => (int) $priority,
			'args'     => (int) $accepted_args,
		);
	}
}
if (!function_exists('do_action')) {
	function do_action($hook, ...$args) {
		$hook = (string) $hook;
		foreach ($GLOBALS['ccd_test']['hooks'][$hook] ?? array() as $item) {
			$cb = $item['callback'];
			if (is_callable($cb)) {
				$cb(...$args);
			}
		}
	}
}
if (!function_exists('apply_filters')) {
	function apply_filters($hook, $value, ...$args) {
		$hook = (string) $hook;
		foreach ($GLOBALS['ccd_test']['filters'][$hook] ?? array() as $item) {
			$cb = $item['callback'];
			if (is_callable($cb)) {
				$value = $cb($value, ...$args);
			}
		}
		return $value;
	}
}
if (!function_exists('wp_strip_all_tags')) {
	function wp_strip_all_tags($string, $remove_breaks = false) {
		$string = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $string);
		$string = strip_tags((string) $string);
		if ($remove_breaks) {
			$string = preg_replace('/[\\r\\n\\t ]+/', ' ', $string);
		}
		return trim((string) $string);
	}
}
if (!function_exists('esc_html')) {
	function esc_html($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}
if (!function_exists('esc_attr')) {
	function esc_attr($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}
if (!function_exists('esc_url')) {
	function esc_url($url) {
		return (string) $url;
	}
}
if (!function_exists('esc_url_raw')) {
	function esc_url_raw($url) {
		return (string) $url;
	}
}
if (!function_exists('home_url')) {
	function home_url($path = '') {
		$path = (string) $path;
		if ($path !== '' && $path[0] !== '/') {
			$path = '/' . $path;
		}
		return 'https://convivendocomdiabetes.com' . $path;
	}
}
if (!function_exists('get_option')) {
	function get_option($option, $default = false) {
		$option = (string) $option;
		if (array_key_exists($option, $GLOBALS['ccd_test']['options'])) {
			return $GLOBALS['ccd_test']['options'][$option];
		}
		return $default;
	}
}
if (!function_exists('wp_cache_delete')) {
	function wp_cache_delete($key, $group = '') {
		unset($key, $group);
		return true;
	}
}
if (!function_exists('wp_cache_set')) {
	function wp_cache_set($key, $data, $group = '', $expire = 0) {
		unset($group, $expire);
		// Em testes, prime_cache alinha o “object cache” com get_option.
		if (isset($GLOBALS['ccd_test']['options'])) {
			$GLOBALS['ccd_test']['options'][(string) $key] = $data;
		}
		return true;
	}
}
if (!function_exists('update_option')) {
	function update_option($option, $value, $autoload = null) {
		unset($autoload);
		$option = (string) $option;
		$GLOBALS['ccd_test']['options'][$option] = $value;
		$GLOBALS['ccd_test']['update_option_log'][] = $option;
		return true;
	}
}
if (!function_exists('delete_option')) {
	function delete_option($option) {
		unset($GLOBALS['ccd_test']['options'][(string) $option]);
		return true;
	}
}
if (!function_exists('get_transient')) {
	function get_transient($transient) {
		$key = (string) $transient;
		return array_key_exists($key, $GLOBALS['ccd_test']['transients'])
			? $GLOBALS['ccd_test']['transients'][$key]
			: false;
	}
}
if (!function_exists('set_transient')) {
	function set_transient($transient, $value, $expiration = 0) {
		unset($expiration);
		$GLOBALS['ccd_test']['transients'][(string) $transient] = $value;
		return true;
	}
}
if (!function_exists('delete_transient')) {
	function delete_transient($transient) {
		unset($GLOBALS['ccd_test']['transients'][(string) $transient]);
		return true;
	}
}
if (!function_exists('is_admin')) {
	function is_admin() {
		return !empty($GLOBALS['ccd_test']['is_admin']);
	}
}
if (!function_exists('is_user_logged_in')) {
	function is_user_logged_in() {
		return !empty($GLOBALS['ccd_test']['is_user_logged_in']);
	}
}
if (!function_exists('is_feed')) {
	function is_feed() {
		return !empty($GLOBALS['ccd_test']['is_feed']);
	}
}
if (!function_exists('is_search')) {
	function is_search() {
		return !empty($GLOBALS['ccd_test']['is_search']);
	}
}
if (!function_exists('get_search_query')) {
	function get_search_query($escaped = true) {
		$q = isset($GLOBALS['ccd_test']['search_query'])
			? (string) $GLOBALS['ccd_test']['search_query']
			: '';
		return $escaped ? esc_html($q) : $q;
	}
}
if (!function_exists('sanitize_key')) {
	function sanitize_key($key) {
		$key = strtolower((string) $key);
		return preg_replace('/[^a-z0-9_\-]/', '', $key) ?? '';
	}
}
if (!function_exists('is_front_page')) {
	function is_front_page() {
		return !empty($GLOBALS['ccd_test']['is_front_page']);
	}
}
if (!function_exists('is_home')) {
	function is_home() {
		return !empty($GLOBALS['ccd_test']['is_home']);
	}
}
if (!function_exists('is_category')) {
	function is_category() {
		return !empty($GLOBALS['ccd_test']['is_category']);
	}
}
if (!function_exists('is_tag')) {
	function is_tag() {
		return !empty($GLOBALS['ccd_test']['is_tag']);
	}
}
if (!function_exists('is_archive')) {
	function is_archive() {
		return !empty($GLOBALS['ccd_test']['is_archive']);
	}
}
if (!function_exists('is_author')) {
	function is_author() {
		return !empty($GLOBALS['ccd_test']['is_author']);
	}
}
if (!function_exists('is_page')) {
	function is_page() {
		return !empty($GLOBALS['ccd_test']['is_page']);
	}
}
if (!function_exists('is_singular')) {
	function is_singular($post_types = '') {
		unset($post_types);
		return !empty($GLOBALS['ccd_test']['is_singular']);
	}
}
if (!function_exists('is_404')) {
	function is_404() {
		return !empty($GLOBALS['ccd_test']['is_404']);
	}
}
if (!function_exists('trailingslashit')) {
	function trailingslashit($value) {
		return untrailingslashit($value) . '/';
	}
}
if (!function_exists('untrailingslashit')) {
	function untrailingslashit($value) {
		return rtrim((string) $value, '/\\');
	}
}
if (!function_exists('wp_doing_ajax')) {
	function wp_doing_ajax() {
		return !empty($GLOBALS['ccd_test']['doing_ajax']);
	}
}
if (!function_exists('wp_doing_cron')) {
	function wp_doing_cron() {
		return !empty($GLOBALS['ccd_test']['doing_cron']);
	}
}
if (!function_exists('get_post_meta')) {
	function get_post_meta($post_id, $key = '', $single = false) {
		$k = (int) $post_id . '|' . (string) $key;
		if (!array_key_exists($k, $GLOBALS['ccd_test']['post_meta'])) {
			return $single ? '' : array();
		}
		$val = $GLOBALS['ccd_test']['post_meta'][$k];
		return $single ? $val : array($val);
	}
}
if (!function_exists('update_post_meta')) {
	function update_post_meta($post_id, $meta_key, $meta_value, $prev_value = '') {
		unset($prev_value);
		$GLOBALS['ccd_test']['update_post_meta_calls']++;
		$GLOBALS['ccd_test']['post_meta'][(int) $post_id . '|' . (string) $meta_key] = $meta_value;
		return true;
	}
}
if (!function_exists('wp_update_post')) {
	function wp_update_post($postarr, $wp_error = false) {
		unset($wp_error);
		$GLOBALS['ccd_test']['update_post_calls']++;
		if (is_array($postarr) && isset($postarr['ID'])) {
			return (int) $postarr['ID'];
		}
		return 1;
	}
}
if (!function_exists('wp_insert_post')) {
	function wp_insert_post($postarr, $wp_error = false) {
		unset($postarr, $wp_error);
		$GLOBALS['ccd_test']['update_post_calls']++;
		return 99;
	}
}
if (!function_exists('wp_set_post_categories')) {
	function wp_set_post_categories($post_id, $post_categories = array(), $append = false) {
		unset($post_id, $post_categories, $append);
		return true;
	}
}
if (!function_exists('wp_update_term')) {
	function wp_update_term($term_id, $taxonomy, $args = array()) {
		unset($term_id, $taxonomy, $args);
		$GLOBALS['ccd_test']['update_term_calls']++;
		return array('term_id' => 1);
	}
}
if (!function_exists('current_time')) {
	function current_time($type, $gmt = 0) {
		unset($type, $gmt);
		return '2026-01-01 00:00:00';
	}
}
if (!function_exists('get_post')) {
	function get_post($post = null, $output = 'OBJECT', $filter = 'raw') {
		unset($output, $filter);
		if ($post instanceof WP_Post) {
			return $post;
		}
		$id = (int) $post;
		if ($id > 0 && isset($GLOBALS['ccd_test']['posts'][$id]) && $GLOBALS['ccd_test']['posts'][$id] instanceof WP_Post) {
			return $GLOBALS['ccd_test']['posts'][$id];
		}
		return null;
	}
}
if (!function_exists('get_post_field')) {
	function get_post_field($field, $post = null, $context = 'display') {
		unset($context);
		if ($field === 'post_author') {
			return '1';
		}
		return '';
	}
}
if (!function_exists('get_users')) {
	function get_users($args = array()) {
		unset($args);
		$user = new stdClass();
		$user->ID = 1;
		return array($user);
	}
}
if (!function_exists('is_wp_error')) {
	function is_wp_error($thing) {
		return $thing instanceof WP_Error;
	}
}
if (!class_exists('WP_Error', false)) {
	class WP_Error {
		/** @var string */
		private $code;
		/** @var string */
		private $message;
		/** @var mixed */
		private $data;

		public function __construct($code = '', $message = '', $data = '') {
			$this->code = (string) $code;
			$this->message = (string) $message;
			$this->data = $data;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message($code = '') {
			unset($code);
			return $this->message;
		}

		/** @return mixed */
		public function get_error_data($code = '') {
			unset($code);
			return $this->data;
		}
	}
}

if (!class_exists('CCD_Test_JsonExit', false)) {
	class CCD_Test_JsonExit extends RuntimeException {
		/** @var array<string, mixed> */
		public array $payload;
		public int $status;

		/** @param array<string, mixed> $payload */
		public function __construct(array $payload, int $status = 200) {
			$this->payload = $payload;
			$this->status = $status;
			parent::__construct('wp_send_json');
		}
	}
}

if (!class_exists('CCD_Test_DieExit', false)) {
	class CCD_Test_DieExit extends RuntimeException {
		public string $message_text;

		public function __construct(string $message_text) {
			$this->message_text = $message_text;
			parent::__construct('wp_die');
		}
	}
}

if (!class_exists('CCD_Test_RedirectExit', false)) {
	class CCD_Test_RedirectExit extends RuntimeException {
		public string $location;

		public function __construct(string $location) {
			$this->location = $location;
			parent::__construct('redirect');
		}
	}
}

if (!defined('DAY_IN_SECONDS')) {
	define('DAY_IN_SECONDS', 86400);
}
if (!defined('WEEK_IN_SECONDS')) {
	define('WEEK_IN_SECONDS', 7 * DAY_IN_SECONDS);
}
if (!defined('ARRAY_A')) {
	define('ARRAY_A', 'ARRAY_A');
}
if (!defined('ARRAY_N')) {
	define('ARRAY_N', 'ARRAY_N');
}
if (!defined('JSON_UNESCAPED_SLASHES')) {
	define('JSON_UNESCAPED_SLASHES', 64);
}
if (!defined('JSON_PRETTY_PRINT')) {
	define('JSON_PRETTY_PRINT', 128);
}
if (!function_exists('sanitize_title')) {
	function sanitize_title($title) {
		$title = strtolower((string) $title);
		$title = preg_replace('/[^a-z0-9\\-]+/', '-', $title);
		return trim((string) $title, '-');
	}
}
if (!function_exists('wp_parse_url')) {
	function wp_parse_url($url, $component = -1) {
		return parse_url((string) $url, $component);
	}
}
if (!function_exists('get_bloginfo')) {
	function get_bloginfo($show = '') {
		if ($show === 'name') {
			return 'Convivendo com Diabetes';
		}
		if ($show === 'version') {
			return '7.1.5';
		}
		return '';
	}
}
if (!function_exists('term_description')) {
	function term_description($term_id = 0, $taxonomy = null) {
		unset($term_id, $taxonomy);
		return '';
	}
}
if (!function_exists('wp_salt')) {
	function wp_salt($scheme = 'auth') {
		return 'ccd-ci-test-salt-' . (string) $scheme;
	}
}
if (!function_exists('is_ssl')) {
	function is_ssl() {
		return true;
	}
}
if (!function_exists('add_query_arg')) {
	/**
	 * Mirrors WP: add_query_arg( $key, $value, $url ) | add_query_arg( $array, $url ).
	 *
	 * @param array<string,mixed>|string $args
	 * @param string                     $url_or_value
	 */
	function add_query_arg($args, $url_or_value = '', $url = null) {
		if (!is_array($args)) {
			$key = (string) $args;
			$val = (string) $url_or_value;
			$base = is_string($url) ? $url : '';
			$args = array($key => $val);
			$url_or_value = $base;
		}
		$sep = str_contains((string) $url_or_value, '?') ? '&' : '?';
		return (string) $url_or_value . $sep . http_build_query($args);
	}
}
if (!function_exists('disabled')) {
	function disabled($disabled, $current = true, $echo = true) {
		$result = ((string) $disabled === (string) $current) ? ' disabled="disabled"' : '';
		if ($echo) {
			echo $result;
		}
		return $result;
	}
}
if (!function_exists('checked')) {
	function checked($checked, $current = true, $echo = true) {
		$result = ((string) $checked === (string) $current) ? ' checked="checked"' : '';
		if ($echo) {
			echo $result;
		}
		return $result;
	}
}
if (!function_exists('selected')) {
	function selected($selected, $current = true, $echo = true) {
		$result = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
		if ($echo) {
			echo $result;
		}
		return $result;
	}
}
if (!function_exists('wp_unslash')) {
	function wp_unslash($value) {
		return $value;
	}
}
if (!class_exists('WP_Term', false)) {
	class WP_Term {
		public $term_id = 0;
		public $name = '';
		public $slug = '';
		public $taxonomy = 'category';
		public $parent = 0;
		public $description = '';
	}
}
if (!class_exists('WP_Post', false)) {
	class WP_Post {
		public $ID = 0;
		public $post_name = '';
		public $post_type = 'post';
		public $post_title = '';
		public $post_content = '';
		public $post_excerpt = '';
		public $post_status = 'publish';
		public $post_mime_type = '';
		public $post_parent = 0;
	}
}
if (!function_exists('get_term_by')) {
	function get_term_by($field, $value, $taxonomy = '') {
		if ($field === 'slug' && $taxonomy === 'category' && $value === 'diabetes') {
			$t = new WP_Term();
			$t->term_id = 1;
			$t->slug = 'diabetes';
			$t->name = 'Diabetes';
			return $t;
		}
		return false;
	}
}
if (!function_exists('get_posts')) {
	function get_posts($args = array()) {
		$name = isset($args['name']) ? (string) $args['name'] : '';
		$ids_only = isset($args['fields']) && $args['fields'] === 'ids';
		if ($name === 'hipoglicemia') {
			if ($ids_only) {
				return array(10);
			}
			$p = new WP_Post();
			$p->ID = 10;
			$p->post_name = 'hipoglicemia';
			$p->post_title = 'Hipoglicemia: sinais e o que fazer';
			return array($p);
		}
		if (isset($args['cat']) && (int) $args['cat'] === 1) {
			if ($ids_only) {
				return array(11);
			}
			$p = new WP_Post();
			$p->ID = 11;
			$p->post_name = 'exemplo-categoria';
			$p->post_title = 'Post recente da categoria';
			return array($p);
		}
		return array();
	}
}
if (!function_exists('get_permalink')) {
	function get_permalink($post = 0) {
		if ($post instanceof WP_Post) {
			return 'https://example.test/' . $post->post_name . '/';
		}
		if (!empty($GLOBALS['ccd_test']['permalink']) && is_string($GLOBALS['ccd_test']['permalink'])) {
			return $GLOBALS['ccd_test']['permalink'];
		}
		return 'https://example.test/';
	}
}
if (!function_exists('get_the_title')) {
	function get_the_title($post = 0) {
		if ($post instanceof WP_Post) {
			return (string) $post->post_title;
		}
		if (isset($GLOBALS['ccd_test']['post_title'])) {
			return (string) $GLOBALS['ccd_test']['post_title'];
		}
		return '';
	}
}

if (!class_exists('CCD_Test_Wpdb', false)) {
	class CCD_Test_Wpdb {
		public $terms = 'wp_terms';
		public $term_taxonomy = 'wp_term_taxonomy';
		public $posts = 'wp_posts';
		public $options = 'wp_options';
		public $prefix = 'wp_';
		/** @var mixed */
		public $dbh = null;
		/** @var list<string> */
		public $category_slugs = array('diabetes', 'receitas');
		/** @var array<string, string> */
		public $db_options = array();
		/** @var list<string> */
		public $tables = array('wp_options');
		/** @var array<string, list<array<string, mixed>>> */
		public $table_rows = array(
			'wp_options' => array(
				array('option_id' => 1, 'option_name' => 'blogname', 'option_value' => 'CCD', 'autoload' => 'yes'),
			),
		);
		/** @var list<string> */
		public $queries = array();

		public function get_col($query) {
			$query = (string) $query;
			if (stripos($query, 'SHOW TABLES') !== false) {
				return $this->tables;
			}
			return $this->category_slugs;
		}

		public function get_row($query, $output = 'OBJECT', $y = 0) {
			unset($output, $y);
			if (preg_match('/SHOW CREATE TABLE `([^`]+)`/', (string) $query, $m)) {
				$table = $m[1];
				return array('t', 'CREATE TABLE `' . $table . '` (id INT)');
			}
			return null;
		}

		/** @return list<array<string, mixed>> */
		public function get_results($query, $output = 'OBJECT') {
			unset($output);
			$query = (string) $query;
			if (preg_match('/FROM `([^`]+)`/', $query, $m)) {
				$table = $m[1];
				$rows  = $this->table_rows[$table] ?? array();
				if (preg_match('/LIMIT\s+(\d+)\s+OFFSET\s+(\d+)/i', $query, $lm)) {
					return array_values(array_slice($rows, (int) $lm[2], (int) $lm[1]));
				}
				if (preg_match('/LIMIT\s+(\d+)/i', $query, $lm)) {
					return array_values(array_slice($rows, 0, (int) $lm[1]));
				}
				return $rows;
			}
			return array();
		}

		public function query($sql) {
			$this->queries[] = (string) $sql;
			return true;
		}

		public function get_var($query) {
			$query = (string) $query;
			if (str_contains($query, 'wp_options') && count($this->db_options) === 1) {
				return (string) reset($this->db_options);
			}
			return null;
		}

		public function esc_like($text) {
			return addcslashes((string) $text, '_%\\');
		}

		public function prepare($query, ...$args) {
			$sql = (string) $query;
			foreach ($args as $arg) {
				$rep = is_numeric($arg) ? (string) (int) $arg : "'" . esc_sql((string) $arg) . "'";
				$sql = preg_replace('/%[dfs]/', $rep, $sql, 1);
			}
			return $sql;
		}

		public function update($table, $data, $where, $format = null, $where_format = null) {
			unset($table, $data, $where, $format, $where_format);
			return false;
		}

		public function delete($table, $where, $format = null) {
			unset($table, $where, $format);
			return false;
		}

		public function suppress_errors($suppress = true) {
			return isset($suppress);
		}

		public function hide_errors() {
		}

		public function flush() {
		}

		/** @var string */
		public $last_error = '';
	}
}

/**
 * Stub minimo de $wpdb para ccd_category_urls_slugs() e ccd-backup.
 */
if (!isset($GLOBALS['wpdb'])) {
	$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
}
if (!function_exists('get_terms')) {
	function get_terms($args = array()) {
		unset($args);
		return array();
	}
}
if (!function_exists('update_term_meta')) {
	function update_term_meta($term_id, $meta_key, $meta_value, $prev_value = '') {
		unset($term_id, $meta_key, $meta_value, $prev_value);
		return true;
	}
}
if (!function_exists('get_page_by_path')) {
	function get_page_by_path($page_path, $output = 'OBJECT', $post_type = 'page') {
		unset($page_path, $output, $post_type);
		return null;
	}
}
if (!function_exists('get_attached_file')) {
	function get_attached_file($attachment_id, $unfiltered = false) {
		unset($unfiltered);
		return '/tmp/attachment-' . (int) $attachment_id . '.jpg';
	}
}
if (!function_exists('wp_is_post_revision')) {
	function wp_is_post_revision($post) {
		unset($post);
		return false;
	}
}
if (!function_exists('wp_is_post_autosave')) {
	function wp_is_post_autosave($post) {
		unset($post);
		return false;
	}
}
if (!function_exists('wp_mkdir_p')) {
	function wp_mkdir_p($target) {
		if (is_dir($target)) {
			return true;
		}
		return mkdir((string) $target, 0777, true);
	}
}
if (!function_exists('wp_normalize_path')) {
	function wp_normalize_path($path) {
		$path = str_replace('\\', '/', (string) $path);
		$path = preg_replace('|(?<=.)/+|', '/', $path);
		return $path ?? '';
	}
}
if (!function_exists('number_format_i18n')) {
	function number_format_i18n($number, $decimals = 0) {
		return number_format((float) $number, (int) $decimals, ',', '.');
	}
}
if (!function_exists('wp_generate_password')) {
	function wp_generate_password($length = 12, $special_chars = true, $extra_special_chars = false) {
		unset($special_chars, $extra_special_chars);
		static $counter = 0;
		++$counter;
		$len = max(1, (int) $length);
		return substr(hash('sha256', 'ccd-test-' . $counter . '-' . microtime(true)), 0, $len);
	}
}
if (!function_exists('admin_url')) {
	function admin_url($path = '') {
		return 'http://127.0.0.1:8080/wp-admin/' . ltrim((string) $path, '/');
	}
}
if (!function_exists('esc_sql')) {
	function esc_sql($text) {
		return addslashes((string) $text);
	}
}
if (!function_exists('wp_json_encode')) {
	function wp_json_encode($data, $options = 0, $depth = 512) {
		unset($depth);
		return json_encode($data, $options);
	}
}
if (!function_exists('current_user_can')) {
	function current_user_can($capability) {
		$caps = $GLOBALS['ccd_test']['capabilities'] ?? array();
		return !empty($caps[(string) $capability]);
	}
}
if (!function_exists('wp_create_nonce')) {
	function wp_create_nonce($action) {
		return 'nonce-' . md5((string) $action);
	}
}
if (!function_exists('wp_verify_nonce')) {
	function wp_verify_nonce($nonce, $action) {
		return (string) $nonce === wp_create_nonce($action);
	}
}
if (!function_exists('check_ajax_referer')) {
	function check_ajax_referer($action, $query_arg = '_wpnonce', $stop = true) {
		unset($stop);
		$nonce = isset($_REQUEST[$query_arg]) ? (string) $_REQUEST[$query_arg] : '';
		if (!wp_verify_nonce($nonce, $action)) {
			throw new CCD_Test_JsonExit(array('success' => false, 'data' => array('message' => 'nonce')), 403);
		}
	}
}
if (!function_exists('check_admin_referer')) {
	function check_admin_referer($action, $query_arg = '_wpnonce') {
		$nonce = isset($_REQUEST[$query_arg]) ? (string) $_REQUEST[$query_arg] : '';
		if (!wp_verify_nonce($nonce, $action)) {
			throw new CCD_Test_DieExit('nonce');
		}
	}
}
if (!function_exists('wp_send_json_success')) {
	function wp_send_json_success($data = null, $status_code = null) {
		unset($status_code);
		throw new CCD_Test_JsonExit(array('success' => true, 'data' => $data));
	}
}
if (!function_exists('wp_send_json_error')) {
	function wp_send_json_error($data = null, $status_code = null) {
		throw new CCD_Test_JsonExit(array('success' => false, 'data' => $data), (int) ($status_code ?? 500));
	}
}
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) {
		return trim((string) $str);
	}
}
if (!function_exists('sanitize_file_name')) {
	function sanitize_file_name($filename) {
		return preg_replace('/[^a-zA-Z0-9._-]/', '-', (string) $filename) ?? '';
	}
}
if (!function_exists('wp_date')) {
	function wp_date($format, $timestamp = null) {
		$ts = $timestamp ?? time();
		return date((string) $format, (int) $ts);
	}
}
if (!function_exists('wp_timezone')) {
	function wp_timezone() {
		return new DateTimeZone('UTC');
	}
}
if (!function_exists('wp_schedule_event')) {
	function wp_schedule_event($timestamp, $recurrence, $hook, $args = array()) {
		unset($args);
		$GLOBALS['ccd_test']['cron'][(string) $hook] = array(
			'timestamp'  => (int) $timestamp,
			'recurrence' => (string) $recurrence,
		);
		return true;
	}
}
if (!function_exists('wp_schedule_single_event')) {
	function wp_schedule_single_event($timestamp, $hook, $args = array()) {
		unset($args);
		$GLOBALS['ccd_test']['cron']['single:' . (string) $hook] = (int) $timestamp;
		return true;
	}
}
if (!function_exists('wp_next_scheduled')) {
	function wp_next_scheduled($hook) {
		$hook = (string) $hook;
		return isset($GLOBALS['ccd_test']['cron'][$hook]) ? (int) $GLOBALS['ccd_test']['cron'][$hook]['timestamp'] : false;
	}
}
if (!function_exists('wp_get_scheduled_event')) {
	function wp_get_scheduled_event($hook) {
		$hook = (string) $hook;
		if (!isset($GLOBALS['ccd_test']['cron'][$hook])) {
			return false;
		}
		$row = $GLOBALS['ccd_test']['cron'][$hook];
		return (object) array('schedule' => $row['recurrence']);
	}
}
if (!function_exists('wp_die')) {
	function wp_die($message = '') {
		throw new CCD_Test_DieExit((string) $message);
	}
}
if (!function_exists('wp_safe_redirect')) {
	function wp_safe_redirect($location) {
		throw new CCD_Test_RedirectExit((string) $location);
	}
}
if (!function_exists('wp_redirect')) {
	function wp_redirect($location) {
		throw new CCD_Test_RedirectExit((string) $location);
	}
}
if (!function_exists('nocache_headers')) {
	function nocache_headers() {
	}
}
if (!function_exists('move_uploaded_file')) {
	function move_uploaded_file($from, $to) {
		return copy((string) $from, (string) $to);
	}
}
if (!function_exists('wp_nonce_url')) {
	function wp_nonce_url($url, $action) {
		return add_query_arg('_wpnonce', wp_create_nonce($action), $url);
	}
}
if (!function_exists('wp_nonce_field')) {
	function wp_nonce_field($action, $name = '_wpnonce', $referer = true) {
		unset($referer);
		return '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(wp_create_nonce($action)) . '">';
	}
}
if (!function_exists('plugins_url')) {
	function plugins_url($path = '', $plugin = '') {
		unset($plugin);
		return 'http://example.test/wp-content/plugins/ccd-backup/' . ltrim((string) $path, '/');
	}
}
if (!function_exists('wp_register_style')) {
	function wp_register_style($handle, $src = '', $deps = array(), $ver = false, $media = 'all') {
		unset($handle, $src, $deps, $ver, $media);
	}
}
if (!function_exists('wp_register_script')) {
	function wp_register_script($handle, $src = '', $deps = array(), $ver = false, $in_footer = false) {
		unset($handle, $src, $deps, $ver, $in_footer);
	}
}
if (!function_exists('wp_add_inline_script')) {
	function wp_add_inline_script($handle, $data, $position = 'after') {
		unset($handle, $data, $position);
	}
}
if (!function_exists('wp_enqueue_style')) {
	function wp_enqueue_style($handle, $src = '', $deps = array(), $ver = false, $media = 'all') {
		unset($handle, $src, $deps, $ver, $media);
	}
}
if (!function_exists('wp_enqueue_script')) {
	function wp_enqueue_script($handle, $src = '', $deps = array(), $ver = false, $in_footer = false) {
		unset($handle, $src, $deps, $ver, $in_footer);
	}
}
if (!function_exists('wp_localize_script')) {
	function wp_localize_script($handle, $object_name, $l10n) {
		unset($handle, $object_name, $l10n);
	}
}
if (!function_exists('wp_add_inline_style')) {
	function wp_add_inline_style($handle, $data) {
		unset($handle, $data);
	}
}
if (!function_exists('add_menu_page')) {
	function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback, $icon_url = '', $position = null) {
		unset($page_title, $menu_title, $capability, $menu_slug, $callback, $icon_url, $position);
	}
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') {
		unset($domain);
		return (string) $text;
	}
}
if (!function_exists('hash_equals')) {
	function hash_equals($known_string, $user_string) {
		return is_string($known_string) && is_string($user_string) && $known_string === $user_string;
	}
}
if (!function_exists('plugin_dir_path')) {
	function plugin_dir_path($file) {
		return trailingslashit(dirname((string) $file));
	}
}
if (!function_exists('plugin_dir_url')) {
	function plugin_dir_url($file) {
		$dir = str_replace('\\', '/', dirname((string) $file));
		return 'http://example.test/wp-content/plugins/' . basename($dir) . '/';
	}
}
if (!function_exists('register_activation_hook')) {
	function register_activation_hook($file, $callback) {
		unset($file);
		$GLOBALS['ccd_test']['activation_hooks'][] = $callback;
	}
}
if (!function_exists('register_deactivation_hook')) {
	function register_deactivation_hook($file, $callback) {
		unset($file);
		$GLOBALS['ccd_test']['deactivation_hooks'][] = $callback;
	}
}
if (!function_exists('wp_clear_scheduled_hook')) {
	function wp_clear_scheduled_hook($hook, $args = array()) {
		unset($hook, $args);
	}
}

