export function normalizeIndianPhone(raw: string): string {
  const digits = raw.replace(/\D/g, '');
  if (digits.length === 12 && digits.startsWith('91')) {
    return digits.slice(2);
  }
  if (digits.length === 11 && digits.startsWith('0')) {
    return digits.slice(1);
  }
  return digits;
}

export function isValidIndianPhone(raw: string): boolean {
  const ten = normalizeIndianPhone(raw);
  return /^[6-9]\d{9}$/.test(ten);
}

export function isValidEmail(raw: string): boolean {
  if (!raw.trim()) return true; // Optional unless explicitly required
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(raw.trim());
}

export function validateQuickEnquiry(fields: {
  name: string;
  phone: string;
  email: string;
  qty: number;
  moq: number;
}): Record<string, string> {
  const errors: Record<string, string> = {};
  if (fields.name.trim().length < 2) {
    errors.name = 'Please enter your name (minimum 2 characters).';
  }
  if (!isValidIndianPhone(fields.phone)) {
    errors.phone = 'Please enter a valid 10-digit Indian mobile number.';
  }
  if (fields.email.trim() && !isValidEmail(fields.email)) {
    errors.email = 'Please enter a valid work email address.';
  }
  if (!Number.isInteger(fields.qty) || fields.qty > 1_000_000) {
    errors.qty = 'Enter a whole quantity of at most 1,000,000 units.';
  } else if (fields.qty < fields.moq) {
    errors.qty = `Minimum order quantity for this product is ${fields.moq} units.`;
  }
  return errors;
}
