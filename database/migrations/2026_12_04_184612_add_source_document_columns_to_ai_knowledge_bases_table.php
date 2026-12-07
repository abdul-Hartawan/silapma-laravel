<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_knowledge_bases', function (Blueprint $table): void {
            $table->string('source_file_path', 255)->nullable()->after('sumber_pedoman');
            $table->string('source_file_name', 180)->nullable()->after('source_file_path');
            $table->string('source_file_mime', 80)->nullable()->after('source_file_name');
            $table->unsignedBigInteger('source_file_size')->nullable()->after('source_file_mime');

            $table->index('source_file_path', 'ai_knowledge_source_file_index');
        });
    }

    public function down(): void
    {
        Schema::table('ai_knowledge_bases', function (Blueprint $table): void {
            $table->dropIndex('ai_knowledge_source_file_index');
            $table->dropColumn([
                'source_file_path',
                'source_file_name',
                'source_file_mime',
                'source_file_size',
            ]);
        });
    }
};
