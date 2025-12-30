
# DLX Account Dashboard – Starter Specification

## Overview

Build a customer account dashboard for a WordPress plugin site using **React (JSX)**, **shadcn/ui components**, and **Tailwind CSS**, rendered via shortcode.

The dashboard replaces default Easy Digital Downloads (EDD) account views with a **product-first UX** that prioritizes:

- Fast access to downloads
- Easy license key copying
- Clear separation between usage, management, and billing

---

## High-Level Goals

- Product-first, not transaction-first
- Immediate success after login
- Progressive disclosure of complexity
- Minimal page navigation, card-based UI
- Compatible with EDD data structures
- Safe to render inside WordPress via shortcode

---

## Implementation Phases

### Phase 1: Hello World Routing

**Goal**: Set up base components and routing structure with placeholder content.

**Tasks**:
- Set up Tanstack Router with hash-based routing
- Create base layout components (DashboardLayout, SidebarNav)
- Create route components for each tab:
  - Products route (`/`)
  - Licenses route (`/licenses`)
  - Orders route (`/orders`)
  - Subscriptions route (`/subscriptions`)
- Each route displays "Hello world" placeholder content
- Sidebar navigation switches between routes
- Verify routing works with hash URLs (e.g., `#/`, `#/licenses`)

**Deliverable**: Functional routing with placeholder "Hello world" content on each tab.

---

### Phase 2: Products Screen

**Goal**: Implement the Products tab with product cards and license popovers.

**Tasks**:
- Create ProductCard component (shadcn Card)
- Display products from bootstrapped JSON data
- Implement download button functionality
- Add license summary badge
- Create LicensesPopover component (shadcn Popover)
- Implement on-demand license fetching via EDD API
- Add copy-to-clipboard for license keys
- Style with shadcn components and Tailwind

**Deliverable**: Fully functional Products tab with inline license popovers.

---

### Phase 3: Licenses Screen

**Goal**: Implement the Licenses tab for license management.

**Tasks**:
- Create LicenseCard component (shadcn Card)
- Display licenses from bootstrapped JSON data
- Show license key with copy functionality
- Display status badges (Active, Expired, etc.)
- Show activation counts (used / total)
- Display expiration dates
- Add "Manage Sites" action button
- Add "View Upgrades" action button
- Implement any required API calls for license details

**Deliverable**: Fully functional Licenses tab with license management UI.

---

### Phase 4: Orders Screen

**Goal**: Implement the Orders tab for receipts and invoices.

**Tasks**:
- Create OrderCard component (shadcn Card)
- Display orders from bootstrapped JSON data
- Implement filter tabs (Recent / All) using shadcn Tabs
- Show order ID, date, total, and status
- Add links to order details
- Add links to invoices
- Style with shadcn components

**Deliverable**: Fully functional Orders tab with filtering and order details.

---

### Phase 5: Subscriptions Screen

**Goal**: Implement the Subscriptions tab for billing control.

**Tasks**:
- Create SubscriptionCard component (shadcn Card)
- Display subscriptions from bootstrapped JSON data
- Implement filter tabs (Active / Expired) using shadcn Tabs
- Show subscription ID, product name, price, interval
- Display renewal date and status
- Add "Details" action button
- Implement cancel subscription flow:
  - Cancel button (destructive variant)
  - Confirmation dialog (shadcn Dialog)
  - API call to cancel subscription
- Style with shadcn components

**Deliverable**: Fully functional Subscriptions tab with cancellation flow.

---

## Information Architecture

### Sidebar Navigation

- Products (default)
- Licenses
- Orders
- Subscriptions

### Page Responsibilities

| Tab | Purpose | User Mode |
|-----|--------|-----------|
| Products | Immediate access | I just logged in |
| Licenses | License & site management | I need to fix something |
| Orders | Receipts & invoices | Accounting / records |
| Subscriptions | Billing control | Change or cancel |

---

## Component Hierarchy

```
<AccountDashboard />
  └── <DashboardLayout>
        ├── <SidebarNav /> (shadcn Tabs with vertical orientation)
        └── <DashboardContent>
              ├── <ProductsView />
              │     └── <ProductCard /> (shadcn Card)
              │           └── <LicensesPopover /> (shadcn Popover)
              ├── <LicensesView />
              │     └── <LicenseCard /> (shadcn Card)
              ├── <OrdersView />
              │     └── <OrderCard /> (shadcn Card)
              └── <SubscriptionsView />
                    └── <SubscriptionCard /> (shadcn Card)
                          └── <CancelDialog /> (shadcn Dialog for confirmation)
```

---

## Data Strategy

### Bootstrapped JSON

Injected globally by PHP:

```js
window.DLX_ACCOUNT_DATA = {
  products: [],
  licenses: [],
  orders: [],
  subscriptions: []
};
```

Used for initial render and default views.

### On-Demand EDD API Calls

Used only when the user explicitly requests more data (popovers, management actions).

Rule: If the user didn’t click for it, it must already be in the bootstrap JSON.

---

## Products Tab

### Intent

I logged in to download a product and get my license key.

### ProductCard (Inline)

Use shadcn `<Card>` component:

Always visible:

- Product name (`<CardTitle>`)
- Download button (`<Button>`)
- License summary badge (`<Badge>`) - e.g. "2 active licenses"
- View Licenses button (`<Button variant="outline">`) - popover trigger

### Licenses Popover

