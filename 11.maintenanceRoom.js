// 11.maintenanceRoom.js

document.addEventListener('DOMContentLoaded', function () {
    /* Sidebar toggle (same pattern as other pages) */
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    /* Search + pagination for rooms */
    const searchInput = document.getElementById('roomSearch');
    const clearSearchBtn = document.getElementById('roomSearchClear');
    const tableBody = document.getElementById('roomTableBody');
    const rows = Array.from(tableBody.querySelectorAll('tr'));

    const infoLabel = document.getElementById('roomTableInfo');
    const pagesContainer = document.getElementById('roomPaginationPages');
    const prevBtn = document.getElementById('roomPagePrev');
    const nextBtn = document.getElementById('roomPageNext');

    const ROWS_PER_PAGE = 6;
    let currentPage = 1;

    function getVisibleRows() {
        return rows.filter(row => row.dataset.hidden !== '1');
    }

    function buildPagination() {
        const visibleRows = getVisibleRows();
        const total = visibleRows.length;

        pagesContainer.innerHTML = '';

        if (total === 0) {
            prevBtn.disabled = true;
            nextBtn.disabled = true;
            infoLabel.textContent = 'No rooms found.';
            return;
        }

        const totalPages = Math.ceil(total / ROWS_PER_PAGE);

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

        if (total === 0) {
            rows.forEach(r => (r.style.display = 'none'));
            infoLabel.textContent = 'No rooms found.';
            buildPagination();
            return;
        }

        const totalPages = Math.ceil(total / ROWS_PER_PAGE);
        if (currentPage > totalPages) currentPage = totalPages;

        // Hide all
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
        infoLabel.textContent = `Showing ${from}–${to} of ${total} rooms`;

        buildPagination();
    }

    // Search filter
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

    // Prev / Next buttons
    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                renderTable();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            const totalVisible = getVisibleRows().length;
            const totalPages = Math.ceil(totalVisible / ROWS_PER_PAGE);
            if (currentPage < totalPages) {
                currentPage++;
                renderTable();
            }
        });
    }

    // Initial render
    renderTable();
});
