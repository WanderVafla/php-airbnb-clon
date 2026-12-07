<?php

namespace App;

/**
 * The kind of a flash message. Its value is the session key,
 * e.g. redirect()->with(FlashType::Success->value, '...').
 */
enum FlashType: string
{
    case Success = 'success';
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';
}
