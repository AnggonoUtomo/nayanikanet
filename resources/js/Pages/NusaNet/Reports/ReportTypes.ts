import type { Status } from '../Subscriptions/SubscriptionTypes';
import type { TablePayload } from '../../../Types/tables';
export type ReportRow = { id: string; number: string; customer_name: string; period: string; due_at: string; total: number; paid: number; outstanding: number; age: number; status: string; inconsistent: boolean };
export type ReportSummary = { count: number; total: number; paid: number; outstanding: number; overdue: number; inconsistent: number; aging: { label: string; amount: number }[] };
export type ReportTable = TablePayload<ReportRow> & { summary: ReportSummary; as_of: string; observed_at: string; stale_at: string };
export type Eligibility = { state: 'CLEAR' | 'HAS_BALANCE' | 'NO_INVOICE' | 'CHECK'; label: string; network_state: 'UNKNOWN' };
export type Overview = { customers: number; subscriptions: number; period: string; observed_at: string; stale_at: string; network_state: 'UNKNOWN'; services: { id: string; status: Status; customer_name: string; eligibility: Eligibility }[]; finance?: ReportSummary; trend?: { period: string; amount: number }[] };
