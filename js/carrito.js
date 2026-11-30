function actualizarContador(cantidad) {
  document.querySelectorAll(".contadorCarrito").forEach(contador => {
    contador.textContent = cantidad;
  });
}

window.addEventListener("pageshow", async function () {
  try {
    const respuesta = await fetch("../php/carrito.php?cantidad=1", {cache: "no-store"});
    const datos = await respuesta.json();
    actualizarContador(datos.cantidad);
  } catch (error) {
    console.error("No se pudo consultar el carrito.");
  }
});

document.addEventListener("submit", async function (evento) {
  const formulario = evento.target;
  const accion = formulario.querySelector('[name="accion"]');
  if (!accion || accion.value !== "agregar" || !formulario.action.endsWith("/carrito.php")) return;

  evento.preventDefault();
  const boton = formulario.querySelector('button[type="submit"]');
  const datos = new FormData(formulario);
  datos.append("sinRedireccion", "1");
  if (boton) boton.disabled = true;

  try {
    const respuesta = await fetch(formulario.action, {method: "POST", body: datos});
    const resultado = await respuesta.json();
    actualizarContador(resultado.cantidad);
    if (resultado.tipo !== "success") alert(resultado.mensaje);
  } catch (error) {
    alert("No se pudo agregar el producto. Intenta nuevamente.");
  } finally {
    if (boton) boton.disabled = false;
  }
});
