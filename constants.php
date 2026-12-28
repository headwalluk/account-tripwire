<?php
/**
 * Plugin Constants
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Product name, shown untranslated in admin text.
 *
 * @since 0.1.0
 */
const PLUGIN_NAME = 'Account Tripwire';

/**
 * Options.
 *
 * @since 0.1.0
 */
const OPTION_MODE                     = 'acttrip_mode';
const OPTION_SUSPENSION_PAGE_ID       = 'acttrip_suspension_page_id';
const OPTION_ALERT_ADDRESSES          = 'acttrip_alert_addresses';
const OPTION_EVENT_RETENTION_DAYS     = 'acttrip_event_retention_days';
const OPTION_DELETE_DATA_ON_UNINSTALL = 'acttrip_delete_data_on_uninstall';
const OPTION_VERSION                  = 'acttrip_version';

/**
 * Prefixes shared by every option and user meta key the plugin stores.
 *
 * The uninstaller deletes by prefix, so a new key is covered as long as it uses one.
 *
 * @since 0.1.0
 */
const OPTION_PREFIX = 'acttrip_';
const META_PREFIX   = '_acttrip_';

/**
 * Settings page: the register_setting() group and the admin page slug.
 *
 * @since 0.1.0
 */
const SETTINGS_GROUP     = 'acttrip_settings';
const SETTINGS_PAGE_SLUG = 'account-tripwire';

/**
 * Plugin-wide modes.
 *
 * @since 0.1.0
 */
const MODE_SUSPEND  = 'suspend';
const MODE_LOG_ONLY = 'log_only';
const MODE_OFF      = 'off';
const MODES         = array( MODE_SUSPEND, MODE_LOG_ONLY, MODE_OFF );

/**
 * Settings bounds; a value outside the range falls back to the matching DEFAULT_*.
 *
 * @since 0.1.0
 */
const EVENT_RETENTION_DAYS_MIN = 1;
const EVENT_RETENTION_DAYS_MAX = 365;

/**
 * GitHub updater.
 *
 * @since 0.1.0
 */
const UPDATER_GITHUB_REPO = 'headwalluk/account-tripwire';

/**
 * Defaults. Blank alert addresses mean the site's admin address; page 0 means the built-in message.
 *
 * @since 0.1.0
 */
const DEFAULT_MODE                     = MODE_SUSPEND;
const DEFAULT_SUSPENSION_PAGE_ID       = 0;
const DEFAULT_ALERT_ADDRESSES          = '';
const DEFAULT_EVENT_RETENTION_DAYS     = 30;
const DEFAULT_DELETE_DATA_ON_UNINSTALL = false;
