<?php
/**
 * wp-config.example.php  -- PLACEHOLDERS ONLY. The real wp-config.php lives on the server and is never committed.
 * Copy to wp-config.php on a local test site and fill in your own LOCAL values.
 */
define( 'DB_NAME',     'CHANGE_ME_local_db' );
define( 'DB_USER',     'CHANGE_ME_local_user' );
define( 'DB_PASSWORD', 'CHANGE_ME_local_password' );
define( 'DB_HOST',     'localhost' );
define( 'DB_CHARSET',  'utf8mb4' );
define( 'DB_COLLATE',  '' );

/* Generate fresh keys/salts at https://api.wordpress.org/secret-key/1.1/salt/ -- never reuse the live ones. */
define( 'AUTH_KEY',         'CHANGE_ME' );
define( 'SECURE_AUTH_KEY',  'CHANGE_ME' );
define( 'LOGGED_IN_KEY',    'CHANGE_ME' );
define( 'NONCE_KEY',        'CHANGE_ME' );
define( 'AUTH_SALT',        'CHANGE_ME' );
define( 'SECURE_AUTH_SALT', 'CHANGE_ME' );
define( 'LOGGED_IN_SALT',   'CHANGE_ME' );
define( 'NONCE_SALT',       'CHANGE_ME' );

$table_prefix = 'wp_';   /* live site uses its own prefix; code always uses $wpdb->prefix */

/* Same non-secret settings the live site uses */
define( 'WP_DEBUG', false );
define( 'WP_REDIS_HOST', '127.0.0.1' );          /* optional locally */
define( 'WP_REDIS_GRACEFUL', true );
define( 'WP_REDIS_SELECTIVE_FLUSH', true );
define( 'WP_REDIS_PREFIX', 'australiaweb.net_CHANGE_ME_' );
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_MEMORY_LIMIT', '512M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );
define( 'FS_METHOD', 'direct' );
define( 'WP_CACHE', true );
define( 'DISABLE_WP_CRON', true );               /* real cron runs from server cron */

if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
