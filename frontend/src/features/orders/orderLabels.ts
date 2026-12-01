import type { OrderStatus } from '../../api/types';

// Display texts for order states and failure reasons (shared by the order
// page and the order history).
export const STATUS_LABEL: Record<OrderStatus, string> = {
  paid: 'Paid',
  pending: 'Awaiting payment',
  failed: 'Payment failed',
  expired: 'Expired',
};

export const FAILURE_TEXT: Record<string, string> = {
  card_declined: 'The card was declined.',
  unsupported_test_card: 'That card number is not a supported test card.',
  reservation_expired: 'The reservation expired before payment.',
};
