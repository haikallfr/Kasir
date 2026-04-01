document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    function showSidebar() {
        sidebar.classList.remove('-ml-48');
        mainContent.classList.add('ml-48');
        openBtn && openBtn.classList.add('hidden');
        localStorage.setItem('sidebarHidden', 'false');
        document.documentElement.style.overflowX = 'hidden';
        document.body.style.overflowX = 'hidden';
    }

    function hideSidebar() {
        sidebar.classList.add('-ml-48');
        mainContent.classList.remove('ml-48');
        openBtn && openBtn.classList.remove('hidden');
        localStorage.setItem('sidebarHidden', 'true');
        document.documentElement.style.overflowX = 'hidden';
        document.body.style.overflowX = 'hidden';
    }

    if (localStorage.getItem('sidebarHidden') === 'true') {
        hideSidebar();
    } else {
        showSidebar();
    }

    openBtn && openBtn.addEventListener('click', showSidebar);
    closeBtn && closeBtn.addEventListener('click', hideSidebar);
});