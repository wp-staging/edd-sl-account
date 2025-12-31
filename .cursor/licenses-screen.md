# Licenses Screen Implementation Plan

## Overview

The Licenses screen is the primary control center for license management. It provides a comprehensive view of all licenses with filtering capabilities and management actions.

## Goals

1. Display all licenses the user owns across all products
2. Provide product filtering to narrow down licenses
3. Show complete license information at a glance
4. Enable quick license key copying
5. Provide access to site management and upgrade options
6. Support both parent and child licenses (bundle products)

---

## Data Structure

### Bootstrapped Data (PHP)

Uses real EDD Software Licensing functions to gather all licenses:

```php
/**
 * Get all licenses data for the current user.
 *
 * @return array Licenses array with product and license details.
 */
public static function get_licenses_data() {
    // WordPress core function.
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return array();
    }

    // Check if EDD Software Licensing is active.
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return array();
    }

    // EDD Software Licensing function: Get all licenses for this user.
    $licenses = edd_software_licensing()->get_license_keys_of_user(
        $user_id,
        0, // All products.
        'any', // All statuses.
        true // Include child licenses.
    );

    if ( ! $licenses ) {
        return array();
    }

    $licenses_data = array();

    foreach ( $licenses as $license ) {
        // Skip child licenses in the main list (they're included in parent).
        if ( $license->parent > 0 ) {
            continue;
        }

        $expiration      = $license->expiration;
        $expiration_date = null;

        if ( $expiration && ! $license->is_lifetime ) {
            $expiration_date = date( 'Y-m-d', $expiration );
        }

        // Get product name with price variation if applicable.
        $product_name = get_the_title( $license->download_id ); // WordPress core function.
        
        // If there's a price_id, append the price variation name.
        if ( ! empty( $license->price_id ) && edd_has_variable_prices( $license->download_id ) ) {
            $prices = edd_get_variable_prices( $license->download_id );
            if ( isset( $prices[ $license->price_id ] ) ) {
                $price_name = $prices[ $license->price_id ]['name'];
                $product_name .= ' - ' . $price_name;
            }
        }

        $licenses_data[] = array(
            'id'               => $license->ID,
            'key'              => $license->license_key,
            'status'           => $license->status,
            'activation_count' => $license->activation_count,
            'activation_limit' => $license->activation_limit,
            'expiration_date'  => $expiration_date,
            'is_lifetime'      => $license->is_lifetime,
            'product_id'       => $license->download_id,
            'product_name'     => $product_name,
            'price_id'         => $license->price_id,
        );
    }

    return $licenses_data;
}
```

**Output to JavaScript using wp_localize_script():**

In the shortcode method, add licenses data:

```php
wp_localize_script(
    'edd-sl-account',
    'edd_sl_account',
    array(
        'products'  => Functions::get_products_data(),
        'licenses'  => Functions::get_licenses_data(),
        'api_nonce' => wp_create_nonce( 'wp_rest' ),
        'api_url'   => rest_url( 'edd-sl-account/v1' ),
    )
);
```

### On-Demand API Data (React)

When user clicks "Manage Sites" button, fetch activated sites:

```javascript
// Fetch activated sites for a license
GET /wp-json/edd-sl-account/v1/licenses/{license_id}/activations

Response:
{
  sites: [
    {
      id: 1,
      site_name: "https://example.com",
      activated: 1,
      is_local: 0
    },
    {
      id: 2,
      site_name: "https://another-site.com",
      activated: 1,
      is_local: 0
    }
  ]
}
```

When user clicks "View Upgrades" button, fetch available upgrade options:

```javascript
// Fetch available upgrades for a license
GET /wp-json/edd-sl-account/v1/licenses/{license_id}/upgrades

Response:
{
  upgrades: [
    {
      upgrade_id: 0,
      download_id: 123,
      price_id: 2,
      name: "Comment Edit Pro - Agency",
      description: "(250 sites, yearly renewal)",
      price: "$75.93", // Prorated price (if proration enabled)
      base_price: "$101.24", // Base price before proration
      is_prorated: true, // Whether proration is enabled for this upgrade
      expiration_date: "2026-12-03"
    },
    {
      upgrade_id: 1,
      download_id: 123,
      price_id: 3,
      name: "Comment Edit Pro - Business",
      description: "(10 sites, yearly renewal)",
      price: "$50.00", // Full price (proration not enabled)
      base_price: "$50.00",
      is_prorated: false,
      expiration_date: "2026-12-03"
    }
  ]
}
```

