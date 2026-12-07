<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_knowledge_bases', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_butir', 20)->nullable()->unique('uq_ai_knowledge_kode_butir');
            $table->unsignedInteger('id_kategori')->nullable();
            $table->string('judul', 150);
            $table->text('konten');
            $table->string('sumber_pedoman', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_locked')->default(false);
            $table->enum('created_by_type', ['petugas', 'super_admin', 'system'])->default('petugas');
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->timestamps();

            $table->index(['id_kategori', 'is_active'], 'ai_knowledge_category_active_index');
            $table->index('is_locked', 'ai_knowledge_locked_index');
            $table->foreign('id_kategori', 'fk_ai_knowledge_kategori')
                ->references('id_kategori')
                ->on('kategori_pengaduan')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        Schema::create('ai_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('id_mhs');
            $table->char('session_key', 36);
            $table->enum('role', ['user', 'assistant']);
            $table->mediumText('content');
            $table->string('model_used', 80)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_mhs', 'session_key', 'id'], 'ai_chat_mhs_session_index');
            $table->index(['id_mhs', 'created_at'], 'ai_chat_mhs_created_index');
            $table->foreign('id_mhs', 'fk_ai_chat_mahasiswa')
                ->references('id_mhs')
                ->on('mahasiswa')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_knowledge_bases');
    }
};
