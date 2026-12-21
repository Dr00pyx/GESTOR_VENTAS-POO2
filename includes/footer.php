<?php
$nombreTiendaFooter = $nombreTienda ?? cfg('nombre_tienda', 'CyberCore Hardware Perú');
$waFooter = $waNum ?? cfg('whatsapp', '51934580580');
?>
<footer class="bg-dark text-white-50 py-4 mt-5 border-top border-secondary border-opacity-25">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <span><?= esc($nombreTiendaFooter) ?> © <?= date('Y') ?> — Arquitectura PHP POO2</span>
        <div class="d-flex gap-3">
            <a href="productos.php" class="text-white-50 text-decoration-none">Catálogo</a>
            <a href="seguimiento.php" class="text-white-50 text-decoration-none">Rastrear Pedido</a>
            <a href="carrito.php" class="text-white-50 text-decoration-none">Carrito</a>
            <a href="admin/login.php" class="text-white-50 text-decoration-none">Admin</a>
        </div>
    </div>
</footer>

<a href="https://api.whatsapp.com/send?phone=<?= esc($waFooter) ?>&text=Hola%20<?= urlencode($nombreTiendaFooter) ?>,%20consulto%20por%20un%20componente"
   target="_blank" rel="noopener" class="whatsapp-float" title="Chatear por WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="public/js/app.js"></script>
</body>
</html>
