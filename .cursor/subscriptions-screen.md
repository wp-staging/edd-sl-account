# Subscriptions Screen Specification

## Overview

The Subscriptions screen displays a customer's active and inactive subscriptions with filtering capabilities. It provides billing control and subscription management features, including the ability to view subscription details and cancel subscriptions.

## Default Behavior

**Active Subscriptions (Default)**:
- Show only subscriptions with "active" status
- Filter is applied automatically on initial load
- "Active" tab is selected by default

**Inactive Subscriptions**:
- Show subscriptions with "expired", "cancelled", or "failing" status
- Available via "Inactive" tab filter

## UI Components

### Header Section

- **Title**: "Subscriptions" (large, bold)
- **Description**: "View your active subscriptions." (muted text)

### Filter Tabs

Use shadcn `<Tabs>` component for filter switching:

- **Active** (default, selected)
  - Shows subscriptions with "active" status
  - Active state: Blue background (`#2F4C84`), white text
  - Inactive state: White background, dark gray text

- **Inactive**
  - Shows subscriptions with "expired", "cancelled", or "failing" status
  - Active state: Blue background (`#2F4C84`), white text
  - Inactive state: White background, dark gray text

### Subscription Cards

Each `SubscriptionCard` uses shadcn `<Card>` component:

**Card Layout**:
- White background with subtle border
- Responsive grid: `grid-cols-1 md:grid-cols-2 gap-6`

**Card Content**:
- **Subscription ID**: Display format "Subscription #{id}" (e.g., "Subscription #62")
  - Bold, dark gray text
  - Left-aligned

- **Status**: Subscription status badge (e.g., "Active", "Expired", "Cancelled")
  - Use shadcn `<Badge>` component
  - Right-aligned
  - Status colors:
    - Active: Green (`bg-green-600`)
    - Expired: Red (`bg-red-600`)
    - Cancelled: Gray (`bg-gray-600`)
    - Failing: Orange (`bg-orange-600`)

- **Product Name**: Full product name with details
  - Format: Product name with variant details (e.g., "Comment Edit Pro – Hobbyist (3 sites, yearly renewal)")
  - Left-aligned, below Subscription ID
  - Dark gray text
  - May span multiple lines

- **Price**: Subscription price and interval
  - If renewal discount is active:
    - Show original price (strikethrough, muted text): "~~$29.00~~"
    - Show discounted price (bold, dark gray): "$21.75"
    - Show discount amount as percentage (green text): "Save 30%"
    - Show interval: "/ Yearly"
    - Format: "~~$29.00~~ **$21.75** / Yearly • Save 30%"
  - If no discount:
    - Format: Currency symbol + amount + interval (e.g., "$21.75 / Yearly")
  - Left-aligned, below Product Name
  - Dark gray text (discounted price in bold)

- **Renewal Date**: Next renewal or expiration date
  - Label: "Renews On:" (bold, left-aligned)
  - Format: "Month Day, Year" (e.g., "December 3, 2026")
  - Right-aligned, below Status
  - Muted text color

- **Action Buttons**: Two buttons at the bottom of the card
  - "Details" - View subscription details (outline variant)
  - "Cancel Subscription" - Cancel subscription (destructive variant, only for active subscriptions)
  - Use `<Button>` from shadcn
  - For inactive subscriptions, only "Details" button is shown

## Data Requirements

### PHP Data Structure

Subscriptions should be included in the bootstrapped JSON data via `wp_localize_script`:

```php
'subscriptions' => Functions::get_subscriptions_data(),
```

### Subscription Data Structure

Each subscription object should contain:

