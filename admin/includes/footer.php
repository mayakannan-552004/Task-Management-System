            </div>
        </main>
    </div>
    <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/admin.js"></script>
    <?php if (!empty($extraScript)): ?><script src="<?= BASE_URL ?>/assets/js/<?= htmlspecialchars($extraScript) ?>"></script><?php endif; ?>
</body>
</html>