**Checkout URL Format:**

EDD Software Licensing provides a helper function `edd_sl_get_license_upgrade_url()` that generates the correct checkout URL. The format uses:

```
/checkout?edd_action=sl_license_upgrade&license_id={license_id}&upgrade_id={upgrade_id}
```

When this URL is accessed, EDD SL automatically:
1. Validates the upgrade
2. Adds the upgrade item to the cart
3. Redirects to checkout

**Note:** The upgrade URL can also be generated in PHP and passed to the frontend, or generated client-side using the same format.

**Proration:**

EDD Software Licensing automatically calculates prorated upgrade costs using `edd_sl_get_license_upgrade_cost()`. This function:

1. Checks if the upgrade path has `pro_rated` enabled
2. If enabled, calculates prorated cost based on:
   - **Cost-based proration**: `new_price - old_price` (default)
   - **Time-based proration**: Based on time remaining on the current license (if configured in EDD SL settings)
3. Applies any discounts specified in the upgrade path
4. Returns the final upgrade cost

The API endpoint uses this function to return the prorated price, so the frontend always displays the correct upgrade cost without needing to calculate it manually.

---

## Real EDD Data Structures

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
- `price_id` - Price ID for variable pricing
- `user_id` - License owner user ID
- `parent` - Parent license ID (for bundle child licenses)

### Product Name with Price Variation

For variable pricing products, the license name should include the price variation:
- Example: "Comment Edit Pro - Hobbyist (3 sites, yearly)"
- Format: `{Product Name} - {Price Name} ({Activation Limit} sites, {Period})`

---

## Component Structure

### LicensesView Component

```jsx
// assets/src/js/app/routes/licenses.jsx

import { useState, useEffect } from 'react';
import { LicenseCard } from '../components/LicenseCard';
import { LoadingSpinner } from '../components/LoadingSpinner';

export function LicensesRoute() {
  const [licenses, setLicenses] = useState([]);
  const [filteredLicenses, setFilteredLicenses] = useState([]);
  const [loading, setLoading] = useState(true);
  const [selectedProduct, setSelectedProduct] = useState('all');

  useEffect(() => {
    // Get licenses from localized script data.
    const data = window.edd_sl_account || {};
    const allLicenses = data.licenses || [];
    setLicenses(allLicenses);
    setFilteredLicenses(allLicenses);
    setLoading(false);
  }, []);

  useEffect(() => {
    if (selectedProduct === 'all') {
      setFilteredLicenses(licenses);
    } else {
      const productId = parseInt(selectedProduct, 10);
      setFilteredLicenses(
        licenses.filter((license) => license.product_id === productId)
      );
    }
  }, [selectedProduct, licenses]);

  // Get unique products for filter dropdown.
  const products = Array.from(
    new Set(licenses.map((license) => license.product_id))
  ).map((productId) => {
    const license = licenses.find((l) => l.product_id === productId);
    return {
      id: productId,
      name: license.product_name.split(' - ')[0], // Get base product name.
    };
  });

  if (loading) {
    return (
      <div className="flex items-center justify-center py-12">
        <LoadingSpinner />
      </div>
    );
  }

  return (
    <>
      <div className="mb-6">
        <h2 className="text-2xl font-bold mb-2">Licenses</h2>
        <p className="text-muted-foreground">
          View your active licenses and upgrade.
        </p>
      </div>

      {/* Product Filter */}
      <div className="mb-6 flex items-center gap-3">
        <label htmlFor="product-filter" className="text-sm font-medium">
          Product:
        </label>
        <select
          id="product-filter"
          value={selectedProduct}
          onChange={(e) => setSelectedProduct(e.target.value)}
          className="px-3 py-2 border border-gray-300 rounded-md bg-white text-sm"
        >
          <option value="all">All Products</option>
          {products.map((product) => (
            <option key={product.id} value={product.id}>
              {product.name}
            </option>
          ))}
        </select>
      </div>

      {/* License Cards */}
      {filteredLicenses.length === 0 ? (
        <div className="text-center py-12">
          <p className="text-muted-foreground">No licenses found.</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {filteredLicenses.map((license) => (
            <LicenseCard key={license.id} license={license} />
          ))}
        </div>
      )}
    </>
  );
}
```

