// Umpan balik kecil saat aplikasi dipakai: centang tugas, angka berjalan,
// tombol yang memberi tahu sedang bekerja, dan saringan yang langsung berlaku.
(function () {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const toast = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: message }));

    const refreshGroup = (group) => {
        if (group) {
            const total = group.querySelectorAll('[data-task-row]').length;
            const done = group.querySelectorAll('[data-task-row].is-done').length;
            const count = group.querySelector('[data-group-count]');

            if (count) {
                count.textContent = count.dataset.groupCount === 'left' ? count.dataset.template.replace('#', Number(count.dataset.total) - done) : (total > 0 ? `${done}/${total}` : 'Kosong');
            }

            group.classList.toggle('is-all-done', total > 0 && done === total);
        }
    };
    window.refreshTaskGroup = refreshGroup;

    const refreshCounts = (row, project) => {
        refreshGroup(row.closest('[data-task-group]'));

        if (project) {
            document.querySelectorAll(`[data-project-progress="${row.dataset.project}"]`).forEach((element) => {
                const fill = element.querySelector('.progress-fill');
                const label = element.querySelector('[data-progress-label]');
                const tasks = element.querySelector('[data-progress-tasks]');

                if (fill) fill.style.width = `${project.progress_percent}%`;
                if (label) label.textContent = `${project.progress_percent}%`;
                if (tasks) tasks.textContent = `${project.done_count}/${project.task_count}`;
            });
        }
    };

    const toggleTask = async (form) => {
        const row = form.closest('[data-task-row]');
        const button = form.querySelector('button');
        const input = form.querySelector('[name="status"]');

        if (!row || form.dataset.busy) return;

        const complete = button.getAttribute('aria-pressed') !== 'true';
        const show = (done) => {
            button.setAttribute('aria-pressed', String(done));
            row.classList.toggle('is-done', done);
        };

        form.dataset.busy = '1';
        input.value = complete ? 'done' : form.dataset.previous;
        const body = new FormData(form);
        show(complete);
        if (complete && navigator.vibrate) navigator.vibrate(12);

        try {
            const response = await fetch(form.getAttribute('action'), { method: 'POST', headers: { Accept: 'application/json' }, body });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            const select = row.querySelector('[data-task-status]');
            if (select) select.value = payload.task.status;
            refreshCounts(row, payload.project);
        } catch (error) {
            show(!complete);
            toast('Tugas belum tersimpan. Periksa koneksi, lalu coba lagi.');
        } finally {
            delete form.dataset.busy;
        }
    };

    // Hak akses: sakelar berubah dulu, lalu dikembalikan bila server menolak.
    const changeAccess = async (form) => {
        const row = form.closest('[data-access-row]');
        const toggles = Array.from(row.querySelectorAll('[data-access-toggle]'));
        const set = (toggle, allowed) => {
            toggle.querySelector('button').setAttribute('aria-checked', String(allowed));
            toggle.querySelector('[name="allowed"]').value = allowed ? '0' : '1';
        };
        const isOn = (toggle) => toggle.querySelector('button').getAttribute('aria-checked') === 'true';
        const before = toggles.map(isOn);

        if (row.dataset.busy) return;
        row.dataset.busy = '1';
        const body = new FormData(form);

        if (form.matches('[data-access-reset]')) {
            toggles.forEach((toggle) => set(toggle, toggle.dataset.default === '1'));
        } else {
            set(form, !isOn(form));
        }

        try {
            const response = await fetch(form.getAttribute('action'), { method: 'POST', headers: { Accept: 'application/json' }, body });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            row.querySelector('[data-access-reset]').classList.toggle('invisible', !payload.customized);
            toast(payload.message);
        } catch (error) {
            toggles.forEach((toggle, index) => set(toggle, before[index]));
            toast('Akses belum tersimpan. Periksa koneksi, lalu coba lagi.');
        } finally {
            delete row.dataset.busy;
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented) return;

        if (form.matches('[data-task-check]')) {
            event.preventDefault();
            toggleTask(form);
            return;
        }

        if (form.matches('[data-access-toggle], [data-access-reset]')) {
            event.preventDefault();
            changeAccess(form);
            return;
        }

        if (form.getAttribute('target') === '_blank' || (form.getAttribute('method') ?? 'get').toLowerCase() === 'get') return;

        // Cegah kiriman ganda, dan tunjukkan bahwa tombolnya sedang bekerja.
        if (form.dataset.sent) {
            event.preventDefault();
            return;
        }

        form.dataset.sent = '1';
        event.submitter?.classList.add('is-busy');
    });

    // Kembali lewat tombol Back harus memulihkan form yang tadi dikirim.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-sent]').forEach((form) => delete form.dataset.sent);
        document.querySelectorAll('.is-busy').forEach((button) => button.classList.remove('is-busy'));
    });

    document.addEventListener('change', (event) => {
        const form = event.target.closest('form[data-auto-submit]');
        if (!form || event.target.type === 'search') return;

        // Tanggal yang baru diketik separuh jangan sampai memuat ulang halaman.
        if (event.target.type === 'date') {
            const date = event.target.value;
            if (date !== '' && Number(date.slice(0, 4)) < 2000) return;
        }

        form.requestSubmit();
    });

    // Jangan kirim saringan kosong agar alamat halamannya tetap rapi.
    document.addEventListener('submit', (event) => {
        if (!event.target.matches('form[data-auto-submit]')) return;
        const empty = Array.from(event.target.elements).filter((field) => field.name && field.value === '' && !field.disabled);
        empty.forEach((field) => { field.disabled = true; });
        setTimeout(() => empty.forEach((field) => { field.disabled = false; }), 0);
    });

    // Tautan ke modul yang tertutup jadi teks biasa, tombolnya hilang. Server tetap menolak bila dibuka langsung.
    document.addEventListener('DOMContentLoaded', () => {
        const closed = (document.body.dataset.closedPaths ?? '').split(',').filter(Boolean);
        if (closed.length === 0) return;

        const isClosed = (address) => {
            const url = new URL(address, location.href);
            if (url.origin !== location.origin) return false;
            // Tab keuangan dan dokumen proyek boleh dibuka lewat Proyek atau Keuangan.
            if (/^\/projects\/(\d+\/(keuangan|arsip$)|spk\/)/.test(url.pathname) && !closed.includes('/keuangan')) return false;

            return closed.some((path) => url.pathname === path || url.pathname.startsWith(`${path}/`));
        };

        document.querySelectorAll('a[href]').forEach((link) => {
            if (!isClosed(link.href)) return;
            if (/\b(btn|menu-item|back-link)/.test(link.className)) link.remove();
            else link.removeAttribute('href');
        });
        document.querySelectorAll('form[action]').forEach((form) => {
            if (isClosed(form.getAttribute('action'))) form.remove();
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        if (calm) return;

        document.querySelectorAll('[data-count-up]').forEach((element) => {
            const finalText = element.textContent.trim();
            const target = Number(finalText.replace(/\D/g, ''));
            if (!target) return;

            const prefix = finalText.match(/^\D*/)[0];
            const started = performance.now();
            const step = (now) => {
                const progress = Math.min(1, (now - started) / 650);
                const value = Math.round(target * (1 - Math.pow(1 - progress, 4)));
                element.textContent = progress < 1 ? prefix + value.toLocaleString('id-ID') : finalText;
                if (progress < 1) requestAnimationFrame(step);
            };

            requestAnimationFrame(step);
        });
    });
})();
