import { Outlet, useNavigate, useRouterState } from '@tanstack/react-router';
import { Tabs, TabsList, TabsTrigger } from './ui/tabs';
import { Package, Key, ShoppingBag, CreditCard } from 'lucide-react';

export function DashboardLayout() {
  const navigate = useNavigate();
  const router = useRouterState();

  // Determine active tab based on current route.
  const getActiveTab = () => {
    const path = router.location.pathname;
    if (path === '/') return 'products';
    if (path === '/licenses') return 'licenses';
    if (path === '/orders') return 'orders';
    if (path === '/subscriptions') return 'subscriptions';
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
    {
      value: 'subscriptions',
      label: 'Subscriptions',
      icon: CreditCard,
      route: '/subscriptions',
    },
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      <header className="bg-white shadow-sm border-b">
        <div className="container mx-auto px-4 py-4">
          <h1 className="text-2xl font-semibold">EDD SL Account</h1>
        </div>
      </header>
      <div className="container mx-auto px-4 py-8">
        <div className="flex gap-8">
          {/* Sidebar Navigation */}
          <aside className="w-64 flex-shrink-0">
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
                        className="w-full justify-start px-4 py-3 text-base font-medium rounded-md transition-all duration-200 text-gray-700 hover:bg-gray-50 hover:text-gray-900 data-[state=active]:bg-[#2F4C84] data-[state=active]:text-white data-[state=active]:shadow-sm data-[state=active]:hover:bg-[#2F4C84] [&[data-state=active]_svg]:text-white"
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

