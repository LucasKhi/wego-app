/**
 * Generates a RFC-4122 v4 UUID suitable for the HTTP `Idempotency-Key` header.
 */
export function generateIdempotencyKey(prefix = 'wego') {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return `${prefix}_${crypto.randomUUID()}`;
    }

    const randomPart = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });

    return `${prefix}_${randomPart}`;
}
