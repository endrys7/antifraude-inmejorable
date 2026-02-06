function verHistorial(idCuenta) {

    fetch("panel.php?ver_historial=" + idCuenta)
        .then(res => res.text())
        .then(html => {
            document.getElementById("contenidoHistorial").innerHTML = html;
            document.getElementById("modalHistorial").style.display = "flex";
        });
}

function cerrarHistorial() {
    document.getElementById("modalHistorial").style.display = "none";
}
