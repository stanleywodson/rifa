<?php

namespace App\Http\Controllers\Organizer;

use App\Domain\Draws\DrawService;
use App\Domain\Orders\Jobs\ReleaseExpiredReservationsJob;
use App\Domain\Raffles\Enums\DrawMethod;
use App\Domain\Raffles\Enums\RaffleStatus;
use App\Domain\Raffles\Models\Raffle;
use App\Domain\Raffles\RaffleStateMachine;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DrawController extends Controller
{
  public function create(Raffle $raffle)
  {
    $this->authorize('draw', $raffle);

    return view('content.organizer.raffles.draw', [
      'raffle' => $raffle->load('prize', 'draws'),
      'paid' => $raffle->tickets()->where('status', TicketStatus::Paid)->count(),
    ]);
  }

  public function store(Request $request, Raffle $raffle, DrawService $draws)
  {
    $this->authorize('draw', $raffle);
    $data = $request->validate([
      'concurso' => ['nullable', 'string', 'max:10'],
      'premio' => ['nullable', 'string', 'max:10'],
      'evidence_url' => ['nullable', 'url', 'max:500'],
      'number' => ['nullable', 'integer', 'min:0'],
      'notes' => ['nullable', 'string', 'max:1000'],
      'confirm' => ['accepted'],
    ], ['confirm.accepted' => 'Confirme que leu as regras do sorteio.'], [
      'concurso' => 'concurso',
      'premio' => '1º prêmio',
      'evidence_url' => 'link de evidência',
      'number' => 'número sorteado',
    ]);

    $draw = $draws->execute($raffle, $data);

    return redirect()->route('painel.rifas.show', [$raffle, 'aba' => 'sorteio'])
      ->with($draw->outcome->value === 'winner' ? 'success' : 'warning', $draw->outcome->label() . ' — ' . ($draw->raw_data['regra_aplicada'] ?? ''));
  }

  /**
   * Aba "Sortear": o dono sinaliza que vai sortear → vendas encerradas na hora.
   * Pedidos aguardando Pix são expirados e seus números voltam à grade
   * (pagamentos que chegarem depois são estornados automaticamente).
   */
  public function closeSales(Raffle $raffle, RaffleStateMachine $states)
  {
    $this->authorize('closeSales', $raffle);

    $states->transition($raffle, RaffleStatus::SalesClosed, ['sales_closed_at' => now()], 'Vendas encerradas pelo organizador para o sorteio');
    ReleaseExpiredReservationsJob::dispatchSync($raffle->id, true);

    return redirect()->route('painel.rifas.show', [$raffle, 'aba' => 'sortear'])
      ->with('success', 'Vendas encerradas. Tudo pronto para o sorteio!');
  }

  /**
   * Sorteio ao vivo (JSON para a animação): um único ganhador entre os números pagos.
   */
  public function random(Raffle $raffle, DrawService $draws)
  {
    $this->authorize('draw', $raffle);

    // Rifa encerrada pelo prazo pode ainda ter Pix pendente: só números pagos participam.
    ReleaseExpiredReservationsJob::dispatchSync($raffle->id, true);

    $draw = $draws->execute($raffle, ['method' => DrawMethod::Random])->load('customer');

    return response()->json([
      'number' => $raffle->formatNumber($draw->drawn_number),
      'winner' => $draw->customer?->name,
      'hash' => $draw->hash,
      'message' => $draw->raw_data['regra_aplicada'] ?? '',
    ]);
  }

  /**
   * Comprovante de entrega do prêmio → rifa concluída.
   */
  public function delivery(Request $request, Raffle $raffle, RaffleStateMachine $states)
  {
    $this->authorize('complete', $raffle);
    $data = $request->validate([
      'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
      'notes' => ['nullable', 'string', 'max:1000'],
    ], [], ['proof' => 'comprovante de entrega']);

    $states->transition($raffle, RaffleStatus::Completed, [
      'delivery_proof_path' => $request->file('proof')->store("tenants/{$raffle->tenant_id}/entregas", 'local'),
      'delivery_notes' => $data['notes'] ?? null,
      'completed_at' => now(),
    ], 'Prêmio entregue');

    return back()->with('success', 'Entrega registrada. Rifa concluída!');
  }
}
