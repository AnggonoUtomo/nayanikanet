export type Status = 'PENDING' | 'ACTIVE' | 'SUSPENDED' | 'TERMINATED';
export type Subscription = { id: string; number: string; customer_id: string; customer_name: string; customer_number: string; location_id: string; location_address: string; package_id: string; package_code: string; package_name: string; speed_label: string; status: Status; billing_start_at: string; revision: number; transitions: Status[]; monthly_price?: number; status_reason?: string | null };
export type SubscriptionOptions = { request_key: string; locations: { id: string; address: string }[]; packages: { id: string; code: string; name: string; speed_label: string; monthly_price: number; active: boolean }[] };
export type ServiceCustomer = { id: string; customer_number: string; name: string };
export const statusLabel = (status: Status) => ({ PENDING: 'Tertunda', ACTIVE: 'Aktif', SUSPENDED: 'Ditangguhkan', TERMINATED: 'Diakhiri' })[status];
export const transitionLabel = (target: Status, current: Status) => target === 'TERMINATED' ? 'Akhiri layanan' : target === 'SUSPENDED' ? 'Tangguhkan bisnis' : current === 'SUSPENDED' ? 'Pulihkan bisnis' : 'Aktifkan bisnis';
export const rupiah = (value: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
