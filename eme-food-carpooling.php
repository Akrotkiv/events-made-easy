<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define table names
define( 'EME_FOOD_MENU_TBNAME', 'eme_food_menu' );
define( 'EME_CARPOOLING_TBNAME', 'eme_carpooling' );

/**
 * Create food menu table
 */
function eme_create_food_menu_table( $charset, $collate, $db_version, $db_prefix ) {
	global $wpdb;
	$table_name = $db_prefix . EME_FOOD_MENU_TBNAME;

	if ( ! eme_table_exists( $table_name ) ) {
		$sql = 'CREATE TABLE ' . $table_name . " (
			menu_id mediumint(9) NOT NULL AUTO_INCREMENT,
			event_id mediumint(9) NOT NULL,
			dish_name tinytext NOT NULL,
			dish_description text,
			dish_price decimal(10,2) DEFAULT 0.00,
			dish_category varchar(50),
			available_quantity mediumint(9) DEFAULT 0,
			dietary_info text,
			display_order mediumint(9) DEFAULT 0,
			is_active bool DEFAULT 1,
			creation_date datetime,
			modif_date datetime,
			UNIQUE KEY (menu_id),
			KEY (event_id)
		) $charset $collate;";
		maybe_create_table( $table_name, $sql );
	}
}

/**
 * Create carpooling table
 */
function eme_create_carpooling_table( $charset, $collate, $db_version, $db_prefix ) {
	global $wpdb;
	$table_name = $db_prefix . EME_CARPOOLING_TBNAME;

	if ( ! eme_table_exists( $table_name ) ) {
		$sql = 'CREATE TABLE ' . $table_name . " (
			carpooling_id mediumint(9) NOT NULL AUTO_INCREMENT,
			event_id mediumint(9) NOT NULL,
			booking_id mediumint(9) NOT NULL,
			person_id mediumint(9) NOT NULL,
			role varchar(20) NOT NULL,
			available_seats mediumint(9) DEFAULT 0,
			departure_location text,
			departure_time datetime,
			notes text,
			matched_with mediumint(9) DEFAULT 0,
			creation_date datetime,
			modif_date datetime,
			UNIQUE KEY (carpooling_id),
			KEY (event_id),
			KEY (booking_id)
		) $charset $collate;";
		maybe_create_table( $table_name, $sql );
	}
}

/**
 * Get food menu for an event
 */
function eme_get_food_menu( $event_id ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FOOD_MENU_TBNAME;

	$sql = $wpdb->prepare(
		"SELECT * FROM $table_name WHERE event_id = %d AND is_active = 1 ORDER BY display_order ASC, dish_name ASC",
		$event_id
	);

	return $wpdb->get_results( $sql, ARRAY_A );
}

/**
 * Add dish to event menu
 */
function eme_add_dish_to_menu( $event_id, $dish_data ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FOOD_MENU_TBNAME;

	$dish = [
		'event_id' => $event_id,
		'dish_name' => sanitize_text_field( $dish_data['dish_name'] ),
		'dish_description' => sanitize_textarea_field( $dish_data['dish_description'] ?? '' ),
		'dish_price' => floatval( $dish_data['dish_price'] ?? 0 ),
		'dish_category' => sanitize_text_field( $dish_data['dish_category'] ?? '' ),
		'available_quantity' => intval( $dish_data['available_quantity'] ?? 0 ),
		'dietary_info' => sanitize_text_field( $dish_data['dietary_info'] ?? '' ),
		'display_order' => intval( $dish_data['display_order'] ?? 0 ),
		'is_active' => 1,
		'creation_date' => current_time( 'mysql' ),
		'modif_date' => current_time( 'mysql' ),
	];

	$result = $wpdb->insert( $table_name, $dish );

	if ( $result ) {
		return $wpdb->insert_id;
	}

	return false;
}

/**
 * Update dish in menu
 */
