<?php
/**
 * Plugin Description Template
 *
 * Printed by Github_Updater in the "View details" panel, which allows only basic HTML.
 *
 * @package Account_Tripwire
 * @since 0.5.3
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$acttrip_docs_url = 'https://github.com/' . UPDATER_GITHUB_REPO . '/tree/main/docs';

printf(
	'<p>%s</p>',
	sprintf(
		/* translators: %s is the plugin name, Account Tripwire */
		esc_html__( '%s suspends a user account for a set time when it behaves like a script, for example by submitting several quizzes within a few seconds. It is for sites whose members can overload them by automating what they do.', 'account-tripwire' ),
		esc_html( PLUGIN_NAME )
	)
);

printf( '<h4>%s</h4>', esc_html__( 'What it does', 'account-tripwire' ) );

$acttrip_features = array(
	__( 'Watches LearnDash quizzes and WordPress comments. Developers can add other activity.', 'account-tripwire' ),
	__( 'Lets you choose how many, how quickly and how long a suspension lasts, with as many alarms as you need.', 'account-tripwire' ),
	__( 'Shows suspended users a page that says when their suspension ends. Everything else is refused, including the REST API.', 'account-tripwire' ),
	__( 'Ends each suspension by itself. You can also suspend and unsuspend people from the Users screen.', 'account-tripwire' ),
	__( 'Can record who would have been suspended, without suspending anyone.', 'account-tripwire' ),
	__( 'Answers an AI agent\'s questions about suspensions, read-only. You can switch this off.', 'account-tripwire' ),
	__( 'Includes WP-CLI commands, one of which tries your alarms on past LearnDash activity.', 'account-tripwire' ),
);

echo '<ul>';
foreach ( $acttrip_features as $acttrip_feature ) {
	printf( '<li>%s</li>', esc_html( $acttrip_feature ) );
}
echo '</ul>';

printf( '<h4>%s</h4>', esc_html__( 'Before you start', 'account-tripwire' ) );

printf(
	'<p>%s</p>',
	esc_html__( 'The plugin starts suspending people as soon as it is activated. Check that the default alarms suit your members, or choose Log only in the settings to watch first. Administrators are never suspended automatically.', 'account-tripwire' )
);

printf( '<p><a href="%s">%s</a></p>', esc_url( $acttrip_docs_url ), esc_html__( 'Read the documentation', 'account-tripwire' ) );
