import Index from './Index';
import type { TablePayload } from '../../../Types/tables';
import type { Profile } from './ConnectionTypes';
export default function PlatformIndex(props: { table: TablePayload<Profile>; requestKey: string }) { return <Index {...props} platform />; }
