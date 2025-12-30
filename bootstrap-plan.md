# React Bootstrap Plan for EDD SL Account

This document outlines the steps to bootstrap the React frontend application for the EDD SL Account plugin.

## Overview

The React application will be embedded in the WordPress shortcode `[edd_sl_account]` and will provide a single-page application (SPA) experience using:

- **JSX** for component syntax
- **Tanstack Router** for client-side routing
- **Hash routing** (using `#` in URLs) to avoid conflicts with WordPress routing
- **Tailwind CSS** for styling

## Directory Structure

```
edd-sl-account/
├── assets/
│   ├── src/
│   │   ├── js/
│   │   │   ├── app/
│   │   │   │   ├── App.jsx
│   │   │   │   ├── routes/
│   │   │   │   │   ├── index.jsx
│   │   │   │   │   └── __root.jsx
│   │   │   │   └── components/
│   │   │   │       └── Layout.jsx
│   │   │   ├── main.jsx
│   │   │   └── index.css
│   │   └── scss/ (optional, if using SCSS)
│   └── build/
│       ├── js/
│       │   └── edd-sl-account.js
│       └── css/
│           └── edd-sl-account.css
├── package.json
├── vite.config.js (or webpack.config.js)
├── tailwind.config.js
└── postcss.config.js
```

## Step 1: Initialize Node.js Project

1. Navigate to the plugin directory:
   ```bash
   cd /path/to/edd-sl-account
   ```

2. Initialize npm:
   ```bash
   npm init -y
   ```

3. Install development dependencies:
   ```bash
   npm install --save-dev vite @vitejs/plugin-react
   npm install --save-dev tailwindcss postcss autoprefixer
   npm install --save-dev @tanstack/react-router
   ```

4. Install production dependencies:
   ```bash
   npm install react react-dom
   ```

## Step 2: Configure Vite

Create `vite.config.js`:

```javascript
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
  plugins: [react()],
  build: {
    outDir: 'assets/build',
    emptyOutDir: false,
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'assets/src/js/main.jsx'),
      },
      output: {
        entryFileNames: 'js/[name].js',
        chunkFileNames: 'js/[name]-[hash].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name.endsWith('.css')) {
            return 'css/[name][extname]';
          }
          return 'assets/[name][extname]';
        },
      },
    },
    manifest: true,
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, 'assets/src/js'),
    },
  },
});
```

## Step 3: Configure Tailwind CSS

1. Initialize Tailwind:
   ```bash
   npx tailwindcss init -p
   ```

2. Update `tailwind.config.js`:
   ```javascript
   /** @type {import('tailwindcss').Config} */
   export default {
     content: [
       './assets/src/js/**/*.{js,jsx}',
       './templates/**/*.php',
     ],
     theme: {
       extend: {},
     },
     plugins: [],
   };
   ```

3. Update `postcss.config.js`:
   ```javascript
   export default {
     plugins: {
       tailwindcss: {},
       autoprefixer: {},
     },
   };
   ```

## Step 4: Create Main Entry Point

Create `assets/src/js/main.jsx`:

```jsx
import React from 'react';
import ReactDOM from 'react-dom/client';
import { RouterProvider, createHashHistory, createRouter } from '@tanstack/react-router';
import { routeTree } from './app/routes/routeTree.gen';
import './index.css';

// Create a hash history instance for hash-based routing.
const hashHistory = createHashHistory();

// Create the router instance.
const router = createRouter({
  routeTree,
  history: hashHistory,
});

// Find all elements with the data attribute for mounting the app.
document.addEventListener('DOMContentLoaded', () => {
  const containers = document.querySelectorAll('[data-edd-sl-account-app]');
  
  containers.forEach((container) => {
    const root = ReactDOM.createRoot(container);
    root.render(
      <React.StrictMode>
        <RouterProvider router={router} />
      </React.StrictMode>
    );
  });
});
```

## Step 5: Create CSS Entry Point

Create `assets/src/js/index.css`:

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