### LicenseCard Component

```jsx
// assets/src/js/app/components/LicenseCard.jsx

import { Card, CardHeader, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Key } from 'lucide-react';
import { useState } from 'react';
import { UpgradesDialog } from './UpgradesDialog';
import { ManageSitesDialog } from './ManageSitesDialog';

export function LicenseCard({ license }) {
  const [copied, setCopied] = useState(false);
  const [sitesOpen, setSitesOpen] = useState(false);
  const [upgradesOpen, setUpgradesOpen] = useState(false);

  const copyToClipboard = async (text) => {
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        // Fallback for older browsers.
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
      }

      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch (err) {
      console.error('Failed to copy to clipboard:', err);
    }
  };

  const handleManageSites = () => {
    setSitesOpen(true);
  };

  const handleViewUpgrades = () => {
    setUpgradesOpen(true);
  };

  return (
    <Card>
      <CardHeader>
        <CardTitle>{license.product_name}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {/* License Key */}
        <div>
          <label className="text-sm font-medium mb-2 block">
            License Key:
          </label>
          <div className="flex gap-2">
            <div className="flex-1 relative">
              <Key className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
              <Input
                readOnly
                value={license.key}
                className="font-mono text-sm pl-10"
              />
            </div>
            <Button
              variant="outline"
              size="sm"
              onClick={() => copyToClipboard(license.key)}
            >
              {copied ? 'Copied!' : 'Copy'}
            </Button>
          </div>
        </div>

        {/* Status */}
        <div className="flex items-center gap-2">
          <span className="text-sm font-medium">Status:</span>
          <Badge
            variant={
              license.status === 'active'
                ? 'default'
                : license.status === 'expired'
                ? 'destructive'
                : 'secondary'
            }
            className={
              license.status === 'active' ? 'bg-green-600 hover:bg-green-700' : ''
            }
          >
            {license.status.charAt(0).toUpperCase() + license.status.slice(1)}
          </Badge>
        </div>

        {/* Activations */}
        <div className="text-sm">
          <span className="font-medium">Activations:</span>{' '}
          <span className="text-muted-foreground">
            {license.activation_count} / {license.activation_limit}
          </span>
        </div>

        {/* Expiration */}
        <div className="text-sm">
          <span className="font-medium">Expires:</span>{' '}
          <span className="text-muted-foreground">
            {license.is_lifetime
              ? 'Never'
              : license.expiration_date
              ? new Date(license.expiration_date).toLocaleDateString('en-US', {
                  month: 'long',
                  day: 'numeric',
                  year: 'numeric',
                })
              : 'N/A'}
          </span>
        </div>

        {/* Action Buttons */}
        <div className="flex gap-3 pt-2">
          <Button
            variant="default"
            onClick={handleManageSites}
            className="flex-1"
          >
            Manage Sites
          </Button>
          <Button
            variant="outline"
            onClick={handleViewUpgrades}
            className="flex-1"
          >
            View Upgrades
          </Button>
        </div>
      </CardContent>

      {/* Manage Sites Dialog */}
      <ManageSitesDialog
        license={license}
        open={sitesOpen}
        onOpenChange={setSitesOpen}
      />

      {/* Upgrades Dialog */}
      <UpgradesDialog
        license={license}
        open={upgradesOpen}
        onOpenChange={setUpgradesOpen}
      />
    </Card>
  );
}
```

### UpgradesDialog Component

