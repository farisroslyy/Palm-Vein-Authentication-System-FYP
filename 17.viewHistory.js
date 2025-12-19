document.addEventListener('DOMContentLoaded', () => {
  /* === SIDEBAR TOGGLE === */
  const layout = document.querySelector('.dashboard-layout');
  const sidebarToggle = document.getElementById('sidebarToggle');
  if (layout && sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
      layout.classList.toggle('sidebar-collapsed');
    });
  }

  /* === MONTH DROPDOWN (RELOAD PAGE) === */
  const monthSelect = document.getElementById('monthSelect');
  if (monthSelect) {
    monthSelect.addEventListener('change', () => {
      const value = monthSelect.value; // e.g. "2025-12"
      window.location.href = '17.viewHistory.php?month=' + encodeURIComponent(value);
    });
  }

  /* === TABLE ELEMENTS === */
  const tbody     = document.getElementById('historyTbody');
  const searchInput = document.getElementById('historySearch');
  const clearSearch = document.getElementById('clearSearch');
  const infoLabel  = document.getElementById('historyTableInfo');
  const pagesWrap  = document.getElementById('hisPages');
  const prevBtn    = document.getElementById('hisPrev');
  const nextBtn    = document.getElementById('hisNext');
  const downloadBtn = document.getElementById('downloadCsv');

  // If there is no table (shouldn’t happen, but just in case) stop here
  if (!tbody) return;

  const rows = Array.from(tbody.querySelectorAll('tr'));
  const ROWS_PER_PAGE = 6;
  let currentPage = 1;

  /* === HELPERS === */
  function visibleRows() {
    // rows that are not filtered out
    return rows.filter(r => r.dataset.hidden !== '1');
  }

  function buildPagination() {
    const total = visibleRows().length;
    pagesWrap.innerHTML = '';

    if (!total) {
      prevBtn.disabled = true;
      nextBtn.disabled = true;
      return;
    }

    const totalPages = Math.ceil(total / ROWS_PER_PAGE);
    if (currentPage > totalPages) currentPage = totalPages;

    for (let i = 1; i <= totalPages; i++) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'page-number' + (i === currentPage ? ' active' : '');
      btn.textContent = i;
      btn.addEventListener('click', () => {
        currentPage = i;
        render();
      });
      pagesWrap.appendChild(btn);
    }

    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages;
  }

  function render() {
    const vis = visibleRows();
    const total = vis.length;

    rows.forEach(r => { r.style.display = 'none'; });

    if (!total) {
      if (infoLabel) infoLabel.textContent = 'No logs found.';
      buildPagination();
      return;
    }

    const start = (currentPage - 1) * ROWS_PER_PAGE;
    const end   = Math.min(start + ROWS_PER_PAGE, total);

    for (let i = start; i < end; i++) {
      vis[i].style.display = '';
    }

    if (infoLabel) {
      infoLabel.textContent = `Showing ${start + 1}–${end} of ${total} logs`;
    }
    buildPagination();
  }

  function applySearch(query) {
    const term = (query || '').toLowerCase().trim();

    rows.forEach(r => {
      const match = r.innerText.toLowerCase().includes(term);
      r.dataset.hidden = match ? '0' : '1';
    });

    currentPage = 1;
    render();
  }

  /* === SEARCH EVENTS === */
  if (searchInput) {
    searchInput.addEventListener('input', e => {
      applySearch(e.target.value);
    });
  }

  if (clearSearch) {
    clearSearch.addEventListener('click', () => {
      searchInput.value = '';
      applySearch('');
      searchInput.focus();
    });
  }

  /* === PREV / NEXT PAGE === */
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      if (currentPage > 1) {
        currentPage--;
        render();
      }
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      const total = visibleRows().length;
      const totalPages = Math.ceil(total / ROWS_PER_PAGE);
      if (currentPage < totalPages) {
        currentPage++;
        render();
      }
    });
  }

  /* === DOWNLOAD CSV (VISIBLE ROWS ONLY) === */
  if (downloadBtn) {
    downloadBtn.addEventListener('click', () => {
      const vis = visibleRows();
      if (!vis.length) return;

      const headers = ['#', 'Room', 'Batch ID', 'Doctor', 'Role', 'Timestamp'];
      const lines = [headers.join(',')];

      vis.forEach(tr => {
        const cols = Array.from(tr.querySelectorAll('td'));
        const row = cols.map((td, idx) => {
          // Room and Doctor cells contain links
          if (idx === 1) {
            const a = td.querySelector('.link-room');
            return `"${(a ? a.textContent : td.textContent).trim()}"`;
          }
          if (idx === 3) {
            const a = td.querySelector('.link-doctor');
            return `"${(a ? a.textContent : td.textContent).trim()}"`;
          }
          return `"${td.textContent.trim()}"`;
        });
        lines.push(row.join(','));
      });

      const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const url  = URL.createObjectURL(blob);
      const a    = document.createElement('a');
      a.href = url;
      a.download = 'history-log.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    });
  }

  /* === FIRST RENDER === */
  render();
});
