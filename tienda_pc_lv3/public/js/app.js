document.addEventListener('DOMContentLoaded', () => {
    const badgeCarrito = document.getElementById('badgeCarrito');

    document.querySelectorAll('.btn-agregar-carrito').forEach(boton => {
        boton.addEventListener('click', async () => {
            const productoId = boton.dataset.id;
            const textoOriginal = boton.innerHTML;
            boton.disabled = true;

            try {
                const res = await fetch(`carrito.php?accion=agregar&id=${encodeURIComponent(productoId)}&ajax=1`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (res.ok && data.ok) {
                    if (badgeCarrito) badgeCarrito.textContent = data.total_items;
                    boton.style.backgroundColor = '#16a34a';
                    boton.innerHTML = '<i class="bi bi-check-lg me-1"></i>Agregado';
                    setTimeout(() => {
                        boton.style.backgroundColor = '';
                        boton.innerHTML = textoOriginal;
                        boton.disabled = false;
                    }, 950);
                } else {
                    alert(data.mensaje || 'No se pudo agregar el producto.');
                    boton.innerHTML = textoOriginal;
                    boton.disabled = false;
                }
            } catch (e) {
                alert('Error de conexión al agregar al carrito.');
                boton.innerHTML = textoOriginal;
                boton.disabled = false;
            }
        });
    });

    // Actualización dinámica del total y costo de envío en checkout (Strategy Recojo vs Domicilio)
    const selectEntrega = document.getElementById('selectEntrega');
    const totalEl = document.getElementById('totalDinamico');
    const costoEnvioEl = document.getElementById('costoEnvioTexto');
    const inputDireccion = document.getElementById('inputDireccion');

    if (selectEntrega && totalEl && costoEnvioEl) {
        const actualizarTotalesCheckout = () => {
            const moneda = totalEl.dataset.moneda || 'S/';
            const esDomicilio = selectEntrega.value === 'envio_domicilio';
            const total = esDomicilio ? totalEl.dataset.domicilio : totalEl.dataset.recojo;
            const envio = esDomicilio ? totalEl.dataset.envio : '0.00';

            totalEl.textContent = `${moneda} ${Number(total).toFixed(2)}`;
            costoEnvioEl.textContent = `${moneda} ${Number(envio).toFixed(2)}`;
            if (inputDireccion) {
                inputDireccion.required = esDomicilio;
            }
        };

        selectEntrega.addEventListener('change', actualizarTotalesCheckout);
        actualizarTotalesCheckout();
    }
});
