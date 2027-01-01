<?php

return [
    // ==================== Judul menu ====================
    'group_title'          => 'CRM',
    'birthday_title'       => 'Ulang Tahun Pasien',
    'appointment_title'    => 'Reminder Janji Temu',
    'medication_title'     => 'Reminder Minum Obat',
    'medication_out_title' => 'Reminder Obat Habis',
    'template_title'       => 'Template & Interval CRM',

    // ==================== Kolom & aksi ====================
    'message'        => 'Pesan',
    'send_whatsapp'  => 'Kirim WhatsApp',
    'template_link'  => 'Atur Template & Interval',
    'dispensing_date' => 'Tanggal Diserahkan',
    'medicine'       => 'Obat',

    // ==================== Filter bulan ====================
    'month'    => 'Bulan',
    'month_1'  => 'Januari',
    'month_2'  => 'Februari',
    'month_3'  => 'Maret',
    'month_4'  => 'April',
    'month_5'  => 'Mei',
    'month_6'  => 'Juni',
    'month_7'  => 'Juli',
    'month_8'  => 'Agustus',
    'month_9'  => 'September',
    'month_10' => 'Oktober',
    'month_11' => 'November',
    'month_12' => 'Desember',

    // ==================== Template & interval ====================
    'interval'                     => 'Interval Waktu (hari)',
    'interval_hint_birthday'       => '0 = dikirim tepat pada hari ulang tahun.',
    'interval_hint_appointment'    => 'Jumlah hari sebelum jadwal janji temu (mis. 1 = H-1).',
    'interval_hint_medication'     => 'Jumlah hari setelah resep diserahkan (mis. 1 = H+1).',
    'interval_hint_medication_out' => 'Jumlah hari setelah resep diserahkan untuk pengingat obat habis (mis. 30 = H+30).',
    'placeholders'                 => 'Placeholder yang tersedia: {nama}, {tanggal}, {jam}, {cabang}, {mitra}.',

    'interval_note_appointment'    => 'Daftar ini menampilkan janji temu H-:days hari (dapat diubah di template).',
    'interval_note_medication'     => 'Daftar ini menampilkan resep diserahkan H+:days hari (dapat diubah di template).',
    'interval_note_medication_out' => 'Daftar ini menampilkan resep diserahkan H+:days hari (perkiraan obat akan habis; dapat diubah di template).',
];
