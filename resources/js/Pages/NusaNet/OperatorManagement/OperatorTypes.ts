export type Operator = { id: string; code: string; name: string; status: string; timezone: string; activated_at?: string | null };
export const statusLabel: Record<string,string> = { DRAFT: 'Draf', PENDING_ACTIVATION: 'Menunggu aktivasi', ACTIVE: 'Aktif', SUSPENDED: 'Ditangguhkan', CLOSED: 'Ditutup' };
