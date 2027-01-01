<?php

return [
    // ==================== Menu titles ====================
    'group_title'          => 'CRM',
    'birthday_title'       => 'Patient Birthdays',
    'appointment_title'    => 'Appointment Reminder',
    'medication_title'     => 'Medication Reminder',
    'medication_out_title' => 'Medication Running Out Reminder',
    'template_title'       => 'CRM Templates & Interval',

    // ==================== Columns & actions ====================
    'message'        => 'Message',
    'send_whatsapp'  => 'Send WhatsApp',
    'template_link'  => 'Configure Templates & Interval',
    'dispensing_date' => 'Dispensed Date',
    'medicine'       => 'Medicine',

    // ==================== Month filter ====================
    'month'    => 'Month',
    'month_1'  => 'January',
    'month_2'  => 'February',
    'month_3'  => 'March',
    'month_4'  => 'April',
    'month_5'  => 'May',
    'month_6'  => 'June',
    'month_7'  => 'July',
    'month_8'  => 'August',
    'month_9'  => 'September',
    'month_10' => 'October',
    'month_11' => 'November',
    'month_12' => 'December',

    // ==================== Template & interval ====================
    'interval'                     => 'Time Interval (days)',
    'interval_hint_birthday'       => '0 = sent on the birthday itself.',
    'interval_hint_appointment'    => 'Days before the appointment (e.g. 1 = D-1).',
    'interval_hint_medication'     => 'Days after the prescription is dispensed (e.g. 1 = D+1).',
    'interval_hint_medication_out' => 'Days after the prescription is dispensed to remind the medicine will run out (e.g. 30 = D+30).',
    'placeholders'                 => 'Available placeholders: {nama}, {tanggal}, {jam}, {cabang}, {mitra}.',

    'interval_note_appointment'    => 'This list shows appointments at D-:days (configurable in the template).',
    'interval_note_medication'     => 'This list shows prescriptions dispensed at D+:days (configurable in the template).',
    'interval_note_medication_out' => 'This list shows prescriptions dispensed at D+:days (estimated medicine running out; configurable in the template).',
];
