export type OperatorValue = string | number | string[];
export type OperatorDefinition = { key: string; group: string; label: string; type: 'string' | 'integer' | 'enum' | 'string_array'; max: number; options?: Record<string, string> };
export type OperatorSettings = { values: Record<string, OperatorValue>; version: string; groups: Record<string, string>; definitions: OperatorDefinition[]; allowedGroups?: string[]; canUpdate: boolean; canUpdatePaymentMethods: boolean };

export function operatorGroupValues(definitions: OperatorDefinition[], group: string, values: Record<string, OperatorValue>) {
    return Object.fromEntries(definitions.filter(d => d.group === group).map(d => {
        const value = values[d.key];
        return [d.key, d.type === 'integer' && typeof value === 'string' && /^\d+$/.test(value) ? Number(value) : value];
    }));
}
