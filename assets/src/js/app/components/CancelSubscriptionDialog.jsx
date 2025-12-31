import { useState, useRef, useEffect } from 'react';
import {
	Dialog,
	DialogContent,
	DialogHeader,
	DialogTitle,
	DialogDescription,
	DialogFooter,
} from './ui/dialog';
import { Button } from './ui/button';
import { Input } from './ui/input';
import { RadioGroup, RadioGroupItem, RadioGroupLabel } from './ui/radio-group';
import { Check } from 'lucide-react';
import { apiService } from '../lib/api-service';

export function CancelSubscriptionDialog({ subscriptionId, renewalDate, open, onClose }) {
	const [loading, setLoading] = useState(false);
	const [error, setError] = useState(null);
	const [cancellationReason, setCancellationReason] = useState('');
	const [customReason, setCustomReason] = useState('');
	const customReasonInputRef = useRef(null);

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
			// Prepare cancellation reason data.
			const reasonCode = cancellationReason;
			const customReasonText = cancellationReason === 'other' ? customReason : null;

			const response = await apiService.getSubscriptionCancelUrl(
				subscriptionId,
				redirectUrl,
				reasonCode,
				customReasonText
			);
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
		setCancellationReason('');
		setCustomReason('');
		onClose();
	};

	// Auto-focus input when "Other" is selected.
	useEffect(() => {
		if (cancellationReason === 'other' && customReasonInputRef.current) {
			customReasonInputRef.current.focus();
		}
	}, [cancellationReason]);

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
				{!loading && !error && (
					<div className="py-4">
						<label className="text-sm font-medium mb-3 block">
							Please tell us why you're canceling:
						</label>
						<RadioGroup
							value={cancellationReason}
							onChange={setCancellationReason}
							name="cancellation-reason"
							className="space-y-3"
						>
							<div className="flex items-center space-x-2">
								<RadioGroupItem
									id="reason-1"
									value="no-longer-need"
								/>
								<RadioGroupLabel htmlFor="reason-1" className="font-normal cursor-pointer">
									I no longer need the product.
								</RadioGroupLabel>
							</div>
							<div className="flex items-center space-x-2">
								<RadioGroupItem
									id="reason-2"
									value="not-working"
								/>
								<RadioGroupLabel htmlFor="reason-2" className="font-normal cursor-pointer">
									The product isn't working for me.
								</RadioGroupLabel>
							</div>
							<div className="flex items-center space-x-2">
								<RadioGroupItem
									id="reason-3"
									value="support-unresponsive"
								/>
								<RadioGroupLabel htmlFor="reason-3" className="font-normal cursor-pointer">
									Documentation or support wasn't responsive.
								</RadioGroupLabel>
							</div>
							<div className="flex items-center space-x-2">
								<RadioGroupItem
									id="reason-4"
									value="too-expensive"
								/>
								<RadioGroupLabel htmlFor="reason-4" className="font-normal cursor-pointer">
									Product is too expensive.
								</RadioGroupLabel>
							</div>
							<div className="flex items-center space-x-2">
								<RadioGroupItem
									id="reason-5"
									value="other"
								/>
								<RadioGroupLabel htmlFor="reason-5" className="font-normal cursor-pointer">
									Other
								</RadioGroupLabel>
							</div>
						</RadioGroup>
						{cancellationReason === 'other' && (
							<div className="mt-4">
								<Input
									ref={customReasonInputRef}
									type="text"
									placeholder="Please tell us more..."
									value={customReason}
									onChange={(e) => setCustomReason(e.target.value)}
									className="w-full"
								/>
							</div>
						)}
					</div>
				)}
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
							<Button
								variant="destructive"
								onClick={handleCancel}
								disabled={!cancellationReason}
							>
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

