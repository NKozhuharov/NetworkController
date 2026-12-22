<?php

namespace Nevestul4o\NetworkController\Tests\Unit;

use Nevestul4o\NetworkController\Transformers\GenericTransformer;
use PHPUnit\Framework\TestCase;

final class GenericTransformerTest extends TestCase
{
    public function test_missing_model_returns_an_empty_array(): void
    {
        $transformer = new GenericTransformer();

        self::assertSame([], $transformer->transform());
        self::assertSame([], $transformer->transform(null));
    }
}
