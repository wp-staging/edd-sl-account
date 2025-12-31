# Products Screen Implementation Plan

## Overview

The Products screen is the default landing page for users after login. It provides immediate access to downloads and license keys through a product-first interface.

## Goals

1. Display all active products the user has purchased
2. Provide the most relevant download link (handling multiple subscriptions)
3. Show license summary at a glance
4. Enable quick access to license keys via inline popover
5. Minimize clicks to complete primary tasks (download + get license key)

---

## Data Structure

### Bootstrapped Data (PHP)

Uses real EDD functions to gather product and license data:

```php
/**
 * Get products data for the current user.
 *
 * @return array Products array with license summaries and download URLs.
 */
function edd_sl_account_get_products_data() {
    $user_id = get_current_user_id();
    
    if ( ! $user_id ) {
        return array();
    }
    
    // Get all products the user has purchased.
    $products = edd_get_users_purchased_products( $user_id, 'complete' );
    
    if ( ! $products ) {
        return array();
    }
    
    $products_data = array();
    
    foreach ( $products as $product ) {
        $product_id = $product->ID;
        
        // Get license summary for this product.
        $license_summary = edd_sl_account_get_license_summary( $product_id, $user_id );
        
        // Get the most relevant download URL.
        $download_url = edd_sl_account_get_download_url( $product_id, $user_id );
        
        // Get subscription info if EDD Recurring is active.
        $subscription_info = edd_sl_account_get_subscription_info( $product_id, $user_id );
        
        $products_data[] = array(
            'id'                  => $product_id,
            'name'                => get_the_title( $product_id ),
            'slug'                => $product->post_name,
            'download_id'         => $product_id,
            'license_count'       => $license_summary['total'],
            'active_license_count' => $license_summary['active'],
            'expired_license_count' => $license_summary['expired'],
            'download_url'        => $download_url,
            'has_subscription'    => ! empty( $subscription_info ),
            'subscription_id'     => $subscription_info['id'] ?? null,
            'subscription_status' => $subscription_info['status'] ?? null,
        );
    }
    
    return $products_data;
}

/**
 * Get license summary for a product.
 *
 * @param int $product_id Product ID.
 * @param int $user_id    User ID.
 * @return array License summary counts.
 */
function edd_sl_account_get_license_summary( $product_id, $user_id ) {
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return array(
            'total'   => 0,
            'active'  => 0,
            'expired' => 0,
        );
    }
    
    // Get all licenses for this product and user.
    $licenses = edd_software_licensing()->get_license_keys_of_user( 
        $user_id, 
        $product_id, 
        'any',
        true // Include child licenses.
    );
    
    $summary = array(
        'total'   => count( $licenses ),
        'active'  => 0,
        'expired' => 0,
    );
    
    foreach ( $licenses as $license ) {
        $status = $license->status;
        if ( 'active' === $status ) {
            $summary['active']++;
        } elseif ( 'expired' === $status ) {
            $summary['expired']++;
        }
    }
    
    return $summary;
}

/**
 * Get subscription info for a product.
 *
 * @param int $product_id Product ID.
 * @param int $user_id    User ID.
 * @return array|false Subscription info or false.
 */
function edd_sl_account_get_subscription_info( $product_id, $user_id ) {
    if ( ! function_exists( 'edd_get_user_subscriptions' ) ) {
        return false;
    }
    
    $subscriptions = edd_get_user_subscriptions( 
        $user_id, 
        array(
            'product_id' => $product_id,
            'status'     => 'active',
        ) 
    );
    
    if ( empty( $subscriptions ) ) {
        return false;
    }
    
    // Get the most recently renewed subscription.
    usort( $subscriptions, function( $a, $b ) {
        return strtotime( $b->renewal_date ) - strtotime( $a->renewal_date );
    } );
    
    $latest = $subscriptions[0];
    
    return array(
        'id'     => $latest->id,
        'status' => $latest->status,
    );
}
```

**Output to JavaScript using wp_localize_script():**

In the shortcode method, after enqueuing the script:

