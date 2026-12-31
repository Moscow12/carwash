<?php

namespace App\Livewire\Sitepg;

use App\Models\Business;
use App\Models\User;
use App\Services\Sms\AdminSmsNotifier;
use App\Support\EmailVerification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $terms = false;

    // Optional business registration
    public bool $registerBusiness = false;
    public string $business_name = '';
    public string $business_type = '';

    /** Business types offered on sign-up (value => label). */
    public function businessTypes(): array
    {
        return [
            'restaurant' => __('Restaurant'),
            'bar' => __('Bar'),
            'hotel' => __('Hotel'),
            'rental' => __('Rental'),
            'pos' => __('POS / Shop'),
            'pharmacy' => __('Pharmacy'),
            'carwash' => __('Carwash'),
            'other' => __('Other'),
        ];
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:200', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
            'registerBusiness' => ['boolean'],
            'business_name' => ['exclude_unless:registerBusiness,true', 'required', 'string', 'min:2', 'max:150'],
            'business_type' => ['exclude_unless:registerBusiness,true', 'required', Rule::in(array_keys($this->businessTypes()))],
        ];
    }

    protected $messages = [
        'terms.accepted' => 'You must agree to the Terms of Service and Privacy Policy.',
        'email.unique' => 'An account with this email already exists.',
        'phone.unique' => 'An account with this phone number already exists.',
        'business_name.required' => 'Please enter your business name.',
        'business_type.required' => 'Please choose a business type.',
        'business_type.in' => 'Please choose a valid business type.',
    ];

    public function updated($field): void
    {
        // The two password boxes are checked as a pair, and only once the second one has been filled in;
        // until then the page itself shows which password rules are met.
        if (in_array($field, ['password', 'password_confirmation'], true)) {
            $this->resetValidation('password');

            if ($this->password_confirmation !== '') {
                $this->validateOnly('password');
            }

            return;
        }

        $this->validateOnly($field);
    }

    public function register()
    {
        $data = $this->validate();

        [$user, $business] = DB::transaction(function () use ($data) {
            // A user who registers a business becomes an owner; otherwise a customer.
            $role = $this->registerBusiness ? 'owner' : 'customer';

            $business = null;
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => $role,
                'status' => 'active',
            ]);

            if ($this->registerBusiness) {
                $business = Business::create([
                    'name' => $data['business_name'],
                    'type' => $data['business_type'],
                    'owner_id' => $user->id,
                    'email' => $data['email'],
                    'resentative_name' => $data['name'],
                    'resentative_phone' => $data['phone'],
                    'status' => 'active',
                ]);

                // Auto-assign the module matching the chosen business type.
                $business->assignModuleForType();
            }

            return [$user, $business];
        });

        app(AdminSmsNotifier::class)->userRegistered($user, $business);

        Auth::login($user);
        session()->regenerate();

        if (! EmailVerification::send($user)) {
            session()->flash('error', __('We could not send the email right now. Please try again later.'));
        }

        if ($this->registerBusiness) {
            session()->flash('success', __('Welcome to BIMS! Your business ":business_name" is ready.', ['business_name' => $this->business_name]));

            return redirect()->route('verification.notice');
        }

        session()->flash('success', __('Welcome to BIMS, :user!', ['user' => $user->name]));

        return redirect()->route('verification.notice');
    }

    public function render()
    {
        return view('livewire.sitepg.register', [
            'businessTypes' => $this->businessTypes(),
        ])->layout('components.layouts.sitepg', ['title' => __('Register - BIMS')]);
    }
}