```jsx
// assets/src/js/app/components/UpgradesDialog.jsx

import { useState, useEffect } from 'react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from './ui/dialog';
import { Card, CardHeader, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { apiService } from '../lib/api-service';
import { LoadingSpinner } from './LoadingSpinner';

export function UpgradesDialog({ license, open, onOpenChange }) {
  const [upgrades, setUpgrades] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (open && upgrades.length === 0) {
      fetchUpgrades();
    }
  }, [open]);

  const fetchUpgrades = async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiService.getLicenseUpgrades(license.id);
      setUpgrades(data.upgrades || []);
    } catch (err) {
      console.error('Failed to fetch upgrades:', err);
      setError(err.message || 'Failed to load upgrades');
    } finally {
      setLoading(false);
    }
  };

  const handleUpgrade = (upgrade) => {
    // Use EDD Software Licensing upgrade URL format.
    // EDD SL uses 'edd_action=sl_license_upgrade' which automatically:
    // 1. Validates the upgrade
    // 2. Adds the upgrade item to the cart via edd_sl_add_upgrade_to_cart()
    // 3. Redirects to checkout
    const checkoutUrl = `${window.edd_sl_account?.checkout_url || '/checkout'}?edd_action=sl_license_upgrade&license_id=${license.id}&upgrade_id=${upgrade.upgrade_id}`;
    
    // Navigate to checkout page.
    window.location.href = checkoutUrl;
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-2xl max-h-[80vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Upgrade License</DialogTitle>
        </DialogHeader>

        {loading ? (
          <div className="py-8">
            <LoadingSpinner />
          </div>
        ) : error ? (
          <p className="text-sm text-destructive">{error}</p>
        ) : upgrades.length === 0 ? (
          <p className="text-sm text-muted-foreground">
            No upgrades available for this license.
          </p>
        ) : (
          <div className="space-y-4">
            {upgrades.map((upgrade) => (
              <Card key={upgrade.upgrade_id}>
                <CardHeader>
                  <CardTitle>{upgrade.name}</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="flex items-center justify-between">
                    <div className="space-y-1">
                      <p className="text-sm text-muted-foreground">
                        {upgrade.description}
                      </p>
                      <p className="text-sm">
                        <span className="font-medium">Expires:</span>{' '}
                        {upgrade.expiration_date
                          ? new Date(upgrade.expiration_date).toLocaleDateString(
                              'en-US',
                              {
                                month: 'long',
                                day: 'numeric',
                                year: 'numeric',
                              }
                            )
                          : 'Never'}
                      </p>
                    </div>
                    <div className="text-right space-y-2">
                      <div>
                        <div className="text-2xl font-bold">
                          {upgrade.price}
                        </div>
                        {upgrade.is_prorated && upgrade.price !== upgrade.base_price && (
                          <div className="text-xs text-muted-foreground line-through">
                            {upgrade.base_price}
                          </div>
                        )}
                        {upgrade.is_prorated && (
                          <div className="text-xs text-green-600 font-medium">
                            Prorated
                          </div>
                        )}
                      </div>
                      <Button
                        variant="default"
                        onClick={() => handleUpgrade(upgrade)}
                      >
                        Upgrade License
                      </Button>
                    </div>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        )}
      </DialogContent>
    </Dialog>
  );
}
```

### ManageSitesDialog Component

```jsx
// assets/src/js/app/components/ManageSitesDialog.jsx

import { useState, useEffect } from 'react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from './ui/dialog';
import { Button } from './ui/button';
import { apiService } from '../lib/api-service';
import { LoadingSpinner } from './LoadingSpinner';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from './ui/alert-dialog';

export function ManageSitesDialog({ license, open, onOpenChange }) {
  const [sites, setSites] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [deactivatingSiteId, setDeactivatingSiteId] = useState(null);
  const [confirmDialogOpen, setConfirmDialogOpen] = useState(false);
  const [siteToDeactivate, setSiteToDeactivate] = useState(null);

  useEffect(() => {
    if (open && sites.length === 0) {
      fetchSites();
    }
  }, [open]);

  const fetchSites = async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiService.getLicenseActivations(license.id);
      setSites(data.sites || []);
    } catch (err) {
      console.error('Failed to fetch sites:', err);
      setError(err.message || 'Failed to load sites');
    } finally {
      setLoading(false);
    }
  };

  const handleDeactivateClick = (site) => {
    setSiteToDeactivate(site);
    setConfirmDialogOpen(true);
  };

  const handleDeactivateConfirm = async () => {
    if (!siteToDeactivate) return;

    setDeactivatingSiteId(siteToDeactivate.id);
    setConfirmDialogOpen(false);

    try {
      await apiService.deactivateSite(license.id, siteToDeactivate.id);
      // Refresh sites list after deactivation.
      await fetchSites();
      // Update license activation count in parent if needed.
    } catch (err) {
      console.error('Failed to deactivate site:', err);
      setError(err.message || 'Failed to deactivate site');
    } finally {
      setDeactivatingSiteId(null);
      setSiteToDeactivate(null);
    }
  };

  return (
    <>
      <Dialog open={open} onOpenChange={onOpenChange}>
        <DialogContent className="max-w-2xl">
          <DialogHeader>
            <DialogTitle>Manage Sites</DialogTitle>
          </DialogHeader>

          {loading ? (
            <div className="py-8">
              <LoadingSpinner />
            </div>
          ) : error ? (
            <p className="text-sm text-destructive">{error}</p>
          ) : sites.length === 0 ? (
            <p className="text-sm text-muted-foreground">
              No sites activated for this license.
            </p>
          ) : (
            <div className="space-y-3">
              {sites.map((site) => (
                <div
                  key={site.id}
                  className="flex items-center justify-between p-3 border rounded-lg"
                >
                  <div className="flex-1">
                    <p className="text-sm font-medium">{site.site_name}</p>
                  </div>
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handleDeactivateClick(site)}
                    disabled={deactivatingSiteId === site.id}
                  >
                    {deactivatingSiteId === site.id ? 'Deactivating...' : 'Deactivate'}
                  </Button>
                </div>
              ))}
            </div>
          )}

          <div className="flex justify-end pt-4">
            <Button variant="outline" onClick={() => onOpenChange(false)}>
              Close
            </Button>
          </div>
        </DialogContent>
      </Dialog>

      {/* Confirmation Dialog */}
      <AlertDialog open={confirmDialogOpen} onOpenChange={setConfirmDialogOpen}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Deactivate Site?</AlertDialogTitle>
            <AlertDialogDescription>
              Are you sure you want to deactivate "{siteToDeactivate?.site_name}"? 
              This will free up an activation slot for this license.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <AlertDialogAction onClick={handleDeactivateConfirm}>
              Deactivate
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </>
  );
}
```

