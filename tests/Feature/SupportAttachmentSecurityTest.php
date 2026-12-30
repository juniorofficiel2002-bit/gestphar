<?php

namespace Tests\Feature;

use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class SupportAttachmentSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        DB::purge('sqlite');

        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        $this->withoutMiddleware([
            \App\Http\Middleware\GestpharIdle::class,
            \App\Http\Middleware\CheckMaintenance::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\GestpharMailAvailability::class,
        ]);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('support_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('user_id');
            $table->string('subject');
            $table->string('category')->default('general');
            $table->string('priority')->default('normal');
            $table->string('status')->default('open');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('sender_type');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $migration = require database_path(
            'migrations/2026_12_30_040500_create_support_attachments_table.php'
        );

        $migration->up();

        Storage::fake('r2');
    }

    private function createUser(bool $admin = false): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Test account',
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('Test-password-123!'),
            'is_admin' => $admin,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function fixture(): array
    {
        $owner = $this->createUser();

        $conversation = SupportConversation::create([
            'reference' => 'SUP-SECURITY-TEST',
            'user_id' => $owner->id,
            'subject' => 'Attachment security test',
            'category' => 'general',
            'priority' => 'normal',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $message = $conversation->messages()->create([
            'sender_id' => $owner->id,
            'sender_type' => 'client',
            'message' => 'Test attachment',
        ]);

        $path = 'support-attachments/'
            . $conversation->id
            . '/test.pdf';

        Storage::disk('r2')->put(
            $path,
            'Test fixture'
        );

        $attachment = $message->attachments()->create([
            'path' => $path,
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12,
        ]);

        return [$owner, $conversation, $attachment];
    }

    public function test_owner_can_download_attachment(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $this->actingAs($owner, 'web')
            ->get(route('support.attachment.download', $attachment))
            ->assertOk()
            ->assertHeader(
                'X-Content-Type-Options',
                'nosniff'
            );
    }

    public function test_another_customer_cannot_download_attachment(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $other = $this->createUser();

        $this->actingAs($other, 'web')
            ->get(route('support.attachment.download', $attachment))
            ->assertNotFound();
    }

    public function test_admin_can_download_attachment(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $admin = $this->createUser(true);

        $this->actingAs($admin, 'admin')
            ->get(route('gp.admin.attachment.download', $attachment))
            ->assertOk();
    }

    public function test_non_admin_is_denied_admin_download(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $this->actingAs($owner, 'admin')
            ->get(route('gp.admin.attachment.download', $attachment))
            ->assertForbidden();
    }

    public function test_guest_cannot_download_attachment(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $this->getJson(
            route('support.attachment.download', $attachment)
        )->assertUnauthorized();
    }

    public function test_closed_conversation_rejects_upload(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $conversation->update(['status' => 'closed']);

        $this->actingAs($owner, 'web')
            ->postJson(
                route('support.attachment.upload', $conversation->reference),
                []
            )
            ->assertStatus(409);
    }

    public function test_attachment_outside_allowed_directory_is_denied(): void
    {
        [$owner, $conversation, $attachment] = $this->fixture();

        $attachment->update([
            'path' => 'installers/protected.exe',
        ]);

        $this->actingAs($owner, 'web')
            ->get(route('support.attachment.download', $attachment))
            ->assertNotFound();
    }
}