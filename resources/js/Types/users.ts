import { formatDate } from '../Support/DisplayFormat';
export type ManagedUser = { id: string; name: string; email: string; is_active: boolean; created_at: string | null; updated_at: string | null; deleted_at: string | null; version: string; avatar_url: string | null; can: { update: boolean; delete: boolean; restore: boolean; assign_roles: boolean } };
export const userDate = (value: string | null) => value ? formatDate(value) : 'Belum tersedia';

export type UserPageLinks = { index: string; submit: string; show: string | null; edit: string | null };
