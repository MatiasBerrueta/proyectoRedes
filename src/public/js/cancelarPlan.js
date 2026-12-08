document.addEventListener('DOMContentLoaded', () => {
    const formularioCancelar = document.getElementById('facturacion-form-cancelar');

    if (!formularioCancelar) return;

    formularioCancelar.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        const boton = formularioCancelar.querySelector('button[type="submit"]');
        const textoOriginal = boton.textContent;
        boton.disabled = true;
        boton.textContent = 'Cancelando...';

        try {
            const respuesta = await fetch('/cuenta/cancelar-plan', {
                method: 'POST',
            });

            const resultado = await respuesta.json();

            if (respuesta.status === 401) {
                alert(resultado.error || 'Iniciá sesión para cancelar el plan.');
                window.location.href = '/login';
                return;
            }

            if (!respuesta.ok || !resultado.success) {
                alert(resultado.error || 'No se pudo cancelar el plan.');
                boton.disabled = false;
                boton.textContent = textoOriginal;
                return;
            }

            alert('Tu plan fue cancelado.');
            window.location.reload();
        } catch (error) {
            alert('No se pudo cancelar el plan. Intentá de nuevo.');
            boton.disabled = false;
            boton.textContent = textoOriginal;
        }
    });
});