/* Custom styles for the app */
#edd-sl-account-app {
  @apply min-h-screen;
}
```

## Step 6: Set Up Tanstack Router

1. Install Tanstack Router CLI:
   ```bash
   npm install --save-dev @tanstack/router-cli
   ```

2. Create the root route file `assets/src/js/app/routes/__root.jsx`:
   ```jsx
   import { createRootRoute, Outlet } from '@tanstack/react-router';
   import { Layout } from '../components/Layout';

   export const Route = createRootRoute({
     component: () => (
       <Layout>
         <Outlet />
       </Layout>
     ),
   });
   ```

3. Create the index route `assets/src/js/app/routes/index.jsx`:
   ```jsx
   import { createFileRoute } from '@tanstack/react-router';

   export const Route = createFileRoute('/')({
     component: Index,
   });

   function Index() {
     return (
       <div className="container mx-auto px-4 py-8">
         <h1 className="text-3xl font-bold mb-4">Hello world</h1>
         <p className="text-gray-600">Welcome to EDD SL Account</p>
       </div>
     );
   }
   ```

4. Add to `package.json` scripts:
   ```json
   {
     "scripts": {
       "dev": "vite",
       "build": "vite build && npm run generate:routes",
       "generate:routes": "tsr generate --routesDir ./assets/src/js/app/routes"
     }
   }
   ```

## Step 7: Create Layout Component

Create `assets/src/js/app/components/Layout.jsx`:

```jsx
export function Layout({ children }) {
  return (
    <div id="edd-sl-account-app" className="min-h-screen bg-gray-50">
      <header className="bg-white shadow-sm">
        <div className="container mx-auto px-4 py-4">
          <h1 className="text-2xl font-semibold">EDD SL Account</h1>
        </div>
      </header>
      <main className="container mx-auto px-4 py-8">
        {children}
      </main>
    </div>
  );
}
```

## Step 8: Update PHP to Enqueue Assets

Update the shortcode method in `edd-sl-account.php`:

```php
/**
 * EDD SL Account shortcode callback.
 *
 * @access      public
 * @since       1.0.0
 * @param       array $atts Shortcode attributes.
 * @return      string Shortcode output.
 */
public function edd_sl_account_shortcode( $atts ) {
	// Enqueue scripts and styles.
	wp_enqueue_script(
		'edd-sl-account',
		EDD_SL_ACCOUNT_URL . 'assets/build/js/main.js',
		array(),
		EDD_SL_ACCOUNT_VER,
		true
	);
	
	wp_enqueue_style(
		'edd-sl-account',
		EDD_SL_ACCOUNT_URL . 'assets/build/css/main.css',
		array(),
		EDD_SL_ACCOUNT_VER
	);
	
	// Return the container div for React to mount to.
	return '<div data-edd-sl-account-app></div>';
}
```

## Step 9: Add Build Scripts to package.json

Update `package.json`:

```json
{
  "name": "edd-sl-account",
  "version": "1.0.0",
  "private": true,
  "scripts": {
    "dev": "vite",
    "build": "vite build && npm run generate:routes",
    "generate:routes": "tsr generate --routesDir ./assets/src/js/app/routes",
    "watch": "vite build --watch"
  },
  "dependencies": {
    "react": "^18.2.0",
    "react-dom": "^18.2.0",
    "@tanstack/react-router": "^1.0.0"
  },
  "devDependencies": {
    "@vitejs/plugin-react": "^4.2.0",
    "vite": "^5.0.0",
    "tailwindcss": "^3.4.0",
    "postcss": "^8.4.0",
    "autoprefixer": "^10.4.0",
    "@tanstack/router-cli": "^1.0.0"
  }
}
```

## Step 10: Development Workflow

1. **Development mode** (with hot reload):
   ```bash
   npm run dev
   ```

2. **Build for production**:
   ```bash
   npm run build
   ```

3. **Watch mode** (rebuild on file changes):
   ```bash
   npm run watch
   ```

## Step 11: WordPress Integration

1. The shortcode `[edd_sl_account]` will output a container div.
2. React will mount to elements with `data-edd-sl-account-app` attribute.
3. All routing uses hash-based URLs (e.g., `#/`, `#/licenses`, `#/settings`).
4. Assets are enqueued only when the shortcode is used.

## Additional Considerations

### API Integration

Create a REST API endpoint handler in PHP to communicate with React:

```php
// In includes/class-api.php or similar
add_action( 'rest_api_init', function() {
    register_rest_route( 'edd-sl-account/v1', '/licenses', array(
        'methods' => 'GET',
        'callback' => array( $this, 'get_licenses' ),
        'permission_callback' => '__return_true', // Adjust as needed.
    ) );
} );
```

### Environment Variables

Use Vite's environment variable support for API endpoints:

```javascript
// In vite.config.js
export default defineConfig({
  define: {
    'import.meta.env.VITE_API_URL': JSON.stringify(rest_url('edd-sl-account/v1')),
  },
});
```

## Next Steps

1. Set up the directory structure.
2. Install dependencies.
3. Create initial route structure.
4. Build and test the "Hello world" output.
5. Gradually add features and routes.

