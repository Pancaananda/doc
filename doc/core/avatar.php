<?php
// Get avatar URL based on rank_id
function getAvatarByRank($rank_id) {
    $avatars = [
        1 => 'https://i.imgur.com/Y1x2s41.png', // Trainee - Blank
        2 => 'https://i.imgur.com/Y1x2s41.png', // Correctional Officer - Blank
        3 => 'https://live.staticflickr.com/65535/53267078940_d35e683be4_o.png', // Senior CO
        4 => 'https://live.staticflickr.com/65535/53267077760_2c7ffe42a0_o.png', // Corporal
        5 => 'https://live.staticflickr.com/65535/53265714827_a23ec3ea70_o.png', // Sergeant
        6 => 'https://live.staticflickr.com/65535/53265714827_a23ec3ea70_o.png', // Sergeant Overwatch (same)
        7 => 'https://live.staticflickr.com/65535/53266955834_6f7a8ecc7a_o.png', // Lieutenant
        8 => 'https://live.staticflickr.com/65535/53031114125_410268fcf0_o.png', // Captain
        9 => 'https://live.staticflickr.com/65535/53313566377_8c494fcefe_o.png', // Commander PSB
        10 => 'https://live.staticflickr.com/65535/53313566377_8c494fcefe_o.png', // Commander COD (same)
        11 => 'https://live.staticflickr.com/65535/53266877623_0747998d26_o.png', // Major ADMIN
        12 => 'https://live.staticflickr.com/65535/53266877623_0747998d26_o.png', // Major DOFO (same)
        13 => 'https://live.staticflickr.com/65535/53266587886_a23af2227e_o.png', // Deputy Chief Warden
        14 => 'https://live.staticflickr.com/65535/53266937244_d8b450f042_o.png', // Warden
        15 => 'https://live.staticflickr.com/65535/53266584416_718aeb5d0c_o.png', // Administrator 
    ];
    
    return $avatars[$rank_id] ?? 'https://i.imgur.com/Y1x2s41.png'; // Default blank
}
