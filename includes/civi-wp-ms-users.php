<?php
/**
 * Users class.
 *
 * Handles WordPress User functionality.
 *
 * @package Civi_WP_Member_Sync
 * @since 0.1
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Users class.
 *
 * Class for encapsulating WordPress User functionality.
 *
 * @since 0.1
 *
 * @package Civi_WP_Member_Sync
 */
class Civi_WP_Member_Sync_Users {

	/**
	 * Plugin object.
	 *
	 * @since 0.1
	 * @access public
	 * @var Civi_WP_Member_Sync
	 */
	public $plugin;

	/**
	 * Role names array.
	 *
	 * @since 0.1
	 * @access public
	 * @var array
	 */
	public $role_names;

	/**
	 * Constructor.
	 *
	 * @since 0.1
	 *
	 * @param Civi_WP_Member_Sync $plugin The plugin object.
	 */
	public function __construct( $plugin ) {

		// Store reference to plugin.
		$this->plugin = $plugin;

		// Initialise early.
		add_action( 'civi_wp_member_sync_initialised', [ $this, 'initialise' ], 3 );

	}

	/**
	 * Initialises this object.
	 *
	 * @since 0.1
	 */
	public function initialise() {

	}

	// -----------------------------------------------------------------------------------

	/**
	 * Checks if a WordPress User has a particular Role.
	 *
	 * @since 0.2.8
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $role The WordPress Role key.
	 * @return bool $has_role True if this User has the supplied Role, false otherwise.
	 */
	public function wp_has_role( $user, $role ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return false;
		}

		// Check via WordPress function.
		$has_role = user_can( $user, $role );

