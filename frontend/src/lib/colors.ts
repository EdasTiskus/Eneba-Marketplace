// Small deterministic string hash -> a hue (0-359). The same text always gets
// the same color, so placeholder covers and banners look stable across visits.
export function hueFor(text: string): number {
  let hash = 0;
  for (const char of text) {
    hash = (hash * 31 + char.charCodeAt(0)) | 0; // | 0 keeps it a 32-bit integer
  }
  return Math.abs(hash) % 360;
}

export function gradientFor(text: string): string {
  const hue = hueFor(text);
  return `linear-gradient(160deg, hsl(${hue} 70% 45%), hsl(${(hue + 50) % 360} 65% 22%))`;
}
