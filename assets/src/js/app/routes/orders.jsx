import { useState, useMemo } from 'react';
import { useSelect } from '@wordpress/data';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '../components/ui/tabs';
import { OrderCard } from '../components/OrderCard';
import { STORE_NAME, store } from '../store';

export function OrdersRoute() {
	const [filter, setFilter] = useState('recent');

	// Get orders from the global store.
	const orders = useSelect((select) => {
		return select(store || STORE_NAME).getOrders();
	}, []);

	// Calculate 12 months ago date.
	const twelveMonthsAgo = useMemo(() => {
		const date = new Date();
		date.setMonth(date.getMonth() - 12);
		return date;
	}, []);

	// Filter orders based on selected tab.
	const filteredOrders = useMemo(() => {
		if (filter === 'recent') {
			return orders.filter((order) => {
				const orderDate = new Date(order.date);
				return orderDate >= twelveMonthsAgo;
			});
		}
		return orders;
	}, [orders, filter, twelveMonthsAgo]);

	return (
		<>
			<div className="mb-6">
				<h2 className="text-2xl font-bold mb-2">Orders</h2>
				<p className="text-muted-foreground">View your recent orders.</p>
			</div>

			{/* Filter Tabs */}
			<Tabs value={filter} onValueChange={setFilter} className="mb-6">
				<TabsList>
					<TabsTrigger
						value="recent"
						className={
							filter === 'recent'
								? 'bg-black text-white'
								: 'bg-white text-gray-700'
						}
					>
						Recent
					</TabsTrigger>
					<TabsTrigger
						value="all"
						className={
							filter === 'all'
								? 'bg-black text-white'
								: 'bg-white text-gray-700'
						}
					>
						All
					</TabsTrigger>
				</TabsList>
			</Tabs>

			{/* Order Cards */}
			{filteredOrders.length === 0 ? (
				<div className="text-center py-12">
					<p className="text-muted-foreground">
						{filter === 'recent'
							? 'No recent orders found.'
							: 'No orders found.'}
					</p>
				</div>
			) : (
				<div className="grid grid-cols-1 md:grid-cols-2 gap-6">
					{filteredOrders.map((order) => (
						<OrderCard key={order.id} order={order} />
					))}
				</div>
			)}
		</>
	);
}

