<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class RegistrationException extends Exception
{
    protected $error;

    public function __construct($message = 'Registration failed', $error = 'registration_error', $code = 400)
    {
        parent::__construct($message, $code);
        $this->error = $error;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->message,
            'error' => $this->error,
        ], $this->code);
    }

    public function getError()
    {
        return $this->error;
    }
}
