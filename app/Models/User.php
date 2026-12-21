<?php

namespace App\Models;

use App\Notifications\PasswordResetNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // 会員登録とプロフィール更新で、郵便番号・電話番号の検証時と保存時の表記を揃える。
    public static function normalizeContactNumbers(array $data): array
    {
        foreach (['postal_code', 'phone_number'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = preg_replace('/[^0-9]/', '', $data[$key]);
            }
        }

        return $data;
    }

    /**
     * 標準の再設定通知を、NowPonの日本語メールに差し替える。
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify((new PasswordResetNotification($token))->locale('ja'));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nickname',
        'email',
        'password',
        'postal_code',
        'prefecture',
        'city',
        'phone_number',
        'sex',
        'birth_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