```php
public function edd_sl_account_shortcode( $atts ) {
    // Enqueue scripts and styles.
    wp_enqueue_script(
        'edd-sl-account',
        EDD_SL_ACCOUNT_URL . 'assets/build/js/main.js',
        array(),
        EDD_SL_ACCOUNT_VER,
        true
    );

    wp_enqueue_style(
        'edd-sl-account',
        EDD_SL_ACCOUNT_URL . 'assets/build/css/main.css',
        array(),
        EDD_SL_ACCOUNT_VER
    );

    // Localize script with data.
    wp_localize_script(
        'edd-sl-account',
        'edd_sl_account',
        array(
            'products'  => edd_sl_account_get_products_data(),
            'api_nonce' => wp_create_nonce( 'wp_rest' ),
            'api_url'   => rest_url( 'edd-sl-account/v1' ),
        )
    );

    // Return the container div for React to mount to.
    return '<div data-edd-sl-account-app></div>';
}
```

This creates a `window.edd_sl_account` object automatically via WordPress's script localization.

### On-Demand API Data (React)

When user clicks "View Licenses" popover:

```javascript
// Fetch detailed license data for this product
GET /wp-json/edd-sl-account/v1/products/{product_id}/licenses

Response:
{
  licenses: [
    {
      id: 1,
      key: "abc123-def456-ghi789",
      status: "active", // active, expired, disabled
      activation_count: 2,
      activation_limit: 5,
      expiration_date: "2025-12-31",
      product_id: 123,
      product_name: "Plugin Name"
    }
  ]
}
```

---

## Real EDD Data Structures

### Product Object (from `edd_get_users_purchased_products()`)

Returns `WP_Post` objects with standard WordPress post properties:
- `ID` - Product/Download ID
- `post_title` - Product name
- `post_name` - Product slug
- `post_date` - Publication date

### License Object (from `edd_software_licensing()->get_license_keys_of_user()`)

Returns `EDD_SL_License` objects with properties:
- `ID` - License ID
- `license_key` - The license key string
- `status` - License status ('active', 'expired', 'disabled', 'inactive')
- `activation_count` - Number of active activations
- `activation_limit` - Maximum allowed activations
- `expiration` - Unix timestamp of expiration (null if lifetime)
- `is_lifetime` - Boolean indicating lifetime license
- `download_id` - Associated product ID
- `user_id` - License owner user ID
- `parent` - Parent license ID (for bundle child licenses)

### Order Object (from `edd_get_orders()`)

Returns `EDD\Orders\Order` objects with properties:
- `id` - Order ID
- `date_created` - Order creation date
- `customer_id` - Customer ID
- `status` - Order status
- `total` - Order total

### Subscription Object (from `edd_get_user_subscriptions()`)

Returns `EDD_Subscription` objects with properties:
- `id` - Subscription ID
- `status` - Subscription status
- `product_id` - Product ID
- `parent_payment_id` - Original payment ID
- `renewal_date` - Next renewal date
- `expiration` - Expiration date

---

## Download Link Logic

### Determining "Latest" Download Link

When a user has multiple subscriptions or purchases for the same product, we need to determine the most relevant download link.

**Priority Order:**

1. **Active subscription with latest renewal**
   - If user has an active subscription, use the subscription's download link
   - Prefer the most recently renewed subscription

2. **Latest purchase**
   - If no active subscription, use the most recent purchase's download link
   - Sort by purchase date (newest first)

3. **Any valid purchase**
   - Fallback to any purchase that grants download access

**PHP Implementation:**

