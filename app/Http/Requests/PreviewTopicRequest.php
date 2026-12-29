<?php

namespace App\Http\Requests;

use App\Enums\OperationType;
use App\Services\MathQuestionGenerator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Peraturan julat yang dikongsi oleh pratonton dan simpanan topik. */
class PreviewTopicRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'operation_type' => ['required', Rule::enum(OperationType::class)],
            'year_level' => ['required', 'integer', 'between:1,3'],
            'min_value' => ['required', 'integer', 'between:0,10000'],
            'max_value' => ['required', 'integer', 'between:1,10000', 'gte:min_value'],
        ];
    }

    public function after(MathQuestionGenerator $generator): array
    {
        return [function (Validator $validator) use ($generator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $operation = $this->enum('operation_type', OperationType::class);
            $min = $this->integer('min_value');
            $max = $this->integer('max_value');
            $year = $this->integer('year_level');
            $ceiling = config('gamimath.year_ceiling')[$year];
            $needed = config('gamimath.questions_per_session');

            if ($operation === OperationType::Bahagi && $min < 1) {
                $validator->errors()->add('min_value', 'Nilai minimum bagi bahagi mesti sekurang-kurangnya 1.');
            } elseif (($largest = $generator->largestNumber($operation, $max)) > $ceiling) {
                $validator->errors()->add('max_value', $operation->isTimesTable()
                    ? "Terlalu besar untuk Tahun {$year}: {$max} × {$max} = {$largest}, tetapi hadnya {$ceiling}."
                    : "Nilai maksimum bagi Tahun {$year} ialah {$ceiling}.");
            } elseif ($generator->countPossible($operation, $min, $max) < $needed) {
                $validator->errors()->add('max_value', "Julat terlalu sempit untuk {$needed} soalan berbeza. Besarkan nilai maksimum atau kecilkan nilai minimum.");
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => 'Sila isi :attribute.',
            'integer' => ':Attribute mesti nombor bulat.',
            'between' => ':Attribute mesti antara :min hingga :max.',
            'max' => ':Attribute tidak boleh melebihi :max aksara.',
            'max_value.gte' => 'Nilai maksimum mesti sama atau lebih besar daripada nilai minimum.',
            'operation_type.enum' => 'Pilih satu operasi yang sah.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'nama topik',
            'operation_type' => 'operasi',
            'year_level' => 'tahun',
            'min_value' => 'nilai minimum',
            'max_value' => 'nilai maksimum',
            'questions' => 'soalan',
            'questions.*.left' => 'nombor pertama',
            'questions.*.right' => 'nombor kedua',
        ];
    }
}