function eme_update_dish_in_menu( $menu_id, $dish_data ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FOOD_MENU_TBNAME;

	$dish = [
		'dish_name' => sanitize_text_field( $dish_data['dish_name'] ),
		'dish_description' => sanitize_textarea_field( $dish_data['dish_description'] ?? '' ),
		'dish_price' => floatval( $dish_data['dish_price'] ?? 0 ),
		'dish_category' => sanitize_text_field( $dish_data['dish_category'] ?? '' ),
		'available_quantity' => intval( $dish_data['available_quantity'] ?? 0 ),
		'dietary_info' => sanitize_text_field( $dish_data['dietary_info'] ?? '' ),
		'display_order' => intval( $dish_data['display_order'] ?? 0 ),
		'modif_date' => current_time( 'mysql' ),
	];

	return $wpdb->update( $table_name, $dish, [ 'menu_id' => $menu_id ] );
}

/**
 * Delete dish from menu
 */
function eme_delete_dish_from_menu( $menu_id ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FOOD_MENU_TBNAME;

	return $wpdb->update(
		$table_name,
		[ 'is_active' => 0, 'modif_date' => current_time( 'mysql' ) ],
		[ 'menu_id' => $menu_id ]
	);
}

/**
 * Get booking food selection
 */
function eme_get_booking_food_selection( $booking_id ) {
	global $wpdb;
	$formfields_table = eme_get_db_prefix() . EME_FORMFIELDS_TBNAME;
	$answers_table = eme_get_db_prefix() . EME_ANSWERS_TBNAME;

	$sql = $wpdb->prepare(
		"SELECT ff.field_name, a.answer, ff.field_id
		FROM $answers_table a
		INNER JOIN $formfields_table ff ON a.field_id = ff.field_id
		WHERE a.related_id = %d
		AND a.type = 'booking'
		AND ff.field_purpose = 'rsvp'
		AND (ff.field_name LIKE %s OR ff.field_tags LIKE %s)",
		$booking_id,
		'%food%',
		'%food%'
	);

	return $wpdb->get_results( $sql, ARRAY_A );
}

/**
 * Add carpooling entry
 */
function eme_add_carpooling_entry( $event_id, $booking_id, $person_id, $carpooling_data ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;

	$entry = [
		'event_id' => $event_id,
		'booking_id' => $booking_id,
		'person_id' => $person_id,
		'role' => sanitize_text_field( $carpooling_data['role'] ),
		'available_seats' => intval( $carpooling_data['available_seats'] ?? 0 ),
		'departure_location' => sanitize_text_field( $carpooling_data['departure_location'] ?? '' ),
		'departure_time' => $carpooling_data['departure_time'] ?? null,
		'notes' => sanitize_textarea_field( $carpooling_data['notes'] ?? '' ),
		'matched_with' => intval( $carpooling_data['matched_with'] ?? 0 ),
		'creation_date' => current_time( 'mysql' ),
		'modif_date' => current_time( 'mysql' ),
	];

	$result = $wpdb->insert( $table_name, $entry );

	if ( $result ) {
		return $wpdb->insert_id;
	}

	return false;
}

/**
 * Get carpooling entries for an event
 */
function eme_get_event_carpooling( $event_id ) {
	global $wpdb;
	$carpooling_table = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;
	$people_table = eme_get_db_prefix() . EME_PEOPLE_TBNAME;

	$sql = $wpdb->prepare(
		"SELECT c.*, p.firstname, p.lastname, p.email, p.phone
		FROM $carpooling_table c
		INNER JOIN $people_table p ON c.person_id = p.person_id
		WHERE c.event_id = %d
		ORDER BY c.role DESC, c.creation_date ASC",
		$event_id
	);

	return $wpdb->get_results( $sql, ARRAY_A );
}

/**
 * Get carpooling drivers for an event
 */
function eme_get_carpooling_drivers( $event_id ) {
	global $wpdb;
	$carpooling_table = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;
	$people_table = eme_get_db_prefix() . EME_PEOPLE_TBNAME;

	$sql = $wpdb->prepare(
		"SELECT c.*, p.firstname, p.lastname, p.email, p.phone
		FROM $carpooling_table c
		INNER JOIN $people_table p ON c.person_id = p.person_id
		WHERE c.event_id = %d AND c.role = 'driver'
		ORDER BY c.creation_date ASC",
		$event_id
	);

	return $wpdb->get_results( $sql, ARRAY_A );
}

