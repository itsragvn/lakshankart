<?php
/**
 * Admin Footer & Scripts
 */

declare(strict_types=1);
?>
            </main>
            
            <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto">
                &copy; <?= date('Y') ?> <strong>Lakshan Kart</strong> Administration Portal &bull; Core PHP 8+ & MySQL
            </footer>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Admin JS -->
    <script src="<?= ASSETS_URL ?>js/admin.js?v=<?= time() ?>"></script>
</body>
</html>
