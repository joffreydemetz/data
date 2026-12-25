<?php

declare(strict_types=1);

namespace JDZ\Utils\Tests;

use JDZ\Utils\Data;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DataTest extends TestCase
{
    private Data $data;

    protected function setUp(): void
    {
        $this->data = new Data();
    }

    public function testSetAndGetSimpleValue(): void
    {
        $this->data->set('key', 'value');
        $this->assertEquals('value', $this->data->get('key'));
    }

    public function testSetAndGetNestedValue(): void
    {
        $this->data->set('level1.level2.level3', 'deep value');
        $this->assertEquals('deep value', $this->data->get('level1.level2.level3'));
    }

    public function testSetAndGetNumericKeys(): void
    {
        $this->data->set('array.0', 'first');
        $this->data->set('array.1', 'second');
        $this->assertEquals('first', $this->data->get('array.0'));
        $this->assertEquals('second', $this->data->get('array.1'));
    }

    public function testGetWithDefault(): void
    {
        $this->assertEquals('default', $this->data->get('nonexistent', 'default'));
    }

    public function testGetBool(): void
    {
        $this->data->set('bool.true', true);
        $this->data->set('bool.false', false);
        $this->data->set('bool.one', 1);
        $this->data->set('bool.zero', 0);

        $this->assertTrue($this->data->getBool('bool.true'));
        $this->assertFalse($this->data->getBool('bool.false'));
        $this->assertTrue($this->data->getBool('bool.one'));
        $this->assertFalse($this->data->getBool('bool.zero'));
        $this->assertFalse($this->data->getBool('nonexistent'));
        $this->assertTrue($this->data->getBool('nonexistent', true));
    }

    public function testGetInt(): void
    {
        $this->data->set('number', '42');
        $this->data->set('string', 'not a number');

        $this->assertEquals(42, $this->data->getInt('number'));
        $this->assertEquals(0, $this->data->getInt('string'));
        $this->assertEquals(100, $this->data->getInt('nonexistent', 100));
    }

    public function testGetArray(): void
    {
        $this->data->set('arr', ['a', 'b', 'c']);
        $this->data->set('string', 'text');

        $this->assertEquals(['a', 'b', 'c'], $this->data->getArray('arr'));
        $this->assertEquals(['text'], $this->data->getArray('string'));
        $this->assertEquals(['default'], $this->data->getArray('nonexistent', ['default']));
    }

    public function testHas(): void
    {
        $this->data->set('exists', 'value');
        $this->data->set('nested.exists', 'value');

        $this->assertTrue($this->data->has('exists'));
        $this->assertTrue($this->data->has('nested.exists'));
        $this->assertFalse($this->data->has('nonexistent'));
        $this->assertFalse($this->data->has('nested.nonexistent'));
    }

    public function testDef(): void
    {
        $this->data->def('key', 'default');
        $this->assertEquals('default', $this->data->get('key'));

        $this->data->set('key', 'actual');
        $this->data->def('key', 'default');
        $this->assertEquals('actual', $this->data->get('key'));
    }

    public function testErase(): void
    {
        $this->data->set('key', 'value');
        $this->data->set('nested.key', 'value');

        $this->assertTrue($this->data->has('key'));
        $this->data->erase('key');
        $this->assertFalse($this->data->has('key'));

        $this->assertTrue($this->data->has('nested.key'));
        $this->data->erase('nested.key');
        $this->assertFalse($this->data->has('nested.key'));
    }

    public function testEraseNonexistent(): void
    {
        $this->data->erase('nonexistent');
        $this->data->erase('nested.nonexistent');
        $this->assertFalse($this->data->has('nonexistent'));
    }

    public function testSetsWithMerge(): void
    {
        $this->data->set('key1', 'value1');
        $this->data->set('nested.key2', 'value2');

        $this->data->sets([
            'key3' => 'value3',
            'nested.key4' => 'value4',
        ], true);

        $this->assertEquals('value1', $this->data->get('key1'));
        $this->assertEquals('value2', $this->data->get('nested.key2'));
        $this->assertEquals('value3', $this->data->get('key3'));
        $this->assertEquals('value4', $this->data->get('nested.key4'));
    }

    public function testSetsWithoutMerge(): void
    {
        $this->data->set('key1', 'value1');

        $this->data->sets([
            'key2' => 'value2',
            'nested.key3' => 'value3',
        ], false);

        $this->assertEquals('value1', $this->data->get('key1'));
        $this->assertEquals('value2', $this->data->get('key2'));
        $this->assertEquals('value3', $this->data->get('nested.key3'));
    }

    public function testPreserveNulls(): void
    {
        $this->data->withPreserveNulls(true);
        $this->data->set('null_value', null);

        // Note: has() cannot distinguish between null values and missing keys
        // This is a known limitation when preserveNulls is false
        $all = $this->data->all();
        $this->assertArrayHasKey('null_value', $all);
        $this->assertNull($this->data->get('null_value'));
    }

    public function testComplexNestedStructure(): void
    {
        $this->data->set('users.0.name', 'John');
        $this->data->set('users.0.email', 'john@example.com');
        $this->data->set('users.1.name', 'Jane');
        $this->data->set('users.1.email', 'jane@example.com');

        $this->assertEquals('John', $this->data->get('users.0.name'));
        $this->assertEquals('jane@example.com', $this->data->get('users.1.email'));
    }

    /**
     * has() used empty($path): the key '0' was never found (get('0') was).
     */
    public function testHasFindsTheKeyZero(): void
    {
        $data = (new Data())->sets(['0' => 'zero']);

        $this->assertTrue($data->has('0'));
        $this->assertFalse($data->has(''));
    }

    /**
     * erase() used isset(): with preserveNulls, a key holding null stayed.
     */
    public function testEraseRemovesAPreservedNull(): void
    {
        $data = (new Data())->withPreserveNulls()->sets(['a' => null, 'b' => 1]);

        $data->erase('a');

        $this->assertFalse($data->has('a'));
        $this->assertSame(['b' => 1], $data->all());
    }

    /**
     * A path through a scalar turns it into an array; at a numeric key it was a
     * TypeError (string offset on a string).
     */
    public function testSetThroughAScalarAtANumericKeyReplacesIt(): void
    {
        $data = (new Data())->sets(['list' => ['x', 'y']]);

        $data->set('list.0.name', 'z');

        $this->assertSame(['list' => [['name' => 'z'], 'y']], $data->all());
    }

    public static function nullsInSets(): array
    {
        return [
            'a null is no value by default' => [false, ['a' => 1, 'b' => 2]],
            'a null overrides when preserving nulls' => [true, ['a' => 1, 'b' => null]],
        ];
    }

    #[DataProvider('nullsInSets')]
    public function testSetsMergesANullOnlyWhenPreservingNulls(bool $preserve, array $expected): void
    {
        $data = (new Data())->withPreserveNulls($preserve)->sets(['a' => 1, 'b' => 2]);

        $data->sets(['b' => null]);

        $this->assertSame($expected, $data->all());
    }

    public function testHasTellsAPreservedNullFromAMissingKey(): void
    {
        $preserving = (new Data())->withPreserveNulls()->sets(['a' => ['b' => null]]);

        $this->assertTrue($preserving->has('a.b'));
        $this->assertFalse($preserving->has('a.c'));
        $this->assertFalse((new Data())->sets(['a' => ['b' => null]])->has('a.b'), 'without preserving nulls, a null is no value');
    }

    /**
     * D30: getBool('true') was false — only true and an intval of 1 counted, so
     * a flag read from an .env string or a YAML "yes" / "on" (Symfony YAML keeps
     * them as strings) never switched on.
     */
    public static function truthyValues(): array
    {
        return [
            'true' => [true],
            'int 1' => [1],
            '"1"' => ['1'],
            '"true"' => ['true'],
            '"TRUE"' => ['TRUE'],
            '"yes"' => ['yes'],
            '"Yes" padded' => [' Yes '],
            '"on"' => ['on'],
            '"ON"' => ['ON'],
            'a decimal one, as before' => ['1.00'],
            // intval() of a non-empty array is 1: documented since 2.1.0
            'a non-empty list' => [['x']],
        ];
    }

    #[DataProvider('truthyValues')]
    public function testGetBoolReadsTheTruthyValues(mixed $value): void
    {
        $this->data->set('flag', $value);

        $this->assertTrue($this->data->getBool('flag'));
    }

    public static function falsyValues(): array
    {
        return [
            'false' => [false],
            'int 0' => [0],
            '"0"' => ['0'],
            '"false"' => ['false'],
            '"no"' => ['no'],
            '"off"' => ['off'],
            'empty string' => [''],
            'int 2' => [2],
            '"2"' => ['2'],
            'a sentence' => ['yes please'],
            'an empty list' => [[]],
            // PHP 8.6 trim() strips \f: "yes\f" was true there, false on 8.2–8.5
            'a word ending with a form feed' => ["yes\f"],
        ];
    }

    #[DataProvider('falsyValues')]
    public function testGetBoolReadsEverythingElseAsFalse(mixed $value): void
    {
        $this->data->set('flag', $value);

        $this->assertFalse($this->data->getBool('flag', true), 'a stored value never falls back to the default');
    }

    /**
     * D30: a merge could not empty a list — flatten() produced no key for an
     * empty array, so the old values survived.
     */
    public function testAMergedEmptyArrayReplacesTheList(): void
    {
        $this->data->set('list', ['a', 'b']);
        $this->data->set('keep', 'me');

        $this->data->sets(['list' => []]);

        $this->assertSame([], $this->data->get('list'));
        $this->assertSame('me', $this->data->get('keep'));
    }

    public function testAMergedEmptyArrayCreatesTheKey(): void
    {
        $this->data->sets(['opts' => ['filters' => [], 'size' => 3]]);

        $this->assertTrue($this->data->has('opts.filters'));
        $this->assertSame(['filters' => [], 'size' => 3], $this->data->get('opts'));
    }

    public function testAMergeIntoAnEmptyArrayFillsIt(): void
    {
        $this->data->sets(['list' => []]);
        $this->data->sets(['list' => ['x']]);

        $this->assertSame(['x'], $this->data->get('list'));
    }

    public function testAnUnmergedEmptyArrayReplacesTheListToo(): void
    {
        $this->data->set('list', ['a', 'b']);

        $this->data->sets(['list' => []], false);

        $this->assertSame([], $this->data->get('list'));
    }

    /**
     * pdfBuilder measures (D26) are read as floats.
     */
    public static function floats(): array
    {
        return [
            'an int' => [3, 3.0],
            'a float' => [1.5, 1.5],
            'a numeric string' => ['0.1', 0.1],
            'a negative string' => ['-2.25', -2.25],
            'an int string' => ['12', 12.0],
            'a padded string' => [' 2.5', 2.5],
            'an exponent' => ['1e3', 1000.0],
            'a comma decimal' => ['7,5', 9.0],
            'a word' => ['abc', 9.0],
            'an empty string' => ['', 9.0],
            'a bool' => [true, 9.0],
            'a list' => [[1.5], 9.0],
        ];
    }

    #[DataProvider('floats')]
    public function testGetFloatReadsNumbersAndNumericStrings(mixed $value, float $expected): void
    {
        $this->data->set('measure', $value);

        $this->assertSame($expected, $this->data->getFloat('measure', 9.0));
    }

    public function testGetFloatOfAMissingKeyIsTheDefault(): void
    {
        $this->assertSame(0.0, $this->data->getFloat('nope'));
        $this->assertSame(4.5, $this->data->getFloat('nope', 4.5));
    }

    /**
     * Documented in the README since 2.1.0: a key holding a dot is a path, in sets() as in set().
     */
    public function testADottedKeyInSetsBecomesLevels(): void
    {
        $this->data->sets(['hosts' => ['example.com' => 'x']]);

        $this->assertSame(['hosts' => ['example' => ['com' => 'x']]], $this->data->all());
        $this->assertNull($this->data->get('hosts.example.com.x'));
        $this->assertSame('x', $this->data->get('hosts.example.com'));
    }

    /**
     * Since 3.0.0 a key follows PHP's own array rule: a plain integer is an int, everything else
     * is the string it was given as (2.x stored 1000, 7, 8, 1 and PHP_INT_MAX).
     */
    public static function keys(): array
    {
        return [
            'zero' => ['0', 0],
            'an integer' => ['7', 7],
            'a negative integer' => ['-5', -5],
            'a leading zero' => ['08', '08'],
            'an exponent' => ['1e3', '1e3'],
            'a leading space' => [' 7', ' 7'],
            'a trailing space' => ['7 ', '7 '],
            'a plus sign' => ['+7', '+7'],
            'more digits than an int holds' => ['99999999999999999999', '99999999999999999999'],
        ];
    }

    #[DataProvider('keys')]
    public function testOnlyAPlainIntegerKeyIsAnInt(string $key, int|string $stored): void
    {
        $expected = ['k' => [$stored => ['n' => 'v']]];

        $this->assertSame($expected, (new Data())->sets(['k' => [$key => ['n' => 'v']]])->all(), 'sets()');
        $this->assertSame($expected, (new Data())->sets(['k' => [$key => ['n' => 'v']]], false)->all(), 'sets() without merging');

        $data = (new Data())->set("k.$key.n", 'v');
        $this->assertSame($expected, $data->all(), 'set()');
        $this->assertSame('v', $data->get("k.$key.n"));
        $this->assertTrue($data->has("k.$key.n"));
        $this->assertTrue($data->withPreserveNulls()->has("k.$key.n"));
        $this->assertTrue($data->has("k.$key"));
        $this->assertSame(['k' => []], $data->erase("k.$key")->all());
    }

    /**
     * '08' and '8' were one key in 2.x: the second overwrote the first.
     */
    public function testKeysThatReadAsTheSameNumberStayApart(): void
    {
        $this->data->sets(['zip' => ['08' => 'a', '8' => 'b']]);

        $this->assertSame(['zip' => ['08' => 'a', 8 => 'b']], $this->data->all());
    }

    /**
     * Under strict_types an int key has to be turned into a path before set() and explode().
     */
    public function testSetsTakesATopLevelList(): void
    {
        $this->assertSame(['a', 'b'], (new Data())->sets(['a', 'b'])->all());
        $this->assertSame([3 => 'a', 7 => ['n' => 'b']], (new Data())->sets([3 => 'a', 7 => ['n' => 'b']], false)->all());
    }


    /**
     * A merge renumbered the plain values held at top-level int keys: 7 became 0, and setting 7
     * again added an entry instead of replacing the first.
     */
    public function testAMergeKeepsTopLevelIntKeys(): void
    {
        $this->data->sets([7 => 'x', 'a' => 1]);
        $this->assertSame([7 => 'x', 'a' => 1], $this->data->all());

        $this->data->sets([7 => 'y', 9 => 'z']);
        $this->assertSame([7 => 'y', 'a' => 1, 9 => 'z'], $this->data->all());

        $this->data->sets(['b' => 2]);
        $this->assertSame([7 => 'y', 'a' => 1, 9 => 'z', 'b' => 2], $this->data->all());
    }

    public function testATopLevelListMergesByIndexAsANestedOneDoes(): void
    {
        $this->data->sets(['a', 'b', 'l' => ['a', 'b']]);

        $this->data->sets(['c', 'l' => ['c']]);

        $this->assertSame(['c', 'b', 'l' => ['c', 'b']], $this->data->all());
    }

    /**
     * Documented since 2.1.0: without withPreserveNulls(), a merged null leaves the old value.
     */
    public function testAMergedNullKeepsTheOldValue(): void
    {
        $this->data->set('a', 'old')->sets(['a' => null]);

        $this->assertSame('old', $this->data->get('a'));
        $this->assertFalse($this->data->erase('a')->has('a'));
    }
}
