import './bootstrap';

import { createClient } from '@supabase/supabase-js';

const supabaseUrl = document.querySelector('meta[name="supabase-url"]')?.getAttribute('content');
const supabaseAnonKey = document.querySelector('meta[name="supabase-anon-key"]')?.getAttribute('content');
const supabase = supabaseUrl && supabaseAnonKey
    ? createClient(supabaseUrl, supabaseAnonKey)
    : null;

const loginForm = document.querySelector('#supabase-login-form') || document.querySelector('[data-role-login]');

if (loginForm instanceof HTMLFormElement) {
    const errorMessage = document.querySelector('#login-error');
    const submitButton = document.querySelector('#login-submit') || loginForm.querySelector('button[type="submit"]');

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (errorMessage instanceof HTMLElement) {
            errorMessage.hidden = true;
        }

        if (!supabase) {
            if (errorMessage instanceof HTMLElement) {
                errorMessage.textContent = 'Konfigurasi Supabase belum tersedia. Hubungi administrator sistem.';
                errorMessage.hidden = false;
            }
            return;
        }

        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
        }

        try {
            const formData = new FormData(loginForm);
            const { data, error } = await supabase.auth.signInWithPassword({
                email: String(formData.get('email') ?? ''),
                password: String(formData.get('password') ?? ''),
            });

            if (error) {
                throw error;
            }

            if (!data.session?.access_token) {
                throw new Error('Login berhasil tetapi sesi tidak terbentuk. Silakan coba lagi.');
            }

            const response = await fetch('/auth/session', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': String(formData.get('_token') ?? ''),
                },
                body: JSON.stringify({
                    access_token: data.session.access_token,
                }),
            });
            const result = await response.json();

            if (!response.ok) {
                await supabase.auth.signOut();
                throw new Error(result.message ?? 'Tidak dapat memulai sesi aplikasi.');
            }

            window.location.assign(result.redirect);
        } catch (error) {
            if (errorMessage instanceof HTMLElement) {
                errorMessage.textContent = error instanceof Error
                    ? error.message
                    : 'Login gagal. Periksa koneksi lalu coba lagi.';
                errorMessage.hidden = false;
            }
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = false;
            }
        }
    });
}

document.querySelectorAll('[data-logout-form]').forEach((logoutForm) => {
    if (!(logoutForm instanceof HTMLFormElement)) {
        return;
    }

    logoutForm.addEventListener('submit', () => {
        if (!supabase) {
            return;
        }

        void supabase.auth.signOut({ scope: 'local' }).then(({ error }) => {
            if (error) console.error('Supabase local sign-out failed.', error);
        }).catch((error) => {
            console.error('Supabase local sign-out failed.', error);
        });
    });
});

const toastRegion = document.querySelector('[data-toast-region]');
let toastTimeout;

const showToast = (message) => {
    if (!(toastRegion instanceof HTMLElement)) {
        return;
    }

    toastRegion.textContent = message;
    toastRegion.classList.add('visible');
    window.clearTimeout(toastTimeout);
    toastTimeout = window.setTimeout(() => toastRegion.classList.remove('visible'), 3200);
};

document.querySelectorAll('[data-toast]').forEach((button) => {
    button.addEventListener('click', () => showToast(button.dataset.toast || 'Tindakan selesai.'));
});

document.querySelectorAll('[data-feedback-form]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!form.reportValidity()) {
            return;
        }

        const successMessage = form.dataset.success || 'Formulir berhasil diproses.';
        showToast(successMessage);
        form.reset();
    });
});

const searchInputs = document.querySelectorAll('[data-table-search]');
let activeReportStatus = document.querySelector('[data-filter-status].active')?.getAttribute('data-filter-status') || 'Semua';

const updateTables = () => {
    const rawTerms = [...searchInputs]
        .filter((input) => input instanceof HTMLInputElement)
        .map((input) => input.value.trim().toLowerCase())
        .filter(Boolean);
    const term = rawTerms[0] ?? '';

    document.querySelectorAll('[data-filter-table]').forEach((table) => {
        let visibleRows = 0;
        const rows = table.querySelectorAll('tbody tr:not(.guru-empty-row)');

        rows.forEach((row) => {
            const textMatch = term === '' || (row.textContent || '').toLowerCase().includes(term);
            const status = row.getAttribute('data-report-status');
            const statusMatch = activeReportStatus.toLowerCase() === 'semua'
                || status?.toLowerCase() === activeReportStatus.toLowerCase();
            const matches = textMatch && statusMatch;

            row.hidden = !matches;
            if (matches) visibleRows += 1;
        });

        const emptyRow = table.querySelector('.guru-empty-row');
        if (rows.length > 0 && visibleRows === 0) {
            if (!emptyRow) {
                const row = document.createElement('tr');
                row.className = 'guru-empty-row';
                row.innerHTML = `<td colspan="${table.querySelectorAll('thead th').length}">Tidak ada data yang cocok dengan pencarian atau filter.</td>`;
                table.querySelector('tbody')?.append(row);
            }
        } else {
            emptyRow?.remove();
        }
    });
};

