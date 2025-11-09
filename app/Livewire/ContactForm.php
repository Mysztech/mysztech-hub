<?php

namespace App\Livewire;

use App\Models\Contact;
use Livewire\Component;
use Livewire\Attributes\Validate;

class ContactForm extends Component
{
    #[Validate('required|string|max:255')]
    public $name = '';

    #[Validate('required|email|max:255')]
    public $email = '';

    #[Validate('nullable|string|max:20')]
    public $phone = '';

    #[Validate('nullable|string|max:255')]
    public $company = '';

    #[Validate('required|string|max:255')]
    public $subject = '';

    #[Validate('required|string')]
    public $message = '';

    public $showSuccess = false;

    public function submit()
    {
        $this->validate();

        Contact::create([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company' => $this->company,
            'subject' => $this->subject,
            'message' => $this->message,
        ]);

        $this->reset(['name', 'email', 'phone', 'company', 'subject', 'message']);
        $this->showSuccess = true;

        $this->dispatch('contactSubmitted');

        $this->js('setTimeout(() => { $wire.hideSuccess() }, 5000)');
    }

    public function hideSuccess()
    {
        $this->showSuccess = false;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
