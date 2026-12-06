<?php

it('expands translated rules to every supported locale', function () {
    expect(translatedRules(['name' => ['required', 'string']]))->toBe([
        'name.ar' => ['required', 'string'],
        'name.en' => ['required', 'string'],
    ]);
});
