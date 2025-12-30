import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { RouterProvider, createHashHistory, createRouter, createRoute, createRootRoute } from '@tanstack/react-router';
import { RootRoute } from './app/routes/__root';
import { IndexRoute } from './app/routes/index';
import { ProductsRoute } from './app/routes/products';
import { LicensesRoute } from './app/routes/licenses';
import { OrdersRoute } from './app/routes/orders';
import { SubscriptionsRoute } from './app/routes/subscriptions';
import './index.css';
import './app/store'; // Import the store to register it before components use it.

// Create a hash history instance for hash-based routing.
const hashHistory = createHashHistory();

// Create the root route with layout.
const rootRoute = createRootRoute({
  component: RootRoute,
});

// Create the index route (Products).
const indexRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/',
  component: IndexRoute,
});

// Create the licenses route.
const licensesRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/licenses',
  component: LicensesRoute,
});

// Create the orders route.
const ordersRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/orders',
  component: OrdersRoute,
});

// Create the subscriptions route.
const subscriptionsRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/subscriptions',
  component: SubscriptionsRoute,
});

// Create the route tree by adding children to root.
rootRoute.addChildren([
  indexRoute,
  licensesRoute,
  ordersRoute,
  subscriptionsRoute,
]);

// Create the router instance.
const router = createRouter({
  routeTree: rootRoute,
  history: hashHistory,
});

// Find all elements with the data attribute for mounting the app.
document.addEventListener('DOMContentLoaded', () => {
  const containers = document.querySelectorAll('[data-edd-sl-account-app]');
  
  containers.forEach((container) => {
    const root = createRoot(container);
    root.render(
      <StrictMode>
        <RouterProvider router={router} />
      </StrictMode>
    );
  });
});

