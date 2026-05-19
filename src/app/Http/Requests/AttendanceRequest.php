<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'clock_in' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'break_start.*' => ['nullable', 'date_format:H:i'],
            'break_end.*' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string'],
        ];
    }

    public function messages()
    {
        return [
            'clock_in.date_format' => '出勤時間もしくは退勤時間が不適切な値です',
            'clock_out.date_format' => '出勤時間もしくは退勤時間が不適切な値です',
            'break_start.*.date_format' => '休憩時間が不適切な値です',
            'break_end.*.date_format' => '休憩時間もしくは退勤時間が不適切な値です',
            'reason.required' => '備考を記入してください',
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function (Validator $validator) {
            $clockIn = $this->input('clock_in');
            $clockOut = $this->input('clock_out');

            $clockInMin = $this->toMinutes($clockIn);
            $clockOutMin = $this->toMinutes($clockOut);

            if ($clockInMin !== null && $clockOutMin !== null && $clockInMin > $clockOutMin) {
                $validator->errors()->add('clock_in', '出勤時間もしくは退勤時間が不適切な値です');
            }

            $breakStarts = $this->input('break_start', []);
            $breakEnds = $this->input('break_end', []);
            $breakCount = max(count($breakStarts), count($breakEnds));

            for ($i = 0; $i < $breakCount; $i++) {
                $start = $breakStarts[$i] ?? null;
                $end = $breakEnds[$i] ?? null;

                $startMin = $this->toMinutes($start);
                $endMin = $this->toMinutes($end);

                if ($startMin !== null) {
                    if (($clockInMin !== null && $startMin < $clockInMin)
                        || ($clockOutMin !== null && $startMin > $clockOutMin)) {
                        $validator->errors()->add("break_start.$i", '休憩時間が不適切な値です');
                    }
                }

                if( $endMin !== null) {
                    if ($startMin !== null && $endMin < $startMin) {
                        $validator->errors()->add("break_end.$i", '休憩時間が不適切な値です');
                    }
                }

                if ($endMin !== null && $clockOutMin !== null && $endMin > $clockOutMin) {
                    $validator->errors()->add("break_end.$i", '休憩時間もしくは退勤時間が不適切な値です');
                }
            }
        });
    }

    private function toMinutes(?string $time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }

        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            return null;
        }

        [$h, $m] = array_map('intval', explode(':', $time));

        if ($h < 0 || $h > 23 || $m < 0 || $m > 59) {
            return null;
        }

        return ($h * 60) + $m;
    }
}
