import { useState, useEffect } from 'react';
import { Popover, PopoverContent, PopoverTrigger } from './ui/popover';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Separator } from './ui/separator';
import { apiService } from '../lib/api-service';
import { useNavigate } from '@tanstack/react-router';
import { LoadingSpinner } from './LoadingSpinner';

export function LicensesPopover({ productId, productName, disabled = false }) {
  const [open, setOpen] = useState(false);
  const [licenses, setLicenses] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [copiedLicenseId, setCopiedLicenseId] = useState(null);
  const navigate = useNavigate();

  useEffect(() => {
    if (open && licenses.length === 0 && !loading && !disabled) {
      fetchLicenses();
    }
  }, [open, disabled]);

  const fetchLicenses = async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiService.getProductLicenses(productId);
      setLicenses(data.licenses || []);
    } catch (err) {
      console.error('Failed to fetch licenses:', err);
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

  const handleManageClick = () => {
    setOpen(false);
    navigate({ to: '/licenses', search: { product: productId } });
  };

  return (
    <Popover open={open && !disabled} onOpenChange={(newOpen) => !disabled && setOpen(newOpen)}>
      <PopoverTrigger asChild>
        <Button variant="outline" size="sm" disabled={disabled}>
          View Licenses
        </Button>
      </PopoverTrigger>
      <PopoverContent className="w-80" align="end">
        <div className="space-y-4">
          <div>
            <h4 className="font-semibold mb-2">{productName}</h4>
            {loading ? (
              <div className="py-4">
                <LoadingSpinner size="sm" />
              </div>
            ) : error ? (
              <p className="text-sm text-destructive">{error}</p>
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