```javascript
{
  id: number,                    // Subscription ID
  subscription_number: string,   // Subscription number (e.g., "62")
  product_id: number,            // Product ID
  product_name: string,          // Product name with variant details
  price: string,                 // Formatted discounted price (e.g., "$21.75")
  original_price: string,       // Formatted original price before discount (e.g., "$29.00")
  discount_amount: string,       // Formatted discount amount as percentage (e.g., "30%")
  has_discount: boolean,         // Whether renewal discount is active
  interval: string,              // Billing interval (e.g., "Yearly", "Monthly")
  price_display: string,         // Combined price and interval (e.g., "$21.75 / Yearly")
  status: string,                // Subscription status (e.g., "active", "expired", "cancelled")
  renewal_date: string,          // ISO date string for next renewal (e.g., "2026-12-03T00:00:00")
  expiration_date: string,       // ISO date string for expiration (e.g., "2026-12-03T00:00:00")
  details_url: string,           // URL to subscription details page
  can_cancel: boolean,           // Whether subscription can be cancelled
}
```

### Active/Inactive Filter Logic

**Default Filter (Active)**:
- Filter subscriptions where `subscription.status === 'active'`
- Apply filter in JavaScript on initial render

**Inactive Filter**:
- Filter subscriptions where `subscription.status` is one of: `'expired'`, `'cancelled'`, `'failing'`
- Show all non-active subscriptions

## Implementation Details

### Component Structure

```
<SubscriptionsRoute>
  ├── Header Section
  │     ├── Title
  │     └── Description
  ├── Filter Tabs (shadcn Tabs)
  │     ├── Active Tab
  │     └── Inactive Tab
  └── Subscription Cards Grid
        └── <SubscriptionCard /> (for each subscription)
              ├── Subscription ID
              ├── Status Badge
              ├── Product Name
              ├── Price + Interval
              │     ├── Original Price (if has_discount, strikethrough)
              │     ├── Discounted Price (bold)
              │     ├── Discount Amount (green text, if has_discount)
              │     └── Interval
              ├── Renewal Date
              └── Action Buttons
                    ├── Details Button
                    └── Cancel Subscription Button (conditional)
        └── <SubscriptionDetailsModal /> (shadcn Dialog)
              ├── Modal Header
              │     ├── Subscription ID
              │     └── Status Badge
              ├── Modal Content
              │     ├── Product Name (label + value)
              │     ├── Price (label + value, with discount if applicable)
              │     ├── Renewal Date (label + value)
              │     └── Additional Details (optional)
              └── Modal Footer
                    ├── Close Button
                    └── Cancel Subscription Button (if active and can_cancel)
```

### State Management

- Use `useState` for filter selection ("active" or "inactive")
- Filter subscriptions based on selected tab
- Use `useState` for cancel dialog open/close state
- Use `useState` for subscription details modal open/close state
- Use `useState` for selected subscription ID (for details modal)
- Use `useState` for subscription details data (fetched from API)
- Use `useState` for loading state (when fetching subscription details)

### Subscription Filtering Logic

```javascript
const activeSubscriptions = subscriptions.filter(
  subscription => subscription.status === 'active'
);

const inactiveSubscriptions = subscriptions.filter(
  subscription => ['expired', 'cancelled', 'failing'].includes(subscription.status)
);
```

### Price Display Logic

```javascript
// Render price with discount information
const renderPrice = (subscription) => {
  if (subscription.has_discount) {
    return (
      <div>
        <span className="line-through text-muted-foreground">
          {subscription.original_price}
        </span>{' '}
        <span className="font-bold">{subscription.price}</span>
        {' / '}
        {subscription.interval}
        {' • '}
        <span className="text-green-600">
          Save {subscription.discount_amount}
        </span>
      </div>
    );
  }
  return (
    <div>
      {subscription.price} / {subscription.interval}
    </div>
  );
};
```

### Subscription Details Modal Flow

