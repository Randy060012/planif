<?php

namespace Tests\Unit;

use App\Support\MaskPhoneNumbers;
use PHPUnit\Framework\TestCase;

class MaskPhoneNumbersTest extends TestCase
{
    public function test_phone_numbers_are_masked_and_other_numbers_kept(): void
    {
        $this->assertSame(
            'values (EMP-0001, +•••78, 2026-10-05 08:00:00)',
            MaskPhoneNumbers::mask('values (EMP-0001, +33612345678, 2026-10-05 08:00:00)'),
        );
    }
}
