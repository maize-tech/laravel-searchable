<?php

use Illuminate\Database\Query\Expression;
use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Support\Facades\DB;
use Maize\Searchable\Tests\Models\Article;
use Maize\Searchable\Utils\AttributeUtil;

it('should return false if an expression is given as attribute', function () {
    $attribute = new Expression('');
    $model = $this->createUser();

    $result = AttributeUtil::isAttribute($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return false if the field given is not a model attribute', function () {
    $attribute = 'age';
    $model = $this->createUser();

    $result = AttributeUtil::isAttribute($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return true if the field given is a model attribute', function () {
    $attribute = 'email';
    $model = $this->createUser();

    $result = AttributeUtil::isAttribute($model, $attribute);

    expect($result)->toBeTrue();
});

it('should return false if an expression is given as relationship', function () {
    $attribute = new Expression('');
    $model = $this->createUser();

    $result = AttributeUtil::isRelationship($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return false if the field given is not a relationship', function () {
    $attribute = 'comments.title';
    $model = $this->createUser();

    $result = AttributeUtil::isRelationship($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return true if the field given is a relationship', function () {
    $attribute = 'team.name';
    $model = $this->createUser();

    $result = AttributeUtil::isRelationship($model, $attribute);

    expect($result)->toBeTrue();
});

it('should return false if the field given shares its name with an accessor', function (string $attribute) {
    expect(AttributeUtil::isRelationship(new Article, $attribute))->toBeFalse();
})->with([
    'protected accessor' => 'title',
    'public accessor' => 'subtitle',
    'json key of an accessor' => 'title.en',
]);

it('should return false if the field given shares its name with an eloquent model method', function (string $attribute) {
    expect(AttributeUtil::isRelationship(new Article, $attribute))->toBeFalse();
})->with(['update', 'fill', 'fresh', 'query']);

it('should return true if the field given is a relationship without return type', function () {
    expect(AttributeUtil::isRelationship(new Article, 'owner.name'))->toBeTrue();
});

it('should return false if an expression is given as json attribute', function () {
    $attribute = new Expression('');
    $model = $this->createUser();

    $result = AttributeUtil::isJsonAttribute($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return false if a relationship is given as json attribute', function () {
    $attribute = 'team.name';
    $model = $this->createUser();

    $result = AttributeUtil::isJsonAttribute($model, $attribute);

    expect($result)->toBeFalse();
});

it('should return true if a json attribute is given', function () {
    $attribute = 'description.*';
    $model = $this->createUser();

    $result = AttributeUtil::isJsonAttribute($model, $attribute);

    expect($result)->toBeTrue();
});

it('should return the unquoted extraction of the attribute name if a json attribute and mysql db connection are set', function () {
    $model = $this->createUser();
    $attributeName = 'description';
    $jsonKey = 'en';

    $connection = app('db.connection');
    $connection->setQueryGrammar(new MySqlGrammar($connection));

    $result = AttributeUtil::formatJsonOperator($model, $attributeName, $jsonKey);

    expect($result)->toEqual("JSON_UNQUOTE(JSON_EXTRACT($attributeName, '$.\"$jsonKey\"'))");
});

it('should return the attribute name casted as text if all attributes selector and postgres db connection are set', function () {
    $model = $this->createUser();
    $attributeName = 'description';
    $jsonKey = '*';

    $connection = app('db.connection');
    $postgresGrammar = new PostgresGrammar($connection);
    $connection->setQueryGrammar($postgresGrammar);

    $result = AttributeUtil::formatJsonOperator($model, $attributeName, $jsonKey);

    expect($result)->toEqual("{$attributeName}::TEXT");
});

it('should return the attribute name with specific key element selector if specific key and postgres db connection are set', function () {
    $model = $this->createUser();
    $attributeName = 'description';
    $jsonKey = 'en';

    $connection = app('db.connection');
    $postgresGrammar = new PostgresGrammar($connection);
    $connection->setQueryGrammar($postgresGrammar);

    $result = AttributeUtil::formatJsonOperator($model, $attributeName, $jsonKey);

    expect($result)->toEqual("{$attributeName}->>'{$jsonKey}'");
});

it('should return the json extraction of the attribute name if specific key and sqlite db connection are set', function () {
    $model = $this->createUser();
    $attributeName = 'description';
    $jsonKey = 'en';

    $connection = app('db.connection');
    $connection->setQueryGrammar(new SQLiteGrammar($connection));

    $result = AttributeUtil::formatJsonOperator($model, $attributeName, $jsonKey);

    expect($result)->toEqual("JSON_EXTRACT($attributeName, '$.\"$jsonKey\"')");
});

it('should return the concatenation of all json values if all attributes selector and sqlite db connection are set', function () {
    $model = $this->createUser();
    $attributeName = 'description';
    $jsonKey = '*';

    $connection = app('db.connection');
    $connection->setQueryGrammar(new SQLiteGrammar($connection));

    $result = AttributeUtil::formatJsonOperator($model, $attributeName, $jsonKey);

    expect($result)->toEqual("(SELECT GROUP_CONCAT(json_each.value, ' ') FROM JSON_EACH($attributeName))");
});

it('should return the expression if an expression attribute is given', function () {
    $model = $this->createUser();
    $attribute = DB::raw("CONCAT(first_name, ' ', last_name)");

    $result = AttributeUtil::formatAttribute($model, $attribute);

    expect("CONCAT(first_name, ' ', last_name)")->toEqual($result);
});

it('should return the first non null value in a list with the specific operator if json attribute is given', function () {
    $model = $this->createUser();
    $attribute = 'description.*';

    $connection = app('db.connection');
    $connection->setQueryGrammar(new MySqlGrammar($connection));

    $result = AttributeUtil::formatAttribute($model, $attribute);

    expect($result)->toEqual("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(users.description, '$.\"*\"')),'')");
});

it('should return the associated attribute as query string', function () {
    $model = $this->createUser();
    $attribute = 'first_name';

    $result = AttributeUtil::formatAttribute($model, $attribute);

    expect($result)->toEqual('users.first_name');
});

it('should return the associated relation if a relationship query string is given', function () {
    $model = $this->createUser();
    $attribute = 'team.name';

    $result = AttributeUtil::formatAttribute($model, $attribute);

    expect($result)->toEqual('teams.name');
});
