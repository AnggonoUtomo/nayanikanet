import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { usePermission } from './NusaPermissionGuard';
import type { PermissionRule } from '../Support/Permissions';

type Props = ComponentProps<typeof Link> & PermissionRule & { permission: string; fallback?: ReactNode };

export default function NusaPermissionLink({ permission, anyOf, allOf, fallback = null, ...props }: Props) {
    return usePermission({ permission, anyOf, allOf }) ? <Link {...props} /> : fallback;
}
