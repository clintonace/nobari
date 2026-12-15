<?php

namespace App\Livewire\Account;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\Candidate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Security" on the candidate dashboard (Phase 11).
 *
 * - Change the password (the current one is needed).
 * - Optional two-factor login with an authenticator app (Laravel Fortify):
 *   turn on (password) → scan the QR code → type a code to confirm → keep the
 *   recovery codes. Turning off or making new recovery codes needs the
 *   password too. Until it is confirmed, login does not ask for a code.
 */
class SecuritySettings extends Component
{
    use PasswordValidationRules;

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $passwordChanged = false;

    /** The password, for turning two-factor login on or off. */
    public string $twoFactorPassword = '';

    public string $code = '';

    /** Recovery codes are shown once, right after they are made. */
    public bool $showRecoveryCodes = false;

    #[Locked]
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = App::getLocale();
    }

    public function hydrate(): void
    {
        App::setLocale($this->locale);
    }

    public function changePassword(): void
    {
        $this->passwordChanged = false;
        $this->resetErrorBag();

        Validator::make(
            ['currentPassword' => $this->currentPassword, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation],
            ['currentPassword' => ['required', 'string', 'current_password:candidate'], 'password' => $this->passwordRules()],
            [],
            ['currentPassword' => __('account.fields.current_password'), 'password' => __('account.fields.new_password')],
        )->validate();

        $candidate = $this->candidate();
        $candidate->forceFill(['password' => $this->password, 'password_set_at' => $candidate->password_set_at ?? now()])->save();

        // Other browsers where the candidate is logged in must log in again.
        Auth::guard('candidate')->logoutOtherDevices($this->password);

        activity('recruitment')->performedOn($candidate)->causedBy($candidate)->event('password_changed')->log('password_changed');

        $this->reset('currentPassword', 'password', 'password_confirmation');
        $this->passwordChanged = true;
    }

    public function enableTwoFactor(EnableTwoFactorAuthentication $enable): void
    {
        $this->checkTwoFactorPassword();

        $enable($this->candidate());

        $this->reset('twoFactorPassword', 'code');
    }

    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirm): void
    {
        $this->validate(['code' => ['required', 'string', 'max:10']], [], ['code' => __('account.two_factor.code')]);

        try {
            $confirm($this->candidate(), preg_replace('/\s+/', '', $this->code));
        } catch (ValidationException) {
            throw ValidationException::withMessages(['code' => __('account.two_factor.invalid_code')]);
        }

        activity('recruitment')->performedOn($this->candidate())->causedBy($this->candidate())->event('two_factor_enabled')->log('two_factor_enabled');

        $this->reset('code');
        $this->showRecoveryCodes = true;
    }

    /** Stops a set-up that was not confirmed (no password needed: nothing was protected yet). */
    public function cancelTwoFactor(DisableTwoFactorAuthentication $disable): void
    {
        if ($this->candidate()->two_factor_confirmed_at === null) {
            $disable($this->candidate());
        }

        $this->reset('code', 'twoFactorPassword');
    }

    public function disableTwoFactor(DisableTwoFactorAuthentication $disable): void
    {
        $this->checkTwoFactorPassword();

        $disable($this->candidate());

        activity('recruitment')->performedOn($this->candidate())->causedBy($this->candidate())->event('two_factor_disabled')->log('two_factor_disabled');

        $this->reset('twoFactorPassword', 'code', 'showRecoveryCodes');
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generate): void
    {
        $this->checkTwoFactorPassword();

        $generate($this->candidate());

        $this->reset('twoFactorPassword');
        $this->showRecoveryCodes = true;
    }

    private function checkTwoFactorPassword(): void
    {
        $this->resetErrorBag();

        Validator::make(
            ['twoFactorPassword' => $this->twoFactorPassword],
            ['twoFactorPassword' => ['required', 'string', 'current_password:candidate']],
            [],
            ['twoFactorPassword' => __('account.fields.password')],
        )->validate();
    }

    private function candidate(): Candidate
    {
        $candidate = Auth::guard('candidate')->user();

        abort_unless($candidate instanceof Candidate, 403);

        return $candidate;
    }

    public function render(): View
    {
        $candidate = $this->candidate()->refresh();
        $settingUp = filled($candidate->two_factor_secret) && $candidate->two_factor_confirmed_at === null;

        return view('livewire.account.security-settings', [
            'candidate' => $candidate,
            'twoFactorState' => match (true) {
                $candidate->two_factor_confirmed_at !== null => 'on',
                $settingUp => 'setup',
                default => 'off',
            },
            'qrCode' => $settingUp ? $candidate->twoFactorQrCodeSvg() : null,
            'secret' => $settingUp ? Fortify::currentEncrypter()->decrypt($candidate->two_factor_secret) : null,
            'recoveryCodes' => $this->showRecoveryCodes && $candidate->two_factor_recovery_codes ? $candidate->recoveryCodes() : [],
        ]);
    }
}
