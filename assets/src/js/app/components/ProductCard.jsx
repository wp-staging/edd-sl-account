import { Card, CardTitle, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Download, Package } from 'lucide-react';
import { LicensesPopover } from './LicensesPopover';
import { BundledLicensesModal } from './BundledLicensesModal';

export function ProductCard({ product }) {
  const licenseCount = product.license_count || 0;
  const hasLicenses = licenseCount > 0;
  const isBundle = product.is_bundle || false;
  const isBundledProduct = product.is_bundled_product || false;
  const parentBundleName = product.parent_bundle_name || null;

  const handleDownload = () => {
    if (product.download_url) {
      window.location.href = product.download_url;
    }
  };

  return (
    <Card className="@container">
      <CardContent className="pt-6">
        <div className="flex flex-col @[400px]:flex-row items-start @[400px]:items-center justify-between gap-4">
          <div className="flex-1 min-w-0">
            <div className="flex items-center gap-2 mb-2 flex-wrap">
              <CardTitle className="mb-0">{product.name}</CardTitle>
              {isBundle && (
                <Badge variant="secondary" className="flex items-center gap-1">
                  <Package className="h-3 w-3" />
                  Bundle
                </Badge>
              )}
              {isBundledProduct && (
                <Badge variant="outline" className="text-xs">
                  Part of {parentBundleName}
                </Badge>
              )}
            </div>
            {/* Status/Purchase info */}
            <p className="text-sm text-muted-foreground">
              {product.has_subscription && product.subscription_purchase_date
                ? `Purchased ${new Date(product.subscription_purchase_date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })}${product.version ? ` • v${product.version}` : ''}`
                : product.version
                ? `v${product.version}`
                : 'Never Expires'}
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-3 w-full @[400px]:w-auto">
            {/* Download Button */}
            <Button
              onClick={handleDownload}
              disabled={!product.download_url}
              variant="default"
              className="flex items-center gap-2 w-full @[400px]:w-auto"
            >
              <Download className="h-4 w-4" />
              Download
            </Button>

            {/* License Summary - Always visible, grayed out if no licenses */}
            <div className={`${!hasLicenses ? 'opacity-50' : ''} w-full @[400px]:w-auto`}>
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
            </div>
          </div>
        </div>
      </CardContent>
    </Card>
  );
}

