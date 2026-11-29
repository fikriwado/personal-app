import type { WhatsAppLabelColor } from '@/types/whatsapp';

/**
 * Mirrors App\Enums\WhatsAppLabelColor. The hex value is only used to render
 * dots and chips, the stored value is the colour name.
 */
export const labelColors: { value: WhatsAppLabelColor; hex: string }[] = [
    { value: 'slate', hex: '#64748b' },
    { value: 'red', hex: '#ef4444' },
    { value: 'orange', hex: '#f97316' },
    { value: 'amber', hex: '#f59e0b' },
    { value: 'green', hex: '#22c55e' },
    { value: 'teal', hex: '#14b8a6' },
    { value: 'blue', hex: '#3b82f6' },
    { value: 'purple', hex: '#a855f7' },
    { value: 'pink', hex: '#ec4899' },
];
