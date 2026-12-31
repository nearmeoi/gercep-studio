// Umpan balik kecil saat aplikasi dipakai: centang tugas, angka berjalan,
// tombol yang memberi tahu sedang bekerja, dan saringan yang langsung berlaku.
(function () {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const toast = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: message }));

    const refreshCounts = (row, project) => {
        const group = row.closest('[data-task-group]');

        if (group) {
            const total = group.querySelectorAll('[data-task-row]').length;
            const done = group.querySelectorAll('[data-task-row].is-done').length;
            const count = group.querySelector('[data-group-count]');

            if (count) {
                count.textContent = count.dataset.groupCount === 'left' ? count.dataset.template.replace('#', Number(count.dataset.total) - done) : `${done}/${total}`;
            }

            group.classList.toggle('is-all-done', total > 0 && done === total);
        }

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

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented) return;

        if (form.matches('[data-task-check]')) {
            event.preventDefault();
            toggleTask(form);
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
