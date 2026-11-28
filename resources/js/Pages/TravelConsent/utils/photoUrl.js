/**
 * Resolve a stored Travel Consent photo path or object into a browser-accessible URL.
 */
export function resolveTravelConsentPhotoUrl(photoOrPath) {
  const raw =
    photoOrPath && typeof photoOrPath === 'object'
      ? photoOrPath.url || photoOrPath.path || ''
      : photoOrPath || '';

  const trimmed = String(raw).trim();
  if (!trimmed) return '';

  if (
    trimmed.startsWith('http://') ||
    trimmed.startsWith('https://') ||
    trimmed.startsWith('data:') ||
    trimmed.startsWith('/storage/')
  ) {
    return trimmed;
  }

  const normalized = trimmed.replace(/^\/+/, '');
  if (normalized.startsWith('storage/')) {
    return `/${normalized}`;
  }

  return `/storage/${normalized}`;
}