1. User clicks "Details" button on subscription card
2. Open subscription details modal (shadcn `<Dialog>`)
3. Show loading state while fetching subscription details
4. Make API call to `GET /edd-sl-account/v1/subscriptions/{id}`
5. Display subscription details in modal:
   - Modal Header:
     - Left: "Subscription #{id}" (bold, dark text)
     - Right: Status badge (e.g., "Active", "Expired")
     - Separator line below header
   - Modal Content:
     - Product: Label "Product:" (bold, left) + Product name (right-aligned)
     - Price: Label "Price:" (bold, left) + Price display (right-aligned)
       - If discount active: Show original price (strikethrough), discounted price (bold), discount amount
       - If no discount: Show price + interval
     - Renewal Date: Label "Renews On:" (bold, left) + Date (right-aligned)
   - Modal Footer:
     - "Close" button (outline variant)
     - "Cancel Subscription" button (destructive variant, only if active and can_cancel)
6. Handle errors gracefully (show error message if API call fails)
7. Close modal on outside click or "Close" button

### Cancel Subscription Flow

1. User clicks "Cancel Subscription" button (from card or details modal)
2. Open confirmation dialog (shadcn `<Dialog>`)
3. Dialog shows (initial state):
   - Title: "Cancel Subscription?"
   - Description: Warning message about cancellation (e.g., "Are you sure you want to cancel this subscription? You will continue to have access until the end of your current billing period.")
   - Actions:
     - "Cancel Subscription" (destructive button)
     - "Keep Subscription" (outline button) - Closes dialog
4. On confirmation, make REST API call to get cancellation URL:
   - Call `POST /edd-sl-account/v1/subscriptions/{id}/cancel-url`
   - Show loading state in dialog:
     - Replace description with loading spinner/indicator
     - Disable "Cancel Subscription" button
     - Show loading text (e.g., "Processing...")
   - API validates subscription ownership and generates cancel URL server-side
5. Handle API response:
   - If successful: Returns `{ success: true, cancel_url: "..." }`
     - Redirect user to EDD cancellation endpoint using `window.location.href = response.cancel_url`
     - Close dialog
     - User completes cancellation on EDD account page
     - User returns to dashboard (page reload will refresh subscription list with updated state)
   - If error: Returns `{ success: false, message: "..." }`
     - Replace description with error message (e.g., "Unable to process cancellation. Please try again or contact support.")
     - Hide loading state
     - Update dialog actions:
       - "Try Again" button (outline variant) - Resets dialog to initial state (step 3) and allows user to retry
       - "Contact Support" button (outline variant) - Links to support/help page (opens in new tab or navigates)
       - "Close" button (outline variant) - Always visible, closes dialog
     - Clear error state when user clicks "Try Again" (restore original description and buttons)

### Empty States

**No Active Subscriptions**:
- Display message: "No active subscriptions found."
- Muted text, centered

**No Inactive Subscriptions**:
- Display message: "No inactive subscriptions found."
- Muted text, centered

## Styling

### Layout

- Container: Full width with padding
- Grid: `grid grid-cols-1 md:grid-cols-2 gap-6` for subscription cards
- Spacing: `mb-6` between header and tabs, `mb-6` between tabs and cards

### Typography

- Title: `text-2xl font-bold mb-2`
- Description: `text-muted-foreground`
- Subscription ID: `font-medium`
- Product Name: `font-medium`
- Price/Renewal Date: `text-sm text-muted-foreground`
- Original Price (with discount): `line-through text-muted-foreground`
- Discounted Price: `font-bold text-foreground`
- Discount Amount: `text-green-600` or `text-green-500`

### Cards

- Use shadcn `<Card>`, `<CardHeader>`, `<CardContent>` components
- Border: Subtle gray border
- Padding: Default shadcn card padding
- Hover: Subtle shadow on hover (optional)

### Buttons

- Details: `<Button variant="outline">`
- Cancel Subscription: `<Button variant="destructive">`
- Button spacing: `gap-2` between buttons

### Cancel Subscription Dialog States

**Initial State**:
- Title: "Cancel Subscription?"
- Description: Warning message about cancellation
- Actions: "Cancel Subscription" (destructive) + "Keep Subscription" (outline)

