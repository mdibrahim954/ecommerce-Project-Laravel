<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_visitors', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('device', 60)->nullable();
            $table->string('page_url')->nullable();
            $table->string('page_title', 150)->nullable();
            $table->string('referrer')->nullable();
            $table->unsignedInteger('page_views')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_visitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('status', 10)->default('open');
            $table->string('preview', 120)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamp('visitor_typing_at')->nullable();
            $table->timestamp('staff_typing_at')->nullable();
            $table->timestamp('first_replied_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_message_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender', 10);
            $table->string('sender_name', 100)->nullable();
            $table->text('body')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['chat_conversation_id', 'id']);
        });

        Schema::create('canned_replies', function (Blueprint $table) {
            $table->id();
            $table->string('shortcut', 30)->unique();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('chat_seen_at')->nullable();
            $table->boolean('is_chat_away')->default(false);
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
        });

        foreach (['admin', 'moderator'] as $role) {
            DB::table('role_permissions')->insertOrIgnore(['role' => $role, 'permission' => 'chat']);
        }

        Cache::forget('role-permissions');

        foreach ([
            ['hello', 'Hello! Thanks for writing to us. How can I help you today?'],
            ['delivery', 'Delivery takes 1–2 days inside Dhaka and 3–5 days everywhere else. It is free on orders over ৳1,499.'],
            ['size', 'You will find a size chart on every product page. Tell me your chest size in inches and I will suggest one.'],
            ['exchange', 'You can exchange any unworn item within 7 days of delivery. Please keep the tags and the invoice.'],
            ['order', 'Please share your order number and I will check it right away.'],
            ['thanks', 'Thank you for shopping with us. Is there anything else I can help with?'],
        ] as [$shortcut, $body]) {
            DB::table('canned_replies')->insert(['shortcut' => $shortcut, 'body' => $body, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission', 'chat')->delete();
        Cache::forget('role-permissions');

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replied_by');
            $table->dropColumn(['reply', 'replied_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['chat_seen_at', 'is_chat_away']);
        });

        foreach (['canned_replies', 'chat_messages', 'chat_conversations', 'chat_visitors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
