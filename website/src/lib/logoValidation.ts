export const MAX_LOGO_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB

export const ALLOWED_LOGO_MIME_TYPES = new Set([
  'image/png',
  'image/jpeg',
  'image/webp',
  'application/pdf',
]);

export const ALLOWED_LOGO_EXTENSIONS = new Set(['png', 'jpg', 'jpeg', 'webp', 'pdf']);

export interface LogoValidationResult {
  valid: boolean;
  error?: string;
}

export function validateLogoFile(file: { name: string; type: string; size: number }): LogoValidationResult {
  const ext = file.name.split('.').pop()?.toLowerCase() || '';

  if (ext === 'svg' || file.type === 'image/svg+xml') {
    return {
      valid: false,
      error: 'SVG files are not accepted for security reasons. Please upload PNG, JPG, WEBP, or PDF.',
    };
  }

  const mimeOk = file.type ? ALLOWED_LOGO_MIME_TYPES.has(file.type) : false;
  const extOk = ALLOWED_LOGO_EXTENSIONS.has(ext);

  if (!mimeOk && !extOk) {
    return {
      valid: false,
      error: 'Unsupported file format. Allowed formats: PNG, JPG, WEBP, or PDF.',
    };
  }

  if (file.type && !ALLOWED_LOGO_MIME_TYPES.has(file.type)) {
    return {
      valid: false,
      error: 'Unsupported file MIME type. Allowed formats: PNG, JPG, WEBP, or PDF.',
    };
  }

  if (file.size <= 0) {
    return {
      valid: false,
      error: 'Selected file appears to be empty.',
    };
  }

  if (file.size > MAX_LOGO_SIZE_BYTES) {
    return {
      valid: false,
      error: 'Logo file exceeds the 5 MB maximum limit. Please upload a smaller file.',
    };
  }

  return { valid: true };
}
