<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assistant du site branché sur la FAQ (14/12/2026, point 2 de l'analyse du back office) : chaque question posée est
 * enregistrée sans donnée personnelle (e-mails et numéros retirés, ni adresse IP ni nom), avec la question de la FAQ
 * proposée en réponse et l'avis du visiteur. Écran Relation client › Questions de l'assistant ; conservées 12 mois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_questions', function (Blueprint $t) {
            $t->id();
            $t->uuid('jeton')->unique();
            $t->string('question', 300);
            $t->string('langue', 2)->default('fr');
            $t->foreignId('faq_question_id')->nullable()->constrained('faq_questions')->nullOnDelete();
            $t->unsignedSmallInteger('score')->default(0);
            $t->string('page', 255)->nullable();
            $t->boolean('utile')->nullable();
            $t->boolean('traitee')->default(false);
            $t->timestamps();
            $t->index(['traitee', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_questions');
    }
};
