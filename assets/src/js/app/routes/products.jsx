import { useSelect } from '@wordpress/data';
import { ProductCard } from '../components/ProductCard';
import { LoadingSpinner } from '../components/LoadingSpinner';
import { STORE_NAME, store } from '../store';

export function ProductsRoute() {
  // Get products from the global store.
  // Use store object directly for consistency.
  const products = useSelect((select) => {
    return select(store || STORE_NAME).getProducts();
  }, []);

  const loading = products.length === 0 && window.edd_sl_account?.products?.length === 0;

  if (loading) {
    return (
      <div className="flex items-center justify-center py-12">
        <LoadingSpinner />
      </div>
    );
  }

  if (products.length === 0) {
    return (
      <div className="text-center py-12">
        <p className="text-muted-foreground">No products found.</p>
      </div>
    );
  }

  return (
    <>
      <h2 className="text-2xl font-bold mb-6">Products</h2>
      <div className="space-y-4">
        {products.map((product) => (
          <ProductCard key={product.id} product={product} />
        ))}
      </div>
    </>
  );
}

