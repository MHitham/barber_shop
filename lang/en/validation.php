<?php

/*
 * Only the keys we need to override. Laravel's FileLoader merges this file over the
 * framework's own lang/en/validation.php (array_replace_recursive), so every other
 * built-in message keeps working.
 *
 * `phone` is raised by propaganistas/laravel-phone. Its rule calls translate() with no
 * replacements, so :attribute must NOT be used here — the message has to stand alone.
 */

return [
    'phone' => 'رقم التليفون غير صحيح — لازم يكون رقم موبايل مصري (010 أو 011 أو 012 أو 015).',
];
