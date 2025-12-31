import { useState, useEffect } from 'react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from './ui/dialog';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Separator } from './ui/separator';
import { Key } from 'lucide-react';
import { apiService } from '../lib/api-service';
import { LoadingSpinner } from './LoadingSpinner';

export function BundledLicensesModal({
  bundleId,
  bundleName,
  bundledProductIds,
  disabled = false,
}) {
  const [open, setOpen] = useState(false);
  const [licenses, setLicenses] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [copiedLicenseId, setCopiedLicenseId] = useState(null);

  useEffect(() => {
    if (open && licenses.length === 0 && !loading && !disabled) {
      fetchBundleLicenses();
    }
  }, [open, disabled]);

  const fetchBundleLicenses = async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiService.getBundleLicenses(bundleId);
      setLicenses(data.licenses || []);
    } catch (err) {
      console.error('Failed to fetch bundle licenses:', err);
      setError(err.message || 'Failed to load licenses');
    } finally {
      setLoading(false);
    }
  };

  const copyToClipboard = async (text, licenseId) => {
    try {
      // Use modern Clipboard API if available.
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        // Fallback for older browsers or non-secure contexts.
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
          document.execCommand('copy');
        } catch (err) {
          console.error('Fallback copy failed:', err);
        }
        document.body.removeChild(textArea);
      }

      // Show visual feedback.
      setCopiedLicenseId(licenseId);
      setTimeout(() => {
        setCopiedLicenseId(null);
      }, 2000);
    } catch (err) {
      console.error('Failed to copy to clipboard:', err);
    }
  };

  const handleClose = () => {
    setOpen(false);
  };

  const handleTryAgain = () => {
    setError(null);
    fetchBundleLicenses();
  };

  return (
    <>
      <Button
        variant="default"
        size="sm"
        disabled={disabled}
        className="flex items-center gap-2 w-full @[400px]:w-auto"
        onClick={() => !disabled && setOpen(true)}
      >
        <Key className="h-4 w-4" />
        View Licenses
      </Button>
      <Dialog open={open && !disabled} onOpenChange={(newOpen) => !disabled && setOpen(newOpen)}>
        <DialogContent className="max-w-3xl max-h-[80vh] flex flex-col">
          <DialogHeader>
            <DialogTitle>{bundleName}</DialogTitle>
          </DialogHeader>
          <div className="flex-1 overflow-y-auto pr-2">
            {loading ? (
              <div className="py-8 flex items-center justify-center">
                <LoadingSpinner size="sm" />
              </div>
            ) : error ? (
              <div className="py-4 space-y-3">
                <p className="text-sm text-destructive">{error}</p>
                <Button
                  variant="outline"
                  size="sm"
                  onClick={handleTryAgain}
                  className="w-full sm:w-auto"
                >
                  Try Again
                </Button>
              </div>
            ) : licenses.length === 0 ? (
              <p className="text-sm text-muted-foreground py-4">
                No licenses found for this bundle.
              </p>
            ) : (
              <div className="space-y-6">
                {licenses.map((productGroup, groupIndex) => (
                  <div key={productGroup.product_id} className="space-y-3">
                    {groupIndex > 0 && <Separator className="my-4" />}
                    <h3 className="font-semibold text-lg mb-3">
                      {productGroup.product_name}
                    </h3>
                    {productGroup.licenses && productGroup.licenses.length > 0 ? (
                      <div className="space-y-4">
                        {productGroup.licenses.map((license, licenseIndex) => (
                          <div key={license.id} className="space-y-3">
                            {licenseIndex > 0 && <Separator />}
                            <div className="space-y-3">
                              {/* License Key */}
                              <div>
                                <label className="text-xs font-medium text-muted-foreground mb-1 block">
                                  License Key
                                </label>
                                <div className="flex gap-2">
                                  <Input
                                    readOnly
                                    value={license.key}
                                    className="font-mono text-xs flex-1"
                                  />
                                  <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => copyToClipboard(license.key, license.id)}
                                  >
                                    {copiedLicenseId === license.id ? 'Copied!' : 'Copy'}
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
                                Activations: {license.activation_count} /{' '}
                                {license.activation_limit === 0
                                  ? 'Unlimited'
                                  : license.activation_limit}
                              </div>

                              {/* Expiration Date */}
                              {license.is_lifetime ? (
                                <div className="text-xs text-muted-foreground">
                                  Lifetime license
                                </div>
                              ) : license.expiration_date ? (
                                <div className="text-xs text-muted-foreground">
                                  Expires:{' '}
                                  {new Date(license.expiration_date).toLocaleDateString()}
                                </div>
                              ) : null}
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <p className="text-xs text-muted-foreground">
                        No licenses found for this product.
                      </p>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
          <DialogFooter>
            <Button
              variant="outline"
              onClick={handleClose}
              className="bg-gray-700 hover:bg-gray-800 hover:text-white text-white border-gray-700"
            >
              Close
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}

