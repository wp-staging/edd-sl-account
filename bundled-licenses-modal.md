# Bundled Licenses Modal Specification

## Overview

Create a new modal component (`BundledLicensesModal`) that displays licenses for all products within a bundle. This modal will be shown when a user clicks "View Licenses" on a bundle product in the Products screen.

## Purpose

When a user clicks "View Licenses" on a bundle product (identified by `is_bundle: true`), instead of showing the standard single-product license modal, display a comprehensive modal showing all licenses for all bundled products, grouped by product and sorted alphabetically by product name.

## UI Components

### Modal Structure

Use shadcn/ui `Dialog` component (similar to `LicensesPopover` but for bundles):

- **Dialog Title**: Bundle product name (e.g., "Premium Bundle")
- **Dialog Content**: Scrollable list of licenses grouped by bundled product
- **Dialog Footer**: "Close" button (dark gray background)

### Content Layout

1. **Product Groups**: Each bundled product gets its own section
2. **Product Header**: Product name as a section header (e.g., `<h3>` or styled `<div>`)
3. **License List**: All licenses for that product displayed below the header
4. **Separator**: Visual separator between product groups

### License Display

For each license, display:
- **License Key**: Copyable input field with "Copy" button
- **Status**: Badge (Active, Expired, etc.)
- **Activations**: "X / Y" or "X / Unlimited" format
- **Expiration**: Date or "Lifetime license"

## Data Requirements

### Product Data

The bundle product object contains:
- `id`: Bundle product ID
- `name`: Bundle product name
- `is_bundle`: `true` for bundles
- `bundled_product_ids`: Array of product IDs in the bundle (e.g., `[13, 14, 15]`)

### API Endpoint

**New Endpoint**: `GET /edd-sl-account/v1/bundles/{bundle_id}/licenses`

**Request**:
- `bundle_id`: The bundle product ID

**Response**:
```json
{
  "success": true,
  "licenses": [
    {
      "product_id": 13,
      "product_name": "Product A",
      "licenses": [
        {
          "id": 123,
          "key": "abc-123-def",
          "status": "active",
          "activation_count": 2,
          "activation_limit": 5,
          "expiration_date": "2025-12-31",
          "is_lifetime": false,
          "parent_license_id": null
        }
      ]
    },
    {
      "product_id": 14,
      "product_name": "Product B",
      "licenses": [
        {
          "id": 124,
          "key": "xyz-456-ghi",
          "status": "active",
          "activation_count": 1,
          "activation_limit": 0,
          "expiration_date": null,
          "is_lifetime": true,
          "parent_license_id": null
        }
      ]
    }
  ]
}
```

**Response Structure**:
- Licenses grouped by `product_id`
- Each group contains:
  - `product_id`: The bundled product ID
  - `product_name`: The bundled product name
  - `licenses`: Array of license objects for that product
- Groups sorted alphabetically by `product_name`

## Implementation Details

### Component: `BundledLicensesModal`

**Location**: `assets/src/js/app/components/BundledLicensesModal.jsx`

**Props**:
- `bundleId` (number): The bundle product ID
- `bundleName` (string): The bundle product name
- `bundledProductIds` (array): Array of bundled product IDs
- `open` (boolean): Controls modal visibility
- `onOpenChange` (function): Callback when modal open state changes
- `disabled` (boolean): Whether the button is disabled

**State**:
- `licenses` (array): Grouped licenses data from API
- `loading` (boolean): Loading state
- `error` (string|null): Error message if API call fails
- `copiedLicenseId` (number|null): ID of license key that was just copied

**Methods**:
- `fetchBundleLicenses()`: Fetches licenses for all bundled products
- `copyToClipboard(text, licenseId)`: Copies license key to clipboard
- `handleClose()`: Closes the modal

### API Service Method

**Location**: `assets/src/js/app/lib/api-service.js`

**Method**: `getBundleLicenses(bundleId)`

```javascript
async getBundleLicenses(bundleId) {
  const response = await fetch(`${API_BASE}/bundles/${bundleId}/licenses`, {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-WP-Nonce': API_NONCE,
    },
  });

  if (!response.ok) {
    const error = await response.json().catch(() => ({}));
    throw new Error(
      error.message || `Failed to load bundle licenses: ${response.statusText}`
    );
  }

  return response.json();
}
```

### PHP API Endpoint

**Location**: `includes/API.php`

**Method**: `get_bundle_licenses($request)`

**Route Registration**:
```php
register_rest_route(
  'edd-sl-account/v1',
  '/bundles/(?P<id>\d+)/licenses',
  array(
    'methods'             => 'GET',
    'callback'            => array( $this, 'get_bundle_licenses' ),
    'permission_callback' => array( $this, 'check_permissions' ),
  )
);
```

**Implementation Logic**:
1. Validate user is logged in
2. Get `bundle_id` from request
3. Verify bundle product exists and user has access
4. Get all bundled product IDs from the bundle
5. For each bundled product:
   - Fetch all licenses (including child licenses from bundle parent)
   - Group by product ID
6. Sort groups alphabetically by product name
7. Return formatted response

