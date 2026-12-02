// Region flags as SVG. (Flag emoji don't render on Windows: they show as
// letters like "EU".) Europe, UK and North America get a flag; Global uses a
// globe, since it isn't a place with a flag.
export function RegionFlag({ code, size = 20 }: { code: string; size?: number }) {
  const height = Math.round(size * 0.7);

  if (code === 'europe') {
    // EU flag: 12 gold stars in a circle on blue.
    const stars = Array.from({ length: 12 }, (_, i) => {
      const angle = (i / 12) * 2 * Math.PI;
      return { x: 15 + 6 * Math.sin(angle), y: 10 - 6 * Math.cos(angle) };
    });
    return (
      <svg width={size} height={height} viewBox="0 0 30 20" aria-hidden="true">
        <rect width="30" height="20" fill="#003399" />
        {stars.map((s, i) => (
          <circle key={i} cx={s.x} cy={s.y} r="0.9" fill="#ffcc00" />
        ))}
      </svg>
    );
  }

  if (code === 'united-kingdom') {
    // Simplified Union Jack: blue field, white + red crosses and diagonals.
    return (
      <svg width={size} height={height} viewBox="0 0 30 20" aria-hidden="true">
        <rect width="30" height="20" fill="#012169" />
        <path d="M0 0l30 20M30 0 0 20" stroke="#fff" strokeWidth="4" />
        <path d="M0 0l30 20M30 0 0 20" stroke="#c8102e" strokeWidth="1.5" />
        <path d="M15 0v20M0 10h30" stroke="#fff" strokeWidth="6" />
        <path d="M15 0v20M0 10h30" stroke="#c8102e" strokeWidth="3.5" />
      </svg>
    );
  }

  if (code === 'north-america') {
    // Simplified US flag (the most recognisable flag for North America keys,
    // as on eneba.com): 13 red and white stripes, a blue canton with a few
    // dots for stars (real stars are invisible at 20px anyway).
    return (
      <svg width={size} height={height} viewBox="0 0 30 20" aria-hidden="true">
        <rect width="30" height="20" fill="#fff" />
        {Array.from({ length: 7 }, (_, i) => (
          <rect key={i} y={(i * 2 * 20) / 13} width="30" height={20 / 13} fill="#b22234" />
        ))}
        <rect width="13" height={(7 * 20) / 13} fill="#3c3b6e" />
        {Array.from({ length: 9 }, (_, i) => (
          <circle key={i} cx={2 + (i % 3) * 4.5} cy={1.8 + Math.floor(i / 3) * 3.6} r="0.7" fill="#fff" />
        ))}
      </svg>
    );
  }

  // global and anything unknown: a globe (Global isn't a place with a flag).
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
      <circle cx="12" cy="12" r="9" />
      <path d="M3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3z" />
    </svg>
  );
}
