<?php

namespace Beebmx\KirbyXRay\Enums;

enum FilterType: string
{
    case Page = 'page';
    case Pages = 'pages';
    case Files = 'files';

    /**
     * Resolves an enum case from an enum or its string value,
     * falling back to `FilterType::Page` for unknown values
     */
    public static function resolve(FilterType|string|null $type): self
    {
        if ($type instanceof self) {
            return $type;
        }

        return self::tryFrom(strtolower(trim((string) $type))) ?? self::Page;
    }
}
