import { useEffect, useState } from 'react';
import { Outlet, useNavigate, useRouterState } from '@tanstack/react-router';
import { useDispatch, useSelect } from '@wordpress/data';
import { Tabs, TabsList, TabsTrigger } from './ui/tabs';
import { Package, Key, ShoppingBag, CreditCard } from 'lucide-react';
import { apiService } from '../lib/api-service';
import { store, STORE_NAME } from '../store';

export function DashboardLayout() {
  const navigate = useNavigate();
  const router = useRouterState();
  const [loading, setLoading] = useState(true);
  const { setProducts, setLicenses, setOrders, setSubscriptions } = useDispatch(store);

  // Get data from store to check if anything exists.
  const products = useSelect((select) => select(store || STORE_NAME).getProducts(), []);
  const licenses = useSelect((select) => select(store || STORE_NAME).getLicenses(), []);
  const orders = useSelect((select) => select(store || STORE_NAME).getOrders(), []);
  const subscriptions = useSelect((select) => select(store || STORE_NAME).getSubscriptions(), []);

  // Load all account data on mount.
  useEffect(() => {
    const loadAccountData = async () => {
      setLoading(true);
      try {
        const response = await apiService.getAccountData();
        if (response.success) {
          if (response.products) {
            setProducts(response.products);
          }
          if (response.licenses) {
            setLicenses(response.licenses);
          }
          if (response.orders) {
            setOrders(response.orders);
          }
          if (response.subscriptions) {
            setSubscriptions(response.subscriptions);
          }
        }
      } catch (error) {
        console.error('Failed to load account data:', error);
      } finally {
        setLoading(false);
      }
    };

    loadAccountData();
  }, [setProducts, setLicenses, setOrders, setSubscriptions]);

  // Determine active tab based on current route.
  const getActiveTab = () => {
    const path = router.location.pathname;
    if (path === '/') return 'products';
    if (path === '/licenses') return 'licenses';
    if (path === '/orders') return 'orders';
    if (path === '/subscriptions') {
      // If subscriptions tab doesn't exist, redirect to products.
      if (!subscriptions || subscriptions.length === 0) {
        navigate({ to: '/' });
        return 'products';
      }
      return 'subscriptions';
    }
    return 'products';
  };

  const handleTabChange = (value) => {
    const routes = {
      products: '/',
      licenses: '/licenses',
      orders: '/orders',
      subscriptions: '/subscriptions',
    };
    navigate({ to: routes[value] });
  };

  // Build nav items, conditionally including subscriptions.
  const navItems = [
    {
      value: 'products',
      label: 'Products',
      icon: Package,
      route: '/',
    },
    {
      value: 'licenses',
      label: 'Licenses',
      icon: Key,
      route: '/licenses',
    },
    {
      value: 'orders',
      label: 'Orders',
      icon: ShoppingBag,
      route: '/orders',
    },
  ];

  // Only add subscriptions tab if there are subscriptions.
  if (subscriptions && subscriptions.length > 0) {
    navItems.push({
      value: 'subscriptions',
      label: 'Subscriptions',
      icon: CreditCard,
      route: '/subscriptions',
    });
  }

  // Show loader while loading initial data.
  if (loading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="text-center">
          <div className="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]"></div>
          <p className="mt-2 text-muted-foreground">Loading account data...</p>
        </div>
      </div>
    );
  }

  // Check if all data arrays are empty - if so, return nothing.
  const hasNoData =
    (!products || products.length === 0) &&
    (!licenses || licenses.length === 0) &&
    (!orders || orders.length === 0) &&
    (!subscriptions || subscriptions.length === 0);

  if (hasNoData) {
    return null;
  }

  return (
    <div>
      <div className="container mx-auto">
        <div className="flex flex-col md:flex-row gap-8">
          {/* Sidebar Navigation */}
          <aside className="w-full md:w-64 flex-shrink-0">
            <div className="bg-white rounded-lg border border-gray-200 shadow-sm p-2">
              <Tabs
                value={getActiveTab()}
                onValueChange={handleTabChange}
                orientation="vertical"
                className="w-full"
              >
                <TabsList className="flex flex-col h-auto w-full bg-transparent p-0 gap-1">
                  {navItems.map((item) => {
                    const Icon = item.icon;
                    return (
                      <TabsTrigger
                        key={item.value}
                        value={item.value}
                        className="w-full justify-start px-4 py-3 text-base font-medium rounded-md transition-all duration-200 text-gray-700 hover:bg-gray-50 hover:text-gray-900 data-[state=active]:bg-[var(--edd-sl-primary-color)] data-[state=active]:text-white data-[state=active]:shadow-sm data-[state=active]:hover:bg-[var(--edd-sl-primary-color)] [&[data-state=active]_svg]:text-white"
                      >
                        <Icon className="mr-3 h-5 w-5" />
                        {item.label}
                      </TabsTrigger>
                    );
                  })}
                </TabsList>
              </Tabs>
            </div>
          </aside>

          {/* Main Content */}
          <main className="flex-1 min-w-0">
            <div className="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
              <Outlet />
            </div>
          </main>
        </div>
      </div>
    </div>
  );
}

