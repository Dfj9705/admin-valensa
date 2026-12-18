<?php

namespace App\Livewire;

use Illuminate\Support\Facades\{Http, Mail, RateLimiter};
use Livewire\Component;
use Throwable;

class Contact extends Component
{
    public string $name = '';
    public string $email = '';
    public string $subject = '';
    public string $message = '';

    public function send(string $token = ''): void
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:254',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:4000',
        ], ['required' => 'Completa este campo.', 'email' => 'Revisa tu correo electrónico.', 'max' => 'Máximo :max caracteres.']);

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('form', 'Espera un minuto antes de volver a intentarlo.');
            return;
        }
        RateLimiter::hit($key, 60);
        $this->dispatch('reset-captcha');

        try {
            if (!$token || !config('site.secret') || !Http::asForm()->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('site.secret'), 'response' => $token,
                ])->throw()->json('success')) {
                $this->addError('form', 'Completa la verificación de seguridad.');
                return;
            }

            Mail::raw($this->message, fn ($mail) => $mail
                ->to(config('site.recipient'))
                ->replyTo($this->email, $this->name)
                ->subject($this->subject));

            $this->reset();
            session()->flash('sent', 'Mensaje enviado. Gracias por escribirnos.');
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('form', 'No pudimos enviar tu mensaje. Inténtalo de nuevo o escríbenos por WhatsApp.');
        }
    }

    public function render()
    {
        return view('livewire.contact');
    }
}