/**
 * Get carpooling passengers for an event
 */
function eme_get_carpooling_passengers( $event_id ) {
	global $wpdb;
	$carpooling_table = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;
	$people_table = eme_get_db_prefix() . EME_PEOPLE_TBNAME;

	$sql = $wpdb->prepare(
		"SELECT c.*, p.firstname, p.lastname, p.email, p.phone
		FROM $carpooling_table c
		INNER JOIN $people_table p ON c.person_id = p.person_id
		WHERE c.event_id = %d AND c.role = 'passenger'
		ORDER BY c.creation_date ASC",
		$event_id
	);

	return $wpdb->get_results( $sql, ARRAY_A );
}

/**
 * Update carpooling entry
 */
function eme_update_carpooling_entry( $carpooling_id, $carpooling_data ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;

	$entry = [
		'modif_date' => current_time( 'mysql' ),
	];

	if ( isset( $carpooling_data['role'] ) ) {
		$entry['role'] = sanitize_text_field( $carpooling_data['role'] );
	}
	if ( isset( $carpooling_data['available_seats'] ) ) {
		$entry['available_seats'] = intval( $carpooling_data['available_seats'] );
	}
	if ( isset( $carpooling_data['departure_location'] ) ) {
		$entry['departure_location'] = sanitize_text_field( $carpooling_data['departure_location'] );
	}
	if ( isset( $carpooling_data['departure_time'] ) ) {
		$entry['departure_time'] = $carpooling_data['departure_time'];
	}
	if ( isset( $carpooling_data['notes'] ) ) {
		$entry['notes'] = sanitize_textarea_field( $carpooling_data['notes'] );
	}
	if ( isset( $carpooling_data['matched_with'] ) ) {
		$entry['matched_with'] = intval( $carpooling_data['matched_with'] );
	}

	return $wpdb->update( $table_name, $entry, [ 'carpooling_id' => $carpooling_id ] );
}

/**
 * Delete carpooling entry
 */
function eme_delete_carpooling_entry( $carpooling_id ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_CARPOOLING_TBNAME;

	return $wpdb->delete( $table_name, [ 'carpooling_id' => $carpooling_id ] );
}

/**
 * Get food menu options for dropdown field
 */
function eme_get_food_menu_options( $event_id ) {
	$event = eme_get_event( $event_id );
	$currency = isset( $event['currency'] ) ? $event['currency'] : '';
	$menu_items = eme_get_food_menu( $event_id );
	$options = [];

	foreach ( $menu_items as $item ) {
		$label = esc_html( $item['dish_name'] );

		if ( ! empty( $item['dish_price'] ) && $item['dish_price'] > 0 ) {
			if ( ! empty( $currency ) ) {
				$label .= ' (+' . eme_localized_price( $item['dish_price'], $currency ) . ')';
			} else {
				$label .= ' (+' . number_format( $item['dish_price'], 2 ) . ')';
			}
		}

		if ( ! empty( $item['dietary_info'] ) ) {
			$label .= ' [' . esc_html( $item['dietary_info'] ) . ']';
		}

		$options[] = [
			'value' => $item['menu_id'],
			'label' => $label,
			'price' => $item['dish_price'],
		];
	}

	return $options;
}

/**
 * Create or get food selection custom field for event
 */
function eme_get_or_create_food_field( $event_id ) {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FORMFIELDS_TBNAME;

	// Check if food field already exists
	$sql = $wpdb->prepare(
		"SELECT field_id FROM $table_name WHERE field_name = %s AND field_purpose = 'rsvp'",
		'Food Selection'
	);

	$field_id = $wpdb->get_var( $sql );

	if ( $field_id ) {
		return $field_id;
	}

	// Create new food field
	$menu_items = eme_get_food_menu( $event_id );
	$field_values = [];

	foreach ( $menu_items as $item ) {
		$field_values[] = $item['dish_name'];
	}

	$field = [
		'field_type' => 'dropdown',
		'field_name' => 'Food Selection',
		'field_values' => implode( "\n", $field_values ),
		'field_tags' => 'food,menu',
		'field_purpose' => 'rsvp',
		'field_required' => 0,
		'extra_charge' => 1,
		'export' => 1,
		'searchable' => 0,
	];

	$result = $wpdb->insert( $table_name, $field );

	if ( $result ) {
		return $wpdb->insert_id;
	}

	return false;
}

