<?php

namespace Tests\Feature\Services;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class AuditLogServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private AuditLogService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->audit = app(AuditLogService::class);
    }

    public function test_record_creates_log_with_default_role_and_metadata(): void
    {
        $log = $this->audit->record(
            'order.status_changed',
            'order',
            42,
            ['status' => 'pending'],
            ['status' => 'shipped'],
            null,
            'system',
            '127.0.0.1',
            'phpunit',
        );

        $this->assertSame('order.status_changed', $log->action);
        $this->assertSame('order', $log->entity_type);
        $this->assertSame(42, $log->entity_id);
        $this->assertSame('system', $log->actor_role);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertSame('phpunit', $log->user_agent);
    }

    public function test_record_stores_actor(): void
    {
        $admin = $this->makeUser('audit-admin@test.local');
        $admin->role = 'admin';
        $admin->save();

        $log = $this->audit->record('product.price_updated', 'product', 7, null, ['price' => '80.00'], $admin->id, 'admin');

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('admin', $log->actor_role);
    }

    public function test_sensitive_data_is_stripped_from_audit(): void
    {
        $log = $this->audit->record(
            'user.updated',
            'user',
            1,
            null,
            [
                'name' => 'Maya',
                'email' => 'maya@example.com',
                'password' => 'plain-text-secret',
                'remember_token' => 'abc123',
                'nested' => [
                    'ok' => true,
                    'api_key' => 'sk-live-123',
                    'authorization' => 'Bearer xyz',
                ],
            ],
        );

        $after = $log->after_data;

        $this->assertSame('Maya', $after['name']);
        $this->assertSame('maya@example.com', $after['email']);
        $this->assertArrayNotHasKey('password', $after);
        $this->assertArrayNotHasKey('remember_token', $after);
        $this->assertArrayNotHasKey('api_key', $after['nested']);
        $this->assertArrayNotHasKey('authorization', $after['nested']);
        $this->assertTrue($after['nested']['ok']);
    }

    public function test_find_throws_for_missing_log(): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->audit->find(999999);
    }
}
