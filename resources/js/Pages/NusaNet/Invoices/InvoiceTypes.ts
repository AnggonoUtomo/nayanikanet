import { formatRupiah } from '../../../Support/DisplayFormat';
export type Invoice = { id: string; number: string; customer_id: string; customer_name: string; subscription_id: string; period: string; issue_at: string; due_at: string; grace_until: string; timezone: string; status: string; total: number; outstanding: number; revision: number; overdue: boolean; void_reason: string | null; snapshot: { operator_name: string; operator_address: string; operator_phone: string; customer_name: string; customer_number: string; location_address: string; package_name: string; footer: string } };
export const invoiceStatus = (status: string) => ({ DRAFT: 'Draf', UNPAID: 'Belum dibayar', PARTIAL: 'Sebagian', PAID: 'Lunas', VOID: 'Dibatalkan' })[status] ?? status;
export const money = formatRupiah;
export type Preview = { period: string; eligible: number; existing: number; new: number; total: number; dates: { issue_at: string; due_at: string; grace_until: string } };