---

## Product Name Formatting

### With Price Variation

For variable pricing products, format the license name as:
`{Product Name} - {Price Name} ({Activation Limit} sites, {Period})`

Example: "Comment Edit Pro - Hobbyist (3 sites, yearly)"

### Without Price Variation

For simple products: `{Product Name}`

Example: "QuotesDLX"

---

## API Endpoints

### Get License Activations

```php
register_rest_route(
    'edd-sl-account/v1',
    '/licenses/(?P<id>\d+)/activations',
    array(
        'methods'             => 'GET',
        'callback'            => array( $this, 'get_license_activations' ),
        'permission_callback' => array( $this, 'check_user_permission' ),
        'args'                => array(
            'id' => array(
                'required' => true,
                'type'     => 'integer',
            ),
        ),
    )
);
```

**Implementation:**

```php
/**
 * Get activated sites for a license.
 *
 * Uses real EDD Software Licensing functions.
 *
 * @param \WP_REST_Request $request Request object.
 * @return \WP_REST_Response|\WP_Error
 */
public function get_license_activations( $request ) {
    $license_id = absint( $request->get_param( 'id' ) );
    // WordPress core function.
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return new \WP_Error(
            'unauthorized',
            'User not logged in.',
            array( 'status' => 401 )
        );
    }

    // Check if EDD Software Licensing is active.
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return rest_ensure_response(
            array(
                'sites' => array(),
            )
        );
    }

    // EDD Software Licensing function: Get license object.
    $license = edd_software_licensing()->get_license( $license_id );

    if ( ! $license || (int) $license->user_id !== $user_id ) {
        return new \WP_Error(
            'forbidden',
            'User does not have access to this license.',
            array( 'status' => 403 )
        );
    }

    // EDD Software Licensing: Get activated sites from activations database.
    // Note: get_sites() is private, so we query activations_db directly.
    $args = array(
        'license_id' => $license_id,
        'activated'  => 1,
        'number'     => 999999, // Get all activations.
    );
    $sites = edd_software_licensing()->activations_db->get_activations( $args );

    if ( empty( $sites ) ) {
        return rest_ensure_response(
            array(
                'sites' => array(),
            )
        );
    }

    $formatted_sites = array();

    foreach ( $sites as $site ) {
        // Handle both object and array formats.
        $site_id   = is_object( $site ) ? $site->id : $site['id'];
        $site_name = is_object( $site ) ? $site->site_name : $site['site_name'];
        $activated = is_object( $site ) ? $site->activated : $site['activated'];
        $is_local  = is_object( $site ) ? ( isset( $site->is_local ) ? $site->is_local : 0 ) : ( isset( $site['is_local'] ) ? $site['is_local'] : 0 );

        $formatted_sites[] = array(
            'id'        => $site_id,
            'site_name' => $site_name,
            'activated' => $activated,
            'is_local'  => $is_local,
        );
    }

    return rest_ensure_response(
        array(
            'sites' => $formatted_sites,
        )
    );
}
```