/**
 * Create or get carpooling custom field
 */
function eme_get_or_create_carpooling_field() {
	global $wpdb;
	$table_name = eme_get_db_prefix() . EME_FORMFIELDS_TBNAME;

	// Check if carpooling field already exists
	$sql = $wpdb->prepare(
		"SELECT field_id FROM $table_name WHERE field_name = %s AND field_purpose = 'rsvp'",
		'Carpooling'
	);

	$field_id = $wpdb->get_var( $sql );

	if ( $field_id ) {
		return $field_id;
	}

	// Create new carpooling field
	$field_values = [
		'I can drive (I will offer a ride)',
		'I need a ride',
		'I will arrange my own transport',
	];

	$field = [
		'field_type' => 'radiobox_vertical',
		'field_name' => 'Carpooling',
		'field_values' => implode( "\n", $field_values ),
		'field_tags' => 'carpooling,transport',
		'field_purpose' => 'rsvp',
		'field_required' => 0,
		'extra_charge' => 0,
		'export' => 1,
		'searchable' => 0,
	];

	$result = $wpdb->insert( $table_name, $field );

	if ( $result ) {
		return $wpdb->insert_id;
	}

	return false;
}

/**
 * Display food menu management page
 */
function eme_food_menu_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Handle form submissions
	if ( isset( $_POST['eme_add_dish'] ) && check_admin_referer( 'eme_food_menu_nonce' ) ) {
		$event_id = intval( $_POST['event_id'] );
		$dish_data = [
			'dish_name' => $_POST['dish_name'],
			'dish_description' => $_POST['dish_description'] ?? '',
			'dish_price' => $_POST['dish_price'] ?? 0,
			'dish_category' => $_POST['dish_category'] ?? '',
			'available_quantity' => $_POST['available_quantity'] ?? 0,
			'dietary_info' => $_POST['dietary_info'] ?? '',
			'display_order' => $_POST['display_order'] ?? 0,
		];

		eme_add_dish_to_menu( $event_id, $dish_data );
		echo '<div class="notice notice-success"><p>Dish added successfully!</p></div>';
	}

	// Display the admin interface
	?>
	<div class="wrap">
		<h1>Food Menu Management</h1>

		<h2>Add New Dish</h2>
		<form method="post">
			<?php wp_nonce_field( 'eme_food_menu_nonce' ); ?>

			<table class="form-table">
				<tr>
					<th><label for="event_id">Event</label></th>
					<td>
						<select name="event_id" id="event_id" required>
							<option value="">Select Event</option>
							<?php
							$events = eme_get_events();
							foreach ( $events as $event ) {
								echo '<option value="' . esc_attr( $event['event_id'] ) . '">' . esc_html( $event['event_name'] ) . '</option>';
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="dish_name">Dish Name</label></th>
					<td><input type="text" name="dish_name" id="dish_name" class="regular-text" required /></td>
				</tr>
				<tr>
					<th><label for="dish_description">Description</label></th>
					<td><textarea name="dish_description" id="dish_description" class="large-text" rows="3"></textarea></td>
				</tr>
				<tr>
					<th><label for="dish_price">Price</label></th>
					<td><input type="number" name="dish_price" id="dish_price" step="0.01" min="0" value="0" /></td>
				</tr>
				<tr>
					<th><label for="dish_category">Category</label></th>
					<td>
						<select name="dish_category" id="dish_category">
							<option value="">Select Category</option>
							<option value="appetizer">Appetizer</option>
							<option value="main">Main Course</option>
							<option value="dessert">Dessert</option>
							<option value="beverage">Beverage</option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="dietary_info">Dietary Info</label></th>
					<td><input type="text" name="dietary_info" id="dietary_info" class="regular-text" placeholder="e.g., Vegetarian, Gluten-free" /></td>
				</tr>
				<tr>
					<th><label for="available_quantity">Available Quantity</label></th>
					<td><input type="number" name="available_quantity" id="available_quantity" min="0" value="0" /></td>
				</tr>
				<tr>
					<th><label for="display_order">Display Order</label></th>
					<td><input type="number" name="display_order" id="display_order" min="0" value="0" /></td>
				</tr>
			</table>

			<p class="submit">
				<input type="submit" name="eme_add_dish" class="button button-primary" value="Add Dish" />
			</p>
		</form>
	</div>
	<?php
}

