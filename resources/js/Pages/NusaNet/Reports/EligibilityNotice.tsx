import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { Eligibility } from './ReportTypes';
export default function EligibilityNotice({ eligibility }: { eligibility: Eligibility }) {
    return <><NusaStatusBadge tone={eligibility.state === 'CLEAR' ? 'success' : 'neutral'}>{eligibility.label}</NusaStatusBadge><p className="field-description">Seluruh tagihan terbit layanan diperiksa lintas periode. Keadaan router belum diketahui. Tinjau status layanan dan target terkelola sebelum pemulihan manual; pembayaran tidak menjalankan pemulihan.</p></>;
}
