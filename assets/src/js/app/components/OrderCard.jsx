import { Card, CardHeader, CardContent } from './ui/card';
import { Button } from './ui/button';
import { Badge } from './ui/badge';

export function OrderCard({ order }) {
  // Format date for display.
  const formattedDate = new Date(order.date).toLocaleDateString('en-US', {
    month: 'long',
    day: 'numeric',
    year: 'numeric',
  });

  // Get badge color based on status.
  const getStatusBadgeColor = (status) => {
    switch (status) {
      case 'complete':
        return 'bg-green-600 hover:bg-green-700';
      case 'pending':
        return 'bg-yellow-600 hover:bg-yellow-700';
      case 'processing':
        return 'bg-blue-600 hover:bg-blue-700';
      case 'failed':
      case 'cancelled':
        return 'bg-red-600 hover:bg-red-700';
      default:
        return 'bg-gray-600 hover:bg-gray-700';
    }
  };

  return (
    <Card className="@container">
      <CardHeader>
        <div className="flex flex-col @[400px]:flex-row items-start @[400px]:items-center justify-between gap-4">
          <div>
            <h3 className="font-medium">Order: {order.order_number}</h3>
            <p className="text-sm text-muted-foreground mt-1">{formattedDate}</p>
          </div>
          <div className="text-left @[400px]:text-right">
            <Badge className={getStatusBadgeColor(order.status)}>
              {order.status_label}
            </Badge>
            <p className="text-sm mt-3">{order.total}</p>
          </div>
        </div>
      </CardHeader>
      <CardContent>
        <div className="flex flex-wrap gap-3">
          <Button
            variant="default"
            className="bg-gray-700 hover:bg-gray-800 text-white hover:text-white w-full @[400px]:w-auto"
            asChild
          >
            <a href={order.details_url}>View Order Details</a>
          </Button>
          {order.invoice_url && (
            <Button
              variant="default"
              className="bg-gray-700 hover:bg-gray-800 text-white hover:text-white w-full @[400px]:w-auto"
              asChild
            >
              <a href={order.invoice_url}>View Invoice</a>
            </Button>
          )}
        </div>
      </CardContent>
    </Card>
  );
}

