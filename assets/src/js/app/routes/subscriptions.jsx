import { useState, useMemo } from 'react';
import { useSelect } from '@wordpress/data';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '../components/ui/tabs';
import { SubscriptionCard } from '../components/SubscriptionCard';
import { SubscriptionDetailsModal } from '../components/SubscriptionDetailsModal';
import { CancelSubscriptionDialog } from '../components/CancelSubscriptionDialog';
import { STORE_NAME, store } from '../store';

export function SubscriptionsRoute() {
	const [filter, setFilter] = useState('active');
	const [detailsModalOpen, setDetailsModalOpen] = useState(false);
	const [selectedSubscriptionId, setSelectedSubscriptionId] = useState(null);
	const [cancelDialogOpen, setCancelDialogOpen] = useState(false);
	const [cancelSubscriptionId, setCancelSubscriptionId] = useState(null);
	const [cancelRenewalDate, setCancelRenewalDate] = useState(null);

	// Get subscriptions from the global store (already loaded by DashboardLayout).
	const subscriptions = useSelect((select) => {
		return select(store || STORE_NAME).getSubscriptions();
	}, []);

	// Filter subscriptions based on selected tab.
	const activeSubscriptions = useMemo(() => {
		return subscriptions.filter((subscription) => subscription.status === 'active');
	}, [subscriptions]);

	const inactiveSubscriptions = useMemo(() => {
		return subscriptions.filter((subscription) =>
			['expired', 'cancelled', 'failing'].includes(subscription.status)
		);
	}, [subscriptions]);

	const handleDetailsClick = (subscriptionId) => {
		setSelectedSubscriptionId(subscriptionId);
		setDetailsModalOpen(true);
	};

	const handleCancelClick = (subscriptionId) => {
		// Find subscription to get renewal date.
		const subscription = subscriptions.find((sub) => sub.id === subscriptionId);
		setCancelSubscriptionId(subscriptionId);
		setCancelRenewalDate(subscription?.renewal_date || null);
		setCancelDialogOpen(true);
	};

	const handleDetailsModalClose = () => {
		setDetailsModalOpen(false);
		setSelectedSubscriptionId(null);
	};

	const handleCancelDialogClose = () => {
		setCancelDialogOpen(false);
		setCancelSubscriptionId(null);
		setCancelRenewalDate(null);
	};

	// Show nothing if no subscriptions found.
	if (subscriptions.length === 0) {
		return null;
	}

	return (
		<>
			<div className="mb-4">
				<h2 className="text-2xl font-bold mb-2">Subscriptions</h2>
				<p className="text-muted-foreground">View your active subscriptions.</p>
			</div>

			{/* Filter Tabs */}
			<Tabs value={filter} onValueChange={setFilter}>
				<TabsList className="inline-flex mb-[20px]">
					<TabsTrigger
						value="active"
						className="bg-white text-gray-900 cursor-pointer data-[state=active]:!bg-[var(--edd-sl-primary-color)] data-[state=active]:!text-white data-[state=active]:!shadow-none"
						style={
							filter === 'active'
								? { backgroundColor: 'var(--edd-sl-primary-color)', color: '#FFF' }
								: undefined
						}
					>
						Active
					</TabsTrigger>
					<TabsTrigger
						value="inactive"
						className="bg-white text-gray-900 cursor-pointer data-[state=active]:!bg-[var(--edd-sl-primary-color)] data-[state=active]:!text-white data-[state=active]:!shadow-none"
						style={
							filter === 'inactive'
								? { backgroundColor: 'var(--edd-sl-primary-color)', color: '#FFF' }
								: undefined
						}
					>
						Inactive
					</TabsTrigger>
				</TabsList>
				<TabsContent value="active">
					{activeSubscriptions.length === 0 ? (
						<div className="text-center py-12">
							<p className="text-muted-foreground">No active subscriptions found.</p>
						</div>
					) : (
						<div className="grid grid-cols-1 md:grid-cols-2 gap-6">
							{activeSubscriptions.map((subscription) => (
								<SubscriptionCard
									key={subscription.id}
									subscription={subscription}
									onDetailsClick={handleDetailsClick}
									onCancelClick={handleCancelClick}
								/>
							))}
						</div>
					)}
				</TabsContent>
				<TabsContent value="inactive">
					{inactiveSubscriptions.length === 0 ? (
						<div className="text-center py-12">
							<p className="text-muted-foreground">No inactive subscriptions found.</p>
						</div>
					) : (
						<div className="grid grid-cols-1 md:grid-cols-2 gap-6">
							{inactiveSubscriptions.map((subscription) => (
								<SubscriptionCard
									key={subscription.id}
									subscription={subscription}
									onDetailsClick={handleDetailsClick}
									onCancelClick={handleCancelClick}
								/>
							))}
						</div>
					)}
				</TabsContent>
			</Tabs>

			{/* Subscription Details Modal */}
			{selectedSubscriptionId && (
				<SubscriptionDetailsModal
					subscriptionId={selectedSubscriptionId}
					open={detailsModalOpen}
					onClose={handleDetailsModalClose}
				/>
			)}

			{/* Cancel Subscription Dialog */}
			{cancelSubscriptionId && (
				<CancelSubscriptionDialog
					subscriptionId={cancelSubscriptionId}
					renewalDate={cancelRenewalDate}
					open={cancelDialogOpen}
					onClose={handleCancelDialogClose}
				/>
			)}
		</>
	);
}