/**
 * Display carpooling coordination page
 */
function eme_carpooling_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$event_id = isset( $_GET['event_id'] ) ? intval( $_GET['event_id'] ) : 0;

	?>
	<div class="wrap">
		<h1>Carpooling Coordination</h1>

		<form method="get">
			<input type="hidden" name="page" value="eme-carpooling" />
			<label for="event_id">Select Event:</label>
			<select name="event_id" id="event_id" onchange="this.form.submit()">
				<option value="">Select Event</option>
				<?php
				$events = eme_get_events();
				foreach ( $events as $event ) {
					$selected = ( $event['event_id'] == $event_id ) ? 'selected' : '';
					echo '<option value="' . esc_attr( $event['event_id'] ) . '" ' . $selected . '>' . esc_html( $event['event_name'] ) . '</option>';
				}
				?>
			</select>
		</form>

		<?php if ( $event_id > 0 ) : ?>
			<h2>Drivers</h2>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Name</th>
						<th>Email</th>
						<th>Phone</th>
						<th>Available Seats</th>
						<th>Departure Location</th>
						<th>Departure Time</th>
						<th>Notes</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$drivers = eme_get_carpooling_drivers( $event_id );
					if ( empty( $drivers ) ) {
						echo '<tr><td colspan="7">No drivers registered yet.</td></tr>';
					} else {
						foreach ( $drivers as $driver ) {
							echo '<tr>';
							echo '<td>' . esc_html( $driver['firstname'] . ' ' . $driver['lastname'] ) . '</td>';
							echo '<td>' . esc_html( $driver['email'] ) . '</td>';
							echo '<td>' . esc_html( $driver['phone'] ) . '</td>';
							echo '<td>' . esc_html( $driver['available_seats'] ) . '</td>';
							echo '<td>' . esc_html( $driver['departure_location'] ) . '</td>';
							echo '<td>' . esc_html( $driver['departure_time'] ) . '</td>';
							echo '<td>' . esc_html( $driver['notes'] ) . '</td>';
							echo '</tr>';
						}
					}
					?>
				</tbody>
			</table>

			<h2>Passengers Needing Rides</h2>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Name</th>
						<th>Email</th>
						<th>Phone</th>
						<th>Departure Location</th>
						<th>Notes</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$passengers = eme_get_carpooling_passengers( $event_id );
					if ( empty( $passengers ) ) {
						echo '<tr><td colspan="5">No passengers needing rides yet.</td></tr>';
					} else {
						foreach ( $passengers as $passenger ) {
							echo '<tr>';
							echo '<td>' . esc_html( $passenger['firstname'] . ' ' . $passenger['lastname'] ) . '</td>';
							echo '<td>' . esc_html( $passenger['email'] ) . '</td>';
							echo '<td>' . esc_html( $passenger['phone'] ) . '</td>';
							echo '<td>' . esc_html( $passenger['departure_location'] ) . '</td>';
							echo '<td>' . esc_html( $passenger['notes'] ) . '</td>';
							echo '</tr>';
						}
					}
					?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Add admin menu items
 */
function eme_food_carpooling_admin_menu() {
	add_submenu_page(
		'eme-manager',
		__( 'Food Menu', 'events-made-easy' ),
		__( 'Food Menu', 'events-made-easy' ),
		get_option( 'eme_cap_settings', 'manage_options' ),
		'eme-food-menu',
		'eme_food_menu_admin_page'
	);

	add_submenu_page(
		'eme-manager',
		__( 'Carpooling', 'events-made-easy' ),
		__( 'Carpooling', 'events-made-easy' ),
		get_option( 'eme_cap_settings', 'manage_options' ),
		'eme-carpooling',
		'eme_carpooling_admin_page'
	);
}