```php
/**
 * Get the most relevant download URL for a product.
 *
 * Uses real EDD functions to determine the best download link.
 *
 * @param int $product_id Product ID.
 * @param int $user_id    User ID.
 * @return string|false Download URL or false if none available.
 */
function edd_sl_account_get_download_url( $product_id, $user_id ) {
    // 1. Check for active subscriptions first (EDD Recurring).
    if ( function_exists( 'edd_get_user_subscriptions' ) ) {
        $subscriptions = edd_get_user_subscriptions( 
            $user_id, 
            array(
                'product_id' => $product_id,
                'status'     => 'active',
            ) 
        );
        
        if ( ! empty( $subscriptions ) ) {
            // Sort by renewal date, newest first.
            usort( $subscriptions, function( $a, $b ) {
                $date_a = isset( $a->renewal_date ) ? strtotime( $a->renewal_date ) : 0;
                $date_b = isset( $b->renewal_date ) ? strtotime( $b->renewal_date ) : 0;
                return $date_b - $date_a;
            } );
            
            $latest_subscription = $subscriptions[0];
            $payment_id = isset( $latest_subscription->parent_payment_id ) 
                ? $latest_subscription->parent_payment_id 
                : $latest_subscription->id;
            
            // Get download URL using the subscription's payment ID.
            $download_url = edd_get_download_file_url( 
                $product_id, 
                $user_id, 
                $payment_id 
            );
            
            if ( $download_url ) {
                return $download_url;
            }
        }
    }
    
    // 2. Check for latest purchase/order.
    // Get all orders for the user.
    $customer = edd_get_customer_by( 'user_id', $user_id );
    
    if ( ! $customer ) {
        return false;
    }
    
    // Get orders that contain this product.
    $orders = edd_get_orders( array(
        'customer_id' => $customer->id,
        'status__in'  => edd_get_complete_order_statuses(),
        'number'      => 999,
        'type'        => 'sale',
    ) );
    
    $product_orders = array();
    
    foreach ( $orders as $order ) {
        // Check if this order contains the product.
        $order_items = edd_get_order_items( array(
            'order_id'   => $order->id,
            'product_id' => $product_id,
        ) );
        
        if ( ! empty( $order_items ) ) {
            $product_orders[] = $order;
        }
    }
    
    if ( ! empty( $product_orders ) ) {
        // Sort by date created, newest first.
        usort( $product_orders, function( $a, $b ) {
            return strtotime( $b->date_created ) - strtotime( $a->date_created );
        } );
        
        $latest_order = $product_orders[0];
        
        // Get download URL using the order ID.
        $download_url = edd_get_download_file_url( 
            $product_id, 
            $user_id, 
            $latest_order->id 
        );
        
        if ( $download_url ) {
            return $download_url;
        }
    }
    
    return false;
}
```

---

## Component Structure

### ProductsView Component

```jsx
// assets/src/js/app/routes/products.jsx

import { useState, useEffect } from 'react';
import { ProductCard } from '../components/ProductCard';

export function ProductsRoute() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    // Get products from localized script data.
    // wp_localize_script creates window.edd_sl_account automatically.
    const data = window.edd_sl_account || {};
    setProducts(data.products || []);
    setLoading(false);
  }, []);

  if (loading) {
    return <div>Loading products...</div>;
  }

  if (products.length === 0) {
    return (
      <div className="text-center py-12">
        <p className="text-muted-foreground">No products found.</p>
      </div>
    );
  }

  return (
    <div>
      <h2 className="text-2xl font-bold mb-6">Products</h2>
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {products.map((product) => (
          <ProductCard key={product.id} product={product} />
        ))}
      </div>
    </div>
  );
}
```

### ProductCard Component

```jsx
// assets/src/js/app/components/ProductCard.jsx

import { Card, CardHeader, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { LicensesPopover } from './LicensesPopover';

export function ProductCard({ product }) {
  const licenseCount = product.active_license_count || 0;
  const hasLicenses = licenseCount > 0;

  const handleDownload = () => {
    if (product.download_url) {
      window.location.href = product.download_url;
    }
  };

  return (
    <Card>
      <CardHeader>
        <CardTitle>{product.name}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {/* Download Button */}
        <Button 
          onClick={handleDownload}
          className="w-full"
          disabled={!product.download_url}
        >
          Download
        </Button>

        {/* License Summary */}
        {hasLicenses && (
          <div className="flex items-center justify-between">
            <Badge variant="secondary">
              {licenseCount} {licenseCount === 1 ? 'license' : 'licenses'}
            </Badge>
            <LicensesPopover productId={product.id} productName={product.name} />
          </div>
        )}

        {!hasLicenses && (
          <p className="text-sm text-muted-foreground">No licenses</p>
        )}
      </CardContent>
    </Card>
  );
}
```

### LicensesPopover Component

