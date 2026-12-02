<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model;

/**
 * Outcome of one check.
 */
class Result
{
    public const STATUS_OK = 'OK';
    public const STATUS_WARN = 'WARN';
    public const STATUS_FAIL = 'FAIL';

    /**
     * @var string
     */
    private $status;

    /**
     * @var string
     */
    private $message;

    /**
     * @var string
     */
    private $fixHint;

    /**
     * @var string|null
     */
    private $guideUrl;

    /**
     * @param string $status
     * @param string $message
     * @param string $fixHint
     * @param string|null $guideUrl
     */
    public function __construct(string $status, string $message, string $fixHint = '', ?string $guideUrl = null)
    {
        if (!in_array($status, [self::STATUS_OK, self::STATUS_WARN, self::STATUS_FAIL], true)) {
            $status = self::STATUS_WARN;
        }
        $this->status = $status;
        $this->message = $message;
        $this->fixHint = $fixHint;
        $this->guideUrl = $guideUrl;
    }

    /**
     * @param string $message
     * @param string|null $guideUrl
     * @return Result
     */
    public static function ok(string $message, ?string $guideUrl = null): Result
    {
        return new self(self::STATUS_OK, $message, '', $guideUrl);
    }

    /**
     * @param string $message
     * @param string $fixHint
     * @param string|null $guideUrl
     * @return Result
     */
    public static function warn(string $message, string $fixHint = '', ?string $guideUrl = null): Result
    {
        return new self(self::STATUS_WARN, $message, $fixHint, $guideUrl);
    }

    /**
     * @param string $message
     * @param string $fixHint
     * @param string|null $guideUrl
     * @return Result
     */
    public static function fail(string $message, string $fixHint = '', ?string $guideUrl = null): Result
    {
        return new self(self::STATUS_FAIL, $message, $fixHint, $guideUrl);
    }

    /**
     * @return string
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return string
     */
    public function getFixHint(): string
    {
        return $this->fixHint;
    }

    /**
     * @return string|null
     */
    public function getGuideUrl(): ?string
    {
        return $this->guideUrl;
    }
}
