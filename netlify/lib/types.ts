export type Role = 'mahasiswa' | 'staf' | 'teknisi';
export type ReportStatus = 'Baru' | 'Ditugaskan' | 'Diproses' | 'Selesai' | 'Ditolak';
export type Priority = 'rendah' | 'sedang' | 'tinggi';

export interface UserRow {
    id: number;
    nama: string;
    email: string;
    password: string;
    peran: Role;
    aktif: boolean;
    must_change_password: boolean;
    created_at: Date | string;
}

export interface LocationRow {
    id: number;
    gedung: string;
    ruang: string;
    aktif: boolean;
}

export interface CategoryRow {
    id: number;
    nama: string;
    aktif: boolean;
}

export interface SlaSettingRow {
    id: number;
    prioritas: Priority;
    batas_jam: number;
}

export interface ReportRow {
    id: number;
    user_id: number;
    location_id: number;
    category_id: number;
    deskripsi: string;
    prioritas_usulan: Priority;
    prioritas: Priority | null;
    status: ReportStatus;
    teknisi_id: number | null;
    alasan_ditolak: string | null;
    reopen_count: number;
    ditugaskan_at: Date | string | null;
    selesai_at: Date | string | null;
    created_at: Date | string;
    updated_at: Date | string;
    // Joined convenience fields
    gedung?: string;
    ruang?: string;
    category_nama?: string;
    reporter_nama?: string;
    technician_nama?: string | null;
}

export interface ReportPhotoRow {
    id: number;
    report_id: number;
    path: string;
    tipe: 'awal' | 'bukti';
    uploaded_by: number;
    created_at: Date | string;
}

export interface CommentRow {
    id: number;
    report_id: number;
    user_id: number;
    isi: string;
    created_at: Date | string;
    author_nama?: string;
    author_peran?: Role;
}

export interface StatusLogRow {
    id: number;
    report_id: number;
    dari_status: ReportStatus | null;
    ke_status: ReportStatus;
    catatan: string | null;
    aktor_id: number;
    created_at: Date | string;
    actor_nama?: string;
    actor_peran?: Role;
}

export interface RatingRow {
    id: number;
    report_id: number;
    skor: number;
    ulasan: string | null;
    created_at: Date | string;
}

export interface NotificationRow {
    id: number;
    user_id: number;
    report_id: number | null;
    pesan: string;
    dibaca_at: Date | string | null;
    created_at: Date | string;
}

export const ROLES: Role[] = ['mahasiswa', 'staf', 'teknisi'];
export const STATUSES: ReportStatus[] = ['Baru', 'Ditugaskan', 'Diproses', 'Selesai', 'Ditolak'];
export const OPEN_STATUSES: ReportStatus[] = ['Baru', 'Ditugaskan', 'Diproses'];
export const PRIORITIES: Priority[] = ['rendah', 'sedang', 'tinggi'];
