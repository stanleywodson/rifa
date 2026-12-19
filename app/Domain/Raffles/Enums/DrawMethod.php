<?php

namespace App\Domain\Raffles\Enums;

use App\Domain\Support\HasBadge;

enum DrawMethod: string
{
  use HasBadge;

  case Federal = 'federal';
  case CommitReveal = 'commit_reveal';
  case Manual = 'manual';
  /** Sorteio ao vivo pelo painel: CSPRNG entre os números pagos (aba "Sortear"). */
  case Random = 'random';

  /** Métodos que o organizador escolhe ao criar a rifa. */
  public static function selectable(): array
  {
    return [self::Federal, self::CommitReveal, self::Manual];
  }

  public function label(): string
  {
    return match ($this) {
      self::Federal => 'Loteria Federal',
      self::CommitReveal => 'Semente auditável (commit-reveal)',
      self::Manual => 'Sorteio manual ao vivo',
      self::Random => 'Sorteio aleatório entre números vendidos',
    };
  }

  public function color(): string
  {
    return match ($this) {
      self::Federal => 'primary',
      self::CommitReveal => 'info',
      self::Manual => 'warning',
      self::Random => 'success',
    };
  }
}