**Loading State**:
- Title: "Cancel Subscription?" (unchanged)
- Description: Replaced with loading spinner/indicator + "Processing..." text
- Actions: "Cancel Subscription" button disabled, "Keep Subscription" button hidden or disabled

**Error State**:
- Title: "Cancel Subscription?" (unchanged)
- Description: Replaced with error message
- Actions: "Try Again" (outline) + "Contact Support" (outline) + "Close" (outline, always visible)
- All buttons enabled and functional

### Subscription Details Modal

**Modal Structure** (using shadcn `<Dialog>` component):

- **Modal Header**:
  - Use `<DialogHeader>` and `<DialogTitle>` components
  - Layout: Flex container with space-between
  - Left: Subscription ID (`text-lg font-bold`)
  - Right: Status badge (shadcn `<Badge>`)
  - Separator: `<Separator>` component below header

- **Modal Content**:
  - Use `<DialogContent>` component
  - Layout: Vertical list of label-value pairs
  - Each row: Flex container with space-between
  - Labels: Bold, dark text, left-aligned (`font-medium`)
  - Values: Regular text, right-aligned
  - Spacing: `py-2` or `py-3` between rows
  - Price row: Support discount display (strikethrough original, bold discounted, green discount amount)

- **Modal Footer**:
  - Use `<DialogFooter>` component
  - Layout: Flex container with justify-end
  - Button spacing: `gap-2`
  - "Close" button: `<Button variant="outline">`
  - "Cancel Subscription" button: `<Button variant="destructive">` (conditional)

- **Loading State**:
  - Show spinner or skeleton loader while fetching
  - Center loading indicator in modal content area

- **Error State**:
  - Display error message in modal content
  - Show "Close" button to dismiss modal

## API Requirements

### Get Cancellation URL Endpoint

**Endpoint**: `POST /edd-sl-account/v1/subscriptions/{id}/cancel-url`

**Purpose**: Securely generate and return the EDD cancellation URL with nonce. Validates subscription ownership server-side before generating URL.

**Request**:
- `id` (path parameter): Subscription ID (integer, required)

**Response**:
```javascript
{
  success: true,
  cancel_url: string  // Full EDD cancellation URL with nonce (e.g., "/edd/account/?action=details&subscription_id=3&edd_action=cancel_subscription&sub_id=3&_wpnonce=49d06d6b29&block=1")
}
```

**Error Response**:
```javascript
{
  success: false,
  message: string,    // Error message (e.g., "Subscription not found", "You do not have permission to cancel this subscription")
  error: string       // Error code (optional)
}
```

**Security Notes**:
- Endpoint verifies user is logged in
- Endpoint verifies user owns the subscription
- Nonce is generated server-side (never exposed in frontend)
- Returns 403 if user doesn't have permission
- Returns 404 if subscription doesn't exist
- Returns 401 if user is not logged in

**EDD Cancellation URL Format** (generated server-side):
```
{edd_account_page_url}?action=details&subscription_id={id}&edd_action=cancel_subscription&sub_id={id}&_wpnonce={nonce}&block=1
```

**URL Parameters** (generated by API):
- `action=details` - EDD account page action
- `subscription_id` - Subscription ID (integer)
- `edd_action=cancel_subscription` - EDD cancellation action
- `sub_id` - Subscription ID (same as subscription_id)
- `_wpnonce` - WordPress nonce for security (generated server-side)
- `block=1` - Block parameter (integer)

### Subscription Details Endpoint

Fetch detailed subscription information for the details modal:

**Endpoint**: `GET /edd-sl-account/v1/subscriptions/{id}`

**Request**:
- `id` (path parameter): Subscription ID (integer, required)

