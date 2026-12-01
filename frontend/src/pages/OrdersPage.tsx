import { Link } from 'react-router';
import { useOrders } from '../api/orders';
import { StatusMessage } from '../components/StatusMessage';
import { formatPrice } from '../lib/format';
import { STATUS_LABEL } from '../features/orders/orderLabels';
import styles from './OrderPage.module.css';

// /orders: the signed-in user's order history, newest first.
export function OrdersPage() {
  const orders = useOrders();

  if (orders.isPending) return <StatusMessage kind="loading" />;
  if (orders.isError) return <StatusMessage kind="error" onRetry={() => orders.refetch()} />;

  const list = orders.data.data;
  return (
    <div className={styles.page}>
      <h1>Your orders</h1>

      {list.length === 0 ? (
        <p className={styles.meta}>
          No orders yet. <Link to="/store">Browse the store</Link>
        </p>
      ) : (
        <ul className={styles.items}>
          {list.map((order) => (
            <li key={order.id}>
              <Link to={`/orders/${order.id}`} className={styles.orderRow}>
                <span>
                  <strong>{order.items.map((i) => i.product_title).join(', ')}</strong>
                  <span className={styles.meta}> · {new Date(order.created_at).toLocaleDateString('en-GB')}</span>
                </span>
                <span className={`${styles.status} ${styles[order.status]}`}>{STATUS_LABEL[order.status]}</span>
                <span className={styles.price}>{formatPrice(order.total_cents)}</span>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
