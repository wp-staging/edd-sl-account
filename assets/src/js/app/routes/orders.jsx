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

	// Get the last 6 orders for recent tab.
	const recentOrders = useMemo(() => {
		// Orders are already sorted by date (DESC) from the API, so just take the first 6.
		return orders.slice(0, 6);
	}, [orders]);

	return (
		<>
			<div className="mb-4">
				<h2 className="text-2xl font-bold mb-2">Orders</h2>
				<p className="text-muted-foreground">View your recent orders.</p>
			</div>

			{/* Filter Tabs */}
			<Tabs value={filter} onValueChange={setFilter}>
				<TabsList className="inline-flex mb-[20px]">
					<TabsTrigger
						value="recent"
						className="bg-white text-gray-900 cursor-pointer data-[state=active]:!bg-[var(--edd-sl-primary-color)] data-[state=active]:!text-white data-[state=active]:!shadow-none"
						style={
							filter === 'recent'
								? { backgroundColor: 'var(--edd-sl-primary-color)', color: '#FFF' }
								: undefined
						}
					>
						Recent
					</TabsTrigger>
					<TabsTrigger
						value="all"
						className="bg-white text-gray-900 cursor-pointer data-[state=active]:!bg-[var(--edd-sl-primary-color)] data-[state=active]:!text-white data-[state=active]:!shadow-none"
						style={
							filter === 'all'
								? { backgroundColor: 'var(--edd-sl-primary-color)', color: '#FFF' }
								: undefined
						}
					>
						All
					</TabsTrigger>
				</TabsList>
				<TabsContent value="recent">
					{recentOrders.length === 0 ? (
						<div className="text-center py-12">
							<p className="text-muted-foreground">No recent orders found.</p>
						</div>
					) : (
						<div className="grid grid-cols-1 gap-6">
							{recentOrders.map((order) => (
								<OrderCard key={order.id} order={order} />
							))}
						</div>
					)}
				</TabsContent>
				<TabsContent value="all">
					{orders.length === 0 ? (
						<div className="text-center py-12">
							<p className="text-muted-foreground">No orders found.</p>
						</div>
					) : (
						<div className="grid grid-cols-1 gap-6">
							{orders.map((order) => (
								<OrderCard key={order.id} order={order} />
							))}
						</div>
					)}
				</TabsContent>
			</Tabs>
		</>
	);
}

