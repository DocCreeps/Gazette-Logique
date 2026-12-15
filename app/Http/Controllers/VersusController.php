<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\VersusBroadcaster;
use App\Support\VersusRoomPage;
use Application\Versus\VersusRematchService;
use Application\Versus\VersusRoomGameplayService;
use Application\Versus\VersusRoomPresenceService;
use Application\Versus\VersusRoomService;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GameMode;
use Domain\Versus\Player;
use Domain\Versus\Repositories\VersusRoomRepository;
use Domain\Versus\Room;
use Domain\Versus\RoomStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * HTTP adapter of the Versus mode: validation, cookies and responses. Rate limits are the named `versus-*` limiters
 * (App\Support\VersusRateLimits) applied as route middleware. Game rules live in the Room aggregate and the
 * Application\Versus services; rule violations surface as VersusException (mapped to HTTP errors).
 */
final class VersusController extends Controller
{
    public function __construct(
        private readonly VersusRoomService $versus,
        private readonly VersusRoomGameplayService $gameplay,
        private readonly VersusRoomPresenceService $presence,
        private readonly VersusRematchService $rematches,
        private readonly VersusRoomRepository $rooms,
        private readonly VersusBroadcaster $broadcaster,
    ) {}

    public function index(): View
    {
        return view('versus.index', [
            'difficulties' => Difficulty::cases(),
            'publicRooms' => array_map($this->versus->viewRoom(...), $this->rooms->publicWaitingRooms()),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nickname' => ['required', 'string', 'min:2', 'max:24'],
            'game_mode' => ['required', Rule::in(array_column(GameMode::cases(), 'value'))],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'binairo_size' => ['required_if:game_mode,'.GameMode::Binairo->value, 'nullable', 'integer', Rule::in([6, 8, 10, 12])],
            'max_players' => ['required', 'integer', 'between:2,8'],
            'visibility' => ['required', Rule::in(['public', 'private'])],
            'allow_hints' => ['sometimes', 'boolean'],
            'hint_delay_seconds' => ['required', 'integer', Rule::in([0, 30, 60, 120])],
            'helpers' => ['sometimes', 'array:autoNotes,autoRemoveNotes,highlightPeers,highlightSameDigits,showConflicts,highlightLine,showLineBalances,checkAgainstSolution,showMistakes,showTimer'],
            'helpers.*' => ['boolean'],
        ]);

        $created = $this->versus->create($validated);
        $this->broadcaster->publish($created['room']);

        return redirect()->route('versus.room', $created['room']->code)
            ->withCookie($this->playerCookie($created['room']->code, $created['token']));
    }

    public function show(Request $request, string $code): View
    {
        $room = $this->versus->find($code);
        $player = $this->versus->playerForToken($room, $this->tokenFrom($request, $room->code));
        $state = $this->versus->state($room);

        if ($player === null) {
            return view('versus.join', ['room' => $this->versus->viewRoom($room), 'state' => $state]);
        }

        $view = $this->versus->viewRoom($room);
        $playerView = $this->playerView($player);

        return view('versus.room', [
            'room' => $view,
            'player' => $playerView,
            'state' => $state,
            'resumeCode' => $this->versus->resumeCodeFor($room, $player),
            ...VersusRoomPage::data($view, $playerView, $state, $this->versus->mistakesFor($room, $player)),
        ]);
    }

    public function join(Request $request, string $code): RedirectResponse
    {
        $room = $this->versus->find($code);
        $validated = $request->validate(['nickname' => ['required', 'string', 'min:2', 'max:24']]);

        if ($room->status !== RoomStatus::Waiting) {
            return back()->withErrors(['nickname' => 'Cette partie a déjà commencé. Demandez à l’hôte de partager une nouvelle room.']);
        }

        $joined = $this->versus->join($room->code, $validated['nickname']);
        $this->broadcaster->publish($joined['room']);

        return redirect()->route('versus.room', $joined['room']->code)
            ->withCookie($this->playerCookie($joined['room']->code, $joined['token']));
    }

