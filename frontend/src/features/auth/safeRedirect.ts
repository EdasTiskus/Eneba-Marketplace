// Where to go after login, from ?redirect=... in the URL.
// Only accept paths inside this app. Otherwise a link like
//   /login?redirect=https://evil.example
// would send a freshly signed-in user to a look-alike site ("open redirect").
// "//evil.example" and "/\evil.example" are also rejected: browsers treat them
// as links to another site.
export function safeRedirect(target: string | null, fallback = '/store'): string {
  if (!target || !target.startsWith('/') || target.startsWith('//') || target.startsWith('/\\')) {
    return fallback;
  }
  return target;
}

// "/login?redirect=/checkout" for the current page.
export function loginUrlFor(path: string): string {
  return `/login?redirect=${encodeURIComponent(path)}`;
}
