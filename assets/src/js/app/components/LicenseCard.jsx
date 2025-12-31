import { Card, CardHeader, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Key, Package } from 'lucide-react';
import { useState } from 'react';
import { useSelect, useDispatch } from '@wordpress/data';
import { UpgradesDialog } from './UpgradesDialog';
import { ManageSitesDialog } from './ManageSitesDialog';
import { apiService } from '../lib/api-service';
import { STORE_NAME, store } from '../store';

export function LicenseCard({ license }) {
  const [copied, setCopied] = useState(false);
  const [sitesOpen, setSitesOpen] = useState(false);
  const [upgradesOpen, setUpgradesOpen] = useState(false);

  // Get current license from store (may have been updated).
  // Use store object directly for consistency.
  const currentLicense = useSelect(
    (select) => select(store || STORE_NAME).getLicenseById(license.id),
    [license.id]
  ) || license;

  // Get dispatch function to update store.
  // Try using store object directly first, fallback to store name.
  const { updateLicense } = useDispatch(store || STORE_NAME);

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

  const handleSiteDeactivated = async () => {
    // Fetch updated license data from API and update the global store.
    try {
      const data = await apiService.getLicenseActivations(currentLicense.id);
      
      // Get updated activation count from API.
      const newActivationCount = data.license?.activation_count ?? data.sites?.length ?? 0;
      
      // Calculate status based on activation count (0 = inactive, >= 1 = active).
      // Only override status if license is not expired or disabled.
      let newStatus = data.license?.status ?? currentLicense.status;
      if (newStatus !== 'expired' && newStatus !== 'disabled') {
        newStatus = newActivationCount >= 1 ? 'active' : 'inactive';
      }
      
      // Create updated license object with new activation count and calculated status.
      const updatedLicense = {
        ...currentLicense,
        activation_count: newActivationCount,
        status: newStatus,
      };
      
      // Update the license in the global store.
      // This will automatically trigger re-renders in all components using this license.
      updateLicense(updatedLicense);
    } catch (err) {
      console.error('Failed to refresh license data:', err);
    }
  };

  return (
    <Card className="@container">
      <CardHeader className="pb-0">
        <div className="flex items-center justify-between gap-2 flex-wrap">
          <CardTitle>{currentLicense.product_name}</CardTitle>
          {currentLicense.is_bundle_license && (
            <Badge variant="secondary" className="flex items-center gap-1">
              <Package className="h-3 w-3" />
              Bundle
            </Badge>
          )}
        </div>
      </CardHeader>
      <CardContent className="space-y-4">
        {/* License Key */}
        <div>
          <label className="text-sm font-medium mb-2 block">
            License Key:
          </label>
          <div className="flex flex-col @[400px]:flex-row gap-2">
            <div className="flex-1 relative">
              <Key className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
              <Input
                readOnly
                value={currentLicense.key}
                className="font-mono text-sm pl-10"
              />
            </div>
            <Button
              variant="outline"
              size="sm"
              onClick={() => copyToClipboard(currentLicense.key)}
              className="w-full @[400px]:w-auto"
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
              currentLicense.status === 'active'
                ? 'default'
                : currentLicense.status === 'expired'
                ? 'destructive'
                : 'secondary'
            }
            className={
              currentLicense.status === 'active' ? 'bg-green-600 hover:bg-green-700' : ''
            }
          >
            {currentLicense.status.charAt(0).toUpperCase() + currentLicense.status.slice(1)}
          </Badge>
        </div>

        {/* Activations */}
        <div className="text-sm">
          <span className="font-medium">Activations:</span>{' '}
          <span className="text-muted-foreground">
            {currentLicense.activation_count} / {currentLicense.activation_limit === 0 ? 'Unlimited' : currentLicense.activation_limit}
          </span>
        </div>

        {/* Expiration */}
        <div className="text-sm">
          <span className="font-medium">Expires:</span>{' '}
          <span className="text-muted-foreground">
            {currentLicense.is_lifetime
              ? 'Never'
              : currentLicense.expiration_date
              ? new Date(currentLicense.expiration_date).toLocaleDateString('en-US', {
                  month: 'long',
                  day: 'numeric',
                  year: 'numeric',
                })
              : 'N/A'}
          </span>
        </div>

        {/* Action Buttons */}
        <div className="flex flex-col @[400px]:grid @[400px]:grid-cols-2 gap-3 pt-2">
          <Button
            variant="default"
            onClick={handleManageSites}
            className="w-full @[400px]:flex-1"
            disabled={currentLicense.activation_count === 0}
          >
            Manage Sites
          </Button>
          {currentLicense.has_upgrades && (
            <Button
              variant="default"
              onClick={handleViewUpgrades}
              className="w-full @[400px]:flex-1 bg-green-600 hover:bg-green-700 text-white"
            >
              View Upgrades
            </Button>
          )}
        </div>
      </CardContent>

      {/* Manage Sites Dialog */}
      <ManageSitesDialog
        license={currentLicense}
        open={sitesOpen}
        onOpenChange={setSitesOpen}
        onSiteDeactivated={handleSiteDeactivated}
      />

      {/* Upgrades Dialog */}
      <UpgradesDialog
        license={currentLicense}
        open={upgradesOpen}
        onOpenChange={setUpgradesOpen}
      />
    </Card>
  );
}

