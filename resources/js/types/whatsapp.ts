export type WhatsAppDeviceStatus = 'connected' | 'pairing' | 'disconnected';

export type WhatsAppDevice = {
    id: number;
    gowa_device_id: string;
    name: string;
    phone_number: string | null;
    status: WhatsAppDeviceStatus;
    status_label: string;
    chats_count: number;
    unread_count: number;
    last_connected_at: string | null;
    href: string;
};

export type WhatsAppDevicePayload = {
    device: WhatsAppDevice;
};

export type PairingQrPayload = {
    qr_data_url: string | null;
    expires_in: number;
};

export type PairingCodePayload = {
    pair_code: string;
};
