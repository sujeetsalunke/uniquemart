const CRM_MEDIA_URL = (process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

export function resolveCrmMediaUrl(path: string | null | undefined): string | null {
  if (!path) return null;
  if (path.startsWith('http://') || path.startsWith('https://')) return path;
  const clean = path.replace(/^\/+/, '');
  if (clean.startsWith('storage/')) return `${CRM_MEDIA_URL}/${clean}`;
  return `${CRM_MEDIA_URL}/storage/${clean}`;
}