```jsx
// assets/src/js/app/components/LicensesPopover.jsx

import { useState, useEffect } from 'react';
import { Popover, PopoverContent, PopoverTrigger } from './ui/popover';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Separator } from './ui/separator';
import { apiService } from '../lib/api-service';
import { useNavigate } from '@tanstack/react-router';

export function LicensesPopover({ productId, productName }) {
  const [open, setOpen] = useState(false);
  const [licenses, setLicenses] = useState([]);
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();

  useEffect(() => {
    if (open && licenses.length === 0) {
      fetchLicenses();
    }
  }, [open]);

  const fetchLicenses = async () => {
    setLoading(true);
    try {
      const data = await apiService.getProductLicenses(productId);
      setLicenses(data.licenses || []);
    } catch (error) {
      console.error('Failed to fetch licenses:', error);
    } finally {
      setLoading(false);
    }
  };

  const copyToClipboard = (text) => {
    navigator.clipboard.writeText(text);
    // Could add toast notification here.
  };

  const handleManageClick = () => {
    setOpen(false);
    navigate({ to: '/licenses', search: { product: productId } });
  };

  return (
    <Popover open={open} onOpenChange={setOpen}>
      <PopoverTrigger asChild>
        <Button variant="outline" size="sm">
          View Licenses
        </Button>
      </PopoverTrigger>
      <PopoverContent className="w-80" align="end">
        <div className="space-y-4">
          <div>
            <h4 className="font-semibold mb-2">{productName}</h4>
            {loading ? (
              <p className="text-sm text-muted-foreground">Loading licenses...</p>
            ) : licenses.length === 0 ? (
              <p className="text-sm text-muted-foreground">No licenses found.</p>
            ) : (
              <div className="space-y-4">
                {licenses.map((license) => (
                  <div key={license.id} className="space-y-2">
                    <Separator />
                    <div className="space-y-2">
                      {/* License Key */}
                      <div>
                        <label className="text-xs text-muted-foreground">License Key</label>
                        <div className="flex gap-2">
                          <Input
                            readOnly
                            value={license.key}
                            className="font-mono text-xs"
                          />
                          <Button
                            variant="outline"
                            size="sm"
                            onClick={() => copyToClipboard(license.key)}
                          >
                            Copy
                          </Button>
                        </div>
                      </div>

                      {/* Status */}
                      <div className="flex items-center gap-2">
                        <span className="text-xs text-muted-foreground">Status:</span>
                        <Badge
                          variant={
                            license.status === 'active'
                              ? 'default'
                              : license.status === 'expired'
                              ? 'destructive'
                              : 'secondary'
                          }
                        >
                          {license.status}
                        </Badge>
                      </div>

                      {/* Activation Count */}
                      <div className="text-xs text-muted-foreground">
                        Activations: {license.activation_count} / {license.activation_limit}
                      </div>

                      {/* Expiration Date */}
                      {license.is_lifetime ? (
                        <div className="text-xs text-muted-foreground">
                          Lifetime license
                        </div>
                      ) : license.expiration_date ? (
                        <div className="text-xs text-muted-foreground">
                          Expires: {new Date(license.expiration_date).toLocaleDateString()}
                        </div>
                      ) : null}
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Manage Link */}
          {licenses.length > 0 && (
            <div>
              <Separator />
              <Button
                variant="link"
                className="w-full justify-start p-0 h-auto"
                onClick={handleManageClick}
              >
                Manage Licenses →
              </Button>
            </div>
          )}
        </div>
      </PopoverContent>
    </Popover>
  );
}
```

---

## API Service Module

### API Service Structure

```jsx
// assets/src/js/app/lib/api-service.js

// Get API base URL and nonce from bootstrapped data.
const API_BASE = window.edd_sl_account?.api_url || '/wp-json/edd-sl-account/v1';
const API_NONCE = window.edd_sl_account?.api_nonce || '';

export const apiService = {
  /**
   * Get licenses for a specific product.
   *
   * Uses WordPress REST API with proper nonce authentication.
   *
   * @param {number} productId Product ID.
   * @returns {Promise<Object>} License data.
   */
  async getProductLicenses(productId) {
    const response = await fetch(`${API_BASE}/products/${productId}/licenses`, {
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
        error.message || `Failed to fetch licenses: ${response.statusText}`
      );
    }

    return response.json();
  },
};
```

---

## PHP REST API Endpoint

### Register Endpoint

