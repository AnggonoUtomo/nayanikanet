export type NetworkAccount = {
    id: string; mapping_id: string | null; router_id: string; router_name: string;
    ppp_username: string; profile: string | null; disabled: string | null;
    subscription_id: string | null; customer_id: string | null; customer_name: string;
    customer_number: string; location_address: string; status: string; stored_status: string | null;
    state_label: string; revision: number | null; observation_id: string | null; observed_at: string | null;
    reason: string | null; issue: string | null; is_example: boolean; managed_fields: string[]; approved_at: string | null;
    can: Record<'match' | 'approve' | 'manage' | 'release', boolean>;
    history: { action: string; status: string; revision: number; reason: string; created_at: string }[];
};
export type SubscriptionOption = { id: string; customer_id: string; customer_name: string; customer_number: string; location_address: string; package_name: string; revision: number };
export type MappingAction = 'match' | 'approve' | 'manage' | 'release';
export const actionLabels: Record<MappingAction, string> = { match: 'Cocokkan langganan', approve: 'Setujui pemetaan', manage: 'Tetapkan dikelola', release: 'Lepas pemetaan' };
