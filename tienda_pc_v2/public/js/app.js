document.addEventListener('DOMContentLoaded', () => {
    const badgeCarrito = document.getElementById('badgeCarrito');

    document.querySelectorAll('.btn-agregar-carrito').forEach(boton => {
        boton.addEventListener('click', async () => {
            const productoId = boton.dataset.id;
            const textoOriginal = boton.innerHTML;
            boton.disabled = true;

            try {
                const res = await fetch(`carrito.php?accion=agregar&id=${productoId}&ajax=1`);
                const data = await res.json();

                if (data.ok) {
                    if (badgeCarrito) badgeCarrito.textContent = data.total_items;
                    boton.style.backgroundColor = '#16a34a';
                    boton.innerHTML = '<i class="bi bi-check-lg me-1"></i>Agregado';
                    setTimeout(() => {
                        boton.style.backgroundColor = '';
                        boton.innerHTML = textoOriginal;
                        boton.disabled = false;
                    }, 1000);
                } else {
                    alert(data.mensaje || 'Sin stock disponible.');
                    boton.disabled = false;
                }
            } catch (e) {
                boton.disabled = false;
            }
        });
    });
});