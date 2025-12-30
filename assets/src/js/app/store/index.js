import { register, createReduxStore } from '@wordpress/data';
import { combineReducers } from '@wordpress/data';

// Store name.
const STORE_NAME = 'edd-sl-account';

// Action types.
const UPDATE_LICENSE = 'UPDATE_LICENSE';
const SET_LICENSES = 'SET_LICENSES';
const SET_PRODUCTS = 'SET_PRODUCTS';
const UPDATE_PRODUCT = 'UPDATE_PRODUCT';
const SET_ORDERS = 'SET_ORDERS';
const UPDATE_ORDER = 'UPDATE_ORDER';
const SET_SUBSCRIPTIONS = 'SET_SUBSCRIPTIONS';
const UPDATE_SUBSCRIPTION = 'UPDATE_SUBSCRIPTION';

// Initial state from wp_localize_script.
const getInitialState = () => {
  const data = window.edd_sl_account || {};
  return {
    licenses: data.licenses || [],
    products: data.products || [],
    orders: data.orders || [],
    subscriptions: data.subscriptions || [],
  };
};

// Reducer for licenses.
const licensesReducer = (state = getInitialState().licenses, action) => {
  switch (action.type) {
    case SET_LICENSES:
      return action.licenses;
    case UPDATE_LICENSE:
      return state.map((license) =>
        license.id === action.license.id ? action.license : license
      );
    default:
      return state;
  }
};

// Reducer for products.
const productsReducer = (state = getInitialState().products, action) => {
  switch (action.type) {
    case SET_PRODUCTS:
      return action.products;
    case UPDATE_PRODUCT:
      return state.map((product) =>
        product.id === action.product.id ? action.product : product
      );
    default:
      return state;
  }
};

// Reducer for orders.
const ordersReducer = (state = getInitialState().orders, action) => {
  switch (action.type) {
    case SET_ORDERS:
      return action.orders;
    case UPDATE_ORDER:
      return state.map((order) =>
        order.id === action.order.id ? action.order : order
      );
    default:
      return state;
  }
};

// Reducer for subscriptions.
const subscriptionsReducer = (state = getInitialState().subscriptions, action) => {
  switch (action.type) {
    case SET_SUBSCRIPTIONS:
      return action.subscriptions;
    case UPDATE_SUBSCRIPTION:
      return state.map((subscription) =>
        subscription.id === action.subscription.id ? action.subscription : subscription
      );
    default:
      return state;
  }
};

// Combine reducers.
const reducer = combineReducers({
  licenses: licensesReducer,
  products: productsReducer,
  orders: ordersReducer,
  subscriptions: subscriptionsReducer,
});

// Actions.
const actions = {
  /**
   * Set all licenses.
   *
   * @param {Array} licenses Array of license objects.
   * @return {Object} Action object.
   */
  setLicenses(licenses) {
    return {
      type: SET_LICENSES,
      licenses,
    };
  },

  /**
   * Update a single license.
   *
   * @param {Object} license Updated license object.
   * @return {Object} Action object.
   */
  updateLicense(license) {
    return {
      type: UPDATE_LICENSE,
      license,
    };
  },

  /**
   * Set all products.
   *
   * @param {Array} products Array of product objects.
   * @return {Object} Action object.
   */
  setProducts(products) {
    return {
      type: SET_PRODUCTS,
      products,
    };
  },

  /**
   * Update a single product.
   *
   * @param {Object} product Updated product object.
   * @return {Object} Action object.
   */
  updateProduct(product) {
    return {
      type: UPDATE_PRODUCT,
      product,
    };
  },

  /**
   * Set all orders.
   *
   * @param {Array} orders Array of order objects.
   * @return {Object} Action object.
   */
  setOrders(orders) {
    return {
      type: SET_ORDERS,
      orders,
    };
  },

  /**
   * Update a single order.
   *
   * @param {Object} order Updated order object.
   * @return {Object} Action object.
   */
  updateOrder(order) {
    return {
      type: UPDATE_ORDER,
      order,
    };
  },

  /**
   * Set all subscriptions.
   *
   * @param {Array} subscriptions Array of subscription objects.
   * @return {Object} Action object.
   */
  setSubscriptions(subscriptions) {
    return {
      type: SET_SUBSCRIPTIONS,
      subscriptions,
    };
  },

  /**
   * Update a single subscription.
   *
   * @param {Object} subscription Updated subscription object.
   * @return {Object} Action object.
   */
  updateSubscription(subscription) {
    return {
      type: UPDATE_SUBSCRIPTION,
      subscription,
    };
  },
};

// Selectors.
const selectors = {
  /**
   * Get all licenses.
   *
   * @param {Object} state Store state.
   * @return {Array} Array of licenses.
   */
  getLicenses(state) {
    return state.licenses;
  },

  /**
   * Get a license by ID.
   *
   * @param {Object} state Store state.
   * @param {number} licenseId License ID.
   * @return {Object|undefined} License object or undefined.
   */
  getLicenseById(state, licenseId) {
    return state.licenses.find((license) => license.id === licenseId);
  },

  /**
   * Get licenses filtered by product ID.
   *
   * @param {Object} state Store state.
   * @param {number} productId Product ID.
   * @return {Array} Filtered licenses.
   */
  getLicensesByProductId(state, productId) {
    return state.licenses.filter((license) => license.product_id === productId);
  },

  /**
   * Get all products.
   *
   * @param {Object} state Store state.
   * @return {Array} Array of products.
   */
  getProducts(state) {
    return state.products;
  },

  /**
   * Get a product by ID.
   *
   * @param {Object} state Store state.
   * @param {number} productId Product ID.
   * @return {Object|undefined} Product object or undefined.
   */
  getProductById(state, productId) {
    return state.products.find((product) => product.id === productId);
  },

  /**
   * Get all orders.
   *
   * @param {Object} state Store state.
   * @return {Array} Array of orders.
   */
  getOrders(state) {
    return state.orders;
  },

  /**
   * Get an order by ID.
   *
   * @param {Object} state Store state.
   * @param {number} orderId Order ID.
   * @return {Object|undefined} Order object or undefined.
   */
  getOrderById(state, orderId) {
    return state.orders.find((order) => order.id === orderId);
  },

  /**
   * Get all subscriptions.
   *
   * @param {Object} state Store state.
   * @return {Array} Array of subscriptions.
   */
  getSubscriptions(state) {
    return state.subscriptions;
  },

  /**
   * Get a subscription by ID.
   *
   * @param {Object} state Store state.
   * @param {number} subscriptionId Subscription ID.
   * @return {Object|undefined} Subscription object or undefined.
   */
  getSubscriptionById(state, subscriptionId) {
    return state.subscriptions.find((subscription) => subscription.id === subscriptionId);
  },
};

// Create the store configuration using createReduxStore.
const store = createReduxStore(STORE_NAME, {
  reducer,
  actions,
  selectors,
});

// Register the store.
register(store);

// Export store name and store object for use in components.
export { STORE_NAME, store };

