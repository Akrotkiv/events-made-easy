# Events Made Easy - Food Menu & Carpooling Features

This document describes the new food menu and carpooling features added to the Events Made Easy WordPress plugin.

## Overview

The plugin has been extended with two major features:

1. **Food Menu Management** - Allow event organizers to create food menus and let attendees select their meal preferences during RSVP
2. **Carpooling Coordination** - Enable attendees to offer rides or request rides to events, facilitating carpooling coordination

## Features

### Food Menu

#### For Administrators:

- **Menu Management**: Create and manage food menus for each event
- **Dish Properties**:
  - Dish name and description
  - Price (optional)
  - Category (appetizer, main course, dessert, beverage)
  - Dietary information (vegetarian, gluten-free, etc.)
  - Available quantity
  - Display order

#### For Attendees:

- Select food preferences during RSVP registration
- View available dishes with prices and dietary information
- Food selection is automatically recorded with their booking

### Carpooling

#### For Administrators:

- **Coordination Dashboard**: View all drivers and passengers for each event
- **Driver Information**:
  - Number of available seats
  - Departure location
  - Departure time
  - Contact information
  - Additional notes

#### For Attendees:

- Indicate if they can drive (and how many seats available)
- Request a ride as a passenger
- Specify departure location and preferences
- View other drivers and passengers (if enabled)

## Installation

The features are automatically installed when you activate or update the plugin. Two new database tables are created:

1. `wp_eme_food_menu` - Stores food menu items
2. `wp_eme_carpooling` - Stores carpooling offers and requests

## Usage

### Setting Up Food Menu

1. **Go to WordPress Admin > Events > Food Menu**
2. **Add New Dish**:
   - Select the event
   - Enter dish name (required)
   - Add description (optional)
   - Set price (optional)
   - Select category
   - Add dietary information (e.g., "Vegetarian", "Gluten-free")
   - Set available quantity (0 = unlimited)
   - Set display order

3. **Create Custom Field** (Manual method):
   - Go to WordPress Admin > Events > Form Fields
   - Click "Add New Field"
   - Field Name: "Food Selection" (or your preferred name)
   - Field Type: Dropdown
   - Field Purpose: **RSVP field**
   - Field Values: Enter each dish on a new line
   - Field Tags: Add "food" or "menu"
   - Extra Charge: Enable if dishes have different prices
   - Click "Add Field"

4. **Add to RSVP Form**:
   The food selection field will automatically appear in your RSVP forms for events where it's configured.

### Setting Up Carpooling

1. **Create Carpooling Custom Field**:
   - Go to WordPress Admin > Events > Form Fields
   - Click "Add New Field"
   - Field Name: "Carpooling"
   - Field Type: Radio Buttons (Vertical)
   - Field Purpose: **RSVP field**
   - Field Values (one per line):
     ```
     I can drive (I will offer a ride)
     I need a ride
     I will arrange my own transport
     ```
   - Field Tags: Add "carpooling" or "transport"
   - Click "Add Field"

2. **View Carpooling Coordination**:
   - Go to WordPress Admin > Events > Carpooling
   - Select an event
   - View list of drivers with available seats
   - View list of passengers needing rides
   - Contact information can be displayed if configured

### Using Shortcodes

#### Display Food Menu

Display the food menu for an event on any page or post:

```
[eme_food_menu event_id=123]
```

**Parameters:**
- `event_id` (required) - The event ID
- `show_price` (default: 1) - Show/hide prices (1 or 0)
- `show_description` (default: 1) - Show/hide descriptions (1 or 0)
- `show_dietary` (default: 1) - Show/hide dietary info (1 or 0)

**Example:**
```
[eme_food_menu event_id=123 show_price=1 show_description=1 show_dietary=1]
```

#### Display Carpooling Information

Display carpooling information for an event:

```
[eme_carpooling event_id=123]
```

**Parameters:**
- `event_id` (required) - The event ID
- `show_drivers` (default: 1) - Show/hide drivers list (1 or 0)
- `show_passengers` (default: 1) - Show/hide passengers list (1 or 0)
- `show_contact` (default: 0) - Show/hide contact information (1 or 0)

**Example:**
```
[eme_carpooling event_id=123 show_drivers=1 show_passengers=1 show_contact=1]
```

## Database Schema

### eme_food_menu Table

| Column | Type | Description |
|--------|------|-------------|
| menu_id | mediumint(9) | Primary key |
| event_id | mediumint(9) | Foreign key to events |
| dish_name | tinytext | Name of the dish |
| dish_description | text | Description of the dish |
| dish_price | decimal(10,2) | Price of the dish |
| dish_category | varchar(50) | Category (appetizer, main, dessert, beverage) |
| available_quantity | mediumint(9) | Number available (0 = unlimited) |
| dietary_info | text | Dietary information |
| display_order | mediumint(9) | Sort order |
| is_active | bool | Active status |
| creation_date | datetime | When created |
| modif_date | datetime | Last modified |

### eme_carpooling Table

