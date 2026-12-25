    </main><!-- /main -->
</div><!-- /main wrapper -->

<!-- Mobile Sidebar Overlay -->
<div id="sidebarOverlay" class="hidden fixed inset-0 bg-black/60 z-30 lg:hidden" onclick="toggleSidebar()"></div>
<aside class="sidebar fixed top-0 left-0 z-40 flex flex-col overflow-y-auto lg:hidden translate-x-[-260px] transition-transform duration-300" id="mobileSidebar">
    <?php // Mobile sidebar content cloned via JS ?>
</aside>

<script>
function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    if (window.innerWidth >= 1024) return;
    sidebar.classList.toggle('hidden');
    overlay.classList.toggle('hidden');
}
// Confirm before delete
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', e => {
        if(!confirm('Are you sure you want to delete this?')) e.preventDefault();
    });
});
</script>
</body>
</html>
