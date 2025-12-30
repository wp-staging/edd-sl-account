import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { RouterProvider, createHashHistory, createRouter, createRoute, createRootRoute } from '@tanstack/react-router';
import { RootRoute } from './app/routes/__root';
import { IndexRoute } from './app/routes/index';
import './index.css';

// Create a hash history instance for hash-based routing.
const hashHistory = createHashHistory();

// Create the root route with layout.
const rootRoute = createRootRoute({
  component: RootRoute,
});

// Create the index route.
const indexRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/',
  component: IndexRoute,
});

// Create the route tree by adding children to root.
rootRoute.addChildren([indexRoute]);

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

