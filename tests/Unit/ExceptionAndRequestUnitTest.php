<?php

namespace Tests\Unit;

use App\Enums\ApiCode;
use App\Exceptions\ResourceInUseException;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Author\ListAuthorRequest;
use App\Http\Requests\Author\StoreAuthorRequest;
use App\Http\Requests\Author\UpdateAuthorRequest;
use App\Http\Requests\Book\ListBookRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Requests\Publisher\ListPublisherRequest;
use App\Http\Requests\Publisher\StorePublisherRequest;
use App\Http\Requests\Publisher\UpdatePublisherRequest;
use Illuminate\Foundation\Http\FormRequest;
use PHPUnit\Framework\TestCase;

class ExceptionAndRequestUnitTest extends TestCase
{
    public function test_resource_in_use_exception_uses_default_and_custom_messages(): void
    {
        $defaultException = new ResourceInUseException;
        $this->assertSame(ApiCode::RESOURCE_IN_USE->message(), $defaultException->getMessage());

        $customException = new ResourceInUseException('Author still has published books.');
        $this->assertSame('Author still has published books.', $customException->getMessage());
    }

    public function test_all_form_requests_define_authorization_rules_and_custom_messages(): void
    {
        /** @var list<class-string<FormRequest>> $requestClasses */
        $requestClasses = [
            LoginRequest::class,
            RegisterRequest::class,
            ListAuthorRequest::class,
            StoreAuthorRequest::class,
            UpdateAuthorRequest::class,
            ListPublisherRequest::class,
            StorePublisherRequest::class,
            UpdatePublisherRequest::class,
            ListBookRequest::class,
            StoreBookRequest::class,
            UpdateBookRequest::class,
        ];

        foreach ($requestClasses as $requestClass) {
            $request = new $requestClass;

            $this->assertTrue($request->authorize(), "{$requestClass} must authorize requests.");
            $this->assertNotEmpty($request->rules(), "{$requestClass} must define validation rules.");
            $this->assertNotEmpty($request->messages(), "{$requestClass} must define custom validation messages.");
        }
    }
}
