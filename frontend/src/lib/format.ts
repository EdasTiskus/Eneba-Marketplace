// The ONLY place cents become euros, and only for display.
// Math on money stays in integer cents everywhere else.
const euro = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' });

export function formatPrice(cents: number): string {
  return euro.format(cents / 100);
}

// "6.39" (user input in euros) -> 639 cents. Returns undefined for empty/invalid input.
export function eurosToCents(input: string): number | undefined {
  const value = Number(input.replace(',', '.'));
  return input.trim() !== '' && Number.isFinite(value) && value >= 0 ? Math.round(value * 100) : undefined;
}
