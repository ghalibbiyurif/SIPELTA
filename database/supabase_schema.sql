-- SIPELTA starter schema for Supabase PostgreSQL.
-- Run once in Supabase Dashboard > SQL Editor on a new project.

create table if not exists public.profiles (
    id uuid primary key references auth.users (id),
    email text,
    full_name text not null default 'Pengguna',
    role text not null default 'guru'
        check (role in ('admin', 'guru', 'osis')),
    is_active boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

alter table public.profiles add column if not exists email text;
alter table public.profiles add column if not exists is_active boolean not null default true;

update public.profiles as profiles
set email = auth_users.email
from auth.users as auth_users
where profiles.id = auth_users.id
  and profiles.email is distinct from auth_users.email;

create or replace function public.handle_new_auth_user()
returns trigger
language plpgsql
security definer
set search_path = ''
as $$
begin
    insert into public.profiles (id, email, full_name)
    values (
        new.id,
        new.email,
        coalesce(
            new.raw_user_meta_data ->> 'full_name',
            new.email,
            'Pengguna'
        )
    )
    on conflict (id) do nothing;

    return new;
end;
$$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created
    after insert on auth.users
    for each row execute function public.handle_new_auth_user();

create table if not exists public.classes (
    id bigint generated always as identity primary key,
    name text not null,
    grade smallint check (grade between 10 and 12),
    academic_year text not null,
    homeroom_teacher_id uuid references public.profiles (id),
    is_active boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    unique (name, academic_year)
);

create table if not exists public.students (
    id bigint generated always as identity primary key,
    nis text not null unique,
    nisn text unique,
    full_name text not null,
    gender text check (gender in ('L', 'P')),
    class_id bigint references public.classes (id),
    status text not null default 'aktif'
        check (status in ('aktif', 'nonaktif', 'lulus')),
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table if not exists public.violation_categories (
    id bigint generated always as identity primary key,
    name text not null unique,
    description text,
    points integer not null default 0 check (points >= 0),
    is_active boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table if not exists public.violation_reports (
    id bigint generated always as identity primary key,
    student_id bigint not null references public.students (id),
    category_id bigint not null references public.violation_categories (id),
    reported_by uuid references public.profiles (id),
    occurred_at timestamptz not null default now(),
    description text,
    status text not null default 'menunggu'
        check (status in ('menunggu', 'terverifikasi', 'ditolak')),
    verified_by uuid references public.profiles (id),
    verified_at timestamptz,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table if not exists public.disciplinary_actions (
    id bigint generated always as identity primary key,
    report_id bigint not null references public.violation_reports (id),
    action_type text not null,
    notes text,
    action_by uuid references public.profiles (id),
    action_at timestamptz not null default now(),
    created_at timestamptz not null default now()
);

create table if not exists public.confiscated_items (
    id bigint generated always as identity primary key,
    student_id bigint not null references public.students (id),
    report_id bigint references public.violation_reports (id),
    item_name text not null,
    description text,
    confiscated_by uuid references public.profiles (id),
    confiscated_at timestamptz not null default now(),
    status text not null default 'disita'
        check (status in ('disita', 'dikembalikan', 'dimusnahkan')),
    returned_at timestamptz,
    returned_to text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table if not exists public.student_inspections (
    id bigint generated always as identity primary key,
    student_id bigint not null references public.students (id),
    inspected_by uuid not null references public.profiles (id),
    occurred_at timestamptz not null default now(),
    location text,
    notes text,
    status text not null default 'menunggu'
        check (status in ('menunggu', 'terverifikasi', 'ditolak')),
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table if not exists public.student_inspection_findings (
    id bigint generated always as identity primary key,
    inspection_id bigint not null references public.student_inspections (id),
    criterion_key text not null,
    criterion_label text not null,
    is_compliant boolean not null,
    details text,
    points integer not null default 0 check (points >= 0),
    created_at timestamptz not null default now()
);

create table if not exists public.student_inspection_evidence (
    id bigint generated always as identity primary key,
    inspection_id bigint not null references public.student_inspections (id),
    storage_path text not null,
    original_name text not null,
    mime_type text not null,
    file_size integer not null check (file_size > 0),
    uploaded_by uuid not null references public.profiles (id),
    created_at timestamptz not null default now()
);

alter table public.violation_reports
    add column if not exists inspection_id bigint references public.student_inspections (id);
alter table public.violation_reports
    add column if not exists points_awarded integer check (points_awarded >= 0);

create index if not exists students_class_id_idx
    on public.students (class_id);
create index if not exists violation_reports_student_id_idx
    on public.violation_reports (student_id);
create index if not exists violation_reports_status_occurred_at_idx
    on public.violation_reports (status, occurred_at desc);
create index if not exists confiscated_items_student_status_idx
    on public.confiscated_items (student_id, status);
create index if not exists student_inspections_reporter_date_idx
    on public.student_inspections (inspected_by, occurred_at desc);
create index if not exists student_inspection_findings_inspection_id_idx
    on public.student_inspection_findings (inspection_id);
create index if not exists student_inspection_evidence_inspection_id_idx
    on public.student_inspection_evidence (inspection_id);
create unique index if not exists profiles_email_unique_idx
    on public.profiles (email)
    where email is not null;

-- Tables are accessed through the Laravel backend, not directly from the browser.
-- Add explicit policies later if the frontend needs direct Supabase Data API access.
alter table public.profiles enable row level security;
alter table public.classes enable row level security;
alter table public.students enable row level security;
alter table public.violation_categories enable row level security;
alter table public.violation_reports enable row level security;
alter table public.disciplinary_actions enable row level security;
alter table public.confiscated_items enable row level security;
alter table public.student_inspections enable row level security;
alter table public.student_inspection_findings enable row level security;
alter table public.student_inspection_evidence enable row level security;
