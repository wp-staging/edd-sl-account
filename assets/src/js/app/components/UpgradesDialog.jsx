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