### Deactivate Site

```php
register_rest_route(
    'edd-sl-account/v1',
    '/licenses/(?P<license_id>\d+)/activations/(?P<site_id>\d+)',
    array(
        'methods'             => 'DELETE',
        'callback'            => array( $this, 'deactivate_site' ),
        'permission_callback' => array( $this, 'check_user_permission' ),
        'args'                => array(
            'license_id' => array(
                'required' => true,
                'type'     => 'integer',
            ),
            'site_id'    => array(
                'required' => true,
                'type'     => 'integer',
            ),
        ),
    )
);
```

**Implementation:**

```php
/**
 * Deactivate a site for a license.
 *
 * Uses real EDD Software Licensing functions.
 *
 * @param \WP_REST_Request $request Request object.
 * @return \WP_REST_Response|\WP_Error
 */
public function deactivate_site( $request ) {
    $license_id = absint( $request->get_param( 'license_id' ) );
    $site_id    = absint( $request->get_param( 'site_id' ) );
    // WordPress core function.
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return new \WP_Error(
            'unauthorized',
            'User not logged in.',
            array( 'status' => 401 )
        );
    }

    // Check if EDD Software Licensing is active.
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return new \WP_Error(
            'not_available',
            'Software Licensing is not available.',
            array( 'status' => 503 )
        );
    }

    // EDD Software Licensing function: Get license object.
    $license = edd_software_licensing()->get_license( $license_id );

    if ( ! $license || (int) $license->user_id !== $user_id ) {
        return new \WP_Error(
            'forbidden',
            'User does not have access to this license.',
            array( 'status' => 403 )
        );
    }

    // EDD Software Licensing method: Remove site (deactivate).
    $removed = $license->remove_site( $site_id );

    if ( ! $removed ) {
        return new \WP_Error(
            'deactivation_failed',
            'Failed to deactivate site.',
            array( 'status' => 500 )
        );
    }

    return rest_ensure_response(
        array(
            'success' => true,
            'message' => 'Site deactivated successfully.',
        )
    );
}
```

### Get License Upgrades

```php
register_rest_route(
    'edd-sl-account/v1',
    '/licenses/(?P<id>\d+)/upgrades',
    array(
        'methods'             => 'GET',
        'callback'            => array( $this, 'get_license_upgrades' ),
        'permission_callback' => array( $this, 'check_user_permission' ),
        'args'                => array(
            'id' => array(
                'required' => true,
                'type'     => 'integer',
            ),
        ),
    )
);
```

**Implementation:**

