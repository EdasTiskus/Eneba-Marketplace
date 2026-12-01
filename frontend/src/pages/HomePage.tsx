import { useHomeLayout } from '../api/home';
import { StatusMessage } from '../components/StatusMessage';
import { BLOCKS } from '../features/home/blockRegistry';
import styles from '../features/home/HomeBlocks.module.css';

// "/": the homepage is whatever GET /api/home says, in that order.
// Each block then loads its own content (see blockRegistry.ts).
export function HomePage() {
  const layout = useHomeLayout();

  if (layout.isPending) return <StatusMessage kind="loading" />;
  if (layout.isError) return <StatusMessage kind="error" onRetry={() => layout.refetch()} />;

  return (
    <div className={styles.home}>
      {layout.data.map((section) => {
        const Block = BLOCKS[section.type];
        return Block ? <Block key={section.id} section={section} /> : null;
      })}
    </div>
  );
}
