export type Customer = { id: string; customer_number: string; name: string; phone: string; notes?: string | null; status: 'ACTIVE' | 'ARCHIVED'; revision: number };
export type Operator = { id: string; name: string; code: string };
export const customerStatus = (status: string) => status === 'ACTIVE' ? 'Aktif' : 'Diarsipkan';