```php
/**
 * Get available upgrades for a license.
 *
 * Uses real EDD Software Licensing functions.
 *
 * @param \WP_REST_Request $request Request object.
 * @return \WP_REST_Response|\WP_Error
 */
public function get_license_upgrades( $request ) {
    $license_id = absint( $request->get_param( 'id' ) );
    // WordPress core function.
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return new \WP_Error(
            'unauthorized',
            'User not logged in.',
            array( 'status' => 401 )
        );
    }

    // Check if EDD Software Licensing is active.
    if ( ! function_exists( 'edd_software_licensing' ) ) {
        return rest_ensure_response(
            array(
                'upgrades' => array(),
            )
        );
    }

    // EDD Software Licensing function: Get license object.
    $license = edd_software_licensing()->get_license( $license_id );

    if ( ! $license || (int) $license->user_id !== $user_id ) {
        return new \WP_Error(
            'forbidden',
            'User does not have access to this license.',
            array( 'status' => 403 )
        );
    }

    // EDD Software Licensing function: Get available upgrade paths.
    $upgrade_paths = edd_sl_get_license_upgrades( $license_id );

    if ( empty( $upgrade_paths ) ) {
        return rest_ensure_response(
            array(
                'upgrades' => array(),
            )
        );
    }

    $formatted_upgrades = array();

    foreach ( $upgrade_paths as $upgrade_id => $path ) {
        $download_id = $path['download_id'];
        $price_id    = isset( $path['price_id'] ) ? $path['price_id'] : null;

        // Get product name with price variation.
        $product_name = get_the_title( $download_id ); // WordPress core function.

        if ( ! empty( $price_id ) && edd_has_variable_prices( $download_id ) ) {
            $prices = edd_get_variable_prices( $download_id );
            if ( isset( $prices[ $price_id ] ) ) {
                $price_name = $prices[ $price_id ]['name'];
                $product_name .= ' - ' . $price_name;
            }
        }

        // Get upgrade cost (automatically calculates proration if enabled).
        // EDD Software Licensing function: Calculates prorated cost if upgrade path has pro_rated enabled.
        $upgrade_cost = edd_sl_get_license_upgrade_cost( $license_id, $upgrade_id );
        $price_formatted = edd_currency_filter( edd_format_amount( $upgrade_cost ) );
        
        // Get base price for comparison (non-prorated).
        if ( is_numeric( $price_id ) ) {
            $base_price = edd_get_price_option_amount( $download_id, $price_id );
        } else {
            $base_price = edd_get_download_price( $download_id );
        }
        $base_price_formatted = edd_currency_filter( edd_format_amount( $base_price ) );
        
        // Check if proration is enabled for this upgrade path.
        $is_prorated = ! empty( $path['pro_rated'] );

        // Get license details for description.
        $description = '';
        
        // Use EDD_SL_Download class to get license details.
        if ( class_exists( 'EDD_SL_Download' ) ) {
            $sl_download = new \EDD_SL_Download( $download_id );
            $activation_limit = $sl_download->get_activation_limit( $price_id );
            $license_length   = $sl_download->get_license_length( $price_id );
            $period           = $sl_download->get_license_period( $price_id );
            
            if ( ! empty( $activation_limit ) && ! empty( $period ) ) {
                $description = sprintf(
                    '(%d sites, %s renewal)',
                    $activation_limit,
                    $period
                );
            }
        }

        // Calculate expiration date (same as current license expiration if pro-rated).
        $expiration_date = null;
        if ( ! empty( $license->expiration ) && ! $license->is_lifetime ) {
            $expiration_date = date( 'Y-m-d', $license->expiration );
        }

        $formatted_upgrades[] = array(
            'upgrade_id'      => $upgrade_id,
            'download_id'     => $download_id,
            'price_id'        => $price_id,
            'name'             => $product_name,
            'description'      => $description,
            'price'            => $price_formatted, // Prorated price (if proration enabled).
            'base_price'       => $base_price_formatted, // Base price before proration.
            'is_prorated'      => $is_prorated, // Whether proration is enabled for this upgrade.
            'expiration_date'  => $expiration_date,
        );
    }

    return rest_ensure_response(
        array(
            'upgrades' => $formatted_upgrades,
        )
    );
}
```

**Checkout URL Helper:**

Add checkout URL to bootstrapped data:

```php
wp_localize_script(
    'edd-sl-account',
    'edd_sl_account',
    array(
        'products'   => Functions::get_products_data(),
        'licenses'   => Functions::get_licenses_data(),
        'api_nonce'  => wp_create_nonce( 'wp_rest' ),
        'api_url'    => rest_url( 'edd-sl-account/v1' ),
        'checkout_url' => edd_get_checkout_uri(), // EDD function: Get checkout page URL.
    )
);
```

---

## API Service Module

### API Service Methods

Add these methods to the existing `api-service.js`:

```javascript
// assets/src/js/app/lib/api-service.js

export const apiService = {
  // ... existing methods ...

  /**
   * Get activated sites for a license.
   *
   * @param {number} licenseId License ID.
   * @returns {Promise<Object>} Sites data.
   */
  async getLicenseActivations(licenseId) {
    const response = await fetch(`${API_BASE}/licenses/${licenseId}/activations`, {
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
        error.message || `Failed to fetch activations: ${response.statusText}`
      );
    }

    return response.json();
  },

  /**
   * Deactivate a site for a license.
   *
   * @param {number} licenseId License ID.
   * @param {number} siteId Site activation ID.
   * @returns {Promise<Object>} Deactivation result.
   */
  async deactivateSite(licenseId, siteId) {
    const response = await fetch(
      `${API_BASE}/licenses/${licenseId}/activations/${siteId}`,
      {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': API_NONCE,
        },
      }
    );

    if (!response.ok) {
      const error = await response.json().catch(() => ({}));
      throw new Error(
        error.message || `Failed to deactivate site: ${response.statusText}`
      );
    }

    return response.json();
  },

  /**
   * Get available upgrades for a license.
   *
   * @param {number} licenseId License ID.
   * @returns {Promise<Object>} Upgrades data.
   */
  async getLicenseUpgrades(licenseId) {
    const response = await fetch(`${API_BASE}/licenses/${licenseId}/upgrades`, {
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
        error.message || `Failed to fetch upgrades: ${response.statusText}`
      );
    }

    return response.json();
  },
};
```

