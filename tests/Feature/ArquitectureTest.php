<?php

use Beebmx\KirbyXRay\Actions\RenderXRayButton;

arch('globals')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();

arch('enums')
    ->expect('Beebmx\KirbyXRay\Enums')
    ->toBeEnums();

arch('actions')
    ->expect('Beebmx\KirbyXRay\Actions')
    ->toBeInvokable()
    ->ignoring(RenderXRayButton::class);

arch('strict panel namespaces')
    ->expect('Beebmx\KirbyXRay')
    ->not->toUse('Kirby\Panel\Ui\Buttons');
