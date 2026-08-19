/**
 * app.js — utilitas front-end bersama.
 */

/**
 * Pagination sisi-klien: menampilkan `perPage` baris per halaman tanpa
 * memecah/menghapus baris dari DOM (aman untuk tabel di dalam <form> dan
 * untuk pencetakan penuh via @media print).
 */
function tablePager(tableId, mountId, perPage) {
    const table = document.getElementById(tableId);
    const mount = document.getElementById(mountId);
    if (!table || !mount || !table.tBodies.length) return;

    const rows  = Array.from(table.tBodies[0].rows).filter(r => !r.hasAttribute('data-nopage'));
    const pages = Math.max(1, Math.ceil(rows.length / perPage));
    let cur = 1;

    function tag(label, page, kind) {
        if (kind === 'active')   return '<span class="active">' + label + '</span>';
        if (kind === 'disabled') return '<span class="disabled">' + label + '</span>';
        if (kind === 'dots')     return '<span class="dots">' + label + '</span>';
        return '<a href="#" data-p="' + page + '">' + label + '</a>';
    }

    function render() {
        rows.forEach((r, i) => {
            r.style.display = (Math.floor(i / perPage) + 1 === cur) ? '' : 'none';
        });
        if (pages <= 1) { mount.innerHTML = ''; return; }

        const win = 2, start = Math.max(1, cur - win), end = Math.min(pages, cur + win);
        let h = cur > 1 ? tag('‹', cur - 1) : tag('‹', 0, 'disabled');
        if (start > 1) { h += tag('1', 1); if (start > 2) h += tag('…', 0, 'dots'); }
        for (let i = start; i <= end; i++) h += tag(i, i, i === cur ? 'active' : '');
        if (end < pages) { if (end < pages - 1) h += tag('…', 0, 'dots'); h += tag(pages, pages); }
        h += cur < pages ? tag('›', cur + 1) : tag('›', 0, 'disabled');

        mount.innerHTML = '<div class="pagination">' + h + '</div>';
        mount.querySelectorAll('a[data-p]').forEach(a =>
            a.addEventListener('click', e => { e.preventDefault(); cur = +a.dataset.p; render(); }));
    }
    render();
}
