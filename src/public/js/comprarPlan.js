document.addEventListener('DOMContentLoaded', () => {
    const botonesComprar = document.querySelectorAll('.boton-comprar-plan');

    botonesComprar.forEach((boton) => {
        boton.addEventListener('click', async () => {
            const idPlan = boton.dataset.idPlan;
            const nombrePlan = boton.dataset.nombrePlan;
            const periodo = document.querySelector('.segmento__item--activo')?.dataset.periodo || 'mensual';
            const detallePeriodo = periodo === 'anual' ? ' con pago anual' : '';

            if (!confirm(`¿Querés contratar el ${nombrePlan}${detallePeriodo}?`)) return;

            const textoOriginal = boton.textContent;
            boton.disabled = true;
            boton.textContent = 'Contratando...';

            try {
                const respuesta = await fetch('/planes/comprar', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({ id_plan: idPlan, periodo: periodo }),
                });

                const resultado = await respuesta.json();

                if (respuesta.status === 401) {
                    alert(resultado.error || 'Iniciá sesión para contratar un plan.');
                    window.location.href = '/login';
                    return;
                }

                if (!respuesta.ok || !resultado.success) {
                    alert(resultado.error || 'No se pudo contratar el plan.');
                    boton.disabled = false;
                    boton.textContent = textoOriginal;
                    return;
                }

                alert(`Contrataste el ${resultado.plan.nombre}.`);
                boton.textContent = 'Plan contratado';
            } catch (error) {
                alert('No se pudo contratar el plan. Intentá de nuevo.');
                boton.disabled = false;
                boton.textContent = textoOriginal;
            }
        });
    });
});
