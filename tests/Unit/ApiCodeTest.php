<?php

namespace Tests\Unit;

use App\Enums\ApiCode;
use App\Enums\AuthorSortField;
use App\Enums\BookSortField;
use App\Enums\PublisherSortField;
use App\Enums\SortDirection;
use PHPUnit\Framework\TestCase;

class ApiCodeTest extends TestCase
{
    public function test_every_api_code_maps_to_expected_http_status_and_non_empty_message(): void
    {
        $expectedStatuses = [
            ApiCode::OK->value => 200,
            ApiCode::CREATED->value => 201,
            ApiCode::LOGIN_SUCCESS->value => 200,
            ApiCode::REGISTER_SUCCESS->value => 201,
            ApiCode::LOGOUT_SUCCESS->value => 200,
            ApiCode::VALIDATION_ERROR->value => 422,
            ApiCode::INVALID_CREDENTIALS->value => 401,
            ApiCode::UNAUTHENTICATED->value => 401,
            ApiCode::TOKEN_REVOKED->value => 401,
            ApiCode::FORBIDDEN->value => 403,
            ApiCode::NOT_FOUND->value => 404,
            ApiCode::RESOURCE_IN_USE->value => 409,
            ApiCode::INTERNAL_ERROR->value => 500,
        ];

        $this->assertCount(count(ApiCode::cases()), $expectedStatuses);

        foreach (ApiCode::cases() as $code) {
            $this->assertSame($expectedStatuses[$code->value], $code->httpStatus());
            $this->assertNotSame('', trim($code->message()));
        }
    }

    public function test_sort_enums_expose_expected_values(): void
    {
        $this->assertSame(
            ['name', 'birth_date', 'created_at'],
            array_map(static fn (AuthorSortField $f): string => $f->value, AuthorSortField::cases())
        );

        $this->assertSame(
            ['title', 'published_year', 'created_at'],
            array_map(static fn (BookSortField $f): string => $f->value, BookSortField::cases())
        );

        $this->assertSame(
            ['name', 'created_at'],
            array_map(static fn (PublisherSortField $f): string => $f->value, PublisherSortField::cases())
        );

        $this->assertSame(
            ['asc', 'desc'],
            array_map(static fn (SortDirection $d): string => $d->value, SortDirection::cases())
        );
    }
}
