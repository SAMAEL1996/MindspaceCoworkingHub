<?php

namespace App\Livewire\PublicPages;

use App\Models\Card;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CreateUser extends Component implements HasForms
{
    use InteractsWithForms;
    use WithRateLimiting;

    public ?array $data = [];

    public bool $submitted = false;

    #[Locked]
    public ?int $cardId = null;

    public function mount(): void
    {
        $cardId = filter_var(request()->query('card_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $card = $cardId ? $this->availableCardQuery()->find($cardId) : null;

        $this->cardId = $card?->id;
        $this->form->fill(['card_code' => $card?->code]);
    }

    private function availableCardQuery()
    {
        return Card::query()
            ->where('type', 'Staff')
            ->whereNull('deleted_at')
            ->whereDoesntHave('staff');
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('work_email')
                ->label('Work email')
                ->email()
                ->required()
                ->maxLength(255)
                ->regex('/^[^@]+@mindspace\.com$/i')
                ->helperText('Your work email must end in @mindspace.com.')
                ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : strtolower($state))
                ->unique(User::class, 'email'),
            TextInput::make('personal_email')->label('Personal email')->email()->required()->maxLength(255),
            TextInput::make('contact_no')->label('Contact number')->tel()->required()->maxLength(255),
            TextInput::make('card_code')
                ->label('Card ID code')
                ->disabled()
                ->dehydrated(false),
            TextInput::make('password')->password()->required(),
            Section::make('Emergency contact')->schema([
                TextInput::make('emergency_contact_person')->label('Contact person')->required()->maxLength(255),
                TextInput::make('emergency_contact_person_relationship')->label('Relationship')->required()->maxLength(255),
                TextInput::make('emergency_contact_person_number')->label('Contact number')->tel()->required()->maxLength(255),
            ]),
        ])->statePath('data');
    }

    public function create(): void
    {
        if ($this->submitted) {
            return;
        }

        if ($this->cardId === null) {
            throw ValidationException::withMessages([
                'data.card_code' => 'A valid, available staff card is required.',
            ]);
        }

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->addError('data.work_email', 'Too many attempts. Please try again later.');

            return;
        }

        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            // Lock the card before checking its assignment so simultaneous public registrations cannot claim it twice.
            $card = Card::query()->where('type', 'Staff')->whereNull('deleted_at')
                ->lockForUpdate()->find($this->cardId);

            if (! $card || $card->staff()->exists()) {
                throw ValidationException::withMessages([
                    'data.card_code' => 'This card is no longer available. Please request another registration link.',
                ]);
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['work_email']),
                'contact_no' => $data['contact_no'],
                'password' => Hash::make($data['password']),
                'is_staff' => true,
                'status' => true,
            ]);

            $user->staff()->create([
                'card_id' => $card->id,
                'personal_email' => $data['personal_email'],
                'emergency_contact_person' => $data['emergency_contact_person'],
                'emergency_relationship' => $data['emergency_contact_person_relationship'],
                'emergency_contact_no' => $data['emergency_contact_person_number'],
                'is_active' => true,
            ]);
        });

        $this->form->fill();
        $this->submitted = true;
    }

    public function render(): View
    {
        return view('livewire.public-pages.create-user');
    }
}