Use shadcn `<Popover>` component:

- Inline popover (not modal)
- Closes on outside click (built-in)
- Read-only

Per license (rendered in `<PopoverContent>`):

- License key (copyable) - Use `<Input readOnly>` with copy button
- Status (`<Badge>`)
- Activation count
- Expiration date
- Manage deep link to Licenses tab (`<Button variant="link">`)

No upgrades, site management, or destructive actions.

---

## Licenses Tab

Primary control center for license management.

Each LicenseCard uses shadcn `<Card>` component:

- Product + license name (`<CardTitle>`)
- License key (copyable) - Use `<Input readOnly>` with copy button
- Status (`<Badge>`)
- Activations used / total
- Expiration date

Actions (in `<CardContent>`):

- Manage Sites (`<Button variant="outline">`)
- View Upgrades (`<Button variant="outline">`)

---

## Orders Tab

Read-only view for receipts and invoices.

Filters:

Use shadcn `<Tabs>` component for filter switching:
- Recent (default)
- All

Each OrderCard uses shadcn `<Card>` component:

- Order ID
- Date
- Total
- Status (`<Badge>`)
- Links to details and invoice (`<Button variant="link">`)

---

## Subscriptions Tab

Billing control surface.

Filters:

Use shadcn `<Tabs>` component for filter switching:
- Active (default)
- Expired

Each SubscriptionCard uses shadcn `<Card>` component:

- Subscription ID
- Product name (`<CardTitle>`)
- Price + interval
- Renewal date
- Status (`<Badge>`)

Actions:

- Details (`<Button variant="outline">`)
- Cancel (`<Button variant="destructive">`) - Uses shadcn `<Dialog>` for confirmation

---

## API Rules

### Allowed

- Fetch product licenses
- Fetch site activations
- Fetch subscription details
- Cancel subscription (confirmed)
- Deactivate site (confirmed)

### Not Allowed

- Creating licenses
- Changing pricing
- Applying upgrades inline

All API calls must go through a single service module.

---

## Styling (shadcn/ui + Tailwind)

### Component Library

Use **shadcn/ui** components built on Tailwind CSS and Radix UI primitives:

- **Card** - For product cards, license cards, order cards
- **Button** - Primary and secondary actions
- **Popover** - For inline license views (not modals)
- **Badge** - For status indicators (Active, Expired, etc.)
- **Separator** - For visual divisions
- **Tabs** - For sidebar navigation
- **Dialog** - Only for confirmations (cancel subscription, deactivate site)
- **Dropdown Menu** - For action menus if needed
- **Input** - For any form inputs
- **Label** - For form labels

### Design Tokens

Cards:
- Use `<Card>`, `<CardHeader>`, `<CardTitle>`, `<CardContent>` from shadcn/ui
- Default shadcn styling with Tailwind utilities for spacing

Buttons:
- Primary: Use `<Button variant="default">` (shadcn default)
- Secondary: Use `<Button variant="outline">`
- Destructive: Use `<Button variant="destructive">` for cancel/delete actions

Status Badges:
- Active: `<Badge variant="default" className="bg-green-600">`
- Expired: `<Badge variant="destructive">`
- Pending: `<Badge variant="secondary">`

Popover:
- Use `<Popover>` component for inline license views
- Position: `side="right"` or `align="start"` as needed

Layout:
- Sidebar: Use shadcn `<Tabs>` component with `orientation="vertical"`
- Content grid: `grid-cols-1 md:grid-cols-2 gap-6` (Tailwind)
- Container: Use shadcn container patterns with Tailwind spacing

---

## WordPress Integration

Shortcode:

```
[dlx_account_dashboard]
```

Outputs:

- <div id="dlx-account-dashboard"></div>
- Inline JSON data
- React mounted via createRoot()

---

## Non-Goals

- No authentication logic
- No admin UI
- No direct fetch calls in components
- No global state libraries
- No modal-heavy UX

---

## Cursor Prompt

Build a React account dashboard using JSX, shadcn/ui components, and Tailwind CSS based on this specification. Data is partially bootstrapped via a global JSON object and partially fetched via scoped EDD API endpoints. The Products tab must show product cards (shadcn Card) with a View Licenses popover (shadcn Popover) that loads license data on demand. Do not use modals for product flows - use Popover components instead. Use shadcn Dialog only for destructive action confirmations. All API calls must be isolated in a service module.

## shadcn/ui Setup

### Installation

1. Install shadcn/ui CLI and dependencies:
   ```bash
   npx shadcn-ui@latest init
   ```

2. Configure `components.json` for the plugin's asset structure:
   - Set `"style": "default"` (Tailwind)
   - Set component directory to `assets/src/js/app/components/ui`
   - Set styles directory to `assets/src/js/app/styles`

3. Add required components:
   ```bash
   npx shadcn-ui@latest add card
   npx shadcn-ui@latest add button
   npx shadcn-ui@latest add popover
   npx shadcn-ui@latest add badge
   npx shadcn-ui@latest add tabs
   npx shadcn-ui@latest add dialog
   npx shadcn-ui@latest add input
   npx shadcn-ui@latest add label
   npx shadcn-ui@latest add separator
   ```

### Component Usage

- Import components from `@/app/components/ui/[component-name]`
- Use Tailwind utilities for custom spacing and layout
- Follow shadcn/ui patterns for variants and composition
- Ensure Radix UI primitives are properly installed as peer dependencies
