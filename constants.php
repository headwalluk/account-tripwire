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
const OPTION_DEFAULT_ALARMS           = 'acttrip_default_alarms';
const OPTION_LAST_ALERT_AT            = 'acttrip_last_alert_at';
const OPTION_ABILITIES_ENABLED        = 'acttrip_abilities_enabled';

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
 * Where a suspension stands, from Suspension::get_status().
 *
 * @since 0.7.0
 */
const SUSPENSION_STATUS_ACTIVE   = 'active';
const SUSPENSION_STATUS_LOG_ONLY = 'log_only';
const SUSPENSION_STATUS_MISTAKE  = 'ended_as_mistake';
const SUSPENSION_STATUS_ENDED    = 'ended_early';
const SUSPENSION_STATUS_EXPIRED  = 'expired';
const SUSPENSION_STATUSES        = array( SUSPENSION_STATUS_ACTIVE, SUSPENSION_STATUS_LOG_ONLY, SUSPENSION_STATUS_MISTAKE, SUSPENSION_STATUS_ENDED, SUSPENSION_STATUS_EXPIRED );

/**
 * Abilities API: category, ability names, filters and bounds.
 *
 * @since 0.7.0
 */
const ABILITY_CATEGORY          = 'account-tripwire';
const ABILITY_GET_STATUS        = 'account-tripwire/get-status';
const ABILITY_LIST_SUSPENSIONS  = 'account-tripwire/list-suspensions';
const ABILITY_LIST_OFFENDERS    = 'account-tripwire/list-offenders';
const ABILITY_GET_USER_ACTIVITY = 'account-tripwire/get-user-activity';
const ABILITY_STATUS_CURRENT    = 'current';
const ABILITY_STATUS_LOG_ONLY   = 'log_only';
const ABILITY_STATUS_ALL        = 'all';
const ABILITY_STATUS_FILTERS    = array( ABILITY_STATUS_CURRENT, ABILITY_STATUS_LOG_ONLY, ABILITY_STATUS_ALL );
const ABILITY_DAYS_DEFAULT      = 30;
const ABILITY_DAYS_MAX          = 3650;
const ABILITY_LIMIT_DEFAULT     = 20;
const ABILITY_LIMIT_MAX         = 100;
const ABILITY_ADDRESSES_MAX     = 20;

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
 * Start of the ID of an alarm added on the settings page.
 *
 * @since 0.5.0
 */
const ALARM_ID_PREFIX = 'custom_';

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
 * Settings page: its tabs, and the query arguments and values that choose what a tab shows.
 *
 * @since 0.5.0
 */
const TAB_SETTINGS       = 'settings';
const TAB_ALARMS         = 'alarms';
const TAB_SUSPENSIONS    = 'suspensions';
const QUERY_ARG_TAB      = 'tab';
const QUERY_ARG_VIEW     = 'view';
const QUERY_ARG_ALARM    = 'alarm';
const QUERY_ARG_PAGE     = 'paged';
const VIEW_EDIT          = 'edit';
const VIEW_DELETE        = 'delete';
const VIEW_UNSUSPEND_ALL = 'unsuspend-all';
const VIEW_RESET         = 'reset';

/**
 * Admin actions sent to admin-post.php. Each is also the name of its own nonce.
 *
 * @since 0.5.0
 */
const ACTION_SAVE_ALARM    = 'acttrip_save_alarm';
const ACTION_DELETE_ALARM  = 'acttrip_delete_alarm';
const ACTION_RESET_ALARMS  = 'acttrip_reset_alarms';
const ACTION_UNSUSPEND_ALL = 'acttrip_unsuspend_all';
const ACTION_CHANGE_USER   = 'acttrip_change_user';

/**
 * Users screen and user edit screen.
 *
 * @since 0.5.0
 */
const QUERY_ARG_SUSPENDED   = 'acttrip_suspended';
const USERS_COLUMN          = 'acttrip_suspended_until';
const BULK_ACTION_SUSPEND   = 'acttrip_suspend';
const BULK_ACTION_UNSUSPEND = 'acttrip_unsuspend';
const PROFILE_FORM_ID       = 'acttrip-user-form';
const FIELD_CHANGE          = 'acttrip_change';
const FIELD_HOURS           = 'acttrip_hours';
const FIELD_REASON          = 'acttrip_reason';
const FIELD_IS_MISTAKE      = 'acttrip_is_mistake';
const HISTORY_PROFILE_ROWS  = 10;
const HISTORY_TAB_ROWS      = 50;

/**
 * Results shown after a redirect, and the query arguments that carry them.
 *
 * @since 0.5.0
 */
const QUERY_ARG_NOTICE     = 'acttrip_notice';
const QUERY_ARG_COUNT      = 'acttrip_count';
const NOTICE_SUSPENDED     = 'suspended';
const NOTICE_UNSUSPENDED   = 'unsuspended';
const NOTICE_NOT_CHANGED   = 'not_changed';
const NOTICE_FAILED        = 'failed';
const NOTICE_INVALID_HOURS = 'invalid_hours';
const NOTICE_ALARM_SAVED   = 'alarm_saved';
const NOTICE_ALARM_DELETED = 'alarm_deleted';
const NOTICE_ALARM_INVALID = 'alarm_invalid';
const NOTICE_ALARMS_RESET  = 'alarms_reset';
const NOTICE_RESET_FAILED  = 'reset_failed';
const NOTICES_ERROR        = array( NOTICE_NOT_CHANGED, NOTICE_FAILED, NOTICE_INVALID_HOURS, NOTICE_ALARM_INVALID, NOTICE_RESET_FAILED );

/**
 * Shortest time between two alert emails, in seconds.
 *
 * @since 0.5.1
 */
const ALERT_INTERVAL = HOUR_IN_SECONDS;

/**
 * Number of events in each page of a personal data export.
 *
 * @since 0.5.0
 */
const EXPORT_PAGE_SIZE = 500;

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
 * Defaults. Blank alert addresses mean no alerts; page 0 means the built-in message.
 *
 * @since 0.1.0
 */
const DEFAULT_MODE                     = MODE_SUSPEND;
const DEFAULT_SUSPENSION_PAGE_ID       = 0;
const DEFAULT_ALERT_ADDRESSES          = '';
const DEFAULT_EVENT_RETENTION_DAYS     = 30;
const DEFAULT_DELETE_DATA_ON_UNINSTALL = false;
const DEFAULT_ABILITIES_ENABLED        = false;
const DEFAULT_SUSPENSION_HOURS         = 24;
