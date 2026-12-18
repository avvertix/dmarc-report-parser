<?php

use Avvertix\DmarcReportParser\Data\DateRange;

it('create from array', function () {
    $range = DateRange::fromArray([
        'begin' => '1732492800',
        'end' => '1732579200',
    ]);

    expect($range)
        ->toBeInstanceOf(DateRange::class);

    expect($range->begin)
        ->toBeInstanceOf(DateTimeImmutable::class)
        ->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')));

    expect($range->end)
        ->toBeInstanceOf(DateTimeImmutable::class)
        ->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));
});

it('check for missing end', function () {
    DateRange::fromArray([
        'begin' => '1732492800',
        'end' => null,
    ]);
})->throws(InvalidArgumentException::class, 'Missing end timestamp.');

it('check for missing begin', function () {
    DateRange::fromArray([
        'begin' => null,
        'end' => '1732492800',
    ]);
})->throws(InvalidArgumentException::class, 'Missing begin timestamp.');

it('check for begin to be before end', function () {
    DateRange::fromArray([
        'begin' => '1732579200',
        'end' => '1732492800',
    ]);
})->throws(DateRangeError::class, 'Expecting end date to be after or equal begin date.');

it('check for invalid timestamps', function (string $begin, string $end, string $message) {
    expect(fn () => DateRange::fromArray(['begin' => $begin, 'end' => $end]))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'begin' => ['yesterday', '1732579200', 'Invalid begin timestamp.'],
    'end' => ['1732492800', 'today', 'Invalid end timestamp.'],
    'out of range' => ['1732492800', '99999999999999999999999', 'Invalid end timestamp.'],
]);