---

## Data Flow

### Initial Load

1. PHP shortcode enqueues script and uses `wp_localize_script()` to pass data
2. WordPress automatically creates `window.edd_sl_account` object with localized data
3. React mounts and reads `window.edd_sl_account.licenses` from localized script
4. LicensesView renders LicenseCard components
5. Product filter dropdown populated from unique products in licenses array

### Filtering

1. User selects product from dropdown
2. `useEffect` filters licenses array by `product_id`
3. LicenseCard components re-render with filtered list

### Actions

1. User clicks "Copy" button
2. License key copied to clipboard
3. Button shows "Copied!" feedback for 2 seconds

4. User clicks "Manage Sites" button
5. ManageSitesDialog modal opens
6. API call fetches activated sites for the license
7. Sites displayed in modal as list items
8. User clicks "Deactivate" button on a site
9. Confirmation dialog appears
10. User confirms deactivation
11. API call deactivates the site
12. Sites list refreshes to show updated activation count

13. User clicks "View Upgrades" button
7. UpgradesDialog modal opens
8. API call fetches available upgrade paths
9. Upgrade options displayed in modal as cards
10. User clicks "Upgrade License" button on an upgrade card
11. Browser navigates to checkout URL with upgrade parameters
12. EDD processes upgrade and adds item to cart

---

## Edge Cases

### No Licenses

- Show empty state message: "No licenses found."
- Hide product filter dropdown

### No Licenses After Filtering

- Show empty state message: "No licenses found for this product."
- Keep product filter visible

### Lifetime Licenses

- Show "Never" for expiration date
- Status badge still shows "Active" if status is active

### Expired Licenses

- Show expiration date in past
- Status badge shows "Expired" with destructive variant (red)
- Action buttons may be disabled or show different actions

### Variable Pricing Products

- Include price variation name in product name
- Format: "Product Name - Price Name"
- Extract base product name for filter dropdown

### Bundle Products

- Only show parent licenses in main list
- Child licenses are included in parent license management

---

## Styling Notes

- Use shadcn Card for license cards
- Grid layout: 1 column mobile, 2 columns tablet/desktop
- License key displayed in monospace font with key icon
- Status badges use semantic colors:
  - Active: Green (`bg-green-600`)
  - Expired: Red (destructive variant)
  - Other: Secondary variant
- Action buttons: "Manage Sites" (default/primary), "View Upgrades" (outline)
- Product filter: Native select dropdown styled with Tailwind
- Manage Sites Dialog: Use shadcn Dialog component
- Site list items: Display in vertical stack with border, site name on left, deactivate button on right
- Confirmation Dialog: Use shadcn AlertDialog for deactivation confirmation
- Upgrades Dialog: Use shadcn Dialog component
- Upgrade cards: Display in vertical stack within dialog
- Consistent spacing using Tailwind utilities

---

## Testing Checklist

- [ ] All licenses display correctly from bootstrapped data
- [ ] Product filter dropdown shows all unique products
- [ ] Filtering by product works correctly
- [ ] "All Products" shows all licenses
- [ ] License key copy functionality works
- [ ] "Copied!" feedback appears after copy
- [ ] Status badges show correct colors
- [ ] Activation counts display correctly
- [ ] Expiration dates format correctly
- [ ] Lifetime licenses show "Never" for expiration
- [ ] Variable pricing products show price variation in name
- [ ] Product filter extracts base product name correctly
- [ ] Empty states handled (no licenses, no filtered results)
- [ ] Responsive layout works on mobile/tablet/desktop
- [ ] "View Upgrades" button opens modal dialog
- [ ] Upgrade options load correctly from API
- [ ] Upgrade cards display with correct pricing and details
- [ ] "Upgrade License" button navigates to checkout with correct parameters
- [ ] Checkout URL includes all required upgrade parameters
- [ ] Modal closes after clicking upgrade button
- [ ] Empty state handled (no upgrades available)
- [ ] Error state handled (API failures)

