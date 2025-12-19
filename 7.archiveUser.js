// 7.archiveUser.js

document.addEventListener('DOMContentLoaded', function () {
    /* Sidebar toggle */
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    /* Search + pagination for archived users */
    const searchInput = document.getElementById('archiveSearch');
    const clearSearchBtn = document.getElementById('archiveSearchClear');
    const tableBody = document.getElementById('archiveTableBody');

    const infoLabel = document.getElementById('archiveTableInfo');
    const pagesContainer = document.getElementById('paginationPages');
    const prevBtn = document.getElementById('pagePrev');
    const nextBtn = document.getElementById('pageNext');

    if (!tableBody || !infoLabel || !pagesContainer || !prevBtn || !nextBtn) return;

    // ✅ exclude the "No archived users found" row
    const allRows = Array.from(tableBody.querySelectorAll('tr'));
    const emptyRow = tableBody.querySelector('tr.empty-row') || null;

    // these are the real data rows only
    const rows = allRows.filter(r => !r.classList.contains('empty-row'));

    const ROWS_PER_PAGE = 6;
    let currentPage = 1;

    function getVisibleRows() {
        return rows.filter(row => row.dataset.hidden !== '1');
    }

    function buildPagination(totalVisible) {
        pagesContainer.innerHTML = '';

        if (totalVisible === 0) {
            prevBtn.disabled = true;
            nextBtn.disabled = true;
            return;
        }

        const totalPages = Math.ceil(totalVisible / ROWS_PER_PAGE);

        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = i;
            btn.className = 'page-number' + (i === currentPage ? ' active' : '');
            btn.dataset.page = String(i);

            btn.addEventListener('click', () => {
                currentPage = i;
                renderTable();
            });

            pagesContainer.appendChild(btn);
        }

        prevBtn.disabled = currentPage === 1;
        nextBtn.disabled = currentPage === totalPages;
    }

    function renderTable() {
        const visibleRows = getVisibleRows();
        const total = visibleRows.length;

        // ✅ show empty row if no data
        if (total === 0) {
            rows.forEach(r => (r.style.display = 'none'));
            if (emptyRow) emptyRow.style.display = '';
            infoLabel.textContent = 'Showing 0–0 of 0 archived users';
            buildPagination(0);
            return;
        }

        // ✅ hide empty row when data exists
        if (emptyRow) emptyRow.style.display = 'none';

        const totalPages = Math.ceil(total / ROWS_PER_PAGE);
        if (currentPage > totalPages) currentPage = totalPages;

        // Hide all data rows first
        rows.forEach(row => {
            row.style.display = 'none';
        });

        const startIndex = (currentPage - 1) * ROWS_PER_PAGE;
        const endIndex = Math.min(startIndex + ROWS_PER_PAGE, total);

        for (let i = startIndex; i < endIndex; i++) {
            visibleRows[i].style.display = '';
        }

        const from = startIndex + 1;
        const to = endIndex;
        infoLabel.textContent = `Showing ${from}–${to} of ${total} archived users`;

        buildPagination(total);
    }

    function applySearch(term) {
        const value = term.toLowerCase().trim();

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const match = text.includes(value);
            row.dataset.hidden = match ? '0' : '1';
        });

        currentPage = 1;
        renderTable();
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            applySearch(this.value);
        });
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function () {
            if (!searchInput) return;
            searchInput.value = '';
            applySearch('');
            searchInput.focus();
        });
    }

    prevBtn.addEventListener('click', function () {
        if (currentPage > 1) {
            currentPage--;
            renderTable();
        }
    });

    nextBtn.addEventListener('click', function () {
        const totalVisible = getVisibleRows().length;
        const totalPages = Math.ceil(totalVisible / ROWS_PER_PAGE);
        if (currentPage < totalPages) {
            currentPage++;
            renderTable();
        }
    });

    // Initial render
    renderTable();
});
