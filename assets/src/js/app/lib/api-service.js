// Get API base URL and nonce from bootstrapped data.
const API_BASE = window.edd_sl_account?.api_url || '/wp-json/edd-sl-account/v1';
const API_NONCE = window.edd_sl_account?.api_nonce || '';

export const apiService = {
  /**
   * Get all account data (products, licenses, orders, subscriptions).
   *
   * @returns {Promise<Object>} Account data.
   */
  async getAccountData() {
    const response = await fetch(`${API_BASE}/account-data`, {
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
        error.message || `Failed to fetch account data: ${response.statusText}`
      );
    }

    return response.json();
  },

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

  /**
   * Get all subscriptions for the current user.
   *
   * @returns {Promise<Object>} Subscriptions data.
   */
  async getSubscriptions() {
    const response = await fetch(`${API_BASE}/subscriptions`, {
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
        error.message || `Failed to fetch subscriptions: ${response.statusText}`
      );
    }

    return response.json();
  },

  /**
   * Get detailed subscription information.
   *
   * @param {number} subscriptionId Subscription ID.
   * @returns {Promise<Object>} Subscription details.
   */
  async getSubscriptionDetails(subscriptionId) {
    const response = await fetch(`${API_BASE}/subscriptions/${subscriptionId}`, {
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
        error.message || `Failed to fetch subscription details: ${response.statusText}`
      );
    }

    return response.json();
  },

  /**
   * Get cancellation URL for a subscription.
   *
   * @param {number} subscriptionId Subscription ID.
   * @param {string} redirectUrl Optional redirect URL after cancellation.
   * @param {string} cancellationReason Optional cancellation reason code.
   * @param {string} customReason Optional custom cancellation reason text.
   * @returns {Promise<Object>} Cancellation URL.
   */
  async getSubscriptionCancelUrl(subscriptionId, redirectUrl = null, cancellationReason = null, customReason = null) {
    const body = {};
    if (redirectUrl) {
      body.redirect_url = redirectUrl;
    }
    if (cancellationReason) {
      body.cancellation_reason = cancellationReason;
    }
    if (customReason) {
      body.custom_reason = customReason;
    }

    const response = await fetch(`${API_BASE}/subscriptions/${subscriptionId}/cancel-url`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': API_NONCE,
      },
      body: JSON.stringify(body),
    });

    if (!response.ok) {
      const error = await response.json().catch(() => ({}));
      throw new Error(
        error.message || `Failed to get cancellation URL: ${response.statusText}`
      );
    }

    return response.json();
  },

  /**
   * Get licenses for all products in a bundle.
   *
   * @param {number} bundleId Bundle product ID.
   * @returns {Promise<Object>} Bundle licenses data grouped by product.
   */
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
  },
};

