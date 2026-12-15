<?php

declare(strict_types=1);

namespace App\Livewire\Solver;

use Domain\Shared\ValueObjects\GameMode;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Le Coin Solutions — La Gazette Logique')]
final class Hub extends Component
{
    #[Url]
    public string $game = 'sudoku'; // a GameMode value: a Livewire public property stays a plain string

    public function mount(): void
    {
        $this->game = (GameMode::tryFrom($this->game) ?? GameMode::Sudoku)->value;
    }

    public function selectGame(string $game): void
    {
        $this->game = (GameMode::tryFrom($game) ?? GameMode::tryFrom($this->game) ?? GameMode::Sudoku)->value;
    }

    public function render(): View
    {
        return view('livewire.solver.hub');
    }
}
