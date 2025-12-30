import { Card, CardHeader, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';

export function SubscriptionCard({ subscription, onDetailsClick, onCancelClick }) {
	// Format renewal date for display.
	const formattedRenewalDate = new Date(subscription.renewal_date).toLocaleDateString('en-US', {
		month: 'long',
		day: 'numeric',
		year: 'numeric',
	});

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

	// Render price with discount information (only for active subscriptions).
	const renderPrice = () => {
		// Only show discount information for active subscriptions.
		if (subscription.status === 'active' && subscription.has_discount) {
			return (
				<div>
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
			<div>
				{subscription.price} / {subscription.interval}
			</div>
		);
	};

	return (
		<Card className="@container">
			<CardHeader>
				<div className="flex flex-col @[400px]:flex-row items-start @[400px]:items-center justify-between gap-4">
					<div>
						<h3 className="font-medium">Subscription #{subscription.subscription_number}</h3>
						<p className="text-sm text-muted-foreground mt-1 font-medium">
							{subscription.product_name}
						</p>
						<div className="text-sm text-muted-foreground mt-1">{renderPrice()}</div>
					</div>
					<div className="text-left @[400px]:text-right">
						<Badge className={getStatusBadgeColor(subscription.status)}>
							{getStatusLabel(subscription.status)}
						</Badge>
						<p className="text-sm text-muted-foreground mt-3">
							Renews On: {formattedRenewalDate}
						</p>
					</div>
				</div>
			</CardHeader>
			<CardContent>
				<div className="flex flex-wrap gap-2">
					<Button 
						variant="default" 
						onClick={() => onDetailsClick(subscription.id)}
						className="w-full @[400px]:w-auto"
					>
						View Details
					</Button>
					{subscription.can_cancel && subscription.status === 'active' && (
						<Button 
							variant="secondary" 
							onClick={() => onCancelClick(subscription.id)}
							className="w-full @[400px]:w-auto"
						>
							Cancel Subscription
						</Button>
					)}
				</div>
			</CardContent>
		</Card>
	);
}

