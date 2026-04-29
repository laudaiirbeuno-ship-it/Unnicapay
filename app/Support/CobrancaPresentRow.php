<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Charge;

/**
 * Linha da lista de cobranças: modelo local ou registo devolvido pela API Billings.
 */
final class CobrancaPresentRow
{
    public bool $fromApi;

    public function __construct(
        private readonly Charge|\stdClass $inner,
    ) {
        $this->fromApi = $inner instanceof \stdClass;
    }

    public static function fromCharge(Charge $charge): self
    {
        return new self($charge);
    }

    public static function fromApiBillingRow(\stdClass $row): self
    {
        return new self($row);
    }

    public function countsAsDelinquent(): bool
    {
        if ($this->inner instanceof Charge) {
            return $this->inner->countsAsDelinquent();
        }

        return (bool) ($this->inner->is_delinquent ?? false);
    }

    public function __get(string $name): mixed
    {
        if ($name === 'is_remote') {
            return $this->fromApi;
        }

        if ($name === 'display_code' && $this->inner instanceof Charge) {
            return str_pad((string) $this->inner->id, 4, '0', STR_PAD_LEFT);
        }

        if ($this->inner instanceof Charge) {
            return $this->inner->{$name};
        }

        return $this->inner->{$name} ?? null;
    }
}
