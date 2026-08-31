<?php

namespace Tests\Unit;

use App\Casts\PriceCast;
use App\Enums\BookStatus;
use App\Models\Book;
use PHPUnit\Framework\TestCase;
use Tests\TestCase as TestsTestCase;

class LibraryUnitTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function test_example(): void
    {
        $this->assertTrue(true);
    }

    public function test_format_cents():void{
        $this->assertSame('$12.99', formatCents(1299));
        $this->assertSame('$10.00', formatCents(1000));
        $this->assertSame('$0.00', formatCents(0));
    }

    public function test_book_status_enum_values():void
    {
        $this->assertSame('available', BookStatus::AVAILABLE->value);
        $this->assertSame('borrowed', BookStatus::BORROWED->value);
        $this->assertSame('reserved', BookStatus::RESERVED->value);
        $this->assertSame('damaged', BookStatus::DAMAGED->value);
    }

    public function test_price_cast_get():void
    {
        $cast = new PriceCast();

        $book = new Book();

        $result = $cast->get(
            $book, 'price', 1299, []
        );

        $this->assertSame(12.99, $result);
    }

    public function test_price_cast_set(): void
    {
        $cast = new PriceCast();

        $book = new Book();

        $result = $cast->set(
            $book, 'price', 12.99, []
        );

        $this->assertSame(1299, $result);
    }
}
