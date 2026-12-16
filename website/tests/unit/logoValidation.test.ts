import { describe, expect, it } from 'vitest';
import { MAX_LOGO_SIZE_BYTES, validateLogoFile } from '@/lib/logoValidation';

describe('validateLogoFile', () => {
  it('accepts valid PNG, JPG, WEBP, and PDF files within 5MB', () => {
    expect(validateLogoFile({ name: 'brand-logo.png', type: 'image/png', size: 1024 * 400 })).toEqual({ valid: true });
    expect(validateLogoFile({ name: 'artwork.pdf', type: 'application/pdf', size: 2 * 1024 * 1024 })).toEqual({ valid: true });
    expect(validateLogoFile({ name: 'photo.webp', type: 'image/webp', size: 512 * 1024 })).toEqual({ valid: true });
  });

  it('rejects SVG files explicitly', () => {
    const res = validateLogoFile({ name: 'vector.svg', type: 'image/svg+xml', size: 1024 });
    expect(res.valid).toBe(false);
    expect(res.error).toContain('SVG');
  });

  it('rejects oversized files above 5MB', () => {
    const res = validateLogoFile({ name: 'huge.png', type: 'image/png', size: MAX_LOGO_SIZE_BYTES + 1 });
    expect(res.valid).toBe(false);
    expect(res.error).toContain('5 MB');
  });

  it('rejects unsupported MIME types or extensions', () => {
    const res = validateLogoFile({ name: 'script.exe', type: 'application/x-msdownload', size: 1024 });
    expect(res.valid).toBe(false);
  });
});
