<?php

namespace App\Providers;

use App\Listeners\SendExpoPushOnDatabaseNotification;
use App\Models\User;
use App\Services\Assistant\AiProvider;
use App\Services\Assistant\GeminiProvider;
use App\Support\UploadLimits;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiProvider::class, GeminiProvider::class);
    }

    public function boot(): void
    {
        Event::listen(NotificationSent::class, SendExpoPushOnDatabaseNotification::class);

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return url(route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));
        });

        // Show file size limits as MB/KB instead of raw "10240 kilobytes".
        Validator::replacer('max', function (string $message, string $attribute, string $rule, array $parameters): string {
            return str_replace(':formattedMax', UploadLimits::formatKilobytes((int) ($parameters[0] ?? 0)), $message);
        });

        Validator::replacer('min', function (string $message, string $attribute, string $rule, array $parameters): string {
            return str_replace(':formattedMin', UploadLimits::formatKilobytes((int) ($parameters[0] ?? 0)), $message);
        });

        Validator::replacer('between', function (string $message, string $attribute, string $rule, array $parameters): string {
            return str_replace(
                [':formattedMin', ':formattedMax'],
                [
                    UploadLimits::formatKilobytes((int) ($parameters[0] ?? 0)),
                    UploadLimits::formatKilobytes((int) ($parameters[1] ?? 0)),
                ],
                $message,
            );
        });

        Validator::replacer('size', function (string $message, string $attribute, string $rule, array $parameters): string {
            return str_replace(':formattedSize', UploadLimits::formatKilobytes((int) ($parameters[0] ?? 0)), $message);
        });

        foreach (['gt', 'gte', 'lt', 'lte'] as $rule) {
            Validator::replacer($rule, function (string $message, string $attribute, string $ruleName, array $parameters): string {
                return str_replace(':formattedValue', UploadLimits::formatKilobytes((int) ($parameters[0] ?? 0)), $message);
            });
        }
    }
}