**Response**:
```javascript
{
  success: boolean,
  subscription: {
    id: number,                    // Subscription ID
    subscription_number: string,   // Subscription number (e.g., "1")
    product_id: number,            // Product ID
    product_name: string,          // Product name with variant details
    price: string,                 // Formatted discounted price (e.g., "$12.99")
    original_price: string,        // Formatted original price before discount (e.g., "$19.99")
    discount_amount: string,       // Formatted discount amount as percentage (e.g., "30%")
    has_discount: boolean,          // Whether renewal discount is active
    interval: string,              // Billing interval (e.g., "Yearly", "Monthly")
    status: string,                // Subscription status (e.g., "active", "expired", "cancelled")
    status_label: string,          // Display-friendly status label (e.g., "Active")
    renewal_date: string,          // ISO date string for next renewal (e.g., "2026-12-30T00:00:00")
    expiration_date: string,       // ISO date string for expiration (e.g., "2026-12-30T00:00:00")
    created_date: string,          // ISO date string for subscription creation
    next_payment_date: string,     // ISO date string for next payment
    times_billed: number,          // Number of times subscription has been billed
    can_cancel: boolean,           // Whether subscription can be cancelled
    gateway: string,               // Payment gateway name (e.g., "stripe", "paypal")
    initial_amount: string,        // Formatted initial payment amount
    recurring_amount: string,      // Formatted recurring payment amount
  }
}
```

**Error Response**:
```javascript
{
  success: false,
  message: string,
  error: string
}
```

**Notes**:
- Endpoint should verify user owns the subscription
- Return 403 if user doesn't have permission to view subscription
- Return 404 if subscription doesn't exist

## PHP Functions

### Functions::get_subscriptions_data()

Should return an array of subscription objects with the following structure:

```php
array(
  array(
    'id'              => 62,
    'subscription_number' => '62',
    'product_id'      => 123,
    'product_name'    => 'Comment Edit Pro – Hobbyist (3 sites, yearly renewal)',
    'price'           => '$21.75',              // Discounted price (renewal price)
    'original_price'  => '$29.00',             // Original price before discount
    'discount_amount' => '30%',                // Discount amount as percentage
    'has_discount'    => true,                 // Whether renewal discount is active
    'interval'        => 'Yearly',
    'price_display'   => '$21.75 / Yearly',
    'status'          => 'active',
    'renewal_date'    => '2026-12-03T00:00:00',
    'expiration_date' => '2026-12-03T00:00:00',
    'details_url'     => 'https://example.com/subscriptions/62/',
    'can_cancel'      => true,
  ),
  // ... more subscriptions
)
```

**Status Mapping**:
- Map EDD Recurring subscription statuses to display-friendly labels:
  - `active` → "Active"
  - `expired` → "Expired"
  - `cancelled` → "Cancelled"
  - `failing` → "Failing"
  - `trialling` → "Trialling"
  - `pending` → "Pending"

**Date Formatting**:
- Use ISO 8601 format for dates in JSON
- Format for display in JavaScript: `new Date(subscription.renewal_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })`

**Price Formatting**:
- Format currency in PHP using `edd_currency_filter()` and `edd_format_amount()`
- Include currency symbol and proper formatting
- Get renewal price (discounted price) from subscription object
- Get original price from subscription object or product price
- Calculate discount amount: `$original_price - $renewal_price`
- Calculate discount percentage: `( $discount_amount / $original_price ) * 100`
- Format discount percentage: Round to whole number and append "%" (e.g., "30%")
- Set `has_discount` to `true` if discount amount > 0
- Store discount as percentage string in `discount_amount` field
- Combine with interval for display: `$price . ' / ' . $interval`
- If discount is active, include original price and discount percentage in data structure

**Product Name Formatting**:
- Include product name with variant details (price name, site count, etc.)
- Use EDD Recurring subscription object properties to build full product name

**Note on Cancellation URLs**:
- Do NOT include `cancel_url` or `cancel_nonce` in bootstrapped subscription data
- Cancellation URLs are generated server-side via REST API endpoint for security
- This prevents nonce exposure in frontend JavaScript

