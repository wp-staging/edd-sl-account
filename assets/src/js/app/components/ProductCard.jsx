import { Card, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { LicensesPopover } from './LicensesPopover';

export function ProductCard({ product }) {
  const licenseCount = product.license_count || 0;
  const hasLicenses = licenseCount > 0;

  const handleDownload = () => {
    if (product.download_url) {
      window.location.href = product.download_url;
    }
  };

  return (
    <Card>
      <CardContent className="pt-6">
        <div className="flex items-center justify-between">
          <div className="flex-1">
            <CardTitle className="mb-2">{product.name}</CardTitle>
            {/* Status/Purchase info */}
            <p className="text-sm text-muted-foreground">
              {product.has_subscription && product.subscription_purchase_date
                ? `Purchased ${new Date(product.subscription_purchase_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })}${product.version ? ` • v${product.version}` : ''}`
                : product.version
                ? `v${product.version}`
                : 'Never Expires'}
            </p>
          </div>
          <div className="flex items-center gap-3">
            {/* Download Button */}
            <div className={!product.download_url ? 'opacity-50' : ''}>
              <Button
                onClick={handleDownload}
                disabled={!product.download_url}
                variant="outline"
              >
                Download
              </Button>
            </div>

            {/* License Summary - Always visible, grayed out if no licenses */}
            <div className={`flex items-center gap-2 ${!hasLicenses ? 'opacity-50' : ''}`}>
              <LicensesPopover 
                productId={product.id} 
                productName={product.name}
                disabled={!hasLicenses}
              />
            </div>
          </div>
        </div>
      </CardContent>
    </Card>
  );
}

