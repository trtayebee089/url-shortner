// Reverse proxies may encode the profile marker before passing the URI to Node.
// Decode only the marker; encoded separators must not change route structure.
export function bioPathname(url: URL): string {
  return url.pathname.replace(/^\/%40/i, '/@')
}
