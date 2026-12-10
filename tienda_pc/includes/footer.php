<?php
$waNum = DB::config('whatsapp', '51934580580');
$direccionTienda = DB::config('direccion', 'Av. Tecnológica 450');
$correoSoporte = DB::config('correo_soporte', 'ventas@cybercore.pe');
?>

<!-- Botón Flotante WhatsApp (Igual que en la web de referencia) -->
<a href="https://api.whatsapp.com/send?phone=<?= esc($waNum) ?>&text=Hola%20<?= urlencode($nombreTienda) ?>,%20tengo%20una%20consulta%20sobre%20componentes%20de%20PC" 
   target="_blank" class="whatsapp-float" title="Chatea con nosotros por WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>

<footer class="bg-oscuro text-light pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-md-4">
                <h5 class="fw-bold text-white mb-3"><i class="bi bi-cpu-fill text-naranja me-2"></i><?= esc($nombreTienda) ?></h5>
                <p class="small text-secondary">Especialistas en venta de componentes de computadora, hardware gamer, estaciones de trabajo y ensambles profesionales con garantía oficial.</p>
            </div>
            <div class="col-md-4">
                <h6 class="fw-bold text-uppercase text-naranja mb-3">Enlaces Rápidos</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="productos.php?filtro=ofertas" class="text-secondary text-decoration-none">Ofertas de la Semana</a></li>
                    <li class="mb-2"><a href="productos.php?filtro=nuevo" class="text-secondary text-decoration-none">Nuevos Ingresos</a></li>
                    <li class="mb-2"><a href="productos.php?categoria=12" class="text-secondary text-decoration-none">Combos y PCs Armadas</a></li>
                    <li class="mb-2"><a href="carrito.php" class="text-secondary text-decoration-none">Mi Carrito de Compras</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="fw-bold text-uppercase text-naranja mb-3">Contacto y Tiendas</h6>
                <p class="small text-secondary mb-1"><i class="bi bi-geo-alt-fill text-naranja me-2"></i><?= esc($direccionTienda) ?></p>
                <p class="small text-secondary mb-1"><i class="bi bi-whatsapp text-success me-2"></i>+<?= esc($waNum) ?></p>
                <p class="small text-secondary mb-0"><i class="bi bi-envelope-fill text-naranja me-2"></i><?= esc($correoSoporte) ?></p>
            </div>
        </div>
        <div class="text-center pt-3 small text-secondary">
            © <?= date('Y') ?> <?= esc($nombreTienda) ?> - Todos los derechos reservados.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="public/js/app.js"></script>
</body>
</html>