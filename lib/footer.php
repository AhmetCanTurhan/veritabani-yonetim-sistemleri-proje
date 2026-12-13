</main>

<footer class="app-footer mt-auto">
    <div class="container app-container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><strong>Araç Lastiği Deposu Yönetim Sistemi</strong></span>
        <span>Lastik Depo Takip Paneli</span>
    </div>
</footer>

<script>
(function () {
    var kayitAnahtari = 'scroll_' + location.pathname;
    var kayitliKonum = sessionStorage.getItem(kayitAnahtari);
    if (kayitliKonum !== null) {
        sessionStorage.removeItem(kayitAnahtari);
        window.scrollTo({ top: parseInt(kayitliKonum, 10) || 0, left: 0, behavior: 'instant' });
        document.documentElement.style.visibility = '';
    }
    document.addEventListener('submit', function () {
        sessionStorage.setItem(kayitAnahtari, String(window.scrollY));
    });
    document.addEventListener('click', function (olay) {
        if (olay.target.closest('a[data-keep-scroll]')) {
            sessionStorage.setItem(kayitAnahtari, String(window.scrollY));
        }
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