add_action( 'admin_menu', 'eme_food_carpooling_admin_menu', 100 );

/**
 * Hook into booking insertion to process carpooling data
 */
function eme_process_carpooling_on_booking( $booking_id, $booking, $booker ) {
	// Get carpooling answer from POST data
	$event_id = $booking['event_id'];
	$person_id = $booker['person_id'];

	// Check if carpooling fields exist in POST
	if ( isset( $_POST['bookings'][ $event_id ] ) ) {
		foreach ( $_POST['bookings'][ $event_id ] as $key => $value ) {
			if ( preg_match( '/^FIELD(\d+)$/', $key, $matches ) ) {
				$field_id = intval( $matches[1] );
				$formfield = eme_get_formfield( $field_id );

				// Check if this is a carpooling field
				if ( ! empty( $formfield ) && ( stripos( $formfield['field_name'], 'carpooling' ) !== false || stripos( $formfield['field_tags'], 'carpooling' ) !== false ) ) {
					$role = '';
					$available_seats = 0;

					// Determine role based on answer
					if ( stripos( $value, 'drive' ) !== false || stripos( $value, 'driver' ) !== false ) {
						$role = 'driver';
						// If there's a seats field, get it
						if ( isset( $_POST['carpooling_seats'] ) ) {
							$available_seats = intval( $_POST['carpooling_seats'] );
						} else {
							$available_seats = 4; // Default seats
						}
					} elseif ( stripos( $value, 'need' ) !== false || stripos( $value, 'passenger' ) !== false ) {
						$role = 'passenger';
						$available_seats = 0;
					}

					// Only insert if role was determined (user selected driver or passenger)
					if ( ! empty( $role ) ) {
						$carpooling_data = [
							'role' => $role,
							'available_seats' => $available_seats,
							'departure_location' => isset( $_POST['carpooling_location'] ) ? sanitize_text_field( $_POST['carpooling_location'] ) : '',
							'departure_time' => isset( $_POST['carpooling_time'] ) ? sanitize_text_field( $_POST['carpooling_time'] ) : null,
							'notes' => isset( $_POST['carpooling_notes'] ) ? sanitize_textarea_field( $_POST['carpooling_notes'] ) : '',
						];

						eme_add_carpooling_entry( $event_id, $booking_id, $person_id, $carpooling_data );
					}
					break; // Found carpooling field, no need to continue
				}
			}
		}
	}
}

// Hook into the booking process
add_action( 'eme_insert_booking_action', 'eme_process_carpooling_on_booking', 10, 3 );

/**
 * Shortcode to display food menu for an event
 * Usage: [eme_food_menu event_id=123]
 */
function eme_food_menu_shortcode( $atts ) {
	$atts = shortcode_atts(
		[
			'event_id' => 0,
			'show_price' => 1,
			'show_description' => 1,
			'show_dietary' => 1,
		],
		$atts
	);

	$event_id = intval( $atts['event_id'] );

	if ( $event_id == 0 ) {
		return '<p>Please specify an event_id.</p>';
	}

	$event = eme_get_event( $event_id );
	if ( empty( $event ) ) {
		return '<p>Event not found.</p>';
	}

	$menu_items = eme_get_food_menu( $event_id );

	if ( empty( $menu_items ) ) {
		return '<p>No food menu available for this event.</p>';
	}

	$currency = isset( $event['currency'] ) ? $event['currency'] : '';

	$output = '<div class="eme-food-menu">';
	$output .= '<h3>Food Menu</h3>';
	$output .= '<ul class="eme-food-menu-list">';

	foreach ( $menu_items as $item ) {
		$output .= '<li class="eme-food-menu-item">';
		$output .= '<strong>' . esc_html( $item['dish_name'] ) . '</strong>';

		if ( $atts['show_price'] && ! empty( $item['dish_price'] ) && $item['dish_price'] > 0 ) {
			if ( ! empty( $currency ) ) {
				$output .= ' - ' . eme_localized_price( $item['dish_price'], $currency );
			} else {
				$output .= ' - ' . number_format( $item['dish_price'], 2 );
			}
		}

		if ( $atts['show_dietary'] && ! empty( $item['dietary_info'] ) ) {
			$output .= ' <em>(' . esc_html( $item['dietary_info'] ) . ')</em>';
		}

		if ( $atts['show_description'] && ! empty( $item['dish_description'] ) ) {
			$output .= '<br><span class="eme-food-description">' . esc_html( $item['dish_description'] ) . '</span>';
		}

		$output .= '</li>';
	}

	$output .= '</ul>';
	$output .= '</div>';

	return $output;
}

