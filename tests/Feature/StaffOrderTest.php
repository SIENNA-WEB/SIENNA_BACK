<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Order;
use App\Models\Variant;
use App\Models\Payment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->employee = User::factory()->create([
        'role_id' => Role::where('name', 'employee')->firstOrFail()->id,
        'active' => true,
    ]);

    $this->variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    Sanctum::actingAs($this->customer);

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $response = $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    $this->order = Order::where(
        'order_ref', $response->json('order_ref')
    )->firstOrFail();

    Sanctum::actingAs($this->employee);
});

function confirmStaffTestPayment(Order $order): void
{
    $payment = new Payment();

    $payment->forceFill([
        'order_id' => $order->id,
        'purchase_attempt_id' => $order->purchase_attempt_id,
        'provider_reference' => 'STAFF-QA-001',
        'amount' => $order->total,
        'transaction_date' => now(),
        'status' => 'confirmed',
    ])->save();

    $order->update([
        'status' => Order::PAID,
    ]);

    $order->purchaseAttempt()->update([
        'status' => Order::PAID,
    ]);
}

test('un empleado puede preparar un pedido pagado', function () {
    confirmStaffTestPayment($this->order);

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/ready'
    )->assertOk()
        ->assertJsonPath('status', Order::READY_FOR_PICKUP);

    expect($this->order->fresh()->status)
        ->toBe(Order::READY_FOR_PICKUP);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $this->order->id,
        'user_id' => $this->employee->id,
        'status' => Order::READY_FOR_PICKUP,
        'change_origin' => 'staff',
    ]);
});

test('un empleado puede entregar un pedido con el codigo correcto', function () {
    confirmStaffTestPayment($this->order);

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/ready'
    )->assertOk();

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/delivered',
        ['pickup_code' => $this->order->order_ref]
    )->assertOk()
        ->assertJsonPath('status', Order::DELIVERED);

    expect($this->order->fresh()->status)
        ->toBe(Order::DELIVERED);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $this->order->id,
        'user_id' => $this->employee->id,
        'status' => Order::DELIVERED,
        'change_origin' => 'staff',
    ]);
});

test('rechaza un codigo de recoleccion incorrecto', function () {
    confirmStaffTestPayment($this->order);

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/ready'
    )->assertOk();

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/delivered',
        ['pickup_code' => (string) \Illuminate\Support\Str::uuid()]
    )->assertUnprocessable();

    expect($this->order->fresh()->status)
        ->toBe(Order::READY_FOR_PICKUP);
});

test('no permite entregar un pedido que no esta listo', function () {
    confirmStaffTestPayment($this->order);

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/delivered',
        ['pickup_code' => $this->order->order_ref]
    )->assertStatus(409);

    expect($this->order->fresh()->status)
        ->toBe(Order::PAID);
});

test('no permite preparar un pedido sin pago confirmado', function () {
    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/ready'
    )->assertStatus(409);

    expect($this->order->fresh()->status)
        ->toBe(Order::PENDING_PAYMENT);
});

test('repetir cambios de estado no duplica el historial', function () {
    confirmStaffTestPayment($this->order);

    $ready = '/api/v1/staff/orders/'.$this->order->id.'/ready';

    $delivered = '/api/v1/staff/orders/'.$this->order->id.'/delivered';

    $this->patchJson($ready)->assertOk();
    $this->patchJson($ready)->assertOk();

    $this->patchJson($delivered, [
        'pickup_code' => $this->order->order_ref,
    ])->assertOk();

    $this->patchJson($delivered, [
        'pickup_code' => $this->order->order_ref,
    ])->assertOk();

    expect(
        $this->order->statusHistories()
            ->where('status', Order::READY_FOR_PICKUP)
            ->count()
    )->toBe(1);

    expect(
        $this->order->statusHistories()
            ->where('status', Order::DELIVERED)
            ->count()
    )->toBe(1);
});

test('un cliente no puede administrar la entrega de pedidos', function () {
    confirmStaffTestPayment($this->order);

    Sanctum::actingAs($this->customer);

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/ready'
    )->assertForbidden();

    $this->patchJson(
        '/api/v1/staff/orders/'.$this->order->id.'/delivered',
        ['pickup_code' => $this->order->order_ref]
    )->assertForbidden();

    expect($this->order->fresh()->status)
        ->toBe(Order::PAID);
});