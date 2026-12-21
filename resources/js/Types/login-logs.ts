import { formatDateTime } from '../Support/DisplayFormat';
export type LoginLogEntry = { id: string; user_id: string | null; identity: string; occurred_at: string; outcome: 'success' | 'failure' | 'blocked' | 'logout' | 'unknown'; outcome_label: string; source: string; critical: boolean; ip_address?: string | null; user_agent?: string };
export const loginTime = (value: string) => formatDateTime(value);
export const loginTone = (outcome: LoginLogEntry['outcome']) => outcome === 'success' ? 'success' as const : outcome === 'failure' ? 'danger' as const : outcome === 'blocked' ? 'warning' as const : 'neutral' as const;