		// --<
		return $has_role;

	}

	/**
	 * Gets the primary WordPress User Role.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object.
	 * @return string $role Primary WordPress Role for this User.
	 */
	public function wp_role_get( $user ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return false;
		}

		// Only build Role names array once, since this is called by the sync routine.
		if ( ! isset( $this->role_names ) ) {

			// Get Role names array.
			$this->role_names = $this->wp_role_names_get_all();

		}

		// Init filtered as empty.
		$filtered_roles = array_keys( $this->role_names );

		// Roles is still an array.
		foreach ( $user->roles as $role ) {

			// Return the first valid one.
			if ( $role && in_array( $role, $filtered_roles, true ) ) {
				return $role;
			}

		}

		// Fallback.
		return false;

	}

	/**
	 * Gets all current Roles for a WordPress User.
	 *
	 * The Roles returned exclude any that are assigned by bbPress.
	 *
	 * @since 0.2.8
	 *
	 * @param WP_User $user WP_User object.
	 * @return array $roles WordPress Roles for this User.
	 */
	public function wp_roles_get_all( $user ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return false;
		}

		// Init return.
		$user_roles = [];

		// Only build Role names array once.
		if ( ! isset( $this->role_names ) ) {

			// Get Role names array.
			$this->role_names = $this->wp_role_names_get_all();

		}

		// Init filtered array in same format as $user->roles.
		$filtered_roles = array_keys( $this->role_names );

		// Check all User Roles.
		foreach ( $user->roles as $role ) {

			// Add Role to return array if it's a "blog" Role.
			if ( $role && in_array( $role, $filtered_roles, true ) ) {
				$user_roles[] = $role;
			}

		}

		// --<
		return $user_roles;

	}

	/**
	 * Adds a Role to a WordPress User.
	 *
	 * @since 0.2.8
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $role The WordPress Role key.
	 */
	public function wp_role_add( $user, $role ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check param.
		if ( empty( $role ) ) {
			return;
		}

		// Add Role to User.
		$user->add_role( $role );

		/**
		 * Fires when a Role has been added to a User.
		 *
		 * @since 0.2.4
		 *
		 * @param WP_User $user The WordPress User object.
		 * @param string  $role The new Role added to the User.
		 */
		do_action( 'civi_wp_member_sync_add_role', $user, $role );

	}

	/**
	 * Removes a Role from a WordPress User.
	 *
	 * @since 0.2.8
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $role The WordPress Role key.
	 */
	public function wp_role_remove( $user, $role ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check param.
		if ( empty( $role ) ) {
			return;
		}

		// Remove Role from User.
		$user->remove_role( $role );

		/**
		 * Fires when a Role has been removed from a User.
		 *
		 * @since 0.2.4
		 *
		 * @param WP_User $user The WordPress User object.
		 * @param string  $role The Role removed from the User.
		 */
		do_action( 'civi_wp_member_sync_remove_role', $user, $role );

	}

	/**
	 * Replaces a WordPress User Role.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $old_role Old WordPress Role key.
	 * @param string  $new_role New WordPress Role key.
	 */
	public function wp_role_replace( $user, $old_role, $new_role ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check params.
		if ( empty( $old_role ) ) {
			return;
		}
		if ( empty( $new_role ) ) {
			return;
		}

		// Remove old Role then add new Role, so that we don't inadvertently
		// overwrite multiple Roles, for example when bbPress is active.

		// Remove User's existing Role.
		$user->remove_role( $old_role );

		// Add new Role.
		$user->add_role( $new_role );

		/**
		 * Fires when a User's Role has been changed.
		 *
		 * @since 0.2.4
		 *
		 * @param WP_User $user The WordPress User object.
		 * @param string  $new_role The new Role that the User has.
		 * @param string  $old_role The Role that the User had before.
		 */
		do_action( 'civi_wp_member_sync_set_role', $user, $new_role, $old_role );

	}

	// -----------------------------------------------------------------------------------

	/**
	 * Gets a WordPress Role name by Role key.
	 *
	 * @since 0.1
	 *
	 * @param string $key The machine-readable name of the WP_Role.
	 * @return string $role_name The human-readable name of the WP_Role.
	 */
	public function wp_role_name_get( $key ) {

		// Only build Role names array once, since this is called by the list page.
		if ( ! isset( $this->role_names ) ) {

			// Get Role names array.
			$this->role_names = $this->wp_role_names_get_all();

		}

		// Get value by key.
		$role_name = isset( $this->role_names[ $key ] ) ? $this->role_names[ $key ] : false;

		// --<
		return $role_name;

	}

	/**
	 * Gets all WordPress Role names.
	 *
	 * @since 0.1
	 *
	 * @return array $role_names An array of Role names, keyed by Role key.
	 */
	public function wp_role_names_get_all() {

		// Access Roles.
		$wp_roles = wp_roles();

		// Get names.
		$role_names = $wp_roles->get_names();

		// If we have bbPress active, use its Role data.
		if ( function_exists( 'bbp_get_blog_roles' ) ) {

			// Get bbPress-filtered Roles array.
			$bbp_roles = bbp_get_blog_roles();

			// Rebuild with bbPress Role data.
			if ( ! empty( $bbp_roles ) ) {
				$role_names = [];
				foreach ( $bbp_roles as $bbp_role => $bbp_role_data ) {
					$role_names[ $bbp_role ] = $bbp_role_data['name'];
				}
			}

		}

		// --<
		return $role_names;

	}

	// -----------------------------------------------------------------------------------

	/**
	 * Adds a Capability to a WordPress User.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $capability The name of the Capability.
	 */
	public function wp_cap_add( $user, $capability ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check params.
		if ( empty( $capability ) ) {
			return;
		}

		// Does this User have that Capability?
		if ( ! $user->has_cap( $capability ) ) {

			// No, add it.
			$user->add_cap( $capability );

			/**
			 * Fires when a Capability has been added to a User.
			 *
			 * @since 0.2.4
			 *
			 * @param WP_User $user The WordPress User object.
			 * @param string  $capability The name of the Capability.
			 */
			do_action( 'civi_wp_member_sync_add_cap', $user, $capability );

		}

	}

	/**
	 * Removes a Capability from a WordPress User.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $capability The name of the Capability.
	 */
	public function wp_cap_remove( $user, $capability ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check params.
		if ( empty( $capability ) ) {
			return;
		}

		// Does this User have that Capability?
		if ( $user->has_cap( $capability ) ) {

			// Yes, remove it.
			$user->remove_cap( $capability );

			/**
			 * Fires when a Capability has been removed from a User.
			 *
			 * @since 0.2.4
			 *
			 * @param WP_User $user The WordPress User object.
			 * @param string  $capability The name of the Capability.
			 */
			do_action( 'civi_wp_member_sync_remove_cap', $user, $capability );

		}

	}

	/**
	 * Clears all status Capabilities from a WordPress User, since we don't necessarily
	 * know which one the User had before the status change.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object.
	 * @param string  $capability The name of the Capability.
	 */
	public function wp_cap_remove_status( $user, $capability ) {

		// Kick out if we don't receive a valid User.
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		// Sanity check params.
		if ( empty( $capability ) ) {
			return;
		}

		// Get Membership Status rules.
		$status_rules = $this->plugin->members->status_rules_get_all();
		if ( ! is_array( $status_rules ) ) {
			return;
		}
		if ( 0 === count( $status_rules ) ) {
			return;
		}

		// Get keys.
		$status_rule_ids = array_keys( $status_rules );

		// Loop through them.
		foreach ( $status_rule_ids as $status_id ) {

			// Construct Membership Status Capability name.
			$capability_status = $capability . '_' . $status_id;

			// Use local remove method.
			$this->wp_cap_remove( $user, $capability_status );

		}

	}

	// -----------------------------------------------------------------------------------

	/**
	 * Gets the WordPress User for a given CiviCRM Contact ID.
	 *
	 * @since 0.1
	 *
	 * @param int $contact_id The numeric CiviCRM Contact ID.
	 * @return WP_User|bool $user The WordPress User object, or false if not found.
	 */
	public function wp_user_get_by_civi_id( $contact_id ) {

		// Kick out if no CiviCRM.
		if ( ! civi_wp()->initialize() ) {
			return false;
		}

		// Make sure CiviCRM file is included.
		// TODO: Is this necessary?
		require_once 'CRM/Core/BAO/UFMatch.php';

		// Search using CiviCRM's logic.
		$user_id = CRM_Core_BAO_UFMatch::getUFId( $contact_id );
		if ( empty( $user_id ) ) {
			return false;
		}

		// Get User object.
		$user = new WP_User( $user_id );

		// --<
		return $user;

	}

	/**
	 * Gets the CiviCRM Contact ID for a given WordPress User object.
	 *
	 * @since 0.1
	 *
	 * @param WP_User $user The WordPress User object of the logged-in User.
	 * @return int $civi_contact_id The numeric CiviCRM Contact ID.
	 */
	public function civi_contact_id_get( $user ) {

		// Kick out if no CiviCRM.
		if ( ! civi_wp()->initialize() ) {
			return false;
		}

		// Make sure CiviCRM file is included.
		// TODO: Is this needed?
		require_once 'CRM/Core/BAO/UFMatch.php';

		// Do initial search.
		$civi_contact_id = CRM_Core_BAO_UFMatch::getContactId( $user->ID );
		if ( ! $civi_contact_id ) {

			// Sync this User.
			CRM_Core_BAO_UFMatch::synchronizeUFMatch(
				$user, // User object.
				$user->ID, // ID.
				$user->user_email, // Unique identifier.
				'WordPress', // CMS.
				null, // Status.
				'Individual', // Contact Type.
				null // Is_login.
			);

			// Get the CiviCRM Contact ID.
			$civi_contact_id = CRM_Core_BAO_UFMatch::getContactId( $user->ID );

			// Sanity check.
			if ( ! $civi_contact_id ) {
				return false;
			}

		}

		// --<
		return $civi_contact_id;

	}

	/**
	 * Gets a CiviCRM Contact ID for a WordPress User ID.
	 *
	 * @since 0.5
	 *
	 * @param int $user_id The numeric ID of the WordPress User.
	 * @return int|bool $contact_id The numeric ID CiviCRM Contact, or false on failure.
	 */
	public function civi_contact_id_get_by_user_id( $user_id ) {

		// Kick out if no CiviCRM.
		if ( ! civi_wp()->initialize() ) {
			return false;
		}

		// Make sure CiviCRM file is included.
		require_once 'CRM/Core/BAO/UFMatch.php';

		// Search for the Contact.
		$contact_id = CRM_Core_BAO_UFMatch::getContactId( $user_id );
		if ( ! $contact_id ) {
			return false;
		}

		// --<
		return $contact_id;

	}

	/**
	 * Gets CiviCRM Contact data by Contact ID.
	 *
	 * @since 0.1
	 *
	 * @param int $contact_id The numeric ID of the CiviCRM Contact.
	 * @return array|bool $civi_contact The array of data for the CiviCRM Contact, or false if not found.
	 */
	public function civi_get_contact_by_contact_id( $contact_id ) {

		// Kick out if no CiviCRM.
		if ( ! civi_wp()->initialize() ) {
			return false;
		}

		// Bail if we don't get a valid Contact ID.
		if ( empty( $contact_id ) || ! is_numeric( $contact_id ) ) {
			return false;
		}

		// Build params.
		$params = [
			'version'    => 3,
			'contact_id' => $contact_id,
		];

		// Call CiviCRM API.
		$result = civicrm_api( 'Contact', 'get', $params );

		// Log and bail on failure.
		if ( ! empty( $result['is_error'] ) && 1 === (int) $result['is_error'] ) {
			$e     = new \Exception();
			$trace = $e->getTraceAsString();
			$log   = [
				'method'    => __METHOD__,
				'params'    => $params,
				'result'    => $result,
				'backtrace' => $trace,
			];
			$this->plugin->log_error( $log );
			return false;
		}

		// Bail if there is no Contact.
		if ( empty( $result['values'] ) ) {
			return false;
		}

		// Get Contact.
		$contact = array_shift( $result['values'] );

		/**
		 * Filters the retrieved Contact data.
		 *
		 * @since 0.4.3
		 *
		 * @param array $contact The retrieved Contact data.
		 */
		$contact = apply_filters( 'civi_wp_member_sync_contact_retrieved', $contact );

		// --<
		return $contact;

	}

	// -----------------------------------------------------------------------------------

	/**
	 * Creates a WordPress User for a given CiviCRM Contact ID.
	 *
	 * @since 0.2.8
	 *
	 * @param int $civi_contact_id The numeric CiviCRM Contact ID.
	 * @return WP_User|bool $user The WordPress User object, false on error.
	 */
	public function wp_user_create_from_contact_id( $civi_contact_id ) {

		/**
		 * Lets other plugins override whether a User should be created.
		 *
		 * @since 0.2
		 *
		 * @param bool True - Users should be created by default.
		 * @param int  $civi_contact_id The numeric ID of the CiviCRM Contact.
		 */
		if ( true === apply_filters( 'civi_wp_member_sync_auto_create_wp_user', true, $civi_contact_id ) ) {

			// Get CiviCRM Contact.
			$civi_contact = $this->civi_get_contact_by_contact_id( $civi_contact_id );

			// Bail if something goes wrong.
			if ( false === $civi_contact ) {
				return false;
			}

			// Get types setting.
			$types = (int) $this->plugin->admin->setting_get( 'types' );

			// If chosen, bail if this Contact is not an Individual.
			if ( $types && 'Individual' !== $civi_contact['contact_type'] ) {
				return;
			}

			// Create a WordPress User.
			$user = $this->wp_create_user( $civi_contact );
			if ( ! ( $user instanceof WP_User ) ) {
				return false;
			}

			// Return User.
			return $user;

		} else {

			// --<
			return false;

		}

	}

	/**
	 * Creates a WordPress User given a CiviCRM Contact.
	 *
	 * @since 0.1
	 *
	 * @param array $civi_contact The data for the CiviCRM Contact.
	 * @return WP_User|bool $user WordPress User object, or false on failure.
	 */
	public function wp_create_user( $civi_contact ) {

		// Bail if no email address.
		if ( ! isset( $civi_contact['email'] ) || empty( $civi_contact['email'] ) ) {
			return false;
		}

		// Assume it's not a new User.
		$new_user = false;

		// Determine the source field for the username per plugin settings.
		$username_field = $this->plugin->admin->setting_get_username_field();
		$name_source    = ( 'nick_name' === $username_field && ! empty( $civi_contact['nick_name'] ) )
			? $civi_contact['nick_name']
			: $civi_contact['display_name'];
		$user_name = sanitize_title( sanitize_user( $name_source ) );

		// WordPress wp_users.user_login is VARCHAR(60); truncate to avoid insert failure.
		if ( strlen( $user_name ) > 60 ) {
			$user_name = rtrim( substr( $user_name, 0, 60 ), '-' );
		}

		// Ensure username is unique.
		$user_name = $this->unique_username( $user_name, $civi_contact );

		/**
		 * Lets plugins override the username.
		 *
		 * @since 0.1
		 *
		 * @param string $user_name The previously-generated WordPress username.
		 * @param array  $civi_contact The CiviCRM Contact data.
		 */
		$user_name = apply_filters( 'civi_wp_member_sync_new_username', $user_name, $civi_contact );

		// Check if we have a User with that username.
		$user_id = username_exists( $user_name );

		// If not, check against email address.
		if ( ! $user_id && false === email_exists( $civi_contact['email'] ) ) {

			// Generate a random password.
			$length                         = 12;
			$include_standard_special_chars = false;
			$random_password                = wp_generate_password( $length, $include_standard_special_chars );

			// Remove filters.
			$this->remove_filters();

			/**
			 * Fires just before inserting a User.
			 *
			 * @since 0.1
			 *
			 * @param array $civi_contact The CiviCRM Contact data.
			 */
			do_action( 'civi_wp_member_sync_before_insert_user', $civi_contact );

			// Build args to create User.
			$args = [
				'user_login' => $user_name,
				'user_pass'  => $random_password,
				'user_email' => $civi_contact['email'],
				'first_name' => $civi_contact['first_name'],
				'last_name'  => $civi_contact['last_name'],
			];

			// Create the User.
			$user_id = wp_insert_user( $args );

			// Create a UF Match record if the User was successfully created.
			if ( ! is_wp_error( $user_id ) && isset( $civi_contact['contact_id'] ) ) {
				$this->ufmatch_create( $civi_contact['contact_id'], $user_id, $civi_contact['email'] );
			}

			/**
			 * Fires just after a User has been inserted.
			 *
			 * This action fires before the hooks are re-added which can be useful
			 * if callbacks perform actions that in some way update the WordPress
			 * User, for example sending emails via `wp_new_user_notification()`.
			 *
			 * @see wp_new_user_notification()
			 *
			 * @since 0.4.4
			 *
			 * @param array $civi_contact The CiviCRM Contact data.
			 * @param int   $user_id The numeric ID of the WordPress User.
			 */
			do_action( 'civi_wp_member_sync_post_insert_user', $civi_contact, $user_id );

			// Re-add filters.
			$this->add_filters();

			/**
			 * Fires after a User has been inserted and filters have been restored.
			 *
			 * @since 0.1
			 * @deprecated 0.7.2 Use the {@see 'civi_wp_member_sync_post_insert_user'} action instead.
			 *
			 * @param array $civi_contact The CiviCRM Contact data.
			 * @param int   $user_id The numeric ID of the WordPress User.
			 */
			do_action_deprecated( 'civi_wp_member_sync_after_insert_user', [ $civi_contact, $user_id ], '0.4.4', 'civi_wp_member_sync_post_insert_user' );

			// It is a new User.
			$new_user = true;

		}

		// Sanity check.
		if ( is_numeric( $user_id ) && $user_id ) {

			// Get the WordPress User object.
			$user = get_user_by( 'id', $user_id );

			// Add "New User" flag to User object.
			$user->user_is_new = $new_user;

			// Return WordPress User.
			return $user;

		}

		// Fallback.
		return false;

	}

	/**
	 * Generates a unique username for a WordPress User.
	 *
	 * @since 0.3.7
	 *
	 * @param string $username The previously-generated WordPress username.
	 * @param array  $civi_contact The CiviCRM Contact data.
	 * @return string $new_username The modified WordPress username.
	 */
	public function unique_username( $username, $civi_contact ) {

		// Bail if this is already unique.
		if ( ! username_exists( $username ) ) {
			return $username;
		}

		// Init flags.
		$count       = 1;
		$user_exists = 1;

		// Determine the source field for the username per plugin settings.
		$username_field  = $this->plugin->admin->setting_get_username_field();
		$name_source_uniq = ( 'nick_name' === $username_field && ! empty( $civi_contact['nick_name'] ) )
			? $civi_contact['nick_name']
			: $civi_contact['display_name'];

		do {

			// Construct new username with numeric suffix.
			$new_username = sanitize_title( sanitize_user( $name_source_uniq . ' ' . $count ) );

			// How did we do?
			$user_exists = username_exists( $new_username );

			// Try the next integer.
			$count++;

		} while ( $user_exists > 0 );

		// --<
		return $new_username;

	}

	/**
	 * Creates a link between a WordPress User and a CiviCRM Contact.
	 *
	 * This method optionally allows a Domain ID to be specified.
	 *
	 * @since 0.4.7
	 *
	 * @param int    $contact_id The numeric ID of the CiviCRM Contact.
	 * @param int    $user_id The numeric ID of the WordPress User.
	 * @param string $username The WordPress username.
	 * @param int    $domain_id The CiviCRM Domain ID (defaults to current Domain ID).
	 * @return array|bool The UFMatch data on success, or false on failure.
	 */
	public function ufmatch_create( $contact_id, $user_id, $username, $domain_id = '' ) {

		// Kick out if no CiviCRM.
		if ( ! civi_wp()->initialize() ) {
			return false;
		}

		// Sanity checks.
		if ( ! is_numeric( $contact_id ) || ! is_numeric( $user_id ) ) {
			return false;
		}

		// Construct params.
		$params = [
			'version'    => 3,
			'uf_id'      => $user_id,
			'uf_name'    => $username,
			'contact_id' => $contact_id,
		];

		// Maybe add Domain ID.
		if ( ! empty( $domain_id ) ) {
			$params['domain_id'] = $domain_id;
		} else {
			$params['domain_id'] = CRM_Core_Config::domainID();
		}

		// Create record via API.
		$result = civicrm_api( 'UFMatch', 'create', $params );

		// Log and bail on failure.
		if ( ! empty( $result['is_error'] ) && 1 === (int) $result['is_error'] ) {
			$e     = new \Exception();
			$trace = $e->getTraceAsString();
			$log   = [
				'method'    => __METHOD__,
				'params'    => $params,
				'result'    => $result,
				'backtrace' => $trace,
			];
			$this->plugin->log_error( $log );
			return false;
		}

		// --<
		return $result;

	}

	/**
	 * Removes filters (that we know of) that will interfere with creating a WordPress User.
	 *
	 * @since 0.1
	 */
	private function remove_filters() {

		// Get CiviCRM instance.
		$civicrm = civi_wp();

		// Do we have the old-style plugin structure?
		if ( method_exists( $civicrm, 'update_user' ) ) {

			// Remove previous CiviCRM plugin filters.
			remove_action( 'user_register', [ $civicrm, 'update_user' ] );
			remove_action( 'profile_update', [ $civicrm, 'update_user' ] );

		} else {

			// Remove current CiviCRM plugin filters.
			remove_action( 'user_register', [ $civicrm->users, 'update_user' ] );
			remove_action( 'profile_update', [ $civicrm->users, 'update_user' ] );

		}

		// Remove CiviCRM WordPress Profile Sync filters.
		global $civicrm_wp_profile_sync;
		if ( is_object( $civicrm_wp_profile_sync ) ) {
			$civicrm_wp_profile_sync->hooks_wp_remove();
			$civicrm_wp_profile_sync->hooks_bp_remove();
		}

		/**
		 * Fires when User actions have been removed.
		 *
		 * @since 0.1
		 */
		do_action( 'civi_wp_member_sync_remove_filters' );

	}

	/**
	 * Adds filters (that we know of) after creating a WordPress User.
	 *
	 * @since 0.1
	 */
	private function add_filters() {

		// Get CiviCRM instance.
		$civicrm = civi_wp();

		// Do we have the old-style plugin structure?
		if ( method_exists( $civicrm, 'update_user' ) ) {

			// Re-add previous CiviCRM plugin filters.
			add_action( 'user_register', [ $civicrm, 'update_user' ] );
			add_action( 'profile_update', [ $civicrm, 'update_user' ] );

		} else {

			// Re-add current CiviCRM plugin filters.
			add_action( 'user_register', [ $civicrm->users, 'update_user' ] );
			add_action( 'profile_update', [ $civicrm->users, 'update_user' ] );

		}

		// Re-add CiviCRM WordPress Profile Sync filters.
		global $civicrm_wp_profile_sync;
		if ( is_object( $civicrm_wp_profile_sync ) ) {
			$civicrm_wp_profile_sync->hooks_wp_add();
			$civicrm_wp_profile_sync->hooks_bp_add();
		}

		/**
		 * Fires when User actions have been added.
		 *
		 * @since 0.1
		 */
		do_action( 'civi_wp_member_sync_add_filters' );

	}

}
