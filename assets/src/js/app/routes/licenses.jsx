import { useState, useEffect } from 'react';
import { useSelect } from '@wordpress/data';
import { LicenseCard } from '../components/LicenseCard';
import { LoadingSpinner } from '../components/LoadingSpinner';
import { STORE_NAME, store } from '../store';

export function LicensesRoute() {
  const [filteredLicenses, setFilteredLicenses] = useState([]);
  const [selectedProduct, setSelectedProduct] = useState('all');

  // Get licenses from the global store.
  // Use store object directly for consistency.
  const licenses = useSelect((select) => {
    return select(store || STORE_NAME).getLicenses();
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
      name: license?.product_name.split(' - ')[0] || '', // Get base product name.
    };
  });

  // Loading state is no longer needed since data comes from store.
  const loading = licenses.length === 0 && window.edd_sl_account?.licenses?.length === 0;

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
      <div className="mb-6">
        <label htmlFor="product-filter" className="text-sm font-medium block mb-2">
          Product:
        </label>
        <select
          id="product-filter"
          value={selectedProduct}
          onChange={(e) => setSelectedProduct(e.target.value)}
          className="px-3 py-2 border border-gray-300 rounded-md bg-white text-sm inline-block w-auto min-w-[200px]"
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
