export function canShareQuotation(quotation) {
    const today = new Date();
    const date = [
        today.getFullYear(),
        String(today.getMonth() + 1).padStart(2, '0'),
        String(today.getDate()).padStart(2, '0'),
    ].join('-');

    return ['approved', 'not_required'].includes(quotation.internal_approval_status)
        && !['rejected', 'expired'].includes(quotation.customer_acceptance)
        && (!quotation.valid_until || String(quotation.valid_until).slice(0, 10) >= date);
}