searchInputs.forEach((input) => input.addEventListener('input', updateTables));

document.querySelectorAll('[data-filter-status]').forEach((button) => {
    button.addEventListener('click', () => {
        activeReportStatus = button.getAttribute('data-filter-status') || 'Semua';
        document.querySelectorAll('[data-filter-status]').forEach((tab) => tab.classList.toggle('active', tab === button));
        updateTables();
    });
});

updateTables();

const reportCheckboxes = () => [...document.querySelectorAll('[data-report-select]')]
    .filter((checkbox) => checkbox instanceof HTMLInputElement);

const updateSelectedCount = () => {
    const selected = reportCheckboxes().filter((checkbox) => checkbox.checked).length;
    document.querySelectorAll('[data-selected-count]').forEach((count) => {
        count.textContent = String(selected);
    });
};

document.querySelectorAll('[data-select-all]').forEach((checkbox) => {
    checkbox.addEventListener('change', () => {
        reportCheckboxes().forEach((rowCheckbox) => {
            rowCheckbox.checked = checkbox instanceof HTMLInputElement && checkbox.checked;
        });
        document.querySelectorAll('[data-select-all]').forEach((selectAll) => {
            if (selectAll instanceof HTMLInputElement) selectAll.checked = checkbox instanceof HTMLInputElement && checkbox.checked;
        });
        updateSelectedCount();
    });
});

reportCheckboxes().forEach((checkbox) => checkbox.addEventListener('change', updateSelectedCount));

const verifyReports = (rows) => {
    if (rows.length === 0) {
        showToast('Pilih setidaknya satu laporan untuk diverifikasi.');
        return;
    }

    rows.forEach((row) => {
        row.dataset.reportStatus = 'Terverifikasi';
        const statusCell = row.querySelector('td:last-child');
        if (statusCell) statusCell.innerHTML = '<span class="guru-status guru-status-success">Terverifikasi</span>';
        const checkbox = row.querySelector('[data-report-select]');
        if (checkbox instanceof HTMLInputElement) checkbox.checked = false;
    });

    document.querySelectorAll('[data-select-all]').forEach((checkbox) => {
        if (checkbox instanceof HTMLInputElement) checkbox.checked = false;
    });
    updateSelectedCount();
    updateTables();
    showToast(`Simulasi: ${rows.length} laporan ditandai terverifikasi di layar, belum disimpan ke database.`);
};

document.querySelector('[data-bulk-verify]')?.addEventListener('click', () => {
    const selectedRows = reportCheckboxes()
        .filter((checkbox) => checkbox.checked)
        .map((checkbox) => checkbox.closest('tr'))
        .filter((row) => row instanceof HTMLTableRowElement);
    verifyReports(selectedRows);
});

document.querySelectorAll('[data-review-action]').forEach((button) => {
    button.addEventListener('click', () => {
        const action = button.getAttribute('data-review-action');
        const row = document.querySelector('[data-report-status="Menunggu"]');

        if (row instanceof HTMLTableRowElement && action) {
            row.dataset.reportStatus = action;
            const statusCell = row.querySelector('td:last-child');
            if (statusCell) {
                const statusClass = action === 'Terverifikasi' ? 'guru-status-success' : 'guru-status-danger';
                statusCell.innerHTML = `<span class="guru-status ${statusClass}">${action}</span>`;
            }
            updateTables();
        }

        showToast(action === 'Terverifikasi'
            ? 'Simulasi: laporan ditandai terverifikasi di layar, belum disimpan ke database.'
            : 'Simulasi: laporan ditandai ditolak di layar, belum disimpan ke database.');
    });
});

document.querySelector('[data-reset-filters]')?.addEventListener('click', () => {
    document.querySelectorAll('.guru-history-filters input, .guru-history-filters select').forEach((field) => {
        if (field instanceof HTMLInputElement) field.value = '';
        if (field instanceof HTMLSelectElement) field.selectedIndex = 0;
    });
    searchInputs.forEach((input) => {
        if (input instanceof HTMLInputElement) input.value = '';
    });
    updateTables();
    showToast('Filter riwayat berhasil direset.');
});
