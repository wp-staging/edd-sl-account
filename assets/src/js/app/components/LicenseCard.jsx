import { Card, CardHeader, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Key } from 'lucide-react';
import { useState, useEffect } from 'react';
import { UpgradesDialog } from './UpgradesDialog';
import { ManageSitesDialog } from './ManageSitesDialog';
import { apiService } from '../lib/api-service';

export function LicenseCard({ license, onLicenseUpdate }) {
  const [copied, setCopied] = useState(false);
  const [sitesOpen, setSitesOpen] = useState(false);
  const [upgradesOpen, setUpgradesOpen] = useState(false);
  const [currentLicense, setCurrentLicense] = useState(license);

  // Update local state when license prop changes.
  useEffect(() => {
    setCurrentLicense(license);
  }, [license]);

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

  const handleSiteDeactivated = () => {
    // Update local license state with new activation count.
    // Fetch updated license data from API.
    apiService.getLicenseActivations(currentLicense.id)
      .then((data) => {
        const newActivationCount = data.sites?.length || 0;
        const updatedLicense = {
          ...currentLicense,
          activation_count: newActivationCount,
        };
        setCurrentLicense(updatedLicense);
        
        // Notify parent component if callback provided.
        if (onLicenseUpdate) {
          onLicenseUpdate(updatedLicense);
        }
      })
      .catch((err) => {
        console.error('Failed to refresh license data:', err);
      });
  };

  // Use currentLicense state instead of license prop for display.
  const displayLicense = currentLicense;

  return (
    <Card>
      <CardHeader>
        <CardTitle>{displayLicense.product_name}</CardTitle>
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
                value={displayLicense.key}
                className="font-mono text-sm pl-10"
              />
            </div>
            <Button
              variant="outline"
              size="sm"
              onClick={() => copyToClipboard(displayLicense.key)}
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
              displayLicense.status === 'active'
                ? 'default'
                : displayLicense.status === 'expired'
                ? 'destructive'
                : 'secondary'
            }
            className={
              displayLicense.status === 'active' ? 'bg-green-600 hover:bg-green-700' : ''
            }
          >
            {displayLicense.status.charAt(0).toUpperCase() + displayLicense.status.slice(1)}
          </Badge>
        </div>

        {/* Activations */}
        <div className="text-sm">
          <span className="font-medium">Activations:</span>{' '}
          <span className="text-muted-foreground">
            {displayLicense.activation_count} / {displayLicense.activation_limit}
          </span>
        </div>

        {/* Expiration */}
        <div className="text-sm">
          <span className="font-medium">Expires:</span>{' '}
          <span className="text-muted-foreground">
            {displayLicense.is_lifetime
              ? 'Never'
              : displayLicense.expiration_date
              ? new Date(displayLicense.expiration_date).toLocaleDateString('en-US', {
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
        license={displayLicense}
        open={sitesOpen}
        onOpenChange={setSitesOpen}
        onSiteDeactivated={handleSiteDeactivated}
      />

      {/* Upgrades Dialog */}
      <UpgradesDialog
        license={displayLicense}
        open={upgradesOpen}
        onOpenChange={setUpgradesOpen}
      />
    </Card>
  );
}

