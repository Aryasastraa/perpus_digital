<?php

declare(strict_types=1);

namespace App\Modules\Log\Database\Factories;

use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemLog>
 */
final class SystemLogFactory extends Factory
{
    protected $model = SystemLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'level' => LogLevel::Info,
            'event' => LogEvent::Application,
            'message' => $this->faker->sentence(),
            'user_id' => null,
            'user_name' => $this->faker->name(),
            'method' => 'GET',
            'path' => '/'.$this->faker->slug(),
            'status' => null,
            'ip' => $this->faker->ipv4(),
            'module' => $this->faker->randomElement(['user', 'role', 'settings']),
            'context' => null,
            'created_at' => now(),
        ];
    }

    public function level(LogLevel $level): self
    {
        return $this->state(fn (): array => ['level' => $level]);
    }

    public function event(LogEvent $event): self
    {
        return $this->state(fn (): array => ['event' => $event]);
    }
}
