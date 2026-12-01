import { useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router';
import { ApiError } from '../api/client';
import { useOrder } from '../api/orders';
import { StatusMessage } from '../components/StatusMessage';
import { FAILURE_TEXT, STATUS_LABEL } from '../features/orders/orderLabels';
import { formatPrice } from '../lib/format';
import styles from './OrderPage.module.css';

// /orders/:id: one order. Keys are shown only when paid (the API enforces it).
export function OrderPage() {
  const { id = '' } = useParams();
  const [searchParams] = useSearchParams();
  const order = useOrder(id);

  if (order.isPending) return <StatusMessage kind="loading" />;
  if (order.isError) {
    // Someone else's order or a wrong id: the API says 404 either way.
    return order.error instanceof ApiError && order.error.status === 404 ? (
      <div className={styles.notFound}>
        <h1>Order not found</h1>
        <Link to="/orders">Your orders</Link>
      </div>
    ) : (
      <StatusMessage kind="error" onRetry={() => order.refetch()} />
    );
  }

  const o = order.data;
  return (
    <div className={styles.page}>
      <Link to="/orders" className={styles.back}>
        ← Your orders
      </Link>

      {searchParams.get('new') && o.status === 'paid' && (
        <p className={styles.success}>Payment successful. Your keys are ready below.</p>
      )}

      <div className={styles.header}>
        <h1>Order</h1>
        <span className={`${styles.status} ${styles[o.status]}`}>{STATUS_LABEL[o.status]}</span>
      </div>
      <p className={styles.meta}>
        #{o.id.slice(0, 8)} · {new Date(o.created_at).toLocaleString('en-GB')}
        {o.status === 'pending' && o.reserved_until && <> · keys reserved until {new Date(o.reserved_until).toLocaleTimeString('en-GB')}</>}
      </p>
      {o.failure_reason && <p className={styles.failure}>{FAILURE_TEXT[o.failure_reason] ?? o.failure_reason}</p>}

      <ul className={styles.items}>
        {o.items.map((item, index) => (
          <li key={index} className={styles.item}>
            <div className={styles.itemHeader}>
              <span>
                {item.quantity} ×{' '}
                {item.product_slug ? <Link to={`/products/${item.product_slug}`}>{item.product_title}</Link> : item.product_title}
                <span className={styles.seller}> · sold by {item.seller_name}</span>
              </span>
              <span className={styles.price}>{formatPrice(item.line_total_cents)}</span>
            </div>

            {item.keys && (
              <ul className={styles.keys}>
                {item.keys.map((code) => (
                  <KeyRow key={code} code={code} />
                ))}
              </ul>
            )}
          </li>
        ))}
      </ul>

      <div className={styles.total}>
        <span>Total</span>
        <span>{formatPrice(o.total_cents)}</span>
      </div>
    </div>
  );
}

function KeyRow({ code }: { code: string }) {
  const [copied, setCopied] = useState(false);

  return (
    <li className={styles.key}>
      <code>{code}</code>
      <button
        type="button"
        onClick={async () => {
          await navigator.clipboard.writeText(code);
          setCopied(true);
          setTimeout(() => setCopied(false), 1500);
        }}
      >
        {copied ? 'Copied ✓' : 'Copy'}
      </button>
    </li>
  );
}
