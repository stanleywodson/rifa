<?php

namespace Tests\Feature;

use App\Domain\Draws\DrawService;
use App\Domain\Draws\Enums\DrawOutcome;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\PaymentConfirmationService;
use App\Domain\Raffles\Enums\DrawMethod;
use App\Domain\Raffles\Enums\RaffleStatus;
use App\Domain\Tenants\Enums\TenantRole;
use App\Domain\Tickets\Enums\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aba "Sortear": encerrar vendas manualmente e sortear ao vivo entre os números pagos.
 */
class LiveDrawTest extends TestCase
{
  use RefreshDatabase;

  protected function raffleWithSales(array $paid, array $pending = []): array
  {
    [$tenant, $owner] = $this->organizer();
    $raffle = $this->publishedRaffle($tenant, ['total_numbers' => 100]);
    foreach ($paid as $n) {
      $order = $this->checkout($raffle, [$n], buyer: ['cpf' => fake('pt_BR')->cpf(false), 'name' => "Comprador {$n}"]);
      app(PaymentConfirmationService::class)->confirm($order->payment);
    }
    $pendingOrder = $pending ? $this->checkout($raffle, $pending, buyer: ['cpf' => fake('pt_BR')->cpf(false)]) : null;

    return [$raffle->fresh(), $owner, $tenant, $pendingOrder];
  }

  public function test_owner_closes_sales_and_pending_orders_are_released(): void
  {
    [$raffle, $owner, , $pending] = $this->raffleWithSales([5, 7], [30]);

    $this->actingAs($owner)->post(route('painel.rifas.close-sales', $raffle))
      ->assertRedirect(route('painel.rifas.show', [$raffle, 'aba' => 'sortear']));

    $this->assertSame(RaffleStatus::SalesClosed, $raffle->fresh()->status);
    $this->assertNotNull($raffle->fresh()->sales_closed_at);
    $this->assertSame(OrderStatus::Expired, $pending->fresh()->status);
    $this->assertSame(TicketStatus::Free, $raffle->tickets()->where('number', 30)->first()->status);
  }

  public function test_random_draw_picks_single_paid_winner(): void
  {
    [$raffle, $owner] = $this->raffleWithSales([5, 7, 63], [30]);
    $this->actingAs($owner)->post(route('painel.rifas.close-sales', $raffle));

    $response = $this->actingAs($owner)->postJson(route('painel.rifas.draw.random', $raffle))->assertOk();

    $raffle->refresh();
    $draw = $raffle->draws()->first();
    $this->assertSame(RaffleStatus::Drawn, $raffle->status);
    $this->assertSame(DrawMethod::Random, $draw->method);
    $this->assertSame(DrawOutcome::Winner, $draw->outcome);
    $this->assertContains($draw->drawn_number, [5, 7, 63]);
    $this->assertSame($draw->drawn_number, app(DrawService::class)->recompute($draw));
    $this->assertTrue(app(DrawService::class)->verifyHash($draw));
    $response->assertJson([
      'number' => $raffle->formatNumber($draw->drawn_number),
      'winner' => "Comprador {$draw->drawn_number}",
    ]);

    // Um único ganhador: um segundo sorteio é recusado.
    $this->actingAs($owner)->postJson(route('painel.rifas.draw.random', $raffle))->assertForbidden();
    $this->assertSame(1, $raffle->draws()->count());
  }

  public function test_raffle_closed_by_deadline_draws_only_paid_numbers(): void
  {
    [$raffle, $owner, , $pending] = $this->raffleWithSales([12], [40, 41]);
    $raffle->forceFill(['status' => RaffleStatus::SalesClosed])->save();

    $this->actingAs($owner)->postJson(route('painel.rifas.draw.random', $raffle))->assertOk()->assertJson(['number' => '12']);
    $this->assertSame(OrderStatus::Expired, $pending->fresh()->status);
  }

  public function test_operator_cannot_close_sales_or_draw(): void
  {
    [$raffle, , $tenant] = $this->raffleWithSales([5]);
    $operator = \App\Models\User::factory()->create();
    $tenant->users()->attach($operator, ['role' => TenantRole::Operator->value]);

    $this->actingAs($operator)->post(route('painel.rifas.close-sales', $raffle))->assertForbidden();
    $this->assertSame(RaffleStatus::Published, $raffle->fresh()->status);
  }

  public function test_sortear_tab_renders_stage(): void
  {
    [$raffle, $owner] = $this->raffleWithSales([5]);

    $this->actingAs($owner)->get(route('painel.rifas.show', [$raffle, 'aba' => 'sortear']))
      ->assertOk()->assertSee('Encerrar vendas e preparar sorteio');

    $this->actingAs($owner)->post(route('painel.rifas.close-sales', $raffle));
    $this->actingAs($owner)->get(route('painel.rifas.show', [$raffle, 'aba' => 'sortear']))
      ->assertOk()->assertSee('data-draw-stage', false)->assertSee(route('painel.rifas.draw.random', $raffle), false);
  }
}
