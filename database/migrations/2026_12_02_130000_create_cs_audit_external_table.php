<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('CsAuditExternal', function (Blueprint $table) {
            $table->id();

            // Finding Information
            $table->string('req_number')->nullable();
            $table->string('finding_category')->nullable();
            $table->date('report_date')->nullable();
            $table->string('auditor')->nullable();
            $table->date('due_date')->nullable();
            $table->string('audit_source')->nullable();

            // Requirement & Clause Standards
            $table->string('requirement_no')->nullable();
            $table->string('clause_title')->nullable();
            $table->string('auditee')->nullable();
            $table->text('check_item')->nullable();

            // Clause Description & Finding Evidence Details
            $table->text('clause_text')->nullable();
            $table->text('finding')->nullable();

            // Action Plan & 5-Why Analysis
            $table->text('why_one')->nullable();
            $table->text('why_two')->nullable();
            $table->text('why_three')->nullable();
            $table->text('why_four')->nullable();
            $table->text('why_five')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('root_cause_path')->nullable();
            $table->string('analyzed_by')->nullable();

            // Corrective Actions & Evidence Files
            $table->text('corrective_action_one')->nullable();
            $table->string('corrective_path_one')->nullable();
            $table->text('corrective_action_two')->nullable();
            $table->string('corrective_path_two')->nullable();
            $table->text('corrective_action_three')->nullable();
            $table->string('corrective_path_three')->nullable();

            // Preventive Actions & Evidence Files
            $table->text('preventive_action_one')->nullable();
            $table->string('preventive_path_one')->nullable();
            $table->text('preventive_action_two')->nullable();
            $table->string('preventive_path_two')->nullable();
            $table->text('preventive_action_three')->nullable();
            $table->string('preventive_path_three')->nullable();

            // Notes & Signatures
            $table->text('notes')->nullable();
            $table->string('auditee_name')->nullable();
            $table->string('auditee_superior_name')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('CsAuditExternal');
    }
};