```php
// In includes/class-api.php or similar

add_action( 'rest_api_init', function() {
    register_rest_route( 'edd-sl-account/v1', '/products/(?P<id>\d+)/licenses', array(
        'methods'             => 'GET',
        'callback'            => array( $this, 'get_product_licenses' ),
        'permission_callback' => array( $this, 'check_user_permission' ),
        'args'                => array(
            'id' => array(
                'required' => true,
                'type'     => 'integer',
            ),
        ),
    ) );
} );

/**
 * Get licenses for a specific product.
 *
 * Uses real EDD Software Licensing functions.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
public function get_product_licenses( $request ) {
    $product_id = absint( $request->get_param( 'id' ) );
    $user_id    = get_current_user_id();

    if ( ! $user_id ) {
        return new WP_Error( 'unauthorized', 'User not logged in.', array( 'status' => 401 ) );
    }

    // Verify user has access to this product.
    if ( ! edd_has_user_purchased( $user_id, $product_id ) ) {
        return new WP_Error( 'forbidden', 'User does not have access to this product.', array( 'status' => 403 ) );
    }

    // Check if Software Licensing is active.
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return rest_ensure_response( array(
            'licenses' => array(),
        ) );
    }

    // Get licenses for this product and user using EDD SL function.
    $licenses = edd_software_licensing()->get_license_keys_of_user( 
        $user_id, 
        $product_id, 
        'any',
        true // Include child licenses.
    );

    $formatted_licenses = array();
    
    foreach ( $licenses as $license ) {
        // Skip child licenses in the main list (they're included in parent).
        if ( $license->parent > 0 ) {
            continue;
        }
        
        $expiration = $license->expiration;
        $expiration_date = null;
        
        if ( $expiration && ! $license->is_lifetime ) {
            $expiration_date = date( 'Y-m-d', $expiration );
        }
        
        $formatted_licenses[] = array(
            'id'               => $license->ID,
            'key'              => $license->license_key,
            'status'           => $license->status,
            'activation_count' => $license->activation_count,
            'activation_limit' => $license->activation_limit,
            'expiration_date'  => $expiration_date,
            'is_lifetime'      => $license->is_lifetime,
            'product_id'       => $product_id,
            'product_name'     => get_the_title( $product_id ),
        );
    }

    return rest_ensure_response( array(
        'licenses' => $formatted_licenses,
    ) );
}

/**
 * Check if user has permission to access API.
 *
 * @return bool
 */
public function check_user_permission() {
    return is_user_logged_in();
}
```

---

## Data Flow

### Initial Load

1. PHP shortcode enqueues script and uses `wp_localize_script()` to pass data
2. WordPress automatically creates `window.edd_sl_account` object with localized data
3. React mounts and reads `window.edd_sl_account.products` from localized script
4. ProductsView renders ProductCard components
5. Each ProductCard shows download button and license summary

### Popover Interaction

1. User clicks "View Licenses" button
2. Popover opens (initially empty or loading state)
3. `useEffect` triggers API call to fetch licenses
4. API service calls REST endpoint
5. PHP validates user access and returns license data
6. LicensesPopover renders license list
7. User can copy license keys or navigate to Licenses tab

---

## Edge Cases

### No Download URL Available

- Disable download button
- Show tooltip or message explaining why
- Could indicate subscription expired or purchase revoked

### Multiple Subscriptions

- PHP calculates "latest" download URL using priority logic
- Always use most recently renewed active subscription
- Fallback to latest purchase if no active subscription

### No Licenses

- Show "No licenses" message instead of badge
- Hide "View Licenses" button
- Product card still shows download button

### API Error

- Show error message in popover
- Allow user to retry
- Log error for debugging

### Expired Licenses Only

- Show license count badge (including expired)
- Popover shows all licenses with status badges
- Expired licenses clearly marked with destructive badge variant

---

## Styling Notes

- Use shadcn Card for product cards
- Grid layout: 1 column mobile, 2 columns tablet, 3 columns desktop
- Popover positioned to right side of trigger button
- License key displayed in monospace font for readability
- Status badges use semantic colors (green for active, red for expired)
- Consistent spacing using Tailwind utilities

---

## Testing Checklist

- [ ] Products display correctly from bootstrapped data
- [ ] Download link works for single purchase
- [ ] Download link uses latest subscription when multiple exist
- [ ] License summary badge shows correct count
- [ ] Popover opens and closes correctly
- [ ] License data loads on popover open
- [ ] Copy to clipboard works for license keys
- [ ] "Manage Licenses" link navigates to Licenses tab
- [ ] Empty states handled (no products, no licenses)
- [ ] Error states handled (API failures)
- [ ] Responsive layout works on mobile/tablet/desktop