| Column | Type | Description |
|--------|------|-------------|
| carpooling_id | mediumint(9) | Primary key |
| event_id | mediumint(9) | Foreign key to events |
| booking_id | mediumint(9) | Foreign key to bookings |
| person_id | mediumint(9) | Foreign key to people |
| role | varchar(20) | 'driver' or 'passenger' |
| available_seats | mediumint(9) | Number of seats (for drivers) |
| departure_location | text | Where departing from |
| departure_time | datetime | When departing |
| notes | text | Additional notes |
| matched_with | mediumint(9) | ID of matched carpooling entry |
| creation_date | datetime | When created |
| modif_date | datetime | Last modified |

## API Functions

### Food Menu Functions

```php
// Get food menu for an event
$menu = eme_get_food_menu( $event_id );

// Add dish to menu
$menu_id = eme_add_dish_to_menu( $event_id, $dish_data );

// Update dish
eme_update_dish_in_menu( $menu_id, $dish_data );

// Delete dish (soft delete)
eme_delete_dish_from_menu( $menu_id );

// Get booking's food selection
$food_selection = eme_get_booking_food_selection( $booking_id );
```

### Carpooling Functions

```php
// Add carpooling entry
$carpooling_id = eme_add_carpooling_entry( $event_id, $booking_id, $person_id, $carpooling_data );

// Get all carpooling for event
$carpooling = eme_get_event_carpooling( $event_id );

// Get drivers only
$drivers = eme_get_carpooling_drivers( $event_id );

// Get passengers only
$passengers = eme_get_carpooling_passengers( $event_id );

// Update carpooling entry
eme_update_carpooling_entry( $carpooling_id, $carpooling_data );

// Delete carpooling entry
eme_delete_carpooling_entry( $carpooling_id );
```

## Hooks and Filters

### Actions

**eme_insert_booking_action**
Fired after a booking is inserted. Used internally to process carpooling data.

```php
do_action( 'eme_insert_booking_action', $booking_id, $booking, $booker );
```

## Workflow Examples

### Example 1: Event with Food Selection

1. Administrator creates an event
2. Administrator adds dishes to food menu via "Food Menu" admin page
3. Administrator creates a custom field "Food Selection" with field purpose "RSVP field"
4. Attendee visits event page and clicks RSVP
5. RSVP form displays food selection dropdown with all available dishes
6. Attendee selects their preferred dish and submits RSVP
7. Booking is created with food selection stored in custom field answers
8. Administrator can view food selections in booking details and export reports

### Example 2: Event with Carpooling

1. Administrator creates an event
2. Administrator creates a custom field "Carpooling" with options:
   - "I can drive (I will offer a ride)"
   - "I need a ride"
   - "I will arrange my own transport"
3. Attendee visits event page and clicks RSVP
4. RSVP form displays carpooling options
5. Driver selects "I can drive" and booking is created
6. System automatically creates entry in carpooling table with role='driver'
7. Passenger selects "I need a ride" and booking is created
8. System automatically creates entry in carpooling table with role='passenger'
9. Administrator views "Carpooling" admin page to see:
   - List of all drivers with available seats
   - List of all passengers needing rides
   - Contact information for coordination
10. Administrator or attendees can coordinate rides manually

### Example 3: Using Shortcodes on Event Page

Add this to your event description or separate page:

```html
<h2>Food Menu</h2>
[eme_food_menu event_id=123 show_price=1 show_description=1]

<h2>Carpooling Available</h2>
<p>We encourage carpooling! See who's driving or looking for rides:</p>
[eme_carpooling event_id=123 show_drivers=1 show_passengers=1 show_contact=0]
```

## Best Practices

### Food Menu

1. **Create menu in advance** - Add dishes before promoting the event
2. **Set realistic quantities** - If limited, set available quantities to avoid overselling
3. **Clear dietary info** - Always indicate allergens and dietary restrictions
4. **Use categories** - Organize dishes by course for better presentation
5. **Price transparency** - Clearly show prices if applicable

### Carpooling

1. **Privacy considerations** - Don't show contact info publicly by default
2. **Departure coordination** - Encourage drivers to specify departure location and time
3. **Safety reminder** - Include terms reminding attendees to follow safety guidelines
4. **Manual coordination** - Use the admin page to facilitate matching drivers with passengers
5. **Confirmation** - Consider manually confirming carpooling arrangements

## Troubleshooting

### Food selection not appearing in RSVP form

- Verify the custom field has Field Purpose set to "RSVP field"
- Check that the field is not set with conditions that hide it
- Ensure the event has RSVP enabled

### Carpooling data not saved

- Check that the custom field name contains "carpooling" or has "carpooling" in field tags
- Verify the hook `eme_insert_booking_action` is being fired
- Check WordPress error logs for any PHP errors

### Database tables not created

- Deactivate and reactivate the plugin
- Check file permissions on wp-content/plugins/events-made-easy/
- Verify WordPress database user has CREATE TABLE permissions

## Support

For issues or questions:

1. Check the WordPress error logs
2. Enable WP_DEBUG to see detailed error messages
3. Verify all custom fields are configured correctly
4. Check that tables were created in the database

## License

This feature extension follows the same GPL license as the Events Made Easy plugin.

## Changelog

### Version 1.0 (Initial Release)

- Added food menu management system
- Added carpooling coordination system
- Created admin interfaces for both features
- Added shortcodes for public display
- Integrated with existing RSVP custom fields system
- Created database tables for structured data storage
