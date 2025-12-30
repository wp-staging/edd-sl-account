import { useState, useEffect } from 'react';
import {
	Dialog,
	DialogContent,
	DialogHeader,
	DialogTitle,
	DialogFooter,
} from './ui/dialog';
import { Button } from './ui/button';
import { Badge } from './ui/badge';
import { Separator } from './ui/separator';
import { apiService } from '../lib/api-service';

export function SubscriptionDetailsModal({ subscriptionId, open, onClose }) {
	const [subscription, setSubscription] = useState(null);
	const [loading, setLoading] = useState(false);
	const [error, setError] = useState(null);

	useEffect(() => {
		if (open && subscriptionId) {
			fetchSubscriptionDetails();
		} else {
			// Reset state when modal closes.
			setSubscription(null);
			setError(null);
		}
	}, [open, subscriptionId]);

	const fetchSubscriptionDetails = async () => {
		setLoading(true);
		setError(null);
		try {
			const response = await apiService.getSubscriptionDetails(subscriptionId);
			if (response.success && response.subscription) {
				setSubscription(response.subscription);
			} else {
				setError('Failed to load subscription details.');
			}
		} catch (err) {
			setError(err.message || 'Failed to load subscription details.');
		} finally {
			setLoading(false);
		}
	};

	// Get badge color based on status.
	const getStatusBadgeColor = (status) => {
		switch (status) {
			case 'active':
				return 'bg-green-600 hover:bg-green-700';
			case 'expired':
				return 'bg-red-600 hover:bg-red-700';
			case 'cancelled':
				return 'bg-gray-600 hover:bg-gray-700';
			case 'failing':
				return 'bg-orange-600 hover:bg-orange-700';
			default:
				return 'bg-gray-600 hover:bg-gray-700';
		}
	};

	// Get status label.
	const getStatusLabel = (status) => {
		switch (status) {
			case 'active':
				return 'Active';
			case 'expired':
				return 'Expired';
			case 'cancelled':
				return 'Cancelled';
			case 'failing':
				return 'Failing';
			default:
				return status.charAt(0).toUpperCase() + status.slice(1);
		}
	};

	// Format renewal date.
	const formattedRenewalDate = subscription
		? new Date(subscription.renewal_date).toLocaleDateString('en-US', {
				month: 'long',
				day: 'numeric',
				year: 'numeric',
		  })
		: '';

	// Render price with discount information (only for active subscriptions).
	const renderPrice = () => {
		if (!subscription) return null;
		// Only show discount information for active subscriptions.
		if (subscription.status === 'active' && subscription.has_discount) {
			return (
				<div className="text-right">
					<span className="line-through text-muted-foreground">
						{subscription.original_price}
					</span>{' '}
					<span className="font-bold">{subscription.price}</span>
					{' / '}
					{subscription.interval}
					{' • '}
					<span className="text-green-600">Save {subscription.discount_amount}</span>
				</div>
			);
		}
		// For non-active subscriptions, just show the regular price.
		return (
			<div className="text-right">
				{subscription.price} / {subscription.interval}
			</div>
		);
	};

	return (
		<Dialog open={open} onOpenChange={onClose}>
			<DialogContent>
				{loading ? (
					<div className="flex items-center justify-center py-12">
						<div className="text-muted-foreground">Loading...</div>
					</div>
				) : error ? (
					<>
						<DialogHeader>
							<DialogTitle>Error</DialogTitle>
						</DialogHeader>
						<div className="py-4">
							<p className="text-muted-foreground">{error}</p>
						</div>
						<DialogFooter>
							<Button variant="secondary" onClick={onClose} className="text-gray-800 hover:text-gray-900">
								Close
							</Button>
						</DialogFooter>
					</>
				) : subscription ? (
					<>
						<DialogHeader>
							<div className="flex items-center justify-between">
								<DialogTitle className="text-lg font-bold">
									Subscription #{subscription.subscription_number}
								</DialogTitle>
								<Badge className={`${getStatusBadgeColor(subscription.status)} mr-10`}>
									{getStatusLabel(subscription.status)}
								</Badge>
							</div>
						</DialogHeader>
						<Separator />
						<div className="space-y-3 py-4">
							<div className="flex items-center justify-between">
								<span className="font-medium">Product:</span>
								<span className="text-right">{subscription.product_name}</span>
							</div>
							<div className="flex items-center justify-between">
								<span className="font-medium">Price:</span>
								{renderPrice()}
							</div>
							<div className="flex items-center justify-between">
								<span className="font-medium">Renews On:</span>
								<span className="text-right text-muted-foreground">
									{formattedRenewalDate}
								</span>
							</div>
						</div>
						<DialogFooter>
							<Button variant="outline" onClick={onClose} className="bg-gray-700 hover:bg-gray-800 hover:text-white text-white border-gray-700">
								Close
							</Button>
						</DialogFooter>
					</>
				) : null}
			</DialogContent>
		</Dialog>
	);
}