**Access Check**:
- Verify user has purchased the bundle (direct purchase check)
- Use `edd_has_user_purchased($user_id, $bundle_id)`

**License Retrieval**:
- For each bundled product ID, use similar logic to `get_product_licenses()`:
  - Get direct licenses for the product
  - Get child licenses from bundle parent licenses
  - Merge and deduplicate
  - Format license data

### ProductCard Integration

**Location**: `assets/src/js/app/components/ProductCard.jsx`

**Changes**:
- Import `BundledLicensesModal` component
- Conditionally render `BundledLicensesModal` when `isBundle === true`
- Conditionally render `LicensesPopover` when `isBundle === false`
- Pass `bundledProductIds` prop to `BundledLicensesModal`

**Updated JSX**:
```jsx
{isBundle ? (
  <BundledLicensesModal
    bundleId={product.id}
    bundleName={product.name}
    bundledProductIds={product.bundled_product_ids || []}
    disabled={!hasLicenses}
  />
) : (
  <LicensesPopover
    productId={product.id}
    productName={product.name}
    disabled={!hasLicenses}
  />
)}
```

## User Experience

### Flow

1. User views Products screen
2. User sees a bundle product with "View Licenses" button
3. User clicks "View Licenses"
4. Modal opens showing loading spinner
5. API fetches licenses for all bundled products
6. Modal displays licenses grouped by product, sorted alphabetically
7. User can copy license keys
8. User clicks "Close" to dismiss modal

### Loading State

- Show `LoadingSpinner` component in modal content
- Center spinner vertically and horizontally
- Display "Loading licenses..." text (optional)

### Error State

- Display error message in red text
- Show "Try Again" button to retry API call
- Allow user to close modal

### Empty State

- If no licenses found for any bundled products, display:
  - "No licenses found for this bundle."

### Sorting

- Product groups sorted alphabetically by `product_name` (case-insensitive)
- Within each product group, licenses can be in any order (as returned by API)

## Styling

### Modal

- Use shadcn/ui `Dialog` component
- Max width: `max-w-3xl` (wider than single-product modal to accommodate grouped content)
- Max height: `max-h-[80vh]` with scrollable content
- Padding: Standard shadcn dialog padding

### Product Groups

- Product name: `<h3>` or styled `<div>` with `font-semibold text-lg mb-3`
- Spacing between groups: `space-y-6` or `Separator` component
- License items: Same styling as `LicensesPopover` modal

### License Display

- Match styling from `LicensesPopover` component:
  - License key input: `font-mono text-xs`
  - Status badge: Same variants as existing badges
  - Activation count: `text-xs text-muted-foreground`
  - Expiration: `text-xs text-muted-foreground`

### Close Button

- Match existing "Close" button style: `bg-gray-700 hover:bg-gray-800 text-white border-gray-700`

## Testing Considerations

### Test Cases

1. **Bundle with Multiple Products**:
   - Verify all bundled products are displayed
   - Verify licenses are grouped correctly
   - Verify sorting by product name works

2. **Bundle with No Licenses**:
   - Verify empty state is shown
   - Verify modal can be closed

3. **Bundle with Some Products Having Licenses**:
   - Verify only products with licenses are shown
   - Verify products without licenses are not shown

4. **Loading State**:
   - Verify spinner displays during API call
   - Verify loading state clears after data loads

5. **Error Handling**:
   - Verify error message displays on API failure
   - Verify "Try Again" button works
   - Verify modal can be closed on error

6. **Copy to Clipboard**:
   - Verify license keys can be copied
   - Verify "Copied!" feedback appears
   - Verify feedback clears after 2 seconds

7. **Access Control**:
   - Verify unauthorized users cannot access bundle licenses
   - Verify users who haven't purchased bundle cannot access

8. **Child Licenses**:
   - Verify child licenses from bundle parent are included
   - Verify licenses are not duplicated

## API Security

### Permission Check

- User must be logged in
- User must have purchased the bundle
- Use `edd_has_user_purchased($user_id, $bundle_id)` for validation

### Nonce Verification

- Use WordPress REST API nonce verification
- Nonce passed via `X-WP-Nonce` header

### Data Sanitization

- Sanitize `bundle_id` parameter: `absint()`
- Escape all output data
- Validate product IDs before querying

## Edge Cases

1. **Bundle with No Bundled Products**:
   - Return empty licenses array
   - Display empty state in modal

2. **Bundle Product Deleted**:
   - API should return error if bundle product doesn't exist
   - Frontend should handle error gracefully

3. **Bundled Product Deleted**:
   - Skip deleted products in license retrieval
   - Only show products that still exist

4. **User Has Partial Access**:
   - Only show licenses for products user has access to
   - Hide products without access

5. **Large Number of Products**:
   - Ensure modal is scrollable
   - Consider pagination if needed (future enhancement)

## Future Enhancements

1. **Search/Filter**: Add search box to filter licenses by product name
2. **Expand/Collapse**: Allow collapsing product groups
3. **Bulk Actions**: Select multiple licenses for bulk operations
4. **Export**: Export all bundle licenses to CSV
5. **Pagination**: Paginate if bundle has many products/licenses

