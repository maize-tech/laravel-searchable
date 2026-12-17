<?php

use Maize\Searchable\Utils\Parser;

it('should trim the input string', function () {
    $query = ' test ';

    $result = Parser::parseQuery($query, false);

    expect($result)->toEqual(['test']);
});

it('should lowercase the input string', function () {
    $query = 'TEST';

    $result = Parser::parseQuery($query, false);

    expect($result)->toEqual(['test']);
});

it('should split the input string', function () {
    $query = 'split test';

    $result = Parser::parseQuery($query, false);

    expect($result)->toEqual(['split', 'test']);
});

it('should add wildcards if searching fulltext', function () {
    $query = 'wildcard test';

    $result = Parser::parseQuery($query, true);

    expect($result)->toEqual(['%wildcard%', '%test%']);
});

it('should not add wildcards if not searching fulltext', function () {
    $query = 'no wildcard test';

    $result = Parser::parseQuery($query, false);

    expect($result)->toEqual(['no', 'wildcard', 'test']);
});

it('should escape like wildcards if searching fulltext', function (string $query, array $expected) {
    expect(Parser::parseQuery($query, true))->toEqual($expected);
})->with([
    'percent' => ['50%', ['%50!%%']],
    'underscore' => ['snake_case', ['%snake!_case%']],
    'escape character' => ['hello!', ['%hello!!%']],
    'all together' => ['!%_', ['%!!!%!_%']],
]);

it('should not escape like wildcards if not searching fulltext', function () {
    expect(Parser::parseQuery('50% snake_case hello!', false))->toEqual(['50%', 'snake_case', 'hello!']);
});
