<?php if (current_user()): ?>
</main>
</div>
<?php else: ?>
</main>
<?php endif; ?>

<footer class="site-footer">
    <div class="footer-inner">
        <span>&copy; <?= e(date('Y')) ?> School Clinic</span>
        <?php if (current_user()): ?>
            <span>Logged in as <?= e(current_user()['name'] ?? current_user()['email'] ?? 'User') ?></span>
        <?php endif; ?>
    </div>
</footer>
</body>
</html>