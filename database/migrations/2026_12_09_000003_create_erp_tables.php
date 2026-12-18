<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tables = [
            'schools' => 'name city email status',
            'classes' => 'name year',
            'students' => '@class_id:classes name admission guardian phone status',
            'staff' => 'name email position',
            'attendance' => '@student_id:students #day status',
            'timetable' => '@class_id:classes @staff_id:staff name day ~starts ~ends',
            'exams' => '@class_id:classes name #day +maximum',
            'results' => '@exam_id:exams @student_id:students +marks',
            'fees' => '@student_id:students name $amount #day status',
            'library' => 'name author +copies',
            'transport' => 'name vehicle driver',
            'notices' => 'name !body #day',
        ];

        foreach ($tables as $table => $columns) {
            Schema::create($table, function (Blueprint $schema) use ($table, $columns) {
                $schema->id();
                if ($table !== 'schools') {
                    $schema->foreignId('school_id')->constrained('schools')->restrictOnDelete();
                }
                foreach (explode(' ', $columns) as $column) {
                    $name = substr($column, 1);
                    match ($column[0]) {
                        '@' => (function () use ($schema, $name) {
                            [$field, $target] = explode(':', $name);
                            $schema->foreignId($field)->constrained($target)->restrictOnDelete();
                        })(),
                        '#' => $schema->date($name),
                        '~' => $schema->time($name),
                        '+' => $schema->unsignedInteger($name),
                        '$' => $schema->decimal($name, 12, 2),
                        '!' => $schema->text($name),
                        default => $schema->string($column),
                    };
                }
                match ($table) {
                    'students' => $schema->unique(['school_id', 'admission']),
                    'attendance' => $schema->unique(['student_id', 'day']),
                    'results' => $schema->unique(['exam_id', 'student_id']),
                    default => null,
                };
                $schema->timestamps();
            });
        }

        Schema::create('erp_activity', function (Blueprint $table) {
            $table->id();
            $table->string('actor');
            $table->string('event');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['erp_activity', 'notices', 'transport', 'library', 'fees', 'results', 'exams', 'timetable', 'attendance', 'staff', 'students', 'classes', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
