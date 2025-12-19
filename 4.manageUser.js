// Search + pagination + sidebar toggle (mirrors 11.maintenanceRoom.js)
document.addEventListener('DOMContentLoaded', () => {
  const layout = document.querySelector('.dashboard-layout');
  const sidebarToggle = document.getElementById('sidebarToggle');
  sidebarToggle?.addEventListener('click', () => layout?.classList.toggle('sidebar-collapsed'));

  const searchInput = document.getElementById('userSearch');
  const clearBtn    = document.getElementById('userSearchClear');
  const tbody       = document.getElementById('userTableBody');
  const rows        = Array.from(tbody.querySelectorAll('tr'));
  const infoLabel   = document.getElementById('userTableInfo');
  const pagesWrap   = document.getElementById('userPaginationPages');
  const prevBtn     = document.getElementById('userPagePrev');
  const nextBtn     = document.getElementById('userPageNext');

  const ROWS_PER_PAGE = 6;
  let currentPage = 1;

  const visibleRows = () => rows.filter(r => r.dataset.hidden !== '1');

  function buildPagination() {
    const total = visibleRows().length;
    pagesWrap.innerHTML = '';
    if (!total) { prevBtn.disabled = true; nextBtn.disabled = true; return; }
    const totalPages = Math.ceil(total / ROWS_PER_PAGE);
    if (currentPage > totalPages) currentPage = totalPages;

    for (let i=1;i<=totalPages;i++){
      const b = document.createElement('button');
      b.type='button';
      b.textContent = i;
      b.className = 'page-number' + (i===currentPage?' active':'');
      b.addEventListener('click', ()=>{ currentPage = i; render(); });
      pagesWrap.appendChild(b);
    }
    prevBtn.disabled = currentPage===1;
    nextBtn.disabled = currentPage===totalPages;
  }

  function render() {
    const vis = visibleRows();
    const total = vis.length;

    rows.forEach(r => r.style.display='none');
    if (!total){
      infoLabel.textContent = 'No users found.';
      buildPagination();
      return;
    }

    const totalPages = Math.ceil(total / ROWS_PER_PAGE);
    if (currentPage > totalPages) currentPage = totalPages;

    const start = (currentPage-1)*ROWS_PER_PAGE;
    const end   = Math.min(start+ROWS_PER_PAGE, total);
    for (let i=start;i<end;i++) vis[i].style.display='';

    infoLabel.textContent = `Showing ${start+1}–${end} of ${total} users`;
    buildPagination();
  }

  function applySearch(term){
    const q = term.toLowerCase().trim();
    rows.forEach(r=>{
      const t = r.innerText.toLowerCase();
      r.dataset.hidden = t.includes(q) ? '0' : '1';
    });
    currentPage = 1;
    render();
  }

  searchInput?.addEventListener('input', e => applySearch(e.target.value));
  clearBtn?.addEventListener('click', ()=>{
    if (!searchInput) return;
    searchInput.value=''; applySearch(''); searchInput.focus();
  });

  prevBtn?.addEventListener('click', ()=>{ if(currentPage>1){ currentPage--; render(); }});
  nextBtn?.addEventListener('click', ()=>{
    const totalPages = Math.ceil(visibleRows().length / ROWS_PER_PAGE);
    if(currentPage < totalPages){ currentPage++; render(); }
  });

  render();
});
