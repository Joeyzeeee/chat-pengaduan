import { OPEN_STATUSES, type Priority, type ReportRow, type UserRow } from './types';

export type SlaMap = Record<Priority, number>;

export function isReportLate(report: Pick<ReportRow, 'status' | 'ditugaskan_at' | 'prioritas'>, slaMap: SlaMap): boolean {
    if (report.status === 'Selesai' || report.status === 'Ditolak') return false;
    if (!report.ditugaskan_at || !report.prioritas) return false;
    const hours = slaMap[report.prioritas];
    if (!hours) return false;
    const assignedMs = new Date(report.ditugaskan_at).getTime();
    return assignedMs + hours * 3600_000 < Date.now();
}

export function canViewReport(user: UserRow, report: ReportRow): boolean {
    if (user.peran === 'staf') return true;
    if (user.peran === 'mahasiswa') return report.user_id === user.id;
    if (user.peran === 'teknisi') return report.teknisi_id === user.id;
    return false;
}

export function canAssignReport(user: UserRow, report: ReportRow): boolean {
    return user.peran === 'staf' && OPEN_STATUSES.includes(report.status);
}

export function canRejectReport(user: UserRow, report: ReportRow): boolean {
    return user.peran === 'staf' && report.status === 'Baru';
}

export function canProcessReport(user: UserRow, report: ReportRow): boolean {
    return user.peran === 'teknisi' && report.teknisi_id === user.id && report.status === 'Ditugaskan';
}

export function canCompleteReport(user: UserRow, report: ReportRow): boolean {
    return user.peran === 'teknisi' && report.teknisi_id === user.id && report.status === 'Diproses';
}

export function canReopenReport(user: UserRow, report: ReportRow): boolean {
    if (user.peran !== 'mahasiswa' || report.user_id !== user.id) return false;
    if (report.status !== 'Selesai') return false;
    if (report.reopen_count >= 2) return false;
    if (!report.selesai_at) return false;
    const deadlineMs = new Date(report.selesai_at).getTime() + 3 * 24 * 3600_000;
    return deadlineMs >= Date.now();
}

export function canRateReport(user: UserRow, report: ReportRow, hasRating: boolean): boolean {
    return user.peran === 'mahasiswa' && report.user_id === user.id && report.status === 'Selesai' && !hasRating;
}

export function canCommentReport(user: UserRow, report: ReportRow): boolean {
    if (!canViewReport(user, report)) return false;
    if (report.status === 'Ditolak') return false;
    if (report.status === 'Selesai' && report.selesai_at) {
        const deadlineMs = new Date(report.selesai_at).getTime() + 3 * 24 * 3600_000;
        return deadlineMs >= Date.now();
    }
    return true;
}
