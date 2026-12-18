<?php

declare(strict_types=1);

class ApiException extends RuntimeException
{
    private $errorCode;
    private $httpStatus;
    private $errorData;

    public function __construct(
        string $errorCode,
        string $message,
        int $httpStatus = 400,
        $errorData = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            0,
            $previous
        );

        $this->errorCode = $errorCode;
        $this->httpStatus = $httpStatus;
        $this->errorData = $errorData;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getErrorData()
    {
        return $this->errorData;
    }
}