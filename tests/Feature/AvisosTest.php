<?php

it('RF-04: el aviso de éxito se cierra solo a los 4 segundos', function () {
    $this->blade('<x-avisos />')
        ->assertSee('setTimeout(() => this.quitar(aviso.id), 4000)', false)
        ->assertSee("aviso.tipo === 'exito'", false);
});

it('RF-83: cada tipo de aviso usa su color de la paleta', function () {
    $this->blade('<x-avisos />')
        ->assertSee('bg-green-100 text-green-800', false)
        ->assertSee('bg-amber-100 text-amber-800', false)
        ->assertSee('bg-red-100 text-red-800', false);
});

it('RF-85: el éxito usa role status y los demás role alert, dentro de una región aria-live', function () {
    $this->blade('<x-avisos />')
        ->assertSee("aviso.tipo === 'exito' ? 'status' : 'alert'", false)
        ->assertSee('aria-live="polite"', false);
});

it('RF-83: se ubica arriba a todo el ancho en móvil y a la derecha en escritorio', function () {
    $this->blade('<x-avisos />')
        ->assertSee('inset-x-0 top-0', false)
        ->assertSee('sm:right-0', false);
});

it('RF-06: un aviso con enlace dura 10 segundos y uno simple 4', function () {
    $this->blade('<x-avisos />')
        ->assertSee('if (aviso.enlace) {', false)
        ->assertSee('setTimeout(() => this.quitar(aviso.id), 10000)', false)
        ->assertSee('setTimeout(() => this.quitar(aviso.id), 4000)', false);
});

it('RF-06: el enlace del aviso lanza su evento y cierra el aviso', function () {
    $this->blade('<x-avisos />')
        ->assertSee('x-if="aviso.enlace"', false)
        ->assertSee('$dispatch(aviso.evento, aviso.datos)', false)
        ->assertSee('x-text="aviso.enlace"', false);
});

it('RF-81: el enlace del aviso mide al menos 44 px de alto', function () {
    $this->blade('<x-avisos />')
        ->assertSee('min-h-11 font-medium underline', false);
});
