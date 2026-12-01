import { useEffect, useState } from 'react';

// True once `active` has stayed true for `delayMs`. Used to say "waking up the
// server" when a request is slow (Render's free tier sleeps when idle).
export function useSlowFlag(active: boolean, delayMs = 3000): boolean {
  const [slow, setSlow] = useState(false);

  useEffect(() => {
    if (!active) return;
    const timer = setTimeout(() => setSlow(true), delayMs);
    // Cleanup runs when `active` changes or the component unmounts:
    // stop the timer and reset, ready for the next slow request.
    return () => {
      clearTimeout(timer);
      setSlow(false);
    };
  }, [active, delayMs]);

  // Derived during render, so it's never "slow" while inactive.
  return active && slow;
}
