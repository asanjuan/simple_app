document.addEventListener("DOMContentLoaded", onload);


function onload(){
    
    const boton = document.querySelector('button[name="btn_modal"]');

    // Ejemplo de uso: añadir un evento
    boton.addEventListener('click', on_btnclick );
}

function on_btnclick(){
    abrirModal('./modules/masterdata/code/listado_codigo_barras.html','Listado', 95,95);
}