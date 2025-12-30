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
            <LicenseCard
              key={license.id}
              license={license}
              onLicenseUpdate={(updatedLicense) => {
                // Update the license in the licenses array.
                setLicenses((prevLicenses) =>
                  prevLicenses.map((l) =>
                    l.id === updatedLicense.id ? updatedLicense : l
                  )
                );
              }}
            />
          ))}
        </div>
      )}
    </>
  );
}