    /** Back into a room from another device or after clearing cookies: pseudo + resume code. */
    public function resume(Request $request, string $code): RedirectResponse
    {
        $validated = $request->validate([
            'nickname' => ['required', 'string', 'min:2', 'max:24'],
            'resume_code' => ['required', 'string', 'max:20'],
        ]);

        $resumed = $this->versus->resume($code, $validated['nickname'], $validated['resume_code']);
        $this->broadcaster->publish($resumed['room']);

        return redirect()->route('versus.room', $resumed['room']->code)
            ->withCookie($this->playerCookie($resumed['room']->code, $resumed['token']));
    }

    public function state(Request $request, string $code): JsonResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $room = $this->presence->touch($room, $player->id);

        return $this->stateResponse($room, $player);
    }

    public function ready(Request $request, string $code): JsonResponse|RedirectResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $room = $this->versus->markReady($room->code, $player->id);
        $this->broadcaster->publish($room);

        return $this->roomResponse($request, $room, $player);
    }

    public function start(Request $request, string $code): JsonResponse|RedirectResponse
    {
        $room = $this->versus->find($code);
        $host = $this->requirePlayer($request, $room);
        abort_unless($host->isHost, 403);

        if ($room->playerCount() < 2 && ! $request->expectsJson()) {
            return back()->withErrors(['room' => 'Invitez au moins un autre joueur avant de commencer.']);
        }

        $room = $this->versus->start($room->code, $host->id);
        $this->broadcaster->publish($room);

        return $this->roomResponse($request, $room, $host);
    }

    public function progress(Request $request, string $code): JsonResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $validated = $request->validate(['grid' => $this->versus->gridRules($room)]);

        $room = $this->gameplay->progress($room->code, $player->id, $validated['grid']);
        $this->broadcaster->publish($room);

        return $this->stateResponse($room, $player);
    }

    public function hint(Request $request, string $code): JsonResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $request->validate(['grid' => $this->versus->gridRules($room)]);

        $result = $this->gameplay->hint($room->code, $player->id);
        $this->broadcaster->publish($result['room']);

        return response()->json([
            'hint' => $result['hint']->toArray(),
            'state' => $this->versus->state($result['room']),
        ]);
    }

    /** Any player of a finished room launches the rematch (a fresh grid, same settings). Idempotent. */
    public function rematch(Request $request, string $code): JsonResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $room = $this->rematches->rematch($room->code, $player->id);
        $this->broadcaster->publish($room);

        return $this->stateResponse($room, $player);
    }

    /** Moves the calling player into the rematch room and answers with its URL. */
    public function rematchJoin(Request $request, string $code): JsonResponse
    {
        $room = $this->versus->find($code);
        $player = $this->requirePlayer($request, $room);

        $joined = $this->rematches->joinRematch($room->code, $player->id);
        $this->broadcaster->publish($joined['room']);

        return response()
            ->json(['url' => route('versus.room', $joined['room']->code)])
            ->withCookie($this->playerCookie($joined['room']->code, $joined['token']));
    }

    // ------------------------------------------------------------------

    private function roomResponse(Request $request, Room $room, Player $player): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? $this->stateResponse($room, $player)
            : redirect()->route('versus.room', $room->code);
    }

    /** The public state, plus what only this player may know (their wrong cells, computed from the hidden solution). */
    private function stateResponse(Room $room, Player $player): JsonResponse
    {
        return response()->json([
            'state' => $this->versus->state($room),
            'mistakes' => $this->versus->mistakesFor($room, $player),
        ]);
    }

    private function requirePlayer(Request $request, Room $room): Player
    {
        $player = $this->versus->playerForToken($room, $this->tokenFrom($request, $room->code));
        abort_if($player === null, 403);

        return $player;
    }

    /** @return array<string, mixed> */
    private function playerView(Player $player): array
    {
        $view = $player->toArray();
        unset($view['token_hash']);

        return $view;
    }

    private function tokenFrom(Request $request, string $code): ?string
    {
        $token = $request->cookie('versus_player_'.$code);

        return is_string($token) ? $token : null;
    }

    private function playerCookie(string $code, string $token): Cookie
    {
        // Secure whenever the request is HTTPS (or the session is configured so), not only when SESSION_SECURE_COOKIE is set.
        $secure = request()->isSecure() || (bool) config('session.secure');

        return cookie('versus_player_'.$code, $token, 1440, '/', null, $secure, true, false, 'lax');
    }
}
