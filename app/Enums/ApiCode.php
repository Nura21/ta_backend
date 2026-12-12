<?php

namespace App\Enums;

enum ApiCode: string
{
    case OK = 'OK';
    case CREATED = 'CREATED';
    case LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    case REGISTER_SUCCESS = 'REGISTER_SUCCESS';
    case LOGOUT_SUCCESS = 'LOGOUT_SUCCESS';

    case VALIDATION_ERROR = 'VALIDATION_ERROR';
    case INVALID_CREDENTIALS = 'INVALID_CREDENTIALS';
    case UNAUTHENTICATED = 'UNAUTHENTICATED';
    case TOKEN_REVOKED = 'TOKEN_REVOKED';
    case FORBIDDEN = 'FORBIDDEN';
    case NOT_FOUND = 'NOT_FOUND';
    case RESOURCE_IN_USE = 'RESOURCE_IN_USE';
    case INTERNAL_ERROR = 'INTERNAL_ERROR';

    public function httpStatus(): int
    {
        return match ($this) {
            self::OK, self::LOGIN_SUCCESS, self::LOGOUT_SUCCESS => 200,
            self::CREATED, self::REGISTER_SUCCESS => 201,
            self::INVALID_CREDENTIALS, self::UNAUTHENTICATED, self::TOKEN_REVOKED => 401,
            self::FORBIDDEN => 403,
            self::NOT_FOUND => 404,
            self::RESOURCE_IN_USE => 409,
            self::VALIDATION_ERROR => 422,
            self::INTERNAL_ERROR => 500,
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::OK => 'Request processed successfully.',
            self::CREATED => 'Resource created successfully.',
            self::LOGIN_SUCCESS => 'Login successful.',
            self::REGISTER_SUCCESS => 'User registered successfully.',
            self::LOGOUT_SUCCESS => 'Logout successful.',
            self::VALIDATION_ERROR => 'The given data was invalid.',
            self::INVALID_CREDENTIALS => 'Invalid email or password.',
            self::UNAUTHENTICATED => 'Authentication required. Please provide a valid Bearer token.',
            self::TOKEN_REVOKED => 'Token has been revoked. Please log in again.',
            self::FORBIDDEN => 'You do not have permission to perform this action.',
            self::NOT_FOUND => 'The requested resource was not found.',
            self::RESOURCE_IN_USE => 'Cannot delete this resource because it is still referenced by existing books.',
            self::INTERNAL_ERROR => 'An unexpected internal server error occurred.',
        };
    }
}
