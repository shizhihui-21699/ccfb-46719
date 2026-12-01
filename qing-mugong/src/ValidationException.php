<?php
declare(strict_types=1);

namespace QingMugong;

/** 入参校验错误（HTTP 层映射为 400） */
final class ValidationException extends \InvalidArgumentException
{
}
