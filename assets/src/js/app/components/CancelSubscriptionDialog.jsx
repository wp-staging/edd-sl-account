import { useState } from 'react';
import {
	Dialog,
	DialogContent,
	DialogHeader,
	DialogTitle,
	DialogDescription,
	DialogFooter,
} from './ui/dialog';
import { Button } from './ui/button';
import { Check } from 'lucide-react';
import { apiService } from '../lib/api-service';

export function CancelSubscriptionDialog({ subscriptionId, renewalDate, open, onClose }) {
	const [loading, setLoading] = useState(false);
	const [error, setError] = useState(null);

	// Format renewal date for display.
	const formattedRenewalDate = renewalDate
		? new Date(renewalDate).toLocaleDateString('en-US', {
				month: 'long',
				day: 'numeric',
				year: 'numeric',
		  })
		: null;

	const handleCancel = async () => {
		// Get current page URL from bootstrapped data for redirect.
		const baseUrl = window.edd_sl_account?.current_url || null;
		
		// Prevent cancellation if redirect URL is not available.
		if (!baseUrl) {
			setError('Unable to determine redirect URL. Please refresh the page and try again.');
			return;
		}

		// Append the subscriptions hash route to the URL.
		const redirectUrl = baseUrl.split('#')[0] + '#/subscriptions';

		setLoading(true);
		setError(null);
		try {
			const response = await apiService.getSubscriptionCancelUrl(subscriptionId, redirectUrl);
			if (response.success && response.cancel_url) {
				// Redirect to EDD cancellation page.
				window.location.href = response.cancel_url;
			} else {
				setError(
					response.message || 'Unable to process cancellation. Please try again or contact support.'
				);
			}
		} catch (err) {
			setError(err.message || 'Unable to process cancellation. Please try again or contact support.');
		} finally {
			setLoading(false);
		}
	};

	const handleTryAgain = () => {
		setError(null);
		handleCancel();
	};

	const handleClose = () => {
		setError(null);
		setLoading(false);
		onClose();
	};

	// Get support URL (you may want to make this configurable).
	const supportUrl = '/contact/'; // Update this to your support page URL.

	return (
		<Dialog open={open} onOpenChange={handleClose}>
			<DialogContent>
				<DialogHeader>
					<DialogTitle>Cancel Subscription?</DialogTitle>
					{!loading && !error && (
						<DialogDescription>
							Are you sure you want to cancel this subscription? You will continue to have
							access until{' '}
							{formattedRenewalDate ? (
								<strong>{formattedRenewalDate}</strong>
							) : (
								'the end of your current billing period'
							)}
							.
						</DialogDescription>
					)}
					{loading && (
						<DialogDescription>
							<div className="flex items-center justify-center py-4">
								<div className="text-center">
									<div className="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]"></div>
									<p className="mt-2 text-muted-foreground">Processing...</p>
								</div>
							</div>
						</DialogDescription>
					)}
					{error && (
						<DialogDescription>
							<p className="text-destructive">{error}</p>
						</DialogDescription>
					)}
				</DialogHeader>
				<DialogFooter>
					{!loading && !error && (
						<>
							<Button
								variant="default"
								onClick={handleClose}
								className="bg-green-600 hover:bg-green-700 text-white"
							>
								<Check className="mr-2 h-4 w-4" />
								Keep Subscription
							</Button>
							<Button variant="destructive" onClick={handleCancel}>
								Cancel Subscription
							</Button>
						</>
					)}
					{error && (
						<>
							<Button variant="outline" onClick={handleClose} className="bg-gray-700 hover:bg-gray-800 hover:text-white text-gray-800 border-gray-700">
								Close
							</Button>
							<Button variant="outline" onClick={handleTryAgain} className="bg-gray-700 hover:bg-gray-800 hover:text-white text-gray-800 border-gray-700">
								Try Again
							</Button>
							<Button variant="outline" onClick={() => (window.location.href = supportUrl)}>
								Contact Support
							</Button>
						</>
					)}
				</DialogFooter>
			</DialogContent>
		</Dialog>
	);
}

