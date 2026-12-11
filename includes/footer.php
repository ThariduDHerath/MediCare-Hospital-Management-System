<?php if (isset($_SESSION['user_id'])): ?>
        </main>
    </div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo url('js/script.js') . '?v=' . filemtime(__DIR__ . '/../js/script.js'); ?>"></script>
</body>
</html>
