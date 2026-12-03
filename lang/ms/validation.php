<?php

/*
|--------------------------------------------------------------------------
| Validation messages — Bahasa Melayu
|--------------------------------------------------------------------------
|
| Only the rules NOVA actually uses. Laravel ships around 100 and falls back
| to English for anything missing, so a short file that is right beats a
| complete one full of machine translation nobody has read.
|
| 'attributes' is what turns ":attribute wajib diisi" into something a
| person can act on: without it the message names the column, so a student
| is told that "lecturer_id" is required.
|
*/

return [

    'after' => ':attribute mesti selepas :date.',
    'after_or_equal' => ':attribute mesti sama dengan atau selepas :date.',
    'array' => ':attribute mesti berupa senarai.',
    'before' => ':attribute mesti sebelum :date.',
    'before_or_equal' => ':attribute mesti sama dengan atau sebelum :date.',
    'boolean' => 'Medan :attribute mesti benar atau palsu.',
    'confirmed' => 'Pengesahan :attribute tidak sepadan.',
    'date' => ':attribute bukan tarikh yang sah.',
    'different' => ':attribute dan :other mesti berlainan.',
    'email' => 'Format :attribute tidak sah.',
    'exists' => ':attribute yang dipilih tidak sah.',
    'file' => ':attribute mesti berupa fail.',
    'image' => ':attribute mesti berupa imej.',
    'in' => ':attribute yang dipilih tidak sah.',
    'integer' => ':attribute mesti berupa nombor bulat.',
    'lowercase' => ':attribute mesti dalam huruf kecil.',
    'not_in' => ':attribute yang dipilih tidak sah.',
    'numeric' => ':attribute mesti berupa nombor.',
    'present' => 'Medan :attribute mesti ada.',
    'regex' => 'Format :attribute tidak sah.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi apabila :other ialah :value.',
    'required_without' => ':attribute wajib diisi apabila :values tiada.',
    'same' => ':attribute dan :other mesti sepadan.',
    'string' => ':attribute mesti berupa teks.',
    'unique' => ':attribute telah digunakan.',
    'uploaded' => ':attribute gagal dimuat naik.',
    'url' => 'Format :attribute tidak sah.',

    'between' => [
        'array' => ':attribute mesti mengandungi antara :min dan :max item.',
        'file' => ':attribute mesti antara :min dan :max kilobait.',
        'numeric' => ':attribute mesti antara :min dan :max.',
        'string' => ':attribute mesti antara :min dan :max aksara.',
    ],

    'max' => [
        'array' => ':attribute tidak boleh mengandungi lebih daripada :max item.',
        'file' => ':attribute tidak boleh melebihi :max kilobait.',
        'numeric' => ':attribute tidak boleh melebihi :max.',
        'string' => ':attribute tidak boleh melebihi :max aksara.',
    ],

    'min' => [
        'array' => ':attribute mesti mengandungi sekurang-kurangnya :min item.',
        'file' => ':attribute mesti sekurang-kurangnya :min kilobait.',
        'numeric' => ':attribute mesti sekurang-kurangnya :min.',
        'string' => ':attribute mesti sekurang-kurangnya :min aksara.',
    ],

    'mimes' => [
        'file' => ':attribute mesti berupa fail berjenis: :values.',
    ],

    'size' => [
        'array' => ':attribute mesti mengandungi :size item.',
        'file' => ':attribute mesti :size kilobait.',
        'numeric' => ':attribute mesti :size.',
        'string' => ':attribute mesti :size aksara.',
    ],

    'custom' => [],

    /*
    | The field names NOVA's own forms post. Anything not listed here falls
    | back to the column name, which is why every field a person can see is
    | listed and the internal ones are not.
    */
    'attributes' => [
        'admin_scope' => 'tahap kuasa pentadbir',
        'audience_role' => 'kumpulan sasaran',
        'bio' => 'biodata',
        'body' => 'mesej',
        'code' => 'kod modul',
        'current_password' => 'kata laluan semasa',
        'department' => 'jabatan',
        'description' => 'penerangan',
        'due_date' => 'tarikh akhir',
        'email' => 'alamat e-mel',
        'end_date' => 'tarikh tamat',
        'file' => 'fail',
        'gender' => 'jantina',
        'lecturer_id' => 'pensyarah',
        'message' => 'mesej',
        'name' => 'nama',
        'password' => 'kata laluan',
        'password_confirmation' => 'pengesahan kata laluan',
        'role' => 'peranan',
        'staff_id' => 'nombor kakitangan atau pelajar',
        'start_date' => 'tarikh mula',
        'student_id' => 'pelajar',
        'title' => 'tajuk',
        'total_marks' => 'jumlah markah',
        'week' => 'minggu',
    ],

];
