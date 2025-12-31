# Orders Screen Specification

## Overview

The Orders screen displays a customer's purchase history with filtering capabilities. It provides quick access to order details and invoices.

## Default Behavior

**Recent Orders (Default)**:
- Show only orders placed within the last 12 months
- Filter is applied automatically on initial load
- "Recent" tab is selected by default

**All Orders**:
- Show all orders regardless of date
- Available via "All" tab filter

## UI Components

### Header Section

- **Title**: "Orders" (large, bold)
- **Description**: "View your recent orders." (muted text)

### Filter Tabs

Use shadcn `<Tabs>` component for filter switching:

- **Recent** (default, selected)
  - Shows orders from the last 12 months
  - Active state: Blue background (`#2F4C84`), white text
  - Inactive state: White background, dark gray text

- **All**
  - Shows all orders regardless of date
  - Active state: Blue background (`#2F4C84`), white text
  - Inactive state: White background, dark gray text

### Order Cards

Each `OrderCard` uses shadcn `<Card>` component:

**Card Layout**:
- White background with subtle border
- Responsive grid: `grid-cols-1 md:grid-cols-2 gap-6`

**Card Content**:
- **Order ID**: Display format "Order: {order_number}" (e.g., "Order: DLX-305")
  - Bold, dark gray text
  - Left-aligned

- **Status**: Order status badge (e.g., "Completed", "Pending", "Processing")
  - Use shadcn `<Badge>` component
  - Right-aligned
  - Status colors:
    - Completed: Green (`bg-green-600`)
    - Pending: Yellow/Orange (`bg-yellow-600`)
    - Processing: Blue (`bg-blue-600`)
    - Failed/Cancelled: Red (`bg-red-600`)

- **Date**: Purchase date
  - Format: "Month Day, Year" (e.g., "December 3, 2025")
  - Left-aligned, below Order ID
  - Muted text color

- **Total**: Order total amount
  - Format: Currency symbol + amount (e.g., "$29.00")
  - Right-aligned, below Status
  - Dark gray text

- **Action Links**: Two links at the bottom of the card
  - "View Order Details" - Link to order details page
  - "View Invoice" - Link to invoice/download receipt
  - Use `<Button variant="link">` from shadcn
  - Blue text color, hover underline

## Data Requirements

### PHP Data Structure

Orders should be included in the bootstrapped JSON data via `wp_localize_script`:

```php
'orders' => Functions::get_orders_data(),
```

### Order Data Structure

Each order object should contain:

```javascript
{
  id: number,              // Order ID
  order_number: string,    // Order number (e.g., "DLX-305")
  date: string,           // ISO date string (e.g., "2025-12-03T00:00:00")
  total: string,          // Formatted total (e.g., "$29.00")
  status: string,         // Order status (e.g., "completed", "pending")
  details_url: string,    // URL to order details page
  invoice_url: string,    // URL to invoice/download receipt
}
```

### Recent Orders Filter Logic

**Default Filter (Recent)**:
- Calculate date 12 months ago from current date
- Filter orders where `order.date >= (current_date - 12 months)`
- Apply filter in JavaScript on initial render

**All Orders Filter**:
- Show all orders without date filtering

## Implementation Details

### Component Structure

```
<OrdersRoute>
  ├── Header Section
  │     ├── Title
  │     └── Description
  ├── Filter Tabs (shadcn Tabs)
  │     ├── Recent Tab
  │     └── All Tab
  └── Order Cards Grid
        └── <OrderCard /> (for each order)
              ├── Order ID
              ├── Status Badge
              ├── Date
              ├── Total
              └── Action Links
```

### State Management

- Use `useState` for filter selection ("recent" or "all")
- Filter orders based on selected tab
- Calculate 12-month cutoff date in component

### Date Filtering Logic

```javascript
const twelveMonthsAgo = new Date();
twelveMonthsAgo.setMonth(twelveMonthsAgo.getMonth() - 12);

const recentOrders = orders.filter(order => {
  const orderDate = new Date(order.date);
  return orderDate >= twelveMonthsAgo;
});
```

### Empty States

**No Recent Orders**:
- Display message: "No recent orders found."
- Muted text, centered

**No Orders (All Tab)**:
- Display message: "No orders found."
- Muted text, centered

## Styling

### Layout

- Container: Full width with padding
- Grid: `grid grid-cols-1 md:grid-cols-2 gap-6` for order cards
- Spacing: `mb-6` between header and tabs, `mb-6` between tabs and cards

### Typography

- Title: `text-2xl font-bold mb-2`
- Description: `text-muted-foreground`
- Order ID: `font-medium`
- Date/Total: `text-sm text-muted-foreground`

### Cards

- Use shadcn `<Card>`, `<CardHeader>`, `<CardContent>` components
- Border: Subtle gray border
- Padding: Default shadcn card padding
- Hover: Subtle shadow on hover (optional)

## API Requirements

### No Additional API Calls Needed

- All order data is bootstrapped via `wp_localize_script`
- No on-demand fetching required
- Links to order details and invoices use existing WordPress/EDD URLs

## PHP Functions

### Functions::get_orders_data()

Should return an array of order objects with the following structure:

```php
array(
  array(
    'id'          => 305,
    'order_number' => 'DLX-305',
    'date'        => '2025-12-03T00:00:00',
    'total'       => '$29.00',
    'status'      => 'completed',
    'details_url' => 'https://example.com/orders/305/',
    'invoice_url' => 'https://example.com/orders/305/invoice/',
  ),
  // ... more orders
)
```

**Status Mapping**:
- Map EDD order statuses to display-friendly labels:
  - `complete` → "Completed"
  - `pending` → "Pending"
  - `processing` → "Processing"
  - `failed` → "Failed"
  - `refunded` → "Refunded"
  - `cancelled` → "Cancelled"

**Date Formatting**:
- Use ISO 8601 format for dates in JSON
- Format for display in JavaScript: `new Date(order.date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })`

**Total Formatting**:
- Format currency in PHP using `edd_currency_filter()` and `edd_format_amount()`
- Include currency symbol and proper formatting

## User Experience

### Default View

1. User navigates to Orders tab
2. "Recent" filter is automatically selected
3. Only orders from last 12 months are displayed
4. User can switch to "All" to see complete order history

### Filter Switching

1. User clicks "All" tab
2. All orders are displayed immediately (no loading state needed)
3. User clicks "Recent" tab
4. Filter is reapplied, showing only recent orders

### Order Actions

1. User clicks "View Order Details"
   - Navigate to order details page (external link)
   - Opens in same window (or new tab based on link target)

2. User clicks "View Invoice"
   - Navigate to invoice/download page (external link)
   - Opens in same window (or new tab based on link target)

## Edge Cases

### No Orders

- Show empty state message
- Apply to both "Recent" and "All" filters

### Orders Spanning Multiple Years

- Recent filter should correctly calculate 12-month window
- Handle timezone considerations if needed

### Order Status Variations

- Handle all EDD order statuses gracefully
- Display appropriate badge color for each status
- Default to gray badge if status is unknown

## Testing Considerations

1. Verify 12-month filter calculation is correct
2. Test with orders at the boundary (exactly 12 months ago)
3. Test with no orders
4. Test with orders older than 12 months (should not show in Recent)
5. Verify all order statuses display correctly
6. Test responsive layout (1 column on mobile, 2 columns on desktop)
7. Verify links to order details and invoices work correctly