**API Service Methods**:
- Add the following methods to `api-service.js`:
  - `getSubscriptionDetails(subscriptionId)` - Fetches detailed subscription information
  - `getSubscriptionCancelUrl(subscriptionId)` - Gets cancellation URL from API
- Follow the same pattern as existing methods (use fetch with X-WP-Nonce header)

### API::get_subscription_details()

Should be implemented in the `API` class to handle the subscription details endpoint:

**Method Signature**:
```php
public function get_subscription_details( WP_REST_Request $request )
```

**Implementation Notes**:
- Get subscription ID from request: `$request->get_param( 'id' )`
- Verify user is logged in and owns the subscription
- Load subscription object using EDD Recurring: `new EDD_Subscription( $subscription_id )`
- Verify subscription belongs to current user
- Build detailed subscription data array with all fields from API response structure
- Format dates as ISO 8601 strings
- Format currency using `edd_currency_filter()` and `edd_format_amount()`
- Calculate discount information if renewal discount is active
- Map subscription status to display-friendly label
- Return formatted response or error

**Error Handling**:
- Return 403 if user doesn't own subscription
- Return 404 if subscription doesn't exist
- Return 401 if user is not logged in

### API::get_subscription_cancel_url()

Should be implemented in the `API` class to handle the cancellation URL generation:

**Method Signature**:
```php
public function get_subscription_cancel_url( WP_REST_Request $request )
```

**Implementation Notes**:
- Get subscription ID from request: `$request->get_param( 'id' )`
- Verify user is logged in: `is_user_logged_in()`
- Load subscription object using EDD Recurring: `new EDD_Subscription( $subscription_id )`
- Verify subscription exists: Check if subscription object is valid
- Verify user owns the subscription: Compare subscription's customer ID with current user's customer ID
- Verify subscription can be cancelled: Check subscription status and `can_cancel` property
- Get EDD account page URL:
  - Build manually using EDD account page setting: `edd_get_option( 'purchase_page' )` or account page URL
  - Construct account page URL: `get_permalink( edd_get_option( 'purchase_page' ) )` or use `edd_get_recurring_subscription_cancel_url()` pattern
  - If EDD Recurring has account page setting, use that; otherwise construct from EDD account page
- Generate WordPress nonce:
  - **Important**: Generate nonce the same way EDD Recurring does it so it validates correctly
  - Check EDD Recurring source code for the exact nonce action used
  - Typically: `wp_create_nonce( 'edd-recurring-cancel-' . $subscription_id )` or similar
  - Verify nonce action matches EDD Recurring's validation in their cancel handler
  - If unsure, check EDD Recurring plugin code for `wp_verify_nonce()` calls related to cancellation
- Build cancellation URL manually:
  - Format: `{account_page_url}?action=details&subscription_id={id}&edd_action=cancel_subscription&sub_id={id}&_wpnonce={nonce}&block=1`
  - Ensure all parameters match EDD Recurring's expected format
- Return response: `array( 'success' => true, 'cancel_url' => $cancel_url )`

**Error Handling**:
- Return 401 if user is not logged in
- Return 403 if user doesn't own subscription
- Return 404 if subscription doesn't exist
- Return 400 if subscription cannot be cancelled (e.g., already cancelled, lifetime subscription)
- Return appropriate error message in response body

## User Experience

### Default View

1. User navigates to Subscriptions tab
2. "Active" filter is automatically selected
3. Only active subscriptions are displayed
4. User can switch to "Inactive" to see cancelled/expired subscriptions

### Filter Switching

1. User clicks "Inactive" tab
2. Inactive subscriptions are displayed immediately (no loading state needed)
3. User clicks "Active" tab
4. Filter is reapplied, showing only active subscriptions

### Subscription Actions

1. User clicks "Details" button
   - Open subscription details modal
   - Fetch subscription details via REST API
   - Display detailed subscription information in modal
   - Show loading state while fetching
   - Handle errors gracefully

