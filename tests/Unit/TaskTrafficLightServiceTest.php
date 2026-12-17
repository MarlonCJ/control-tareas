<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Actions\Tasks\ChangeTaskStatusAction;
use App\Enums\TaskStatus;
use App\Enums\TimeTrafficLight;
use App\Models\Task;
use App\Services\TaskTrafficLightService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskTrafficLightServiceTest extends TestCase
{
    private TaskTrafficLightService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TaskTrafficLightService(new ChangeTaskStatusAction);
    }

    public function test_returns_green_when_more_than_50_percent_remaining(): void
    {
        $now = Carbon::parse('2026-12-17 10:00:00');
        $task = new Task([
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(20),
            'due_at' => $now->copy()->addMinutes(80),
        ]);

        $result = $this->service->evaluate($task, $now);

        $this->assertTrue($result['has_timer']);
        $this->assertEquals(TimeTrafficLight::Green, $result['light']);
        $this->assertEquals(80.0, $result['percent_remaining']);
    }

    public function test_returns_orange_when_between_20_and_50_percent_remaining(): void
    {
        $now = Carbon::parse('2026-12-17 10:00:00');
        $task = new Task([
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(65),
            'due_at' => $now->copy()->addMinutes(35),
        ]);

        $result = $this->service->evaluate($task, $now);

        $this->assertEquals(TimeTrafficLight::Orange, $result['light']);
        $this->assertEquals(35.0, $result['percent_remaining']);
    }

    public function test_returns_red_when_less_than_20_percent_remaining(): void
    {
        $now = Carbon::parse('2026-12-17 10:00:00');
        $task = new Task([
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(90),
            'due_at' => $now->copy()->addMinutes(10),
        ]);

        $result = $this->service->evaluate($task, $now);

        $this->assertEquals(TimeTrafficLight::Red, $result['light']);
        $this->assertEquals(10.0, $result['percent_remaining']);
    }

    public function test_returns_expired_when_time_reached_zero(): void
    {
        $now = Carbon::parse('2026-12-17 10:00:00');
        $task = new Task([
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(100),
            'due_at' => $now->copy()->subMinute(),
        ]);

        $result = $this->service->evaluate($task, $now);

        $this->assertEquals(TimeTrafficLight::Expired, $result['light']);
        $this->assertEquals(0.0, $result['percent_remaining']);
    }
}
