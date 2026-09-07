<?php

use App\Models\Insurance;
use App\Models\User;

it('redirects guests from admin insurance pages', function () {
    $this->get(route('admin.insurances.index'))
        ->assertRedirect('/login');

    $this->get(route('admin.insurances.create'))
        ->assertRedirect('/login');

    $insurance = Insurance::factory()->create();

    $this->get(route('admin.insurances.edit', $insurance))
        ->assertRedirect('/login');
});

it('shows the admin insurances index page for authenticated admins', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $insurance = Insurance::factory()->create([
        'name' => 'Seguros Monterrey',
        'code' => 'MTY-CONV',
    ]);

    $this->get(route('admin.insurances.index'))
        ->assertOk()
        ->assertSee('Convenios de Seguro')
        ->assertSee('Seguros Monterrey')
        ->assertSee('MTY-CONV')
        ->assertSee('Nuevo convenio');
});

it('shows the admin insurances create page', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->get(route('admin.insurances.create'))
        ->assertOk()
        ->assertSee('Nuevo Convenio')
        ->assertSee('Nombre de la Aseguradora')
        ->assertSee('Código del Convenio')
        ->assertSee('Guardar Convenio');
});

it('stores a new insurance agreement and redirects', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $response = $this->post(route('admin.insurances.store'), [
        'name' => 'Allianz México',
        'code' => 'ALL-CONV',
        'discount_rate' => 12.50,
        'description' => 'Descuento general Allianz',
        'status' => '1',
    ]);

    $response->assertRedirect(route('admin.insurances.index'));
    $response->assertSessionHas('swal');

    $this->assertDatabaseHas('insurances', [
        'name' => 'Allianz México',
        'code' => 'ALL-CONV',
        'discount_rate' => 12.50,
        'status' => true,
    ]);
});

it('rejects duplicate insurance codes', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    Insurance::factory()->create(['code' => 'DUP-CODE']);

    $this->post(route('admin.insurances.store'), [
        'name' => 'Seguro A',
        'code' => 'DUP-CODE',
        'discount_rate' => 10.00,
    ])->assertSessionHasErrors('code');
});

it('shows the insurance edit page', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $insurance = Insurance::factory()->create([
        'name' => 'Seguro Editable',
        'code' => 'EDIT-01',
    ]);

    $this->get(route('admin.insurances.edit', $insurance))
        ->assertOk()
        ->assertSee('Editar convenio')
        ->assertSee('Seguro Editable')
        ->assertSee('EDIT-01');
});

it('updates an insurance agreement', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $insurance = Insurance::factory()->create([
        'name' => 'Seguro Previo',
        'code' => 'PREV-01',
        'discount_rate' => 5.00,
        'status' => true,
    ]);

    $response = $this->put(route('admin.insurances.update', $insurance), [
        'name' => 'Seguro Modificado',
        'code' => 'PREV-01',
        'discount_rate' => 15.00,
        'status' => '0',
    ]);

    $response->assertRedirect(route('admin.insurances.index'));
    $response->assertSessionHas('swal');

    $this->assertDatabaseHas('insurances', [
        'id' => $insurance->id,
        'name' => 'Seguro Modificado',
        'discount_rate' => 15.00,
        'status' => false,
    ]);
});

it('deletes an insurance agreement', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $insurance = Insurance::factory()->create();

    $response = $this->delete(route('admin.insurances.destroy', $insurance));

    $response->assertRedirect(route('admin.insurances.index'));
    $response->assertSessionHas('swal');

    $this->assertDatabaseMissing('insurances', ['id' => $insurance->id]);
});
