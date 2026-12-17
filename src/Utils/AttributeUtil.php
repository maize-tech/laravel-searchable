<?php

namespace Maize\Searchable\Utils;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;

class AttributeUtil
{
    const ALL_ATTRIBUTES_SELECTOR = '*';

    /**
     * Checks whether the given field is an attribute or not.
     *
     * @param  string|Expression  $attribute
     */
    public static function isAttribute(Model $model, $attribute): bool
    {
        if ($attribute instanceof Expression) {
            return false;
        }

        $tableName = $model->getTable();

        return Schema::hasColumn(
            $tableName,
            explode('.', $attribute)[0]
        );
    }

    /**
     * Checks whether the given field is a relationship or not.
     *
     * @param  string|Expression  $attribute
     */
    public static function isRelationship(Model $model, $attribute): bool
    {
        if ($attribute instanceof Expression) {
            return false;
        }

        $relationship = explode('.', $attribute)[0];

        return method_exists($model, $relationship);
    }

    /**
     * Checks whether the given field is a json
     * attribute or not.
     *
     * @param  string|Expression  $attribute
     */
    public static function isJsonAttribute(Model $model, $attribute): bool
    {
        if ($attribute instanceof Expression) {
            return false;
        }

        $count = self::isRelationship($model, $attribute) ? 2 : 1;

        return count(explode('.', $attribute)) > $count;
    }

    /**
     * Prepares the given attribute and returns the
     * associated query string.
     *
     * @param  string|Expression  $attribute
     */
    public static function formatAttribute(Model $model, $attribute): string
    {
        if ($attribute instanceof Expression) {
            $grammar = $model::query()->getQuery()->getGrammar();

            return strval($attribute->getValue($grammar));
        }

        $attributeName = self::formatAttributeName($model, $attribute);

        if (self::isJsonAttribute($model, $attribute)) {
            $jsonKey = Arr::last(explode('.', $attribute));
            $jsonOperator = self::formatJsonOperator($model, $attributeName, $jsonKey);

            return "COALESCE($jsonOperator,'')";
        }

        return $attributeName;
    }

    /**
     * Formats the driver-specific json operator
     * to extract the given json key.
     */
    public static function formatJsonOperator(Model $model, string $attributeName, string $jsonKey): string
    {
        $grammar = $model::query()->getQuery()->getGrammar();

        if ($grammar instanceof PostgresGrammar) {
            if ($jsonKey === self::ALL_ATTRIBUTES_SELECTOR) {
                return "$attributeName::TEXT";
            }

            return "$attributeName->>'$jsonKey'";
        }

        if ($grammar instanceof SQLiteGrammar) {
            if ($jsonKey === self::ALL_ATTRIBUTES_SELECTOR) {
                return "(SELECT GROUP_CONCAT(json_each.value, ' ') FROM JSON_EACH($attributeName))";
            }

            return "JSON_EXTRACT($attributeName, '$.\"$jsonKey\"')";
        }

        return "JSON_UNQUOTE(JSON_EXTRACT($attributeName, '$.\"$jsonKey\"'))";
    }

    /**
     * Prepares the given attribute and returns the
     * associated field name, quoted for the model's driver.
     */
    protected static function formatAttributeName(Model $model, string $attribute): string
    {
        if (self::isRelationship($model, $attribute)) {
            [$relationship, $field] = explode('.', $attribute);
            $relationTable = $model->{$relationship}()->getRelated()->getTable();

            return self::wrap($model, "$relationTable.$field");
        }

        $tableName = $model->getTable();
        $field = Arr::first(explode('.', $attribute));

        return self::wrap($model, "$tableName.$field");
    }

    /**
     * Quotes the given identifier using the grammar of the model's
     * connection, so that reserved words and table prefixes are handled.
     */
    public static function wrap(Model $model, string $identifier): string
    {
        return $model::query()->getQuery()->getGrammar()->wrap($identifier);
    }
}
