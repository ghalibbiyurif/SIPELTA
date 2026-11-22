import './bootstrap';

import { createClient } from '@supabase/supabase-js';

const supabaseUrl = document.querySelector('meta[name="supabase-url"]')?.getAttribute('content');
const supabaseAnonKey = document.querySelector('meta[name="supabase-anon-key"]')?.getAttribute('content');
const supabase = supabaseUrl && supabaseAnonKey
    ? createClient(supabaseUrl, supabaseAnonKey)
    : null;

const loginForm = document.querySelector('#supabase-login-form');

if (loginForm instanceof HTMLFormElement) {
    const errorMessage = document.querySelector('#login-error');
    const submitButton = document.querySelector('#login-submit');

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!(errorMessage instanceof HTMLElement) || !(submitButton instanceof HTMLButtonElement)) {
            return;
        }

        errorMessage.hidden = true;

        if (!supabase) {
            errorMessage.textContent = 'Konfigurasi Supabase belum diisi. Periksa file .env lalu jalankan ulang Vite.';
            errorMessage.hidden = false;
            return;
        }

        submitButton.disabled = true;

        try {
            const formData = new FormData(loginForm);
            const { data, error } = await supabase.auth.signInWithPassword({
                email: String(formData.get('email') ?? ''),
                password: String(formData.get('password') ?? ''),
            });

            if (error) {
                throw error;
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
                    role: String(formData.get('role') ?? ''),
                }),
            });
            const result = await response.json();

            if (!response.ok) {
                await supabase.auth.signOut();
                throw new Error(result.message ?? 'Tidak dapat memulai sesi aplikasi.');
            }

            window.location.assign(result.redirect);
        } catch (error) {
            errorMessage.textContent = error instanceof Error
                ? error.message
                : 'Login gagal. Periksa koneksi lalu coba lagi.';
            errorMessage.hidden = false;
            submitButton.disabled = false;
        }
    });
}

const logoutForm = document.querySelector('#logout-form');

if (logoutForm instanceof HTMLFormElement) {
    logoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        await supabase?.auth.signOut();
        logoutForm.submit();
    });
}
