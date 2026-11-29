<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    /**
     * @param  User  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject(__('Atur ulang kata sandi Kantin Kita'))
            ->greeting(__('Halo, :name', ['name' => $notifiable->nama_lengkap]))
            ->line(__('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.'))
            ->action(__('Atur ulang kata sandi'), $url)
            ->line(__('Tautan ini berlaku selama :minutes menit.', ['minutes' => $expire]))
            ->line(__('Jika Anda tidak meminta reset kata sandi, abaikan email ini.'));
    }
}
