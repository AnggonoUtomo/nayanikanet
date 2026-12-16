import { createContext, useContext, type Dispatch, type SetStateAction } from 'react';
import type { DemoData, Operator, Role, Screen } from './model';

export type Route = { path: string; params: URLSearchParams };
export type PreviewState = 'ready' | 'loading' | 'empty' | 'error' | 'stale' | 'forbidden';
export type Support = { original: Role; operatorId: string; reason: string };
export type DemoContextValue = {
    data: DemoData; setData: Dispatch<SetStateAction<DemoData>>; role: Role; changeRole: (role: Role) => void;
    operator: Operator; setOperatorId: (id: string) => void; route: Route; go: (path: string, params?: Record<string, string>) => void;
    screen: Screen; previewState: PreviewState; setPreviewState: (state: PreviewState) => void;
    support: Support | null; startSupport: (operatorId: string, reason: string) => void; stopSupport: () => void;
    dirty: boolean; setDirty: (dirty: boolean) => void;
};
export const DemoContext = createContext<DemoContextValue | null>(null);
export function useDemo() { const context = useContext(DemoContext); if (!context) throw new Error('Konteks mockup belum tersedia.'); return context; }
export function useAbilities() {
    const { role, support } = useDemo(); const write = !support;
    return { customers: write && ['Owner', 'Admin'].includes(role), billing: write && ['Owner', 'Admin', 'Kasir'].includes(role), payment: write && ['Owner', 'Kasir'].includes(role), paymentVoid: write && role === 'Owner', network: write && role === 'Admin Jaringan', members: write && ['Owner', 'Admin'].includes(role), settings: write && ['Owner', 'Admin'].includes(role), platform: write && ['Super System', 'Super Admin'].includes(role) };
}