2. User clicks "Cancel Subscription" button (active subscriptions only)
   - Open confirmation dialog
   - User confirms cancellation by clicking "Cancel Subscription" in dialog
   - Show loading state in dialog (replace description with spinner)
   - Make REST API call to `POST /edd-sl-account/v1/subscriptions/{id}/cancel-url`
   - API validates subscription and generates cancel URL server-side
   - On success, redirect to `cancel_url` from API response
   - On error, replace description with error message and show "Try Again" and "Contact Support" buttons
   - User completes cancellation on EDD account page
   - User returns to dashboard (page reload will refresh subscription list with updated state)

## Edge Cases

### No Subscriptions

- Show empty state message
- Apply to both "Active" and "Inactive" filters

### Subscription Status Variations

- Handle all EDD Recurring subscription statuses gracefully
- Display appropriate badge color for each status
- Default to gray badge if status is unknown

### Cancellation Restrictions

- Some subscriptions may not be cancellable (e.g., lifetime, already cancelled)
- Hide "Cancel Subscription" button if `can_cancel` is false
- API endpoint validates subscription can be cancelled before generating URL
- If subscription cannot be cancelled, API returns error (400 status) with appropriate message
- Display API error message in confirmation dialog if cancellation URL request fails

### Renewal Date Handling

- For expired/cancelled subscriptions, show expiration date instead of renewal date
- Handle subscriptions without renewal dates (lifetime subscriptions)
- Display "Never expires" or similar for lifetime subscriptions

## Testing Considerations

1. Verify active/inactive filter logic is correct
2. Test with no subscriptions
3. Test with only active subscriptions
4. Test with only inactive subscriptions
5. Test with mixed active and inactive subscriptions
6. Verify all subscription statuses display correctly
7. Test responsive layout (1 column on mobile, 2 columns on desktop)
8. Test cancel subscription flow:
   - Click "Cancel Subscription" button
   - Verify dialog opens with correct title and description
   - Confirm cancellation by clicking "Cancel Subscription" in dialog
   - Verify loading state is shown on button
   - Verify REST API call is made to `/edd-sl-account/v1/subscriptions/{id}/cancel-url`
   - Verify API validates subscription ownership
   - Verify API returns cancel_url in response
   - Verify redirect to EDD cancellation URL (check URL contains correct subscription_id, nonce, and parameters)
   - Verify user is redirected to EDD account page
   - Test that cancellation completes on EDD page
   - Verify subscription list updates when user returns to dashboard
9. Test cancel URL API endpoint:
   - Test with valid subscription (should return cancel_url)
   - Test with subscription user doesn't own (should return 403)
   - Test with non-existent subscription (should return 404)
   - Test with subscription that cannot be cancelled (should return 400 with error message)
   - Test with unauthenticated user (should return 401)
   - Verify nonce is generated server-side and not exposed in frontend
   - Verify cancel_url format matches EDD's expected format
10. Test cancel subscription error handling:
    - Simulate API failure (network error, 500 error, etc.)
    - Verify error message replaces description in dialog
    - Verify "Try Again" button appears and resets dialog to initial state
    - Verify "Contact Support" button appears and links to support page
    - Verify "Close" button is always visible and closes dialog
    - Test that clicking "Try Again" clears error state and restarts flow
10. Test subscription details modal:
    - Click "Details" button on subscription card
    - Verify modal opens
    - Verify loading state is shown while fetching
    - Verify subscription details are displayed correctly
    - Verify discount information displays correctly (if applicable)
    - Verify "Cancel Subscription" button appears in modal footer (if active)
    - Test error handling (simulate API failure)
    - Verify modal closes on outside click
    - Verify modal closes on "Close" button
11. Test with subscriptions that cannot be cancelled
12. Test renewal date formatting for different date formats
13. Test subscription details modal with different subscription statuses
14. Verify subscription details modal updates after cancellation

