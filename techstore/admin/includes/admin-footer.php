<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin layout footer
 * ---------------------------------------------------------------
 */
?>
        </div><!-- /.admin-content -->
    </div><!-- /.admin-main -->
</div><!-- /.admin-shell -->

<script src="<?= url('assets/js/script.js') ?>"></script>
<script>
// Sidebar toggle (mobile)
(function () {
    var burger = document.getElementById('adminBurger');
    var shell = document.getElementById('adminShell');
    if (burger && shell) {
        burger.addEventListener('click', function () {
            shell.classList.toggle('sidebar-open');
        });
    }
})();
</script>
</body>
</html>