add_shortcode( 'eme_food_menu', 'eme_food_menu_shortcode' );

/**
 * Shortcode to display carpooling information for an event
 * Usage: [eme_carpooling event_id=123]
 */
function eme_carpooling_shortcode( $atts ) {
	$atts = shortcode_atts(
		[
			'event_id' => 0,
			'show_drivers' => 1,
			'show_passengers' => 1,
			'show_contact' => 0,
		],
		$atts
	);

	$event_id = intval( $atts['event_id'] );

	if ( $event_id == 0 ) {
		return '<p>Please specify an event_id.</p>';
	}

	$output = '<div class="eme-carpooling">';
	$output .= '<h3>Carpooling</h3>';

	if ( $atts['show_drivers'] ) {
		$drivers = eme_get_carpooling_drivers( $event_id );

		$output .= '<h4>Available Drivers</h4>';

		if ( empty( $drivers ) ) {
			$output .= '<p>No drivers available yet.</p>';
		} else {
			$output .= '<ul class="eme-carpooling-drivers">';

			foreach ( $drivers as $driver ) {
				$output .= '<li>';
				$output .= '<strong>' . esc_html( $driver['firstname'] . ' ' . $driver['lastname'] ) . '</strong>';
				$output .= ' - ' . esc_html( $driver['available_seats'] ) . ' seats available';

				if ( ! empty( $driver['departure_location'] ) ) {
					$output .= '<br>Departure from: ' . esc_html( $driver['departure_location'] );
				}

				if ( $atts['show_contact'] ) {
					if ( ! empty( $driver['email'] ) ) {
						$output .= '<br>Email: ' . esc_html( $driver['email'] );
					}
					if ( ! empty( $driver['phone'] ) ) {
						$output .= '<br>Phone: ' . esc_html( $driver['phone'] );
					}
				}

				if ( ! empty( $driver['notes'] ) ) {
					$output .= '<br>Notes: ' . esc_html( $driver['notes'] );
				}

				$output .= '</li>';
			}

			$output .= '</ul>';
		}
	}

	if ( $atts['show_passengers'] ) {
		$passengers = eme_get_carpooling_passengers( $event_id );

		$output .= '<h4>Passengers Looking for Rides</h4>';

		if ( empty( $passengers ) ) {
			$output .= '<p>No passengers looking for rides yet.</p>';
		} else {
			$output .= '<ul class="eme-carpooling-passengers">';

			foreach ( $passengers as $passenger ) {
				$output .= '<li>';
				$output .= '<strong>' . esc_html( $passenger['firstname'] . ' ' . $passenger['lastname'] ) . '</strong>';

				if ( ! empty( $passenger['departure_location'] ) ) {
					$output .= '<br>From: ' . esc_html( $passenger['departure_location'] );
				}

				if ( $atts['show_contact'] ) {
					if ( ! empty( $passenger['email'] ) ) {
						$output .= '<br>Email: ' . esc_html( $passenger['email'] );
					}
					if ( ! empty( $passenger['phone'] ) ) {
						$output .= '<br>Phone: ' . esc_html( $passenger['phone'] );
					}
				}

				if ( ! empty( $passenger['notes'] ) ) {
					$output .= '<br>Notes: ' . esc_html( $passenger['notes'] );
				}

				$output .= '</li>';
			}

			$output .= '</ul>';
		}
	}

	$output .= '</div>';

	return $output;
}

add_shortcode( 'eme_carpooling', 'eme_carpooling_shortcode' );
