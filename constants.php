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
const OPTION_ALARMS                   = 'acttrip_alarms';
const OPTION_EVENT_RETENTION_DAYS     = 'acttrip_event_retention_days';
const OPTION_DELETE_DATA_ON_UNINSTALL = 'acttrip_delete_data_on_uninstall';
const OPTION_VERSION                  = 'acttrip_version';
const OPTION_SEEDED_INTEGRATIONS      = 'acttrip_seeded_integrations';

/**
 * Prefix shared by every option the plugin stores.
 *
 * The uninstaller deletes by prefix, so a new option is covered as long as it uses it.
 *
 * @since 0.1.0
 */
const OPTION_PREFIX = 'acttrip_';

/**
 * Database tables, without the site's table prefix. The uninstaller drops every one listed in TABLES.
 *
 * @since 0.2.0
 */
const TABLE_SUSPENSIONS = 'acttrip_suspensions';
const TABLE_EVENTS      = 'acttrip_events';
const TABLES            = array( TABLE_SUSPENSIONS, TABLE_EVENTS );

/**
 * Suspensions: results of Suspensions::suspend(), limits, and the error code sent to scripts.
 *
 * @since 0.2.0
 */
const SUSPEND_RESULT_CREATED       = 'created';
const SUSPEND_RESULT_EXTENDED      = 'extended';
const SUSPEND_RESULT_UNCHANGED     = 'unchanged';
const SUSPEND_RESULT_FAILED        = 'failed';
const SUSPENSION_REASON_MAX_LENGTH = 255;
const SUSPENSION_HOURS_MIN         = 1;
const SUSPENSION_HOURS_MAX         = 8760; // A year.
const ERROR_CODE_SUSPENDED         = 'acttrip_suspended';

/**
 * Event types reported by the plugin itself, and what any event type must look like.
 *
 * @since 0.3.0
 */
const EVENT_ACCOUNT_SUSPENDED = 'account_suspended';
const EVENT_COMMENT_ATTEMPTED = 'comment_attempted';
const EVENT_QUIZ_SUBMITTED    = 'quiz_submitted';
const EVENT_TYPE_PATTERN      = '/^[a-z0-9_]{1,64}$/D';

/**
 * Entry in OPTION_SEEDED_INTEGRATIONS for the default alarms that belong to no integration.
 *
 * @since 0.3.0
 */
const SEED_ID_CORE = 'core';

/**
 * Alarm bounds. An alarm outside them is ignored. Times are in seconds.
 *
 * @since 0.3.0
 */
const ALARM_COUNT_MIN      = 1;
const ALARM_COUNT_MAX      = 100000;
const ALARM_WINDOW_MIN     = 1;
const ALARM_WINDOW_MAX     = YEAR_IN_SECONDS;
const ALARM_SUSPENSION_MIN = MINUTE_IN_SECONDS;
const ALARM_SUSPENSION_MAX = YEAR_IN_SECONDS;

/**
 * Longest period that "wp acttrip scan" reads.
 *
 * @since 0.4.0
 */
const SCAN_DAYS_MAX = 3650;

/**
 * Daily clean-up of old events.
 *
 * @since 0.3.0
 */
const CRON_CLEAN_UP        = 'acttrip_clean_up';
const CLEAN_UP_BATCH_SIZE  = 5000;
const CLEAN_UP_BATCHES_MAX = 200;

/**
 * Shortcodes for the suspension page.
 *
 * @since 0.2.0
 */
const SHORTCODE_SUSPENDED_UNTIL = 'acttrip_suspended_until';
const SHORTCODE_LOGOUT_LINK     = 'acttrip_logout_link';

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
const DEFAULT_SUSPENSION_HOURS         = 24;
