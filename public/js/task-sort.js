// Urutkan tugas proyek dengan menarik titik di kirinya, atau panah atas/bawah.
// Tugas boleh dipindah ke fase lain; hanya fase tujuan yang dikirim ke server.
(function () {
    const root = document.querySelector('[data-task-sort]');
    if (!root) return;

    const groups = Array.from(root.querySelectorAll('[data-task-group]'));
    const listOf = (group) => group.querySelector('[data-task-list]');
    const rowsOf = (group) => Array.from(listOf(group).querySelectorAll('[data-task-row]'));
    const groupOf = (row) => row.closest('[data-task-group]');
    const open = (group) => { window.Alpine.$data(group).open = true; };
    const line = Object.assign(document.createElement('div'), { className: 'drop-line' });
    let queue = Promise.resolve();
    let drag = null;

    const place = (row, list, before) => {
        const from = groupOf(row);
        list.insertBefore(row, before);
        new Set([from, groupOf(row)]).forEach(window.refreshTaskGroup);
    };

    // Simpan berurutan supaya dua geseran cepat tidak saling menimpa.
    const save = (row, list, before) => {
        const home = { list: row.parentElement, before: row.nextElementSibling };
        if (home.list === list && (before === row || home.before === before)) return;

        place(row, list, before);
        const group = groupOf(row);
        const body = JSON.stringify({ phase: group.dataset.phase, ids: rowsOf(group).map((item) => Number(item.dataset.taskId)) });

        queue = queue.then(async () => {
            try {
                const response = await fetch(root.dataset.taskSort, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body,
                });
                if (!response.ok) throw new Error();
            } catch (error) {
                place(row, home.list, home.before?.parentElement === home.list ? home.before : null);
                window.dispatchEvent(new CustomEvent('toast', { detail: 'Urutan belum tersimpan. Periksa koneksi, lalu coba lagi.' }));
            }
        });
    };

    const track = () => {
        if (!drag) return;

        // Gulir sendiri saat tugas ditarik ke tepi layar.
        const edge = 90;
        const speed = drag.y < edge ? drag.y - edge : Math.max(0, drag.y - (window.innerHeight - edge));
        if (speed !== 0) window.scrollBy({ top: speed / 5, behavior: 'instant' });

        drag.row.style.transform = `translateY(${drag.y - drag.startY + window.scrollY - drag.startScroll}px)`;
        const group = groups.find((item) => {
            const box = item.getBoundingClientRect();
            return drag.y >= box.top && drag.y <= box.bottom;
        });

        if (group && listOf(group).offsetParent === null) {
            // Fase yang tertutup terbuka setelah ditahan sebentar di atasnya.
            if (drag.over !== group) Object.assign(drag, { over: group, since: performance.now() });
            else if (performance.now() - drag.since > 350) open(group);
        } else if (group) {
            drag.over = group;
            const before = rowsOf(group).find((item) => {
                const box = item.getBoundingClientRect();
                return item !== drag.row && drag.y < box.top + box.height / 2;
            }) ?? null;
            if (line.parentElement !== listOf(group) || line.nextElementSibling !== before) listOf(group).insertBefore(line, before);
        }

        drag.frame = requestAnimationFrame(track);
    };

    const stop = (keep) => {
        if (!drag) return;
        const { row, frame } = drag;
        drag = null;
        cancelAnimationFrame(frame);
        row.style.transform = '';
        row.classList.remove('is-dragging');
        document.body.classList.remove('is-sorting');

        const list = line.parentElement;
        let before = line.nextElementSibling;
        line.remove();
        if (before === row) before = row.nextElementSibling;
        if (keep && list) save(row, list, before);
    };

    root.addEventListener('pointerdown', (event) => {
        const grip = event.target.closest('[data-task-grip]');
        if (!grip || event.button > 0 || drag) return;

        event.preventDefault();
        grip.focus({ preventScroll: true });
        const row = grip.closest('[data-task-row]');
        drag = { row, id: event.pointerId, y: event.clientY, startY: event.clientY, startScroll: window.scrollY, over: null, since: 0 };
        row.classList.add('is-dragging');
        document.body.classList.add('is-sorting');
        track();
    });
    window.addEventListener('pointermove', (event) => { if (drag?.id === event.pointerId) drag.y = event.clientY; });
    window.addEventListener('pointerup', (event) => { if (drag?.id === event.pointerId) stop(true); });
    window.addEventListener('pointercancel', () => stop(false));
    window.addEventListener('keydown', (event) => { if (event.key === 'Escape') stop(false); });

    root.addEventListener('keydown', (event) => {
        const grip = event.target.closest('[data-task-grip]');
        if (!grip || drag || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;

        event.preventDefault();
        const row = grip.closest('[data-task-row]');
        const down = event.key === 'ArrowDown';
        const near = down ? row.nextElementSibling : row.previousElementSibling;

        if (near) {
            save(row, row.parentElement, down ? near.nextElementSibling : near);
        } else {
            const next = groups[groups.indexOf(groupOf(row)) + (down ? 1 : -1)];
            if (!next) return;
            open(next);
            save(row, listOf(next), down ? listOf(next).firstElementChild : null);
        }

        setTimeout(() => grip.focus(), 0);
    });
})();
