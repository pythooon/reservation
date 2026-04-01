<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Http\Request\StoreBookingRequest;
use ReflectionClass;
use Tests\TestCase;

final class StoreBookingRequestRulesTest extends TestCase
{
    public function testRulesDefineExpectedKeysAndConstraints(): void
    {
        $ref = new ReflectionClass(StoreBookingRequest::class);
        $request = $ref->newInstanceWithoutConstructor();
        $this->assertInstanceOf(StoreBookingRequest::class, $request);

        $rules = $request->rules();

        $this->assertArrayHasKey('resource_id', $rules);
        $this->assertArrayHasKey('start_at', $rules);
        $this->assertArrayHasKey('end_at', $rules);
        $this->assertArrayHasKey('customer_name', $rules);

        $this->assertSame(
            ['required', 'string', 'uuid', 'exists:resources,id'],
            $rules['resource_id'],
        );
        $this->assertSame(['required', 'date'], $rules['start_at']);
        $this->assertSame(['required', 'date', 'after:start_at'], $rules['end_at']);
        $this->assertSame(['required', 'string', 'max:255'], $rules['customer_name']);
    }

    public function testAuthorizeReturnsTrue(): void
    {
        $ref = new ReflectionClass(StoreBookingRequest::class);
        $request = $ref->newInstanceWithoutConstructor();
        $this->assertInstanceOf(StoreBookingRequest::class, $request);

        $this->assertTrue($request->authorize());
    }
}
